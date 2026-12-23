// Back to the newest line in the console (Jeroen 20-12): after you scroll up in the output, a button in its bottom
// corner says how many lines came in since (or "Latest"), takes you back down on a click, and goes away at the bottom,
// also when you scroll there yourself. The test uses a stand-in for xterm with the same calls and events (buffer.active,
// scrollLines, scrollToBottom, onLineFeed, onScroll). Needs Chrome or Chromium.
const { spawn } = require('node:child_process');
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/console-latest.cjs (set CHROME)'); process.exit(1); }

const js = path.join(__dirname, '..', 'resources', 'js');
const page = `<!doctype html><html><head><meta charset="utf-8">
<style>body { margin: 0; } #terminal { height: 400px; }</style>
<script>
  window.Simplify = { t: (key) => (key === 'dashboard.console_latest' ? 'Latest' : key), tc: (key, count) => (key === 'dashboard.console_new_lines' ? count + ' new lines' : key) };
  // A stand-in for xterm: 100 rows of output in a window of 20, at the bottom, as a running console is.
  class Fake {
    constructor() { this.buffer = { active: { viewportY: 80, baseY: 80 } }; this.feeds = []; this.scrolls = []; }
    open(parent) { this.element = document.createElement('div'); this.element.className = 'xterm'; parent.append(this.element); }
    onLineFeed(fn) { this.feeds.push(fn); }
    onScroll(fn) { this.scrolls.push(fn); }
    scrollLines(n) { const b = this.buffer.active; b.viewportY = Math.max(0, Math.min(b.baseY, b.viewportY + n)); this.scrolls.forEach((fn) => fn(b.viewportY)); }
    scrollToBottom() { this.scrollLines(this.buffer.active.baseY); }
    // A new line: the output grows; the window follows only when it was at the bottom, as xterm does.
    line() { const b = this.buffer.active; const follow = b.viewportY === b.baseY; b.baseY++; if (follow) b.viewportY = b.baseY; this.feeds.forEach((fn) => fn()); }
  }
  window.Xterm = { Terminal: Fake };
</script>
<script src="file://${js}/server.js"></script></head><body>
<div id="terminal"></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  const frame = () => new Promise((done) => requestAnimationFrame(() => setTimeout(done, 0)));
  addEventListener('load', async () => {
    const term = new window.Xterm.Terminal({});
    term.open(document.getElementById('terminal'));
    const button = () => term.element.querySelector('.ps-console-latest');
    const seen = () => ({ shown: !!button() && !button().hidden, text: button()?.textContent || '' });
    const out = {};
    term.line(); await frame();
    out.bottom = seen();
    // The mouse wheel moves the output up ten rows.
    term.buffer.active.viewportY -= 10; term.element.dispatchEvent(new WheelEvent('wheel', { deltaY: -200 })); await frame();
    out.up = seen();
    term.line(); term.line(); term.line(); await frame();
    out.fresh = seen();
    out.kept = term.buffer.active.baseY - term.buffer.active.viewportY;
    button().click(); await frame();
    out.clicked = { ...seen(), gap: term.buffer.active.baseY - term.buffer.active.viewportY };
    // Up again, two new lines, then down to the bottom by hand: the button goes and the count starts over.
    term.scrollLines(-8); term.line(); term.line(); await frame();
    out.again = seen();
    term.scrollLines(50); await frame();
    out.self = seen();
    term.scrollLines(-8); await frame();
    out.reset = seen();
    out.one = !!term.element.querySelector('.ps-console-latest') && term.element.querySelectorAll('.ps-console-latest').length === 1;
    document.getElementById('out').textContent = JSON.stringify(out);
  });
</script></body></html>`;

// A browser at the exact width over the DevTools pipe, so no package is needed.
const run = (html, width) => new Promise((resolve, reject) => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-console-latest-'));
  const file = path.join(dir, 'page.html');
  fs.writeFileSync(file, html);
  const browser = spawn(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--hide-scrollbars', '--allow-file-access-from-files', '--remote-debugging-pipe', '--user-data-dir=' + path.join(dir, 'profile'), 'about:blank'], { stdio: ['ignore', 'ignore', 'ignore', 'pipe', 'pipe'] });
  const [, , , input, output] = browser.stdio;
  let id = 0, buffer = '', session = null;
  const waiting = new Map();
  const send = (method, params = {}) => new Promise((done) => { waiting.set(++id, done); input.write(JSON.stringify({ id, method, params, ...(session ? { sessionId: session } : {}) }) + '\0'); });
  output.on('data', (chunk) => {
    buffer += chunk;
    for (let end; (end = buffer.indexOf('\0')) >= 0; buffer = buffer.slice(end + 1)) {
      const message = JSON.parse(buffer.slice(0, end));
      if (waiting.has(message.id)) { waiting.get(message.id)(message.result ?? {}); waiting.delete(message.id); }
    }
  });
  const finish = (result) => {
    clearTimeout(timer);
    browser.once('exit', () => { try { fs.rmSync(dir, { recursive: true, force: true, maxRetries: 10, retryDelay: 100 }); } catch {} resolve(result); });
    session = null;
    send('Browser.close');
    setTimeout(() => browser.kill(), 2000);
  };
  const timer = setTimeout(() => finish(null), 30000);
  browser.on('error', reject);
  (async () => {
    const { targetId } = await send('Target.createTarget', { url: 'about:blank' });
    session = (await send('Target.attachToTarget', { targetId, flatten: true })).sessionId;
    await send('Emulation.setDeviceMetricsOverride', { width, height: 600, deviceScaleFactor: 1, mobile: false });
    await send('Page.navigate', { url: 'file://' + file });
    await new Promise((done) => setTimeout(done, 400));
        for (let tries = 0; tries < 200; tries++) {
      const { result } = await send('Runtime.evaluate', { expression: "document.getElementById('out')?.textContent || ''", returnByValue: true });
      if (result?.value) return finish(JSON.parse(result.value));
      await new Promise((done) => setTimeout(done, 50));
    }
    finish(null);
  })().catch(reject);
});

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
(async () => {
  const out = await run(page, 1200);
  if (!out) {
    check('measured', false, null);
  } else {
    check('at the newest line there is no button', out.one && !out.bottom.shown, out);
    check('scrolled up, the button says Latest', out.up.shown && out.up.text === 'Latest', out);
    check('lines that come in while you read are counted, and the output keeps its place', out.fresh.text === '3 new lines' && out.kept === 13, out);
    check('a click goes back to the newest line and the button goes', !out.clicked.shown && out.clicked.gap === 0, out);
    check('scrolling down by hand also takes the button away and starts the count over', out.again.text === '2 new lines' && !out.self.shown && out.reset.text === 'Latest', out);
  }
  if (failures) { console.error(`FAIL ${failures} console latest check(s)`); process.exit(1); }
  console.log('PASS the console has a way back to the newest line');
})();
