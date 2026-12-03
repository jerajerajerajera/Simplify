// K-B129: on a phone the Health popup (the Healthy button in the top bar) with its node details open was taller than the
// screen and did not scroll by itself: the page under it scrolled, so you could only scroll as far as that page was long,
// and the popup, placed again on each scroll, trailed behind the finger. It now ends above the bottom bar and scrolls on
// its own.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/health-popup-scroll.cjs (set CHROME)'); process.exit(1); }

const css = path.join(__dirname, '..', 'resources', 'css');
const page = `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<style>body { margin: 0; }</style>
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/dashboard.css"></head><body>
<div class="ps"><div class="ps-overview"><p style="height:300px">servers</p>
<section id="panel" class="ps-health-panel is-popover expanded" style="--ps-pop-top:64px"><article class="ps-host-health">Healthy</article>
<div class="ps-health-drawer"><div><div class="ps-node-health-list"><div class="ps-node-row" style="height:90px">node 0</div><div class="ps-node-row" style="height:90px">node 1</div><div class="ps-node-row" style="height:90px">node 2</div><div class="ps-node-row" style="height:90px">node 3</div><div class="ps-node-row" style="height:90px">node 4</div><div class="ps-node-row" style="height:90px">node 5</div><div class="ps-node-row" style="height:90px">node 6</div><div class="ps-node-row" style="height:90px">node 7</div><div class="ps-node-row" style="height:90px">node 8</div><div class="ps-node-row" style="height:90px">node 9</div><div class="ps-node-row" style="height:90px">node 10</div><div class="ps-node-row" style="height:90px">node 11</div><div class="ps-node-row" style="height:90px">node 12</div><div class="ps-node-row" style="height:90px">node 13</div><div class="ps-node-row" style="height:90px">node 14</div><div class="ps-node-row" style="height:90px">node 15</div><div class="ps-node-row" style="height:90px">node 16</div><div class="ps-node-row" style="height:90px">node 17</div><div class="ps-node-row" style="height:90px">node 18</div><div class="ps-node-row" style="height:90px">node 19</div></div></div></div></section></div></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  addEventListener('load', () => setTimeout(() => {
    const panel = document.getElementById('panel'), box = panel.getBoundingClientRect();
    document.getElementById('out').textContent = JSON.stringify({ top: box.top, bottom: Math.round(box.bottom), screen: innerHeight, overflow: getComputedStyle(panel).overflowY, contain: getComputedStyle(panel).overscrollBehaviorY, scrolls: panel.scrollHeight > panel.clientHeight + 1 });
  }, 300));
</script></body></html>`;

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-health-popup-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', '--window-size=390,844', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
const found = dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/);
const out = found && found[1] ? JSON.parse(found[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&')) : null;
if (!out) {
  check('measured', false, dom.slice(0, 300));
} else {
  check('390,844: the Health popup with every node open ends above the bottom bar', out.bottom <= out.screen - 70, out);
  check('390,844: the Health popup scrolls by itself, not the page under it', out.overflow === 'auto' && out.contain === 'contain' && out.scrolls, out);
}
fs.rmSync(dir, { recursive: true, force: true });
if (failures) { console.error(`FAIL ${failures} Health popup check(s)`); process.exit(1); }
console.log('PASS the Health popup on a phone scrolls by itself');
