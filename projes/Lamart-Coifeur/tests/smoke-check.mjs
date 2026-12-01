import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';

const html = readFileSync('public/index.php', 'utf8');
const js = readFileSync('public/assets/js/app.js', 'utf8');
const css = readFileSync('public/assets/css/app.css', 'utf8');
const schema = readFileSync('database/schema.sql', 'utf8');

const keys = [...new Set([...html.matchAll(/data-i18n="([^"]+)"/g)].map((match) => match[1]))];
const missingKeys = keys.filter((key) => !new RegExp('\\b' + key + '\\s*:').test(js));
assert.deepEqual(missingKeys, [], 'Every data-i18n key must exist in the language dictionaries.');

const ids = [...html.matchAll(/id="([^"]+)"/g)].map((match) => match[1]);
const missingAnchors = [...new Set([...html.matchAll(/href="#([^"]+)"/g)].map((match) => match[1]).filter((id) => !ids.includes(id)))];
assert.deepEqual(missingAnchors, [], 'Every in-page anchor must point to an existing element.');

assert.ok(existsSync('public/assets/images/lamarti-logo.webp'), 'The supplied brand logo must be present.');
assert.match(html, /assets\/images\/lamarti-logo\.webp/, 'The public page must use the supplied logo.');
assert.match(js, /window\.history\.back\(\)/, 'The Back control must use browser history.');
assert.match(js, /language === 'ar' \? 'rtl'/, 'Arabic must activate RTL direction.');
assert.match(css, /prefers-reduced-motion/, 'Reduced-motion support must be present.');
assert.match(css, /@keyframes orbit-spin/, 'The restrained 3D orbit animation must be present.');
assert.match(schema, /ENUM\('cash_at_shop'\)/, 'The schema must keep payment cash-at-shop only.');
assert.doesNotMatch(schema, /card_number|cvv|payment_token/i, 'No card/payment token fields may be added.');

let braceDepth = 0;
for (const character of css) {
  if (character === '{') braceDepth += 1;
  if (character === '}') braceDepth -= 1;
  assert.ok(braceDepth >= 0, 'CSS closing brace without an opening brace.');
}
assert.equal(braceDepth, 0, 'CSS braces must be balanced.');

console.log('LAMARTI smoke checks passed: ' + keys.length + ' translation keys, ' + ids.length + ' IDs, ' + (html.match(/href="#/g)?.length ?? 0) + ' in-page links.');
