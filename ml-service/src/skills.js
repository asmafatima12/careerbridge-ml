// src/skills.js
// Skill extraction from free text (resumes and job descriptions) using the skill dictionary.
// Matching works on cleaned text, up to 4-word phrases, longest phrase first.

const { clean } = require('./textUtils');
const { CATEGORY_INFO, BLOCKS } = require('./skillsData');

const SKILLS = [];          // { id, name, category, soft }
const PHRASES = new Map();  // normalized phrase -> skill id
let MAX_WORDS = 1;

for (const [category, entries] of Object.entries(BLOCKS)) {
  for (const entry of entries) {
    const [name, ...aliases] = entry.split('|');
    const id = SKILLS.length;
    SKILLS.push({ id, name, category, soft: category === 'Soft Skills' });
    for (const phrase of [name, ...aliases]) {
      const key = clean(phrase);
      if (!key) continue;
      if (!PHRASES.has(key)) PHRASES.set(key, id);
      MAX_WORDS = Math.max(MAX_WORDS, key.split(' ').length);
    }
  }
}

const BY_NAME = new Map(SKILLS.map((s) => [s.name, s]));

// Returns the unique skills found in the text (objects), in order of first appearance.
function extractSkills(rawText) {
  const tokens = clean(rawText).split(' ').filter(Boolean);
  const found = new Map();
  for (let i = 0; i < tokens.length; i++) {
    for (let n = Math.min(MAX_WORDS, tokens.length - i); n >= 1; n--) {
      const id = PHRASES.get(tokens.slice(i, i + n).join(' '));
      if (id !== undefined) {
        if (!found.has(id)) found.set(id, SKILLS[id]);
        i += n - 1;
        break;
      }
    }
  }
  return [...found.values()];
}

// Learning information for a missing skill (used by the skill-gap page)
function describeSkill(skill) {
  const info = CATEGORY_INFO[skill.category] || { time: 'varies', tip: '' };
  return { name: skill.name, category: skill.category, learnTime: info.time, tip: info.tip };
}

module.exports = { SKILLS, BY_NAME, extractSkills, describeSkill, CATEGORY_INFO };
