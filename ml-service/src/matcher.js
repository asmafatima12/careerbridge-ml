// src/matcher.js
// Resume-to-job matching. Final score (0-100) is a weighted sum of four parts:
//   skills        : share of the job's required skills found in the resume
//   text          : TF-IDF cosine similarity between resume text and job text
//   category      : similarity of the neural network's category predictions for resume and job
//   eduExp        : education level and years of experience versus what the job asks for

const ml = require('./ml');
const { clean } = require('./textUtils');
const { extractSkills, describeSkill } = require('./skills');
const parser = require('./resumeParser');
const classifier = require('./classifier');

const WEIGHTS = { skills: 0.4, text: 0.2, category: 0.2, eduExp: 0.2 };
const TEXT_SIM_CEILING = 0.30; // a cosine of 0.30 or more counts as a full text match

// Skill score smoothing: a job with only 1-2 recognised skills should not get a perfect skill score.
// score = (matched + PRIOR * K) / (required + K)
const SMOOTH_K = 2;
const SMOOTH_PRIOR = 0.25;

function dot(a, b) { let s = 0; for (let i = 0; i < a.length; i++) s += a[i] * b[i]; return s; }
function cosineProbs(a, b) { const d = dot(a, b), n = Math.sqrt(dot(a, a) * dot(b, b)); return n ? d / n : 0; }
// The network is very confident, so compare softened (square-root) probabilities: near-miss categories still count a little.
function soften(p) { const o = new Float64Array(p.length); for (let i = 0; i < p.length; i++) o[i] = Math.sqrt(p[i]); return o; }

function toDense(vec, V) {
  const d = new Float32Array(V);
  for (let k = 0; k < vec.ids.length; k++) d[vec.ids[k]] = vec.vals[k];
  return d;
}

// ----- resume -----
function prepareResume(text) {
  const analysis = parser.analyzeResume(text);
  const vocab = classifier.getVocab();
  const vec = ml.vectorize(clean(text).slice(0, 4000), vocab);
  const cat = classifier.predict(text);
  return {
    analysis,
    dense: toDense(vec, classifier.vocabSize()),
    probs: cat.probs,
    soft: soften(cat.probs),
    topCategories: cat.top,
    skillNames: new Set(analysis.skills.map((s) => s.name)),
  };
}

// ----- job -----
// job: { id, title, description, skills, qualifications, experience }
function prepareJob(job) {
  const title = job.title || '';
  const body = [title, job.description, job.qualifications, job.experience].filter(Boolean).join(' ');
  const full = [body, job.skills].filter(Boolean).join(' ');

  // required skills: explicit skills field first, then the job text
  let required = job.skills ? extractSkills(job.skills) : [];
  if (required.filter((s) => !s.soft).length < 2) required = extractSkills(full);
  const technical = required.filter((s) => !s.soft);
  if (technical.length >= 2) required = technical; // ignore generic soft skills when technical ones exist

  const levels = parser.detectEducationLevels([job.qualifications, job.description].filter(Boolean).join(' '));
  const vec = ml.vectorize(clean(full).slice(0, 4000), classifier.getVocab());

  const prepared = {
    job,
    required,
    reqEdu: levels.length ? Math.min(...levels) : 0,
    reqYears: parser.requiredYearsFromText([job.experience, job.description].filter(Boolean).join(' ')),
    dense: toDense(vec, classifier.vocabSize()),
    probs: classifier.predict(full).probs,
    soft: null,
  };
  prepared.soft = soften(prepared.probs);
  return prepared;
}

// ----- scoring -----
function scoreJob(resume, jp) {
  const matched = jp.required.filter((s) => resume.skillNames.has(s.name));
  const missing = jp.required.filter((s) => !resume.skillNames.has(s.name));

  const skillsRaw = jp.required.length ? matched.length / jp.required.length : null;
  const skillsS = skillsRaw === null ? null : (matched.length + SMOOTH_PRIOR * SMOOTH_K) / (jp.required.length + SMOOTH_K);
  const rawCos = dot(resume.dense, jp.dense);
  const textS = Math.min(1, rawCos / TEXT_SIM_CEILING);
  const catS = cosineProbs(resume.soft, jp.soft);

  const eduS = jp.reqEdu === 0 ? 1 : Math.min(1, resume.analysis.education.level / jp.reqEdu);
  const expS = jp.reqYears === 0 ? 1 : Math.min(1, resume.analysis.experienceYears / jp.reqYears);
  const eduExpS = (eduS + expS) / 2;

  // if the job lists no recognizable skills, spread the skills weight over the other parts
  const w = { ...WEIGHTS };
  if (skillsS === null) { const rest = 1 - w.skills; w.skills = 0; for (const k of ['text', 'category', 'eduExp']) w[k] /= rest; }
  const total = (skillsS === null ? 0 : w.skills * skillsS) + w.text * textS + w.category * catS + w.eduExp * eduExpS;
  let score = Math.round(total * 100);
  const lowInfo = skillsS === null; // no recognizable skills in the job: the score is less reliable
  if (lowInfo) score = Math.min(score, 60);

  return {
    jobId: jp.job.id,
    title: jp.job.title,
    score,
    lowInfo,
    level: score >= 75 ? 'High' : score >= 50 ? 'Moderate' : 'Low',
    breakdown: {
      skills: skillsS === null ? null : Math.round(skillsS * 100),
      skillsRaw: skillsRaw === null ? null : Math.round(skillsRaw * 100),
      text: Math.round(textS * 100),
      category: Math.round(catS * 100),
      eduExp: Math.round(eduExpS * 100),
      rawCosine: Math.round(rawCos * 1000) / 1000,
    },
    requiredSkillCount: jp.required.length,
    matchedSkills: matched.map((s) => s.name),
    missingSkills: missing.map(describeSkill),
  };
}

function rankJobs(resume, preparedJobs, topN = 10) {
  return preparedJobs.map((jp) => scoreJob(resume, jp)).sort((a, b) => b.score - a.score).slice(0, topN);
}

module.exports = { WEIGHTS, TEXT_SIM_CEILING, prepareResume, prepareJob, scoreJob, rankJobs };
