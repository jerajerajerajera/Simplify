// K-B170: Pelican's alert banner on a server's page (the help on a new webhook) stood as a blue box over the edge of the
// page's card, and the form's tabs under it were a box in that card too. The help is a strip in the card, flush with
// the page and square, and the tabs have no box of their own.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/alert-strip.cjs (set CHROME)'); process.exit(1); }

const css = path.join(__dirname, '..', 'resources', 'css');
const page = `<!doctype html><html class="ps-fit"><head><meta charset="utf-8">
<style>.fi-callout { padding: 16px; border-radius: 12px; background: rgb(20, 40, 60); box-shadow: 0 0 0 1px red; } .fi-sc-tabs { border-radius: 12px; background: rgb(20, 40, 60); box-shadow: 0 0 0 1px red; } .mt-3 { display: flex; margin-top: 12px; }</style>
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/dashboard.css"></head><body>
<div class="ps ps-server-top"></div><div class="fi-main-ctn"><div class="fi-main"><div class="fi-page"><div class="mt-3"><div class="fi-callout" id="strip">Help</div></div><div class="fi-page-content"><div class="fi-sc-tabs fi-contained" id="tabs">Name</div></div></div></div></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  addEventListener('load', () => setTimeout(() => {
    const strip = document.getElementById('strip'), css = getComputedStyle(strip);
    document.getElementById('out').textContent = JSON.stringify({ gap: strip.getBoundingClientRect().top - document.querySelector('.fi-page').getBoundingClientRect().top, radius: css.borderTopLeftRadius, background: css.backgroundColor, shadow: css.boxShadow, sides: [css.borderTopWidth, css.borderRightWidth, css.borderLeftWidth], line: css.borderBottomWidth, tabs: ((t) => [t.borderTopLeftRadius, t.backgroundColor, t.boxShadow])(getComputedStyle(document.getElementById('tabs'))) });
  }, 300));
</script></body></html>`;


let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-strip-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', '--window-size=1366,768', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
const found = dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/);
const out = found && found[1] ? JSON.parse(found[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&')) : null;
if (!out) {
  check('measured', false, dom.slice(0, 200));
} else {
  check('the strip starts at the top of the page, without a gap', Math.abs(out.gap) < 1, out);
  check('no box of its own: square, no background, no shadow, no sides', out.radius === '0px' && out.background === 'rgba(0, 0, 0, 0)' && out.shadow === 'none' && out.sides.every((side) => side === '0px'), out);
  check('the tabs of the form are no box in the card', out.tabs.join() === '0px,rgba(0, 0, 0, 0),none', out);
  check('a line separates it from the page', out.line === '1px', out);
}
fs.rmSync(dir, { recursive: true, force: true });
if (failures) { console.error(`FAIL ${failures} alert strip check(s)`); process.exit(1); }
console.log('PASS Pelican\'s alert banner is a strip in the page\'s card');
