// K-B125: on a phone the notifications sheet always filled 92% of the screen, also with one notification, so most of
// it was empty. In a real browser against resources/css/dashboard.css, without a panel: with one notification the
// sheet is as tall as what it holds; with many it stops at 92% of the screen and scrolls inside.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/notify-sheet-height.cjs (set CHROME)'); process.exit(1); }

const css = path.join(__dirname, '..', 'resources', 'css');
const item = '<div class="ps-notify-item"><strong>Ticket system</strong><small>We moved support to the new ticket system.</small></div>';
const page = (items) => `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<style>body { margin: 0; }</style>
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/dashboard.css"></head><body>
<div class="ps"><div class="ps-notify"><div id="sheet" class="ps-dropdown is-end ps-notify-menu">
<div class="ps-notify-head"><strong class="ps-dropdown-title">Notifications</strong></div>
<div class="ps-notify-list">${item.repeat(items)}</div>
</div></div></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  addEventListener('load', () => setTimeout(() => {
    const sheet = document.getElementById('sheet');
    document.getElementById('out').textContent = JSON.stringify({ height: sheet.getBoundingClientRect().height, screen: innerHeight, max: parseFloat(getComputedStyle(sheet).maxHeight) + (getComputedStyle(sheet).boxSizing === 'border-box' ? 0 : parseFloat(getComputedStyle(sheet).paddingTop) + parseFloat(getComputedStyle(sheet).paddingBottom)), scrolls: sheet.scrollHeight > sheet.clientHeight });
  }, 300));
</script></body></html>`;

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-notify-sheet-'));
const measure = (items) => {
  const file = path.join(dir, `page-${items}.html`);
  fs.writeFileSync(file, page(items));
  const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', '--window-size=390,844', '--virtual-time-budget=2000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
  const found = dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/);
  return found && found[1] ? JSON.parse(found[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&')) : null;
};
const one = measure(1);
const many = measure(40);
if (!one || !many) {
  check('measured', false, { one, many });
} else {
  check('390,844: with one notification the sheet is as tall as what it holds, not the whole screen', one.height < one.screen / 2 && !one.scrolls, one);
  check('390,844: with many notifications the sheet stops at 92% of the screen and scrolls inside', many.height <= many.max + 1 && many.height >= many.max - 1 && many.scrolls, many);
}
fs.rmSync(dir, { recursive: true, force: true });
if (failures) { console.error(`FAIL ${failures} notifications sheet check(s)`); process.exit(1); }
console.log('PASS the notifications sheet on a phone fits what it holds, up to 92% of the screen');
