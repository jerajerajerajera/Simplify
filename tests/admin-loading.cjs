// A click in the Admin menu answers at once (Jeroen 29-11): until the new page was there, nothing moved.
// In a real browser against resources/js/admin-loading.js and resources/css/simplify.css, without a panel: from the
// start of a leave (Livewire's livewire:navigate) the old page is out of sight and the loading icon shows; when the
// page is in (livewire:navigated) the page shows again; a leave that is stopped (unsaved changes) changes nothing,
// and so does a leave on a page without the Admin menu. Needs Chrome or Chromium.
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const candidates = [process.env.CHROME, '/usr/bin/google-chrome', '/usr/bin/google-chrome-stable', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/opt/pw-browsers/chromium'].filter(Boolean);
const chrome = candidates.map((file) => (fs.existsSync(file) && fs.statSync(file).isDirectory() ? findChrome(file) : file)).find((file) => file && fs.existsSync(file));
function findChrome(dir) {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isFile() && entry.name === 'chrome') return full;
    if (entry.isDirectory()) { const found = findChrome(full); if (found) return found; }
  }
  return null;
}
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/admin-loading.cjs (set CHROME)'); process.exit(1); }

const root = path.join(__dirname, '..', 'resources');
const script = fs.readFileSync(path.join(root, 'js', 'admin-loading.js'), 'utf8').replace(/<\/script/gi, '<\\/script');
const page = `<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="file://${root}/css/tokens.css"><link rel="stylesheet" href="file://${root}/css/simplify.css">
<style>/* Headless Chrome's own clock (--virtual-time-budget) does not run transitions and animations: without their wait, the end state is there at once. */
*, *::after { transition-delay: 0s !important; animation-delay: 0s !important; animation-duration: 0s !important; animation-iteration-count: 1 !important; }</style></head><body>
<div class="ps ps-admin-side" id="side"><a href="/admin/nodes">Nodes</a></div>
<main class="fi-main" style="display: block; min-height: 300px"><div id="old">Servers</div></main>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>${script}</script>
<script>
  const wait = (ms) => new Promise((done) => setTimeout(done, ms));
  const state = () => {
    const icon = getComputedStyle(document.querySelector('.fi-main'), '::after');
    return { loading: document.documentElement.classList.contains('ps-admin-loading'), old: getComputedStyle(document.getElementById('old')).visibility, icon: icon.content !== 'none' && icon.opacity === '1' && icon.width === '28px' };
  };
  const leave = (stop) => { if (stop) document.addEventListener('livewire:navigate', (e) => e.preventDefault(), { once: true }); document.dispatchEvent(new CustomEvent('livewire:navigate', { bubbles: true, cancelable: true, detail: { url: new URL('/admin/nodes', 'http://panel.test') } })); };
  (async () => {
    const r = { before: state() };
    leave(true); await wait(500); r.stopped = state();
    leave(false); r.atOnce = document.documentElement.classList.contains('ps-admin-loading'); await wait(500); r.leaving = state();
    document.dispatchEvent(new CustomEvent('livewire:navigated', { bubbles: true })); await wait(100); r.arrived = state();
    document.getElementById('side').remove();
    leave(false); await wait(500); r.noMenu = state();
    document.getElementById('out').textContent = JSON.stringify(r);
  })();
</script></body></html>`;
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-admin-loading-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', '--window-size=1440,900', '--virtual-time-budget=5000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
fs.rmSync(dir, { recursive: true, force: true });
const r = JSON.parse((dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/) || [])[1]?.replace(/&quot;/g, '"') || 'null');
let failures = 0;
const check = (name, ok) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(r)}`); if (!ok) failures++; };
const shown = (s) => !!s && !s.loading && s.old === 'visible' && !s.icon;
check('before a click the page shows, without a loading icon', !!r && shown(r.before));
check('a leave that is stopped (unsaved changes) changes nothing', !!r && shown(r.stopped));
check('a click in the Admin menu answers at once', !!r && r.atOnce);
check('while the new page loads, the old page is gone and the loading icon shows', !!r && r.leaving.loading && r.leaving.old === 'hidden' && r.leaving.icon);
check('when the new page is there, it shows and the loading icon is gone', !!r && shown(r.arrived));
check('without the Admin menu a leave changes nothing', !!r && shown(r.noMenu));
if (failures) { console.error(`FAIL ${failures} admin loading check(s)`); process.exit(1); }
console.log('PASS a click in the Admin menu shows the loading icon until the page is there');
