// scripts/03_train_baseline.js
// Baseline model: TF-IDF + Multinomial Naive Bayes (pure JavaScript).
// Trained on labeled job postings, then evaluated on:
//   1) held-out job postings (validation + test split)
//   2) real resumes from Resume.csv (a harder, real-world test)

const fs = require('fs');
const path = require('path');
const readline = require('readline');
const { parse } = require('csv-parse/sync');
const { clean, tokenize } = require('../src/textUtils');

const JOBS_FILE = path.join(__dirname, '..', 'data', 'processed', 'jobs_clean.jsonl');
const RESUME_FILE = path.join(__dirname, '..', 'data', 'raw', 'Resume.csv');
const MODEL_DIR = path.join(__dirname, '..', 'model');

const MAX_VOCAB = 20000;
const MIN_DF = 5;
const ALPHAS = [0.005, 0.02, 0.1, 0.5]; // smoothing values tried on the validation set
const SEED = 42;

// ---------- seeded random numbers (so results are reproducible) ----------
function mulberry32(a) {
  return function () {
    a |= 0; a = (a + 0x6d2b79f5) | 0;
    let t = Math.imul(a ^ (a >>> 15), 1 | a);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}
const rand = mulberry32(SEED);
function shuffle(arr) {
  for (let i = arr.length - 1; i > 0; i--) {
    const j = Math.floor(rand() * (i + 1));
    [arr[i], arr[j]] = [arr[j], arr[i]];
  }
  return arr;
}

// ---------- data loading ----------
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

function stratifiedSplit(docs) {
  const byClass = {};
  docs.forEach((d) => (byClass[d.label] = byClass[d.label] || []).push(d));
  const train = [], val = [], test = [];
  for (const label of Object.keys(byClass)) {
    const arr = shuffle(byClass[label]);
    const n = Math.max(1, Math.round(arr.length * 0.1));
    for (let i = 0; i < arr.length; i++) {
      if (i < n) test.push(arr[i]);
      else if (i < 2 * n) val.push(arr[i]);
      else train.push(arr[i]);
    }
  }
  return { train: shuffle(train), val, test };
}

// ---------- TF-IDF ----------
function buildVocab(train) {
  const df = new Map();
  for (const d of train) {
    for (const w of new Set(tokenize(d.text))) df.set(w, (df.get(w) || 0) + 1);
  }
  const terms = [...df.entries()]
    .filter(([, c]) => c >= MIN_DF)
    .sort((a, b) => b[1] - a[1])
    .slice(0, MAX_VOCAB);
  const N = train.length;
  const index = new Map();
  const list = [];
  const idf = new Float64Array(terms.length);
  terms.forEach(([w, c], i) => {
    index.set(w, i);
    list.push(w);
    idf[i] = Math.log((1 + N) / (1 + c)) + 1;
  });
  return { index, idf, list };
}

function vectorize(text, vocab) {
  const counts = new Map();
  for (const w of tokenize(text)) {
    const id = vocab.index.get(w);
    if (id !== undefined) counts.set(id, (counts.get(id) || 0) + 1);
  }
  const ids = new Int32Array(counts.size);
  const vals = new Float64Array(counts.size);
  let i = 0, norm = 0;
  for (const [id, c] of counts) {
    const v = (1 + Math.log(c)) * vocab.idf[id];
    ids[i] = id; vals[i] = v; norm += v * v; i++;
  }
  norm = Math.sqrt(norm) || 1;
  for (let k = 0; k < vals.length; k++) vals[k] /= norm;
  return { ids, vals };
}

// ---------- Naive Bayes ----------
function trainNB(vecs, labels, classes, V) {
  const cIndex = new Map(classes.map((c, i) => [c, i]));
  const cw = classes.map(() => new Float64Array(V));
  const tot = new Float64Array(classes.length);
  vecs.forEach((v, n) => {
    const c = cIndex.get(labels[n]);
    for (let k = 0; k < v.ids.length; k++) {
      cw[c][v.ids[k]] += v.vals[k];
      tot[c] += v.vals[k];
    }
  });
  return { cw, tot };
}

function buildLogProb(stats, alpha, V) {
  return stats.cw.map((arr, c) => {
    const out = new Float32Array(V);
    const denom = stats.tot[c] + alpha * V;
    for (let t = 0; t < V; t++) out[t] = Math.log((arr[t] + alpha) / denom);
    return out;
  });
}

function predictOne(vec, logProb, logPrior) {
  let best = -1, bestScore = -Infinity;
  for (let c = 0; c < logProb.length; c++) {
    let s = logPrior[c];
    const lp = logProb[c];
    for (let k = 0; k < vec.ids.length; k++) s += vec.vals[k] * lp[vec.ids[k]];
    if (s > bestScore) { bestScore = s; best = c; }
  }
  return best;
}

// ---------- evaluation ----------
function evaluate(trueLabels, predLabels, classes) {
  const idx = new Map(classes.map((c, i) => [c, i]));
  const K = classes.length;
  const conf = Array.from({ length: K }, () => new Array(K).fill(0));
  let correct = 0;
  trueLabels.forEach((t, i) => {
    const a = idx.get(t), b = idx.get(predLabels[i]);
    conf[a][b]++;
    if (a === b) correct++;
  });
  const perClass = {};
  let pSum = 0, rSum = 0, fSum = 0, n = 0;
  classes.forEach((c, i) => {
    const tp = conf[i][i];
    let fp = 0, fn = 0;
    for (let j = 0; j < K; j++) if (j !== i) { fp += conf[j][i]; fn += conf[i][j]; }
    const support = tp + fn;
    if (support === 0) return;
    const p = tp + fp ? tp / (tp + fp) : 0;
    const r = tp / support;
    const f1 = p + r ? (2 * p * r) / (p + r) : 0;
    perClass[c] = { precision: p, recall: r, f1, support };
    pSum += p; rSum += r; fSum += f1; n++;
  });
  return {
    accuracy: correct / trueLabels.length,
    macroPrecision: pSum / n,
    macroRecall: rSum / n,
    macroF1: fSum / n,
    perClass, confusion: conf, classes,
  };
}

function printSummary(title, m) {
  console.log(`\n=== ${title} ===`);
  console.log('Accuracy       :', (m.accuracy * 100).toFixed(2) + '%');
  console.log('Macro precision:', (m.macroPrecision * 100).toFixed(2) + '%');
  console.log('Macro recall   :', (m.macroRecall * 100).toFixed(2) + '%');
  console.log('Macro F1       :', (m.macroF1 * 100).toFixed(2) + '%');
  console.log('\n' + 'Class'.padEnd(26) + 'Prec'.padStart(8) + 'Recall'.padStart(8) + 'F1'.padStart(8) + 'Support'.padStart(9));
  Object.entries(m.perClass)
    .sort((a, b) => b[1].support - a[1].support)
    .forEach(([c, s]) =>
      console.log(
        c.padEnd(26) +
        (s.precision * 100).toFixed(1).padStart(8) +
        (s.recall * 100).toFixed(1).padStart(8) +
        (s.f1 * 100).toFixed(1).padStart(8) +
        String(s.support).padStart(9)
      )
    );
}

// ---------- main ----------
(async () => {
  console.log('Loading labeled job postings...');
  const docs = await loadJobs();
  console.log('Labeled job postings:', docs.length);

  const classes = [...new Set(docs.map((d) => d.label))].sort();
  const { train, val, test } = stratifiedSplit(docs);
  console.log(`Split -> train: ${train.length}, validation: ${val.length}, test: ${test.length}`);

  console.log('Building vocabulary from the training set...');
  const vocab = buildVocab(train);
  const V = vocab.list.length;
  console.log('Vocabulary size:', V);

  console.log('Vectorizing documents (TF-IDF)...');
  const trainVecs = train.map((d) => vectorize(d.text, vocab));
  const valVecs = val.map((d) => vectorize(d.text, vocab));
  const testVecs = test.map((d) => vectorize(d.text, vocab));

  console.log('Training Naive Bayes...');
  const stats = trainNB(trainVecs, train.map((d) => d.label), classes, V);
  const logPrior = new Float64Array(classes.length).fill(Math.log(1 / classes.length)); // uniform prior

  console.log('\nTuning the smoothing value (alpha) on the validation set:');
  let best = { alpha: null, f1: -1, logProb: null };
  for (const alpha of ALPHAS) {
    const lp = buildLogProb(stats, alpha, V);
    const preds = valVecs.map((v) => classes[predictOne(v, lp, logPrior)]);
    const m = evaluate(val.map((d) => d.label), preds, classes);
    console.log(`  alpha=${alpha}  accuracy=${(m.accuracy * 100).toFixed(2)}%  macro-F1=${(m.macroF1 * 100).toFixed(2)}%`);
    if (m.macroF1 > best.f1) best = { alpha, f1: m.macroF1, logProb: lp };
  }
  console.log('Best alpha:', best.alpha);

  // Test set (held-out job postings)
  const testPreds = testVecs.map((v) => classes[predictOne(v, best.logProb, logPrior)]);
  const testMetrics = evaluate(test.map((d) => d.label), testPreds, classes);
  printSummary('TEST SET: held-out job postings', testMetrics);

  // Real resumes
  let resumeMetrics = null;
  if (fs.existsSync(RESUME_FILE)) {
    const rows = parse(fs.readFileSync(RESUME_FILE), {
      columns: true, bom: true, relax_quotes: true, relax_column_count: true, skip_records_with_error: true,
    });
    const labelMap = new Map(classes.map((c) => [c.toLowerCase(), c]));
    const resumes = [];
    for (const r of rows) {
      const label = labelMap.get(String(r.Category || '').trim().toLowerCase());
      const text = clean(r.Resume_str).slice(0, 2500);
      if (label && text.length > 100) resumes.push({ text, label });
    }
    const resPreds = resumes.map((d) => classes[predictOne(vectorize(d.text, vocab), best.logProb, logPrior)]);
    resumeMetrics = evaluate(resumes.map((d) => d.label), resPreds, classes);
    console.log('\nResumes evaluated:', resumes.length);
    printSummary('REAL RESUMES (Resume.csv): never used in training', resumeMetrics);
  } else {
    console.log('\nResume.csv not found, skipping the resume evaluation.');
  }

  // Save model and metrics
  fs.mkdirSync(MODEL_DIR, { recursive: true });
  const round = (arr) => Array.from(arr, (x) => Math.round(x * 1000) / 1000);
  fs.writeFileSync(
    path.join(MODEL_DIR, 'nb_model.json'),
    JSON.stringify({
      type: 'tfidf-multinomial-naive-bayes',
      alpha: best.alpha,
      classes,
      vocab: vocab.list,
      idf: round(vocab.idf),
      logPrior: round(logPrior),
      logProb: best.logProb.map(round),
    })
  );
  fs.writeFileSync(
    path.join(MODEL_DIR, 'nb_metrics.json'),
    JSON.stringify({ alpha: best.alpha, vocabSize: V, test: testMetrics, resumes: resumeMetrics }, null, 2)
  );
  console.log('\nModel saved to: model\\nb_model.json');
  console.log('Metrics saved to: model\\nb_metrics.json');
})();