// K-B149: closing the Create server popup (×, a click beside it, Escape) with unsaved answers in its frame (Server
// Maker) asks Save or Discard first, through the frame's own unsaved changes (P-38). Against resources/js/dashboard.js
// and the header view, without a panel. Usage: node tests/create-popup-unsaved.cjs
const fs = require('fs');
const path = require('path');
global.window = { addEventListener() {}, Simplify: { t: (key) => key } };
global.document = { addEventListener() {}, querySelector: () => null };
global.localStorage = { getItem: () => null, setItem() {} };
global.requestAnimationFrame = () => 0;
global.cancelAnimationFrame = () => {};
require(path.join(__dirname, '../resources/js/dashboard.js'));
let failed = 0;
const check = (label, ok, detail) => {
  if (!ok) failed++;
  console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${ok ? '' : ': ' + JSON.stringify(detail)}`);
};
const page = (unsaved) => {
  const d = window.pelicanSimplify({}, { servers: [] });
  d.createFrame = { url: '/server-maker?simplify_embed=1', label: 'Create server' };
  d.$root = { querySelector: (selector) => (selector === '.ps-create-frame' ? { contentWindow: { SimplifyUnsaved: unsaved } } : null) };
  return d;
};

let asked = 0, go = null;
const dirty = page({ dirty: () => true, guard: (next) => { asked++; go = next; } });
dirty.closeCreate?.();
check('with unsaved answers the popup asks first and stays open', typeof dirty.closeCreate === 'function' && asked === 1 && dirty.createFrame !== null, { asked, open: dirty.createFrame !== null });
go?.();
check('after Save or Discard in that question it closes', dirty.createFrame === null, dirty.createFrame);

const clean = page({ dirty: () => false, guard: () => asked++ });
clean.closeCreate?.();
check('without changes it closes at once', clean.createFrame === null && asked === 1, { open: clean.createFrame, asked });
const plain = page(undefined);
plain.closeCreate?.();
check('a frame without Simplify (Pelican\'s own form) closes at once', plain.createFrame === null, plain.createFrame);

const header = fs.readFileSync(path.join(__dirname, '../resources/views/dashboard/header.blade.php'), 'utf8');
const popup = header.slice(header.indexOf('ps-create-popup'), header.indexOf('</iframe>', header.indexOf('ps-create-popup')));
check('×, a click beside it and Escape all go through closeCreate()', !popup.includes('createFrame=null') && (popup.match(/closeCreate\(\)/g) || []).length === 3, popup.match(/createFrame=null|closeCreate\(\)/g));
if (failed) { console.log(`${failed} failed`); process.exit(1); }
console.log('PASS closing Create server asks first with unsaved answers');
