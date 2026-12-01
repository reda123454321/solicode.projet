import fs from 'node:fs';
import assert from 'node:assert/strict';

const page = fs.readFileSync('public/index.php', 'utf8');
const script = fs.readFileSync('public/assets/js/app.js', 'utf8');
const css = fs.readFileSync('public/assets/css/app.css', 'utf8');
const api = fs.readFileSync('public/api.php', 'utf8');

for (const route of ['home','services','barbers','booking','community','media','tutorials','about','contact','signin','signup','account','admin']) {
  assert.ok(page.includes("'" + route + "'"), 'Missing route: ' + route);
}
for (const action of ['booking','community','contact']) {
  assert.ok(page.includes('data-form="' + action + '"'), 'Missing form: ' + action);
}
assert.ok(page.includes('data-form="<?= e($page) ?>"'), 'Missing dynamic auth form binding');
assert.ok(page.includes('assets/images/lamarti-logo.webp'), 'Logo path missing');
assert.ok(script.includes("document.querySelector('.nav')"), 'Mobile navigation selector missing');
assert.ok(script.includes("document.querySelectorAll('[data-signout]')"), 'Sign-out selector missing');
assert.ok(script.includes("fetch('api.php?action='"), 'API submission missing');
assert.ok(css.includes('--black: #090909'), 'Approved black palette token missing');
assert.ok(css.includes('--gold: #D4A64F'), 'Approved gold palette token missing');
assert.ok(api.includes("$action === 'availability'"), 'Server availability endpoint missing');
assert.ok(api.includes("$action === 'booking_cancel'"), 'Client pending cancellation endpoint missing');
assert.ok(api.includes("$action === 'media_upload'"), 'Media upload endpoint missing');
console.log('LAMARTI frontend smoke checks passed.');
