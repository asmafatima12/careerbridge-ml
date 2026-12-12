// src/server.js
// ML API used by the CareerBridge PHP pages. Stateless: PHP sends the resume text (and the jobs) in every request.
// Start with:  node src/server.js     (listens on 127.0.0.1:3000 only)

const express = require('express');
const cors = require('cors');
const classifier = require('./classifier');
const matcher = require('./matcher');
const skills = require('./skills');

const PORT = +process.env.PORT || 3000;
const API_KEY = process.env.ML_API_KEY || 'careerbridge-dev-key';
const MAX_JOBS = 500;

const app = express();
app.use(cors({ origin: ['http://localhost', 'http://127.0.0.1', 'http://localhost:8080', 'http://127.0.0.1:8080'] }));
app.use(express.json({ limit: '12mb' }));

// shared-secret check (the PHP side sends the same key); /health stays open
app.use((req, res, next) => {
  if (req.path === '/health') return next();
  if (req.get('x-api-key') !== API_KEY) return res.status(401).json({ error: 'Invalid API key' });
  next();
});

const wrap = (fn) => (req, res) => Promise.resolve(fn(req, res)).catch((e) => {
  console.error(e);
  res.status(500).json({ error: e.message || 'Server error' });
});

function validText(t) { return typeof t === 'string' && t.trim().length >= 30; }

function summary(resume) {
  const a = resume.analysis;
  return {
    email: a.email, phone: a.phone,
    technicalSkills: a.technicalSkills, softSkills: a.softSkills,
    education: a.education, experienceYears: a.experienceYears,
    sections: a.sections, completeness: a.completeness, suggestions: a.suggestions,
    categories: resume.topCategories.map((c) => ({ category: c.category, probability: Math.round(c.probability * 1000) / 10 })),
  };
}

// ---- health ----
app.get('/health', (req, res) => {
  const m = classifier.load();
  res.json({ ok: true, categories: m.K, vocabulary: m.V, skillsInDictionary: skills.SKILLS.length, weights: matcher.WEIGHTS });
});

// ---- text extraction from an uploaded PDF / DOCX (sent as base64) ----
async function extractText(filename, buffer) {
  const lower = String(filename || '').toLowerCase();
  if (lower.endsWith('.pdf')) {
    const mod = require('pdf-parse');
    if (typeof mod === 'function') return (await mod(buffer)).text;       // pdf-parse 1.x
    const parser = new mod.PDFParse({ data: new Uint8Array(buffer) });     // pdf-parse 2.x
    try { return (await parser.getText()).text; } finally { await parser.destroy(); }
  }
  if (lower.endsWith('.docx')) return (await require('mammoth').extractRawText({ buffer })).value;
  if (lower.endsWith('.txt')) return buffer.toString('utf8');
  throw new Error('Unsupported file type. Please upload a PDF, DOCX or TXT file.');
}

app.post('/extract-text', wrap(async (req, res) => {
  const { filename, data_base64 } = req.body || {};
  if (!filename || !data_base64) return res.status(400).json({ error: 'filename and data_base64 are required' });
  const text = (await extractText(filename, Buffer.from(data_base64, 'base64'))).trim();
  if (text.length < 30) return res.status(422).json({ error: 'No readable text found. Scanned (image-only) PDFs are not supported.' });
  res.json({ text, characters: text.length });
}));

// ---- resume analysis ----
app.post('/analyze', wrap(async (req, res) => {
  const { text } = req.body || {};
  if (!validText(text)) return res.status(400).json({ error: 'Resume text is too short' });
  res.json(summary(matcher.prepareResume(text)));
}));

// ---- job recommendations: body = { text, jobs: [{id,title,description,skills,qualifications,experience}], top_n } ----
app.post('/recommend', wrap(async (req, res) => {
  const { text, jobs, top_n } = req.body || {};
  if (!validText(text)) return res.status(400).json({ error: 'Resume text is too short' });
  if (!Array.isArray(jobs) || !jobs.length) return res.status(400).json({ error: 'jobs array is required' });
  if (jobs.length > MAX_JOBS) return res.status(400).json({ error: `At most ${MAX_JOBS} jobs per request` });
  const resume = matcher.prepareResume(text);
  const prepared = jobs.map(matcher.prepareJob);
  res.json({ resume: summary(resume), matches: matcher.rankJobs(resume, prepared, Math.min(+top_n || 10, jobs.length)) });
}));

// ---- skill gap for one job: body = { text, job } ----
app.post('/skill-gap', wrap(async (req, res) => {
  const { text, job } = req.body || {};
  if (!validText(text) || !job) return res.status(400).json({ error: 'text and job are required' });
  const resume = matcher.prepareResume(text);
  res.json(matcher.scoreJob(resume, matcher.prepareJob(job)));
}));

// ---- recruiter side (used later): body = { job, applicants: [{id, name, text}] } ----
app.post('/rank-applicants', wrap(async (req, res) => {
  const { job, applicants } = req.body || {};
  if (!job || !Array.isArray(applicants) || !applicants.length) return res.status(400).json({ error: 'job and applicants are required' });
  const jp = matcher.prepareJob(job);
  const ranked = applicants
    .filter((a) => validText(a.text))
    .map((a) => ({ id: a.id, name: a.name, ...matcher.scoreJob(matcher.prepareResume(a.text), jp) }))
    .sort((x, y) => y.score - x.score);
  res.json({ job: { id: job.id, title: job.title }, ranked });
}));

app.listen(PORT, '127.0.0.1', () => {
  classifier.load();
  console.log(`CareerBridge ML API running on http://127.0.0.1:${PORT}`);
});
