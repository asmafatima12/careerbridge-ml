// src/classifier.js
// Loads the trained neural network (model/nn_model.json) and predicts job categories for any text.
// The forward pass is plain JavaScript, so the API does not need TensorFlow.js at prediction time.

const fs = require('fs');
const path = require('path');
const { clean } = require('./textUtils');
const ml = require('./ml');

const MODEL_FILE = path.join(__dirname, '..', 'model', 'nn_model.json');
let M = null;

function load(file = MODEL_FILE) {
  if (M) return M;
  const raw = JSON.parse(fs.readFileSync(file, 'utf8'));
  const [w1, b1, w2, b2] = raw.weights;
  const V = w1.shape[0], H = w1.shape[1], K = w2.shape[1];
  M = {
    classes: raw.classes,
    resumeClasses: raw.resumeClasses,
    V, H, K,
    vocab: { index: new Map(raw.vocab.map((w, i) => [w, i])), idf: Float64Array.from(raw.idf), list: raw.vocab },
    W1: Float32Array.from(w1.data), B1: Float32Array.from(b1.data),
    W2: Float32Array.from(w2.data), B2: Float32Array.from(b2.data),
  };
  return M;
}

function getVocab() { return load().vocab; }
function vocabSize() { return load().V; }
function classes() { return load().classes; }

// Returns { probs: Float64Array(K), top: [{category, probability}] } for raw text
function predict(rawText, topN = 3) {
  const m = load();
  const x = ml.vectorize(clean(rawText).slice(0, 4000), m.vocab);
  const h = new Float64Array(m.H);
  for (let j = 0; j < m.H; j++) h[j] = m.B1[j];
  for (let k = 0; k < x.ids.length; k++) {
    const off = x.ids[k] * m.H, v = x.vals[k];
    for (let j = 0; j < m.H; j++) h[j] += v * m.W1[off + j];
  }
  for (let j = 0; j < m.H; j++) if (h[j] < 0) h[j] = 0; // ReLU
  const logits = new Float64Array(m.K);
  for (let c = 0; c < m.K; c++) logits[c] = m.B2[c];
  for (let j = 0; j < m.H; j++) {
    if (h[j] === 0) continue;
    const off = j * m.K;
    for (let c = 0; c < m.K; c++) logits[c] += h[j] * m.W2[off + c];
  }
  let max = -Infinity;
  for (const v of logits) if (v > max) max = v;
  let sum = 0;
  const probs = new Float64Array(m.K);
  for (let c = 0; c < m.K; c++) { probs[c] = Math.exp(logits[c] - max); sum += probs[c]; }
  for (let c = 0; c < m.K; c++) probs[c] /= sum;
  const top = ml.topK(probs, topN).map((c) => ({ category: m.classes[c], probability: probs[c] }));
  return { probs, top };
}

module.exports = { load, predict, getVocab, vocabSize, classes };
