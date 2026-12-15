// Pull to refresh on the overview (resources/js/pull.js) leaves the gesture alone while a sheet or popup is open: a
// pull that starts beside an open sheet (on the dimmed page, or while the sheet still slides in) reloaded the overview
// (K-B155, seen in the audit's pull-sheet check). Without a sheet the pull still reloads.
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '..', 'resources', 'js', 'pull.js'), 'utf8');
let failed = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failed++; };

function pull(sheetShown) {
  const listeners = {};
  let reloads = 0;
  const node = { nodeType: 1, parentElement: null, matches: () => false, scrollTop: 0, scrollHeight: 0, clientHeight: 0 };
  const sheet = { getClientRects: () => (sheetShown ? [{}] : []) };
  const ps = {};
  const document = {
    documentElement: { classList: { contains: () => false } },
    scrollingElement: { scrollTop: 0 },
    body: { append() {} },
    createElement: () => ({ classList: { add() {}, toggle() {} }, style: { setProperty() {} }, setAttribute() {}, remove() {} }),
    querySelector: (selector) => (selector.startsWith('.ps:not') ? ps : null),
    querySelectorAll: (selector) => (/ps-dropdown/.test(selector) ? [sheet] : []),
  };
  const window = { Alpine: { $data: () => ({ server: null }) } };
  window.top = window;
  const context = {
    window, document, location: { reload: () => reloads++ },
    matchMedia: () => ({ matches: true }),
    getComputedStyle: () => ({ overflowY: 'visible' }),
    addEventListener: (type, fn) => { (listeners[type] ||= []).push(fn); },
  };
  vm.runInNewContext(source, context);
  const fire = (type, y) => (listeners[type] || []).forEach((fn) => fn({ target: node, touches: y === null ? [] : [{ clientX: 100, clientY: y }] }));
  fire('touchstart', 100);
  for (let y = 110; y <= 400; y += 10) fire('touchmove', y);
  fire('touchend', null);
  return reloads;
}

check('a pull on the overview reloads it', pull(false) === 1, { reloads: pull(false) });
check('a pull while a sheet is open does not reload (K-B155)', pull(true) === 0, { reloads: pull(true) });
process.exit(failed ? 1 : 0);
