// scripts/07_make_seed_sql.js
// Creates a SQL file with ~250 real job postings (from the LinkedIn dataset) for the CareerBridge "jobs" table,
// so the recommendation pages have enough jobs to match against. It also creates a demo recruiter account.
//
// Usage:   node scripts\07_make_seed_sql.js
// Output:  data\processed\seed_jobs.sql   (import it in phpMyAdmin into the careerbridge_ml database)

const fs = require('fs');
const path = require('path');
const readline = require('readline');
const { parse } = require('csv-parse');
const ml = require('../src/ml');
const { extractSkills } = require('../src/skills');

const JOBS_FILE = path.join(__dirname, '..', 'data', 'processed', 'jobs_clean.jsonl');
const RAW_FILE = path.join(__dirname, '..', 'data', 'raw', 'postings.csv');
const OUT_FILE = path.join(__dirname, '..', 'data', 'processed', 'seed_jobs.sql');

const DEMO_EMAIL = 'demo.recruiter@careerbridge.test';
const DEMO_PASSWORD = 'Demo@1234';
const DEMO_HASH = '$2y$10$CfYZ53fv2OBLqgoj8Pg.1ee43ujKlvq2bNkTW4XuTEZ87vEXH8nWW'; // password_hash('Demo@1234')

// how many jobs to take per model category (default 6)
const CAPS = { 'Information-Technology': 40, Engineering: 14, Healthcare: 10, Sales: 12, 'Digital-Media': 12, Designer: 10, Accountant: 10, Finance: 8, Management: 12 };
const DEFAULT_CAP = 6;
const MAX_INTERNSHIPS = 25;

// model category -> CareerBridge "career field"
const FIELD = {
  'Information-Technology': 'Software Development', Engineering: 'Mechanical Engineering', Healthcare: 'Medical & Healthcare',
  Sales: 'Sales & Marketing', Accountant: 'Accounting & Finance', Finance: 'Accounting & Finance', Banking: 'Banking',
  HR: 'Human Resources', 'Digital-Media': 'Digital Marketing', Designer: 'Graphic Design', Teacher: 'Teaching & Training',
  Advocate: 'Law & Legal', Construction: 'Civil Engineering', BPO: 'Customer Service', Administrative: 'Administration & Office',
  Management: 'Business & Management', Consultant: 'Business & Management', Logistics: 'Supply Chain & Logistics',
  Manufacturing: 'Manufacturing', Retail: 'Retail & E-commerce', Hospitality: 'Hospitality & Tourism', Chef: 'Hospitality & Tourism',
  Agriculture: 'Agriculture', Arts: 'Photography & Video', 'Public-Relations': 'Content Writing & Media',
  'Business-Development': 'Sales & Marketing', Apparel: 'Retail & E-commerce', Fitness: 'Other', Aviation: 'Other', Automobile: 'Mechanical Engineering',
};

function experienceLabel(level, isIntern) {
  if (isIntern) return 'Fresh Graduate / No Experience';
  const l = String(level || '').toLowerCase();
  if (/internship|entry/.test(l)) return 'Fresh Graduate / No Experience';
  if (/associate/.test(l)) return '1\u20132 years';
  if (/mid|senior/.test(l)) return '3\u20135 years';
  if (/director|executive/.test(l)) return '5+ years';
  return '1\u20132 years';
}

function jobType(raw, isIntern) {
  if (isIntern) return 'Paid Internship';
  const t = String(raw || '');
  return ['Full-time', 'Part-time', 'Contract', 'Temporary'].includes(t) ? t : 'Full-time';
}

function cleanDescription(s) {
  let t = String(s || '').replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&')
    .replace(/[\u0000-\u0008\u000b\u000c\u000e-\u001f]/g, ' ').replace(/[ \t]+/g, ' ').replace(/\n\s*\n+/g, '\n\n').trim();
  if (t.length > 1800) {
    t = t.slice(0, 1800);
    const cut = Math.max(t.lastIndexOf('. '), t.lastIndexOf('\n'));
    if (cut > 900) t = t.slice(0, cut + 1);
  }
  return t;
}

const sql = (v) => "'" + String(v === null || v === undefined ? '' : v).replace(/\\/g, '\\\\').replace(/'/g, "''") + "'";
const cut = (v, n) => String(v || '').slice(0, n);

(async () => {
  for (const f of [JOBS_FILE, RAW_FILE]) if (!fs.existsSync(f)) { console.error('Missing file: ' + f); process.exit(1); }

  // ----- 1) choose job ids -----
  console.log('Choosing jobs...');
  const rl = readline.createInterface({ input: fs.createReadStream(JOBS_FILE), crlfDelay: Infinity });
  const byCat = {};
  const interns = [];
  for await (const line of rl) {
    if (!line) continue;
    const r = JSON.parse(line);
    if (r.category === 'Other' || r.text.length < 600) continue;
    (byCat[r.category] = byCat[r.category] || []).push(r);
    if (/\bintern(ship)?\b/i.test(r.title)) interns.push(r);
  }
  const rand = ml.createRng(11);
  const chosen = new Map(); // job_id -> { category, intern }
  for (const r of ml.shuffle(interns, rand).slice(0, MAX_INTERNSHIPS)) chosen.set(String(r.job_id), { category: r.category, intern: true });
  for (const [cat, arr] of Object.entries(byCat)) {
    let n = 0;
    for (const r of ml.shuffle(arr, rand)) {
      if (n >= (CAPS[cat] || DEFAULT_CAP)) break;
      if (!chosen.has(String(r.job_id))) { chosen.set(String(r.job_id), { category: cat, intern: false }); }
      n++;
    }
  }
  console.log('Selected:', chosen.size, 'jobs (' + [...chosen.values()].filter((c) => c.intern).length + ' internships)');

  // ----- 2) read the raw posting for each chosen id -----
  console.log('Reading original postings (this takes a minute)...');
  const rows = [];
  const parser = fs.createReadStream(RAW_FILE).pipe(
    parse({ columns: true, bom: true, relax_quotes: true, relax_column_count: true, skip_records_with_error: true })
  );
  for await (const row of parser) {
    const info = chosen.get(String(row.job_id));
    if (!info || !row.description || !row.title) continue;
    rows.push({ row, info });
    chosen.delete(String(row.job_id));
  }

  // ----- 3) write SQL -----
  const out = [];
  out.push('-- CareerBridge demo data: ' + rows.length + ' job postings + a demo recruiter account');
  out.push('-- Demo recruiter login: ' + DEMO_EMAIL + ' / ' + DEMO_PASSWORD);
  out.push('SET NAMES utf8mb4;');
  out.push(`INSERT IGNORE INTO users (name, email, password, role) VALUES ('Demo Recruiter', ${sql(DEMO_EMAIL)}, ${sql(DEMO_HASH)}, 'recruiter');`);
  out.push(`INSERT IGNORE INTO companies (recruiter_id, company_name, industry, location, email, description) SELECT id, 'CareerBridge Demo Jobs', 'IT & Software', 'Remote', ${sql(DEMO_EMAIL)}, 'Sample job postings used to demonstrate the AI job recommendation system.' FROM users WHERE email = ${sql(DEMO_EMAIL)};`);
  out.push(`DELETE j FROM jobs j JOIN users u ON u.id = j.recruiter_id WHERE u.email = ${sql(DEMO_EMAIL)};`);

  let internships = 0;
  for (const { row, info } of rows) {
    const intern = info.intern;
    if (intern) internships++;
    const desc = cleanDescription(row.description);
    const tech = extractSkills(row.description).filter((s) => !s.soft).slice(0, 10).map((s) => s.name);
    const values = [
      intern ? "'internship'" : "'job'",
      sql(cut(row.title, 190)), sql(cut(row.company_name || 'Confidential Company', 160)), sql(desc), sql(cut(row.location || 'Remote', 160)),
      sql(jobType(row.formatted_work_type, intern)), sql(String(row.remote_allowed) === '1.0' || String(row.remote_allowed) === '1' ? 'Remote' : 'On-site'),
      sql(FIELD[info.category] || 'Other'), sql(tech.join(', ')), sql(experienceLabel(row.formatted_experience_level, intern)),
      "''", '1', sql(intern ? '3 months' : ''), "''", 'DATE_ADD(CURDATE(), INTERVAL 60 DAY)',
    ];
    out.push(
      'INSERT INTO jobs (company_id, recruiter_id, kind, title, company_name, description, location, job_type, work_mode, category, skills, experience, qualifications, salary_undisclosed, duration, vacancies, deadline) ' +
      `SELECT (SELECT id FROM companies WHERE recruiter_id = u.id LIMIT 1), u.id, ${values.join(', ')} FROM users u WHERE u.email = ${sql(DEMO_EMAIL)};`
    );
  }
  fs.writeFileSync(OUT_FILE, out.join('\n') + '\n', 'utf8');
  console.log(`\nDone: ${rows.length} jobs (${internships} internships).`);
  console.log('SQL file:', OUT_FILE);
  console.log('Demo recruiter login:', DEMO_EMAIL, '/', DEMO_PASSWORD);
})();
