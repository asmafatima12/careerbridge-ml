// scripts/02_preprocess.js
// postings.csv ko saaf karta hai, duplicates hatata hai, aur jobs ko 24 categories mein map karta hai.

const fs = require('fs');
const path = require('path');
const { parse } = require('csv-parse');

const IN = path.join(__dirname, '..', 'data', 'raw', 'postings.csv');
const OUT = path.join(__dirname, '..', 'data', 'processed', 'jobs_clean.jsonl');
const REPORT = path.join(__dirname, '..', 'data', 'processed', 'preprocess_report.json');

// word boundary helper (".net", "c++" jaisi cheezon ke liye bhi chalta hai)
const rx = (words) => new RegExp('(^|[^a-z0-9])(' + words + ')($|[^a-z0-9])');

// Priority order important hai: pehla match jeet-ta hai
const RULES = [
  ['Advocate', rx('attorney|lawyer|paralegal|legal counsel|legal assistant|litigation|counsel')],
  ['Healthcare', rx('nurse|nursing|rn|lpn|physician|doctor|medical|clinical|therapist|dental|dentist|pharmac\\w*|patient|caregiver|hospital|surgeon|radiolog\\w*|phlebotom\\w*|counselor|health ?care')],
  ['Aviation', rx('pilot|aviation|aircraft|flight|airline|avionics|aerospace')],
  ['Information-Technology', rx('software|developer|programmer|devops|data scientist|data analyst|data engineer|machine learning|network|sysadmin|system administrator|systems administrator|database|cyber\\w*|cloud|web|full ?stack|front ?end|back ?end|java|python|\\.net|it support|help ?desk|information technology|it|qa|sdet|technical support|solutions architect')],
  ['Designer', rx('designer|graphic|ux|ui|interior design\\w*|industrial design\\w*|creative director|art director|animator')],
  ['Business-Development', rx('business development|bd manager|partnership\\w*')],
  ['Sales', rx('sales|account executive|account manager|territory|inside sales')],
  ['Public-Relations', rx('public relations|communications|pr manager|media relations|publicist|spokesperson')],
  ['Digital-Media', rx('marketing|social media|content|seo|copywriter|editor|video|digital media|community manager|brand|journalist|producer|media')],
  ['Chef', rx('chef|cook|sous|kitchen|baker|culinary|dishwasher')],
  ['Fitness', rx('fitness|personal trainer|gym|yoga|pilates')],
  ['Agriculture', rx('agricultur\\w*|farm\\w*|crop|livestock|agronom\\w*|horticultur\\w*|greenhouse')],
  ['Automobile', rx('automotive|auto|mechanic|vehicle|collision|tire|service advisor|car wash')],
  ['Construction', rx('construction|carpenter|electrician|plumber|plumbing|hvac|welder|roofer|superintendent|foreman|estimator|mason|laborer')],
  ['Apparel', rx('apparel|fashion|garment|clothing|textile|stylist|boutique')],
  ['Arts', rx('artist|curator|museum|musician|actor|theat\\w*|dancer|photograph\\w*|illustrator')],
  ['HR', rx('hr|human resources?|recruit\\w*|talent acquisition|payroll|benefits administrator|staffing|onboarding')],
  ['Banking', rx('bank\\w*|teller|loan\\w*|mortgage|credit analyst|underwriter|branch manager|lending')],
  ['Accountant', rx('accountant|accounting|bookkeeper|accounts payable|accounts receivable|auditor|tax|controller|cpa')],
  ['Finance', rx('financ\\w*|investment|treasury|actuar\\w*|portfolio|wealth|fp&a|budget')],
  ['Consultant', rx('consultant|consulting|advisor')],
  ['BPO', rx('customer service|customer support|call center|customer care|telemarket\\w*|client service|data entry|support representative')],
  ['Teacher', rx('teacher|teaching|instructor|professor|tutor|educator|lecturer|faculty|principal|curriculum|school|paraprofessional')],
  ['Engineering', rx('engineer|engineering|mechanical|civil|electrical|chemical|manufacturing|technician|quality control|cad')],
];

function mapCategory(title) {
  const t = title.toLowerCase();
  for (const [cat, re] of RULES) if (re.test(t)) return cat;
  return 'Other';
}

function clean(s) {
  return String(s || '')
    .replace(/<[^>]*>/g, ' ')
    .replace(/&[a-z]+;/gi, ' ')
    .replace(/https?:\/\/\S+|www\.\S+/gi, ' ')
    .replace(/\S+@\S+\.\S+/g, ' ')
    .toLowerCase()
    .replace(/[^a-z0-9+#.\s]/g, ' ')
    .replace(/(^|\s)\.+|\.+(?=\s|$)/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

(async () => {
  if (!fs.existsSync(IN)) { console.error('postings.csv nahi mili'); process.exit(1); }

  const out = fs.createWriteStream(OUT);
  const parser = fs.createReadStream(IN).pipe(
    parse({ columns: true, bom: true, relax_quotes: true, relax_column_count: true, skip_records_with_error: true })
  );

  const seen = new Set();
  const catCount = {};
  const otherTitles = {};
  let total = 0, droppedShort = 0, droppedDup = 0, kept = 0;

  for await (const row of parser) {
    total++;
    const title = String(row.title || '').trim();
    const text = clean(row.description).slice(0, 2500);
    if (!title || text.length < 100) { droppedShort++; continue; }

    const key = title.toLowerCase() + '|' + text.slice(0, 200);
    if (seen.has(key)) { droppedDup++; continue; }
    seen.add(key);

    const category = mapCategory(title);
    catCount[category] = (catCount[category] || 0) + 1;
    if (category === 'Other') {
      const t = title.toLowerCase();
      otherTitles[t] = (otherTitles[t] || 0) + 1;
    }

    const rec = {
      job_id: row.job_id,
      title,
      category,
      company: row.company_name || '',
      location: row.location || '',
      work_type: row.formatted_work_type || '',
      experience_level: row.formatted_experience_level || '',
      url: row.job_posting_url || '',
      text,
    };
    kept++;
    if (!out.write(JSON.stringify(rec) + '\n')) await new Promise((r) => out.once('drain', r));
  }
  out.end();

  console.log('\n=== PREPROCESSING REPORT ===');
  console.log('Total rows padhi:', total);
  console.log('Chhoti/khali description hata di:', droppedShort);
  console.log('Duplicates hata diye:', droppedDup);
  console.log('Final jobs rakhi:', kept);

  console.log('\n--- Category counts ---');
  Object.entries(catCount).sort((a, b) => b[1] - a[1])
    .forEach(([c, n]) => console.log(String(n).padStart(7), c));

  const mapped = kept - (catCount['Other'] || 0);
  console.log('\nCategory mili (Other ke ilawa):', mapped, '(' + ((mapped / kept) * 100).toFixed(1) + '%)');

  console.log('\n--- "Other" mein sab se zyada titles (rules behtar karne ke liye) ---');
  Object.entries(otherTitles).sort((a, b) => b[1] - a[1]).slice(0, 40)
    .forEach(([t, n]) => console.log(String(n).padStart(5), t));

  fs.writeFileSync(REPORT, JSON.stringify({ total, droppedShort, droppedDup, kept, catCount }, null, 2));
  console.log('\nFile ban gayi:', OUT);
})();