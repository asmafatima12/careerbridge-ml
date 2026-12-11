// scripts/01_explore.js
// Dataset ko samajhne ke liye: kitni rows, kaun se columns, kitna data khali hai

const fs = require('fs');
const path = require('path');
const { parse } = require('csv-parse');

const file = path.join(__dirname, '..', 'data', 'raw', 'postings.csv');
const outFile = path.join(__dirname, '..', 'data', 'processed', 'explore_report.json');

if (!fs.existsSync(file)) {
  console.error('postings.csv nahi mili: ' + file);
  process.exit(1);
}

let total = 0;
let columns = null;
const emptyCount = {};
const titleCount = {};
let descLenSum = 0;
let descLenN = 0;
const samples = [];

const stream = fs.createReadStream(file).pipe(
  parse({
    columns: true,
    bom: true,
    relax_quotes: true,
    relax_column_count: true,
    skip_records_with_error: true,
  })
);

stream.on('data', (row) => {
  total++;
  if (!columns) {
    columns = Object.keys(row);
    columns.forEach((c) => (emptyCount[c] = 0));
  }
  for (const c of columns) {
    const v = row[c];
    if (v === undefined || v === null || String(v).trim() === '') emptyCount[c]++;
  }
  const t = (row.title || '').toLowerCase().trim();
  if (t) titleCount[t] = (titleCount[t] || 0) + 1;

  if (row.description) {
    descLenSum += row.description.length;
    descLenN++;
    if (samples.length < 3 && row.description.length > 300) {
      samples.push({ title: row.title, description: row.description.slice(0, 300) });
    }
  }
});

stream.on('error', (e) => console.error('Error:', e.message));

stream.on('end', () => {
  console.log('\n=== DATASET REPORT ===');
  console.log('Total rows:', total);
  console.log('Total columns:', columns.length);

  console.log('\n--- Columns (khali % ke saath) ---');
  columns.forEach((c) => {
    const pct = ((emptyCount[c] / total) * 100).toFixed(1);
    console.log(c.padEnd(32), pct + '% khali');
  });

  const sortedTitles = Object.entries(titleCount).sort((a, b) => b[1] - a[1]);
  console.log('\nUnique job titles:', sortedTitles.length);
  console.log('\n--- Top 25 job titles ---');
  sortedTitles.slice(0, 25).forEach(([t, n]) => console.log(String(n).padStart(6), t));

  console.log('\nAverage description length:', Math.round(descLenSum / descLenN), 'characters');

  console.log('\n--- Sample ---');
  samples.forEach((s, i) => console.log(`#${i + 1} ${s.title}\n${s.description}\n`));

  fs.writeFileSync(
    outFile,
    JSON.stringify(
      {
        total,
        columns,
        emptyCount,
        uniqueTitles: sortedTitles.length,
        top100Titles: sortedTitles.slice(0, 100),
      },
      null,
      2
    )
  );
  console.log('Report save hui:', outFile);
});