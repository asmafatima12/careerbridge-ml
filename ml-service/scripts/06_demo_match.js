// scripts/06_demo_match.js
// End-to-end demo: analyse a sample resume, predict its categories, rank jobs and show the skill gap.
// Usage: node scripts\06_demo_match.js            (uses the built-in sample resume)
//        node scripts\06_demo_match.js myresume.txt

const fs = require('fs');
const path = require('path');
const readline = require('readline');
const ml = require('../src/ml');
const matcher = require('../src/matcher');

const JOBS_FILE = path.join(__dirname, '..', 'data', 'processed', 'jobs_clean.jsonl');
const POOL_SIZE = 3000;

const SAMPLE_RESUME = `
Ayesha Khan
ayesha.khan@email.com | +92 300 1234567 | linkedin.com/in/ayeshakhan | github.com/ayeshakhan

Professional Summary
Final-year Computer Science student interested in machine learning and web development.

Education
Bachelor of Science in Computer Science, Rachna College of Engineering and Technology, 2022 - 2026

Experience
Machine Learning Intern, Tech Solutions, Jun 2025 - Sep 2025
Built a text classification model using Python, Pandas and Scikit-learn. Created dashboards in Power BI.

Projects
Resume Screening System: Node.js, Express.js, MySQL, REST API, TensorFlow
Portfolio Website: HTML, CSS, JavaScript, React, Git

Skills
Python, JavaScript, SQL, Machine Learning, NumPy, Pandas, Data Visualization, Git, React, MySQL, Communication, Teamwork, Problem Solving

Certifications
Machine Learning course (Coursera)
`;

async function loadPool(n) {
  const rl = readline.createInterface({ input: fs.createReadStream(JOBS_FILE), crlfDelay: Infinity });
  const all = [];
  for await (const line of rl) {
    if (!line) continue;
    const r = JSON.parse(line);
    if (r.category === 'Other') continue;
    all.push({ id: r.job_id, title: r.title || '(untitled)', description: r.text, experience: r.experience_level || '' });
  }
  const rand = ml.createRng(7);
  return ml.shuffle(all, rand).slice(0, n);
}

(async () => {
  const file = process.argv[2];
  const text = file ? fs.readFileSync(file, 'utf8') : SAMPLE_RESUME;

  console.log('Preparing resume...');
  const resume = matcher.prepareResume(text);
  const a = resume.analysis;

  console.log('\n=== RESUME ANALYSIS ===');
  console.log('Email      :', a.email || '-');
  console.log('Phone      :', a.phone || '-');
  console.log('Education  :', a.education.label);
  console.log('Experience :', a.experienceYears, 'year(s)');
  console.log('Technical  :', a.technicalSkills.join(', ') || '-');
  console.log('Soft skills:', a.softSkills.join(', ') || '-');
  console.log('Completeness:', a.completeness + '%');
  if (a.suggestions.length) console.log('Suggestions:\n  - ' + a.suggestions.join('\n  - '));

  console.log('\n=== PREDICTED CATEGORIES (neural network) ===');
  resume.topCategories.forEach((c) => console.log(' ', c.category.padEnd(26), (c.probability * 100).toFixed(1) + '%'));

  console.log(`\nLoading ${POOL_SIZE} sample jobs and preparing them...`);
  const pool = await loadPool(POOL_SIZE);
  const prepared = pool.map(matcher.prepareJob);

  console.log('\n=== TOP 10 JOB MATCHES ===');
  console.log('Weights:', JSON.stringify(matcher.WEIGHTS));
  const top = matcher.rankJobs(resume, prepared, 10);
  top.forEach((r, i) => {
    const b = r.breakdown;
    console.log(
      `${String(i + 1).padStart(2)}. ${String(r.score).padStart(3)}% ${r.level.padEnd(8)} ${r.title.slice(0, 44).padEnd(44)} ` +
      `skills=${b.skills === null ? 'n/a' : b.skills} text=${b.text}(cos ${b.rawCosine}) cat=${b.category} eduExp=${b.eduExp}  [${r.matchedSkills.length}/${r.requiredSkillCount} skills]`
    );
  });

  const best = top[0];
  console.log(`\n=== SKILL GAP for: ${best.title} ===`);
  console.log('You have   :', best.matchedSkills.join(', ') || '-');
  console.log('Missing    :');
  best.missingSkills.slice(0, 6).forEach((s) => console.log(`  - ${s.name} (${s.category}) ~${s.learnTime}: ${s.tip}`));

  const scores = matcher.rankJobs(resume, prepared, prepared.length).map((r) => r.score);
  const rawCos = matcher.rankJobs(resume, prepared, prepared.length).map((r) => r.breakdown.rawCosine).sort((a, b) => b - a);
  console.log('\n=== CALIBRATION INFO (send this to your assistant) ===');
  console.log('Score distribution over', scores.length, 'jobs: max', Math.max(...scores), '| median', scores.sort((a, b) => a - b)[Math.floor(scores.length / 2)]);
  console.log('Raw cosine: max', rawCos[0], '| 10th', rawCos[9], '| median', rawCos[Math.floor(rawCos.length / 2)]);
})();
