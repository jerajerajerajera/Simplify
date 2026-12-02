// K-B127: on a phone the bottom bar (Servers, New, Admin) jumped to another height whenever the browser's own bar slid
// away or back while scrolling: the room for the home bar under the tabs (env(safe-area-inset-bottom)) changes then.
// A headless browser has no safe area, so the test changes that room itself, the way the phone does: the bar moves
// to its new height over a short while instead of at once, and the tabs keep their own height.
// Needs Chrome or Chromium.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/tabbar-safe-area.cjs (set CHROME)'); process.exit(1); }

const css = path.join(__dirname, '..', 'resources', 'css');
const page = `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<style>body { margin: 0; }</style>
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/dashboard.css"></head><body>
<div class="ps"><nav class="ps-tabbar" id="bar"><button class="ps-tab">Servers</button><div class="ps-tab-create"><button class="ps-tab">New</button></div><button class="ps-tab">Admin</button></nav></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  addEventListener('load', () => setTimeout(() => {
    const bar = document.getElementById('bar'), tab = bar.querySelector('.ps-tab');
    const before = bar.getBoundingClientRect().height;
    bar.style.paddingBottom = '34px';
    getComputedStyle(bar).paddingBottom;
    const moving = bar.getAnimations().filter((a) => a.transitionProperty === 'padding-bottom').map((a) => a.effect.getComputedTiming().duration);
    bar.getAnimations().forEach((a) => a.finish());
    document.getElementById('out').textContent = JSON.stringify({ before, moving, after: bar.getBoundingClientRect().height, tab: tab.getBoundingClientRect().height });
  }, 300));
</script></body></html>`;

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-tabbar-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', '--window-size=390,844', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
const found = dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/);
const out = found && found[1] ? JSON.parse(found[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&')) : null;
if (!out) {
  check('measured', false, dom.slice(0, 200));
} else {
  check('390,844: when the room for the home bar grows, the bottom bar grows with it step by step, not at once', out.moving.length === 1 && out.moving[0] >= 150, out);
  check('390,844: in the end the bar has the whole room, and the tabs keep their own height', Math.abs(out.after - out.before - 34) <= 1 && out.tab >= 59, out);
}
fs.rmSync(dir, { recursive: true, force: true });
if (failures) { console.error(`FAIL ${failures} bottom bar check(s)`); process.exit(1); }
console.log('PASS the bottom bar on a phone follows the safe area smoothly');
