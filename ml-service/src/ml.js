// src/ml.js
// Shared machine-learning helpers: TF-IDF features, Multinomial Naive Bayes and metrics.
// Used by the training scripts and later by the ML API, so both behave identically.

const { tokenize } = require('./textUtils');

// ---------- seeded random numbers (reproducible results) ----------
function createRng(seed) {
  let a = seed >>> 0;
  return function () {
    a = (a + 0x6d2b79f5) | 0;
    let t = Math.imul(a ^ (a >>> 15), 1 | a);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

function shuffle(arr, rand) {
  for (let i = arr.length - 1; i > 0; i--) {
    const j = Math.floor(rand() * (i + 1));
    [arr[i], arr[j]] = [arr[j], arr[i]];
  }
  return arr;
}

// Splits docs ({text, label}) per class into train / validation / test.
function stratifiedSplit(docs, fracVal, fracTest, rand) {
  const byClass = {};
  docs.forEach((d) => (byClass[d.label] = byClass[d.label] || []).push(d));
  const train = [], val = [], test = [];
  for (const label of Object.keys(byClass)) {
    const arr = shuffle(byClass[label], rand);
    const nTest = fracTest > 0 ? Math.max(1, Math.round(arr.length * fracTest)) : 0;
    const nVal = fracVal > 0 ? Math.max(1, Math.round(arr.length * fracVal)) : 0;
    arr.forEach((d, i) => {
      if (i < nTest) test.push(d);
      else if (i < nTest + nVal) val.push(d);
      else train.push(d);
    });
  }
  return { train: shuffle(train, rand), val, test };
}

// ---------- TF-IDF ----------
function buildVocab(docs, maxVocab, minDf) {
  const df = new Map();
  for (const d of docs) {
    for (const w of new Set(tokenize(d.text))) df.set(w, (df.get(w) || 0) + 1);
  }
  const terms = [...df.entries()]
    .filter(([, c]) => c >= minDf)
    .sort((a, b) => b[1] - a[1])
    .slice(0, maxVocab);
  const N = docs.length;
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

// Turns text into a sparse, L2-normalised TF-IDF vector: { ids, vals }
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

// ---------- Multinomial Naive Bayes ----------
function trainNB(vecs, labelIdx, K, V) {
  const cw = Array.from({ length: K }, () => new Float64Array(V));
  const tot = new Float64Array(K);
  vecs.forEach((v, n) => {
    const c = labelIdx[n];
    for (let k = 0; k < v.ids.length; k++) {
      cw[c][v.ids[k]] += v.vals[k];
      tot[c] += v.vals[k];
    }
  });
  return { cw, tot };
}

// stats = a + w * b (used to give resumes a higher weight than job postings)
function combineStats(a, b, w) {
  const cw = a.cw.map((arr, c) => {
    const out = new Float64Array(arr.length);
    const other = b.cw[c];
    for (let i = 0; i < arr.length; i++) out[i] = arr[i] + w * other[i];
    return out;
  });
  const tot = a.tot.map((t, c) => t + w * b.tot[c]);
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

// Scores every class. mask (optional) limits the allowed classes (others get -Infinity).
function scoreAll(vec, logProb, mask) {
  const K = logProb.length;
  const s = new Float64Array(K);
  for (let c = 0; c < K; c++) {
    if (mask && !mask[c]) { s[c] = -Infinity; continue; }
    let v = 0; // uniform prior
    const lp = logProb[c];
    for (let k = 0; k < vec.ids.length; k++) v += vec.vals[k] * lp[vec.ids[k]];
    s[c] = v;
  }
  return s;
}

function topK(scores, k) {
  return Array.from(scores.keys()).sort((a, b) => scores[b] - scores[a]).slice(0, k);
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
  if (m.top3 !== undefined) console.log('Top-3 accuracy :', (m.top3 * 100).toFixed(2) + '%');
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

module.exports = {
  createRng, shuffle, stratifiedSplit,
  buildVocab, vectorize,
  trainNB, combineStats, buildLogProb, scoreAll, topK,
  evaluate, printSummary,
};