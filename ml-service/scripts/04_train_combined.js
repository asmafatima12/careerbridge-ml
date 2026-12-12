// scripts/04_train_combined.js
// Improved model: TF-IDF + Naive Bayes trained on job postings AND a share of real resumes.
//   - Resumes are split 60% train / 20% validation / 20% test (the test part is never used for training).
//   - A resume weight (W) and the smoothing value (alpha) are chosen on the resume validation set.
//   - W = 0 means "jobs only" and is kept as the comparison row.

const fs = require('fs');
const path = require('path');
const readline = require('readline');
const { parse } = require('csv-parse/sync');
const { clean } = require('../src/textUtils');
const ml = require('../src/ml');

const JOBS_FILE = path.join(__dirname, '..', 'data', 'processed', 'jobs_clean.jsonl');
const RESUME_FILE = path.join(__dirname, '..', 'data', 'raw', 'Resume.csv');
const MODEL_DIR = path.join(__dirname, '..', 'model');

const SEED = 42;
const MAX_VOCAB = 25000;
const MIN_DF = 5;
const WEIGHTS = [0, 5, 15, 30];
const ALPHAS = [0.02, 0.1, 0.3];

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

(async () => {
  const rand = ml.createRng(SEED);

  console.log('Loading data...');
  const jobs = await loadJobs();
  const classes = [...new Set(jobs.map((d) => d.label))].sort();
  const K = classes.length;
  const classIndex = new Map(classes.map((c, i) => [c, i]));
  const resumes = loadResumes(classes);
  console.log(`Labeled job postings: ${jobs.length} | Resumes: ${resumes.length} | Classes: ${K}`);

  const resumeClasses = classes.filter((c) => resumes.some((r) => r.label === c));
  const resumeMask = new Uint8Array(K);
  resumeClasses.forEach((c) => (resumeMask[classIndex.get(c)] = 1));
  console.log('Resume classes:', resumeClasses.length);

  const jobSplit = ml.stratifiedSplit(jobs, 0, 0.1, rand);
  const resSplit = ml.stratifiedSplit(resumes, 0.2, 0.2, rand);
  console.log(`Jobs   -> train: ${jobSplit.train.length}, test: ${jobSplit.test.length}`);
  console.log(`Resumes-> train: ${resSplit.train.length}, validation: ${resSplit.val.length}, test: ${resSplit.test.length}`);

  console.log('Building vocabulary...');
  const vocab = ml.buildVocab([...jobSplit.train, ...resSplit.train], MAX_VOCAB, MIN_DF);
  const V = vocab.list.length;
  console.log('Vocabulary size:', V);

  console.log('Vectorizing...');
  const vec = (docs) => docs.map((d) => ml.vectorize(d.text, vocab));
  const idxOf = (docs) => docs.map((d) => classIndex.get(d.label));
  const jobTrainVecs = vec(jobSplit.train);
  const jobTestVecs = vec(jobSplit.test);
  const resTrainVecs = vec(resSplit.train);
  const resValVecs = vec(resSplit.val);
  const resTestVecs = vec(resSplit.test);

  console.log('Training...');
  const statsJobs = ml.trainNB(jobTrainVecs, idxOf(jobSplit.train), K, V);
  const statsRes = ml.trainNB(resTrainVecs, idxOf(resSplit.train), K, V);

  function evalResumes(vecs, docs, logProb) {
    const preds = [];
    let hit = 0;
    vecs.forEach((v, i) => {
      const t = ml.topK(ml.scoreAll(v, logProb, resumeMask), 3);
      preds.push(classes[t[0]]);
      if (t.includes(classIndex.get(docs[i].label))) hit++;
    });
    const m = ml.evaluate(docs.map((d) => d.label), preds, resumeClasses);
    m.top3 = hit / docs.length;
    return m;
  }

  console.log('\nTuning on the resume VALIDATION set (resume weight W, smoothing alpha):');
  console.log('W'.padStart(4) + 'alpha'.padStart(8) + 'accuracy'.padStart(11) + 'top-3'.padStart(9) + 'macro-F1'.padStart(11));
  let best = null;
  const bestPerW = {};
  for (const W of WEIGHTS) {
    const stats = ml.combineStats(statsJobs, statsRes, W);
    for (const alpha of ALPHAS) {
      const logProb = ml.buildLogProb(stats, alpha, V);
      const m = evalResumes(resValVecs, resSplit.val, logProb);
      console.log(
        String(W).padStart(4) + String(alpha).padStart(8) +
        (m.accuracy * 100).toFixed(2).padStart(10) + '%' +
        (m.top3 * 100).toFixed(1).padStart(8) + '%' +
        (m.macroF1 * 100).toFixed(2).padStart(10) + '%'
      );
      const cand = { W, alpha, logProb, f1: m.macroF1 };
      if (!bestPerW[W] || cand.f1 > bestPerW[W].f1) bestPerW[W] = cand;
      if (!best || cand.f1 > best.f1) best = cand;
    }
  }
  console.log(`\nSelected: W=${best.W}, alpha=${best.alpha}`);

  // ----- final evaluation on the held-out resume TEST set -----
  const base = bestPerW[0];
  const baseTest = evalResumes(resTestVecs, resSplit.test, base.logProb);
  const bestTest = evalResumes(resTestVecs, resSplit.test, best.logProb);

  console.log('\n=== COMPARISON on held-out resume test set ===');
  console.log('Model'.padEnd(34) + 'Accuracy'.padStart(10) + 'Top-3'.padStart(9) + 'Macro-F1'.padStart(10));
  const row = (name, m) =>
    console.log(name.padEnd(34) + ((m.accuracy * 100).toFixed(2) + '%').padStart(10) +
      ((m.top3 * 100).toFixed(1) + '%').padStart(9) + ((m.macroF1 * 100).toFixed(2) + '%').padStart(10));
  row('Jobs only (W=0)', baseTest);
  row(`Jobs + resumes (W=${best.W})`, bestTest);

  ml.printSummary(`RESUME TEST SET (${resSplit.test.length} resumes, never used for training)`, bestTest);

  // job test set (all classes, no mask)
  const jobPreds = jobTestVecs.map((v) => classes[ml.topK(ml.scoreAll(v, best.logProb, null), 1)[0]]);
  const jobMetrics = ml.evaluate(jobSplit.test.map((d) => d.label), jobPreds, classes);
  console.log('\nJob-postings test set -> accuracy: ' + (jobMetrics.accuracy * 100).toFixed(2) +
    '%, macro-F1: ' + (jobMetrics.macroF1 * 100).toFixed(2) + '%');

  // ----- save -----
  fs.mkdirSync(MODEL_DIR, { recursive: true });
  const round = (arr) => Array.from(arr, (x) => Math.round(x * 1000) / 1000);
  fs.writeFileSync(
    path.join(MODEL_DIR, 'nb_combined_model.json'),
    JSON.stringify({
      type: 'tfidf-multinomial-naive-bayes',
      alpha: best.alpha,
      resumeWeight: best.W,
      classes,
      resumeClasses,
      vocab: vocab.list,
      idf: round(vocab.idf),
      logProb: best.logProb.map(round),
    })
  );
  fs.writeFileSync(
    path.join(MODEL_DIR, 'nb_combined_metrics.json'),
    JSON.stringify({
      selected: { W: best.W, alpha: best.alpha },
      resumeTest: { jobsOnly: baseTest, combined: bestTest },
      jobTest: { accuracy: jobMetrics.accuracy, macroF1: jobMetrics.macroF1 },
      sizes: { jobsTrain: jobSplit.train.length, resumesTrain: resSplit.train.length, resumesTest: resSplit.test.length },
    }, null, 2)
  );
  console.log('\nModel saved to: model\\nb_combined_model.json');
  console.log('Metrics saved to: model\\nb_combined_metrics.json');
})();