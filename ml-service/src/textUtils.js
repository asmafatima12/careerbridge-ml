// src/textUtils.js
// Shared text-cleaning and tokenizing helpers.
// Used by the preprocessing script, the training scripts and the ML API,
// so that training and prediction always see text processed the same way.

const STOP_WORDS = new Set(
  (
    'a an and are as at be been but by for from has have he her his i if in into is it its of on or our ' +
    'she so that the their them then there these they this to was we were will with you your about all ' +
    'also any can may more most not other over per such than those through under up us who job position ' +
    'role company team candidate candidates work working'
  ).split(' ')
);

function clean(s) {
  return String(s || '')
    .replace(/<[^>]*>/g, ' ')            // remove HTML tags
    .replace(/&[a-z]+;/gi, ' ')          // remove HTML entities
    .replace(/https?:\/\/\S+|www\.\S+/gi, ' ') // remove links
    .replace(/\S+@\S+\.\S+/g, ' ')       // remove emails
    .toLowerCase()
    .replace(/[^a-z0-9+#.\s]/g, ' ')     // keep letters, digits, + # .
    .replace(/(^|\s)\.+|\.+(?=\s|$)/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

function tokenize(text) {
  const out = [];
  for (const w of text.split(' ')) {
    if (w.length < 2 || w.length > 30) continue;
    if (STOP_WORDS.has(w)) continue;
    if (/^\d+$/.test(w)) continue;
    out.push(w);
  }
  return out;
}

module.exports = { clean, tokenize };