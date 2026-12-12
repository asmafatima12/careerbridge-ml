// scripts/05_train_tfjs.js
// Neural network (TensorFlow.js) trained on TF-IDF features.
// Uses the SAME data splits as the Naive Bayes model (same seed), so the comparison is fair.
//   - Job postings are capped per class (to keep training fast and balanced).
//   - Training resumes are repeated a few times (a simple resume weight).
//   - Early stopping is based on macro-F1 of the resume validation set.

const fs = require('fs');
const path = require('path');
const readline = require('readline');
const { parse } = require('csv-parse/sync');
const tf = require('@tensorflow/tfjs');
const { clean } = require('../src/textUtils');
const ml = require('../src/ml');

const JOBS_FILE = path.join(__dirname, '..', 'data', 'processed', 'jobs_clean.jsonl');
const RESUME_FILE = path.join(__dirname, '..', 'data', 'raw', 'Resume.csv');
const MODEL_DIR = path.join(__dirname, '..', 'model');

const SEED = 42;
const MAX_VOCAB = 5000;
const MIN_DF = 5;
const MAX_JOBS_PER_CLASS = +process.env.MAX_JOBS_PER_CLASS || 800;
const RESUME_REPEAT = 4;
const HIDDEN = 128;
const DROPOUT = 0.5;
const BATCH = 128;
const EPOCHS = +process.env.EPOCHS || 8;
const LR = 0.002;
const PATIENCE = 2;
const QUICK = !!process.env.EPOCHS; // quick test runs must never overwrite the real model
const SUFFIX = QUICK ? '_quick' : '';

async function loadJobs() {
  const rl = readline.createInterface({ input: fs.createReadStream(JOBS_FILE), crlfDelay: Infinity });
  const docs = [];
  for await (const line of rl) {
    if (!line) continue;
    const r = JSON.parse(line);
    if (r.category === 'Other') continue;
    docs.push({ text: r.text, label: r.category });
  }
  return docs;
}

function loadResumes(classes) {
  const rows = parse(fs.readFileSync(RESUME_FILE), {
    columns: true, bom: true, relax_quotes: true, relax_column_count: true, skip_records_with_error: true,
  });
  const labelMap = new Map(classes.map((c) => [c.toLowerCase(), c]));
  const docs = [];
  for (const r of rows) {
    const label = labelMap.get(String(r.Category || '').trim().toLowerCase());
    const text = clean(r.Resume_str).slice(0, 4000);
    if (label && text.length > 100) docs.push({ text, label });
  }
  return docs;
}

// Turns a list of sparse vectors into one dense tensor [n, V]
function densify(vecs, indices, V) {
  const data = new Float32Array(indices.length * V);
  indices.forEach((vi, r) => {
    const v = vecs[vi];
    const off = r * V;
    for (let k = 0; k < v.ids.length; k++) data[off + v.ids[k]] = v.vals[k];
  });
  return tf.tensor2d(data, [indices.length, V]);
}

function predictProbs(model, vecs, V) {
  const out = [];
  for (let s = 0; s < vecs.length; s += 256) {
    const idx = [];
    for (let i = s; i < Math.min(s + 256, vecs.length); i++) idx.push(i);
    const xs = densify(vecs, idx, V);
    const p = model.predict(xs);
    const data = p.dataSync();
    const K = p.shape[1];
    for (let r = 0; r < idx.length; r++) out.push(Float32Array.from(data.subarray(r * K, (r + 1) * K)));
    xs.dispose(); p.dispose();
  }
  return out;
}

(async () => {
  console.log('TensorFlow.js backend:', tf.getBackend());
  const rand = ml.createRng(SEED);

  console.log('Loading data...');
  const jobs = await loadJobs();
  const classes = [...new Set(jobs.map((d) => d.label))].sort();
  const K = classes.length;
  const classIndex = new Map(classes.map((c, i) => [c, i]));
  const resumes = loadResumes(classes);
  const resumeClasses = classes.filter((c) => resumes.some((r) => r.label === c));
  const resumeMask = new Uint8Array(K);
  resumeClasses.forEach((c) => (resumeMask[classIndex.get(c)] = 1));

  // identical splits to 04_train_combined.js (same seed, same call order)
  const jobSplit = ml.stratifiedSplit(jobs, 0, 0.1, rand);
  const resSplit = ml.stratifiedSplit(resumes, 0.2, 0.2, rand);

  // cap job postings per class
  const rand2 = ml.createRng(SEED + 1);
  const byClass = {};
  jobSplit.train.forEach((d) => (byClass[d.label] = byClass[d.label] || []).push(d));
  const jobsTrain = [];
  for (const c of Object.keys(byClass)) jobsTrain.push(...ml.shuffle(byClass[c], rand2).slice(0, MAX_JOBS_PER_CLASS));
  console.log(`Training jobs used: ${jobsTrain.length} (max ${MAX_JOBS_PER_CLASS} per class) | resumes: ${resSplit.train.length} x${RESUME_REPEAT}`);

  console.log('Building vocabulary and vectors...');
  const vocab = ml.buildVocab([...jobsTrain, ...resSplit.train], MAX_VOCAB, MIN_DF);
  const V = vocab.list.length;
  const vec = (docs) => docs.map((d) => ml.vectorize(d.text, vocab));
  const jobVecs = vec(jobsTrain);
  const resTrainVecs = vec(resSplit.train);
  const resValVecs = vec(resSplit.val);
  const resTestVecs = vec(resSplit.test);
  const jobTestVecs = vec(jobSplit.test);

  const trainVecs = [...jobVecs];
  const trainY = jobsTrain.map((d) => classIndex.get(d.label));
  for (let rep = 0; rep < RESUME_REPEAT; rep++) {
    resTrainVecs.forEach((v, i) => { trainVecs.push(v); trainY.push(classIndex.get(resSplit.train[i].label)); });
  }
  console.log('Total training samples:', trainVecs.length, '| input size:', V);

  // ----- model -----
  const model = tf.sequential();
      model.add(tf.layers.dense({ inputShape: [V], units: HIDDEN, activation: 'relu', kernelRegularizer: tf.regularizers.l2({ l2: 1e-5 }), kernelInitializer: tf.initializers.glorotUniform({ seed: SEED }) }));
  model.add(tf.layers.dropout({ rate: DROPOUT, seed: SEED }));
  model.add(tf.layers.dense({ units: K, activation: 'softmax', kernelInitializer: tf.initializers.glorotUniform({ seed: SEED + 1 }) }));
    model.compile({ optimizer: tf.train.adam(LR), loss: 'categoricalCrossentropy' });
  model.summary();

  const evalResumes = (vecs, docs, probs) => {
    const preds = [];
    let hit = 0;
    probs.forEach((p, i) => {
      const s = Float64Array.from(p, (x, c) => (resumeMask[c] ? x : -Infinity));
      const t = ml.topK(s, 3);
      preds.push(classes[t[0]]);
      if (t.includes(classIndex.get(docs[i].label))) hit++;
    });
    const m = ml.evaluate(docs.map((d) => d.label), preds, resumeClasses);
    m.top3 = hit / docs.length;
    return m;
  };

  // ----- training loop -----
  console.log('\nEpoch  loss     val-acc  val-top3  val-macroF1  time');
  let best = { f1: -1, weights: null, epoch: 0 };
  let bad = 0;
  const order = Array.from(trainVecs.keys());
  for (let epoch = 1; epoch <= EPOCHS; epoch++) {
    const t0 = Date.now();
    ml.shuffle(order, rand2);
    let lossSum = 0, nb = 0;
    for (let s = 0; s < order.length; s += BATCH) {
      const idx = order.slice(s, s + BATCH);
      const xs = densify(trainVecs, idx, V);
      const ys = tf.oneHot(tf.tensor1d(idx.map((i) => trainY[i]), 'int32'), K);
      const loss = await model.trainOnBatch(xs, ys);
      lossSum += Array.isArray(loss) ? loss[0] : loss; nb++;
      xs.dispose(); ys.dispose();
    }
    const m = evalResumes(resValVecs, resSplit.val, predictProbs(model, resValVecs, V));
    const secs = ((Date.now() - t0) / 1000).toFixed(0);
    console.log(
      String(epoch).padStart(5) + (lossSum / nb).toFixed(4).padStart(9) +
      ((m.accuracy * 100).toFixed(2) + '%').padStart(10) + ((m.top3 * 100).toFixed(1) + '%').padStart(10) +
      ((m.macroF1 * 100).toFixed(2) + '%').padStart(13) + (secs + 's').padStart(7)
    );
    if (m.macroF1 > best.f1) {
      best = { f1: m.macroF1, epoch, weights: model.getWeights().map((w) => ({ shape: w.shape, data: Float32Array.from(w.dataSync()) })) };
      bad = 0;
    } else if (++bad >= PATIENCE) { console.log('Early stopping.'); break; }
  }
  console.log('Best epoch:', best.epoch);
  model.setWeights(best.weights.map((w) => tf.tensor(w.data, w.shape)));

  // ----- final evaluation -----
  const nnTest = evalResumes(resTestVecs, resSplit.test, predictProbs(model, resTestVecs, V));
  const jobProbs = predictProbs(model, jobTestVecs, V);
  const jobPreds = jobProbs.map((p) => classes[ml.topK(p, 1)[0]]);
  const jobMetrics = ml.evaluate(jobSplit.test.map((d) => d.label), jobPreds, classes);

  let nb = null;
  const nbFile = path.join(MODEL_DIR, 'nb_combined_metrics.json');
  if (fs.existsSync(nbFile)) nb = JSON.parse(fs.readFileSync(nbFile)).resumeTest.combined;

  console.log('\n=== COMPARISON on the same held-out resume test set ===');
  console.log('Model'.padEnd(36) + 'Accuracy'.padStart(10) + 'Top-3'.padStart(9) + 'Macro-F1'.padStart(10));
  const row = (n, a, t, f) => console.log(n.padEnd(36) + ((a * 100).toFixed(2) + '%').padStart(10) + ((t * 100).toFixed(1) + '%').padStart(9) + ((f * 100).toFixed(2) + '%').padStart(10));
  if (nb) row('Naive Bayes (jobs + resumes)', nb.accuracy, nb.top3, nb.macroF1);
  row('TensorFlow.js neural network', nnTest.accuracy, nnTest.top3, nnTest.macroF1);

  ml.printSummary(`NEURAL NETWORK on ${resSplit.test.length} test resumes`, nnTest);
  console.log('\nPer-class F1 (resume test):');
  Object.entries(nnTest.perClass).sort((a, b) => b[1].support - a[1].support)
    .forEach(([c, s]) => console.log('  ' + c.padEnd(26) + (s.f1 * 100).toFixed(1).padStart(6) + '  (n=' + s.support + ')'));
  console.log('\nJob-postings test set -> accuracy: ' + (jobMetrics.accuracy * 100).toFixed(2) + '%, macro-F1: ' + (jobMetrics.macroF1 * 100).toFixed(2) + '%');

  // ----- save (plain JSON, so the API can load it without TensorFlow.js) -----
  const r4 = (arr) => Array.from(arr, (x) => Math.round(x * 10000) / 10000);
  fs.mkdirSync(MODEL_DIR, { recursive: true });
fs.writeFileSync(path.join(MODEL_DIR, 'nn_model' + SUFFIX + '.json'), JSON.stringify({
    type: 'tfidf-dense-neural-network',
    hidden: HIDDEN, classes, resumeClasses,
    vocab: vocab.list, idf: r4(vocab.idf),
    weights: best.weights.map((w) => ({ shape: w.shape, data: r4(w.data) })),
  }));
fs.writeFileSync(path.join(MODEL_DIR, 'nn_metrics' + SUFFIX + '.json'), JSON.stringify({
    bestEpoch: best.epoch,
    config: { MAX_VOCAB, MAX_JOBS_PER_CLASS, RESUME_REPEAT, HIDDEN, DROPOUT, BATCH, LR },
    resumeTest: nnTest,
    jobTest: { accuracy: jobMetrics.accuracy, macroF1: jobMetrics.macroF1 },
  }, null, 2));
  console.log('\nModel saved to: model\\nn_model.json');
  console.log('Metrics saved to: model\\nn_metrics.json');
})();