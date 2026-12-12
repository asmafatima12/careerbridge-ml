// src/resumeParser.js
// Extracts structured information from resume text: contact info, skills, education level,
// years of experience, sections found, completeness score and improvement suggestions.

const { extractSkills } = require('./skills');

// ---------- education ----------
const EDU_PATTERNS = [
  [5, /\b(ph d|phd|doctorate|doctoral)\b/],
  [4, /\b(masters?|msc|m sc|mba|mphil|m phil|mtech|m tech|ms cs|ms in|ms software|ms data)\b/],
  [3, /\b(bachelors?|bsc|b sc|bscs|bs cs|bs in|bs it|bs software|bs computer|bs data|btech|b tech|bba|bcom|b com|bse|undergraduate degree)\b/],
  [2, /\b(diploma|associate degree|dae)\b/],
  [1, /\b(intermediate|fsc|f sc|a levels?|high school|matric|o levels?|hssc|ssc)\b/],
];
const EDU_LABELS = { 0: 'Not detected', 1: 'High school', 2: 'Diploma / Associate', 3: "Bachelor's", 4: "Master's", 5: 'PhD' };

function normalize(text) {
  return String(text || '').toLowerCase().replace(/[^a-z0-9+#\s]/g, ' ').replace(/\s+/g, ' ').trim();
}

// All education levels mentioned in a text (used for resumes: take the max, for jobs: take the min)
function detectEducationLevels(text) {
  const n = normalize(text);
  return EDU_PATTERNS.filter(([, re]) => re.test(n)).map(([lvl]) => lvl);
}

// ---------- experience ----------
// breaks between resume entries: sentence ends, new lines, other years and section headings
const SEGMENT_BREAK = /[.\n]|\b(?:19|20)\d{2}\b|\b(?:experience|education|projects?|skills|employment|summary)\b/;
const EDU_CONTEXT = /(university|college|school|bachelor|master|degree|bsc|msc|intermediate|matric|fsc|cgpa|gpa|diploma|semester)/;

function estimateExperienceYears(raw) {
  const lower = String(raw || '').toLowerCase().replace(/[\u2013\u2014]/g, '-');
  const thisYear = new Date().getFullYear();

  let explicit = 0;
  for (const m of lower.matchAll(/(\d{1,2})\s*\+?\s*(?:years?|yrs?)\b[^.]{0,40}?experience/g)) explicit = Math.max(explicit, +m[1]);
  for (const m of lower.matchAll(/experience[^.]{0,30}?(\d{1,2})\s*\+?\s*(?:years?|yrs?)\b/g)) explicit = Math.max(explicit, +m[1]);

  const intervals = [];
  const re = /\b((?:19|20)\d{2})\s*(?:-|to)\s*((?:19|20)\d{2}|present|current|now|till date|ongoing)\b/g;
  for (const m of lower.matchAll(re)) {
    const start = +m[1];
    const end = /\d/.test(m[2]) ? +m[2] : thisYear;
    if (end < start || end - start > 40 || start > thisYear) continue;
    // look only at the same sentence/line around the date range
    const before = lower.slice(Math.max(0, m.index - 80), m.index).split(SEGMENT_BREAK).pop();
    const after = lower.slice(m.index + m[0].length, m.index + m[0].length + 40).split(SEGMENT_BREAK)[0];
    if (EDU_CONTEXT.test(before) || EDU_CONTEXT.test(after)) continue; // probably a study period, not work
    intervals.push([start, end]);
  }
  intervals.sort((a, b) => a[0] - b[0]);
  let total = 0, curStart = null, curEnd = null;
  for (const [s, e] of intervals) {
    if (curEnd === null || s > curEnd) {
      if (curEnd !== null) total += curEnd - curStart;
      curStart = s; curEnd = e;
    } else curEnd = Math.max(curEnd, e);
  }
  if (curEnd !== null) total += curEnd - curStart;

  return Math.min(40, Math.max(explicit, total));
}

// Years of experience a JOB asks for (0 = entry level / not specified)
function requiredYearsFromText(text) {
  const lower = String(text || '').toLowerCase().replace(/[\u2013\u2014]/g, '-');
  if (/\b(no experience|fresh graduates?|freshers?|entry level|entry-level)\b/.test(lower)) return 0;
  const found = [];
  for (const m of lower.matchAll(/(\d{1,2})\s*(?:-|to)\s*\d{1,2}\s*\+?\s*(?:years?|yrs?)\b/g)) found.push(+m[1]);
  for (const m of lower.matchAll(/(\d{1,2})\s*\+?\s*(?:years?|yrs?)\b/g)) found.push(+m[1]);
  const valid = found.filter((x) => x <= 15);
  return valid.length ? Math.min(...valid) : 0;
}

// ---------- contact ----------
function findEmail(raw) {
  const m = String(raw || '').match(/[\w.+-]+@[\w-]+\.[\w.-]+/);
  return m ? m[0] : null;
}

function findPhone(raw) {
  for (const m of String(raw || '').matchAll(/\+?\d[\d\s().-]{8,}\d/g)) {
    const digits = m[0].replace(/\D/g, '');
    if (digits.length < 10 || digits.length > 13) continue;
    if (/^(19|20)\d{2}\D+(19|20)\d{2}/.test(m[0].trim())) continue; // a date range, not a phone number
    return m[0].trim();
  }
  return null;
}

// ---------- sections ----------
const SECTION_PATTERNS = {
  summary: /\b(summary|objective|profile|about me)\b/,
  education: /\b(education|academic|qualifications?)\b/,
  experience: /\b(experience|employment|work history|internships?)\b/,
  skills: /\bskills?\b/,
  projects: /\bprojects?\b/,
  certifications: /\b(certifications?|certificates?|courses?|training)\b/,
  links: /(linkedin\.com|github\.com|portfolio)/,
};

// ---------- main ----------
function analyzeResume(rawText) {
  const raw = String(rawText || '');
  const lower = raw.toLowerCase();

  const skills = extractSkills(raw);
  const technical = skills.filter((s) => !s.soft);
  const soft = skills.filter((s) => s.soft);

  const levels = detectEducationLevels(raw);
  const eduLevel = levels.length ? Math.max(...levels) : 0;
  const years = estimateExperienceYears(raw);
  const email = findEmail(raw);
  const phone = findPhone(raw);

  const sections = {};
  for (const [k, re] of Object.entries(SECTION_PATTERNS)) sections[k] = re.test(lower);

  // completeness (weights add up to 100) + suggestions
  const suggestions = [];
  let score = 0;
  const add = (ok, pts, tip) => { if (ok) score += pts; else suggestions.push(tip); };
  add(!!email, 8, 'Add a professional email address');
  add(!!phone, 7, 'Add a phone number');
  add(sections.summary, 10, 'Add a short professional summary or objective');
  add(sections.education || eduLevel > 0, 15, 'Add your education details');
  add(sections.experience || years > 0, 20, 'Add work experience or internships');
  score += 20 * Math.min(1, technical.length / 8);
  if (technical.length < 8) suggestions.push('List more technical skills (aim for 8 or more)');
  add(sections.projects, 10, 'Add 2-3 projects with short descriptions');
  add(sections.certifications, 5, 'Add certifications or relevant courses');
  add(sections.links, 5, 'Add links to your LinkedIn or GitHub profile');

  return {
    email, phone,
    skills,
    technicalSkills: technical.map((s) => s.name),
    softSkills: soft.map((s) => s.name),
    education: { level: eduLevel, label: EDU_LABELS[eduLevel] },
    experienceYears: years,
    sections,
    completeness: Math.round(score),
    suggestions,
  };
}

module.exports = { analyzeResume, detectEducationLevels, requiredYearsFromText, estimateExperienceYears, EDU_LABELS };
