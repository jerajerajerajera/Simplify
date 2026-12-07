// The rc.5 test lab: after an installation the server menu kept its installation layout (no Files, no Backups) until
// the page was loaded again. When the installation ends while the page is open, server.js now takes Pelican's menu of
// the page as it is now and puts it in place of the old one. Runs server.js without a panel.
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const fails = [];
const check = (ok, text) => { console.log((ok ? 'PASS ' : 'FAIL ') + text); if (!ok) fails.push(text); };

const oldNav = { isConnected: true, outerHTML: '<nav class="ps-server-menu">Console</nav>' };
const oldSheet = { isConnected: true, outerHTML: '<div id="ps-phone-more-menu">Console</div>' };
const morphed = [];
const fetched = [];
const window = {
  Simplify: { t: (key) => key },
  pelicanSimplify: () => ({}),
  matchMedia: () => ({ matches: false }),
  Alpine: { morph: (el, html) => morphed.push([el, html]) },
};
const document = { querySelector: (selector) => ({ '.ps-server-menu': oldNav, '#ps-phone-more-menu': oldSheet })[selector] || null, documentElement: { style: { setProperty() {} } } };
class DOMParser {
  parseFromString(html) { return { querySelector: (selector) => (html.includes('Files') ? { outerHTML: `<x data-selector="${selector}">Console Files Backups</x>` } : null) }; }
}
const context = vm.createContext({
  window, document, DOMParser, location: { href: 'https://panel.example/server/abc' },
  fetch: async (url) => { fetched.push(url); return { ok: true, text: async () => '<html>Console Files Backups</html>' }; },
  performance: { now: () => 0 }, requestAnimationFrame: () => 0, cancelAnimationFrame: () => {}, console,
});
vm.runInContext(fs.readFileSync(path.join(__dirname, '..', 'resources', 'js', 'server.js'), 'utf8'), context);

(async () => {
  const c = window.simplifyServer({}, { server: { usage: {}, permissions: {}, setup: 'installing' } });
  c.server = { uuid: 'abc', setup: 'installing', usage: {} };
  c.record = () => {}; c.paintAccent = () => {}; c.checkEula = () => {}; c.notifyInstalled = () => {};
  c.take({ uuid: 'abc', setup: null, usage: {} });
  await new Promise((resolve) => setTimeout(resolve, 10));
  check(fetched.length === 1 && fetched[0] === 'https://panel.example/server/abc', 'the end of the installation asks the page for its menu as it is now');
  check(morphed.length === 2 && morphed[0][0] === oldNav && morphed[0][1].includes('Files') && morphed[0][1].includes('Backups'), 'the menu gets Files and Backups without loading the page');
  check(morphed[1]?.[0] === oldSheet && morphed[1][1].includes('#ps-phone-more-menu'), "the phone's Sections sheet gets them too");

  // A server that was not installing: nothing is asked.
  c.take({ uuid: 'abc', setup: null, usage: {} });
  await new Promise((resolve) => setTimeout(resolve, 10));
  check(fetched.length === 1, 'a server that was already installed does not ask again');

  if (fails.length) { console.error(`FAIL ${fails.length} server menu check(s)`); process.exit(1); }
  console.log('PASS the server menu follows the end of an installation');
})();
