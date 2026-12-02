// K-B128: on a phone the server console could not be scrolled with a finger. xterm 6 (Pelican's console) only scrolls
// with a mouse wheel or its own bar. Simplify's terminal (server.js) now moves the output by whole rows under a swipe,
// and hands the swipe to the page at the top or the bottom of the output. The test uses a stand-in for xterm with the
// same calls (open, scrollLines, buffer.active) and real touch events.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/console-touch-scroll.cjs (set CHROME)'); process.exit(1); }

const js = path.join(__dirname, '..', 'resources', 'js');
const page = `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<style>body { margin: 0; } #terminal { height: 400px; } .xterm-rows > div { height: 20px; }</style>
<script>
  // A stand-in for xterm: 100 rows of output in a window of 20, at the bottom, as a running console is.
  class Fake {
    constructor() { this.buffer = { active: { viewportY: 80, baseY: 80 } }; this.calls = []; }
    open(parent) { this.element = document.createElement('div'); this.element.className = 'xterm'; this.element.innerHTML = '<div class="xterm-rows"><div>row</div></div>'; parent.append(this.element); }
    scrollLines(n) { this.calls.push(n); const b = this.buffer.active; b.viewportY = Math.max(0, Math.min(b.baseY, b.viewportY + n)); }
  }
  window.Xterm = { Terminal: Fake };
</script>
<script src="file://${js}/server.js"></script></head><body>
<div id="terminal"></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  addEventListener('load', () => {
    const term = new window.Xterm.Terminal({});
    term.open(document.getElementById('terminal'));
    const el = term.element;
    let t = 0;
    const touch = (type, y) => {
      const point = new Touch({ identifier: 1, target: el, clientX: 100, clientY: y });
      const event = new TouchEvent(type, { touches: type === 'touchend' ? [] : [point], changedTouches: [point], bubbles: true, cancelable: true });
      el.dispatchEvent(event);
      return event.defaultPrevented;
    };
    // A slow swipe down by 100px: back 5 rows in the output.
    touch('touchstart', 100);
    const held = [];
    for (let y = 110; y <= 200; y += 10) held.push(touch('touchmove', y));
    touch('touchend', 200);
    const back = term.buffer.active.viewportY;
    // A swipe up by 200px: forward 10 rows, but only 5 are left: it stops at the bottom.
    touch('touchstart', 300);
    for (let y = 290; y >= 100; y -= 10) touch('touchmove', y);
    touch('touchend', 100);
    const forward = term.buffer.active.viewportY;
    // At the bottom a swipe up goes on to the page.
    touch('touchstart', 300);
    const free = touch('touchmove', 250);
    touch('touchend', 250);
    document.getElementById('out').textContent = JSON.stringify({ back, forward, held: held.every(Boolean), free: !free, wrapped: !!window.Xterm.Terminal.simplifyClear });
  });
</script></body></html>`;

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-console-touch-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', '--window-size=390,844', '--touch-events=enabled', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
const found = dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/);
const out = found && found[1] ? JSON.parse(found[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&')) : null;
if (!out) {
  check('measured', false, dom.slice(0, 300));
} else {
  check('the console uses Simplify\'s terminal', out.wrapped, out);
  check('a swipe down of five rows goes back five rows in the output', out.back === 75, out);
  check('the console keeps the swipe for itself while it scrolls', out.held, out);
  check('a swipe up stops at the newest output', out.forward === 80, out);
  check('at the newest output a swipe up goes on to the page', out.free, out);
}
fs.rmSync(dir, { recursive: true, force: true });
if (failures) { console.error(`FAIL ${failures} console touch check(s)`); process.exit(1); }
console.log('PASS the console scrolls with a finger');
