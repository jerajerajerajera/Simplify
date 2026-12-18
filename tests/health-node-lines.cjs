// admin › Health › Nodes: every metric of a node row shares the same three lines (label and value, meter, Reserved or
// Used), also Network, which has no meter and a long value (K-B159, tester Londikk: the row looked odd). On a phone the
// row keeps two columns. Needs Chrome or Chromium (GitHub's runners have Chrome).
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/health-node-lines.cjs (set CHROME)'); process.exit(1); }

const css = path.join(__dirname, '..', 'resources', 'css');
// Filament's palette, which simplify.css builds its --s-* colours on.
const palette = ':root{--gray-50:#fafafa;--gray-100:#f4f4f5;--gray-200:#e4e4e7;--gray-400:#a1a1aa;--gray-600:#52525b;--gray-700:#3f3f46;--gray-800:#27272a;--gray-900:#18181b;--gray-950:#09090b;--success-400:#4ade80;--warning-400:#fbbf24;--danger-400:#f87171}';
const metric = (name, value, percent, reserved) => `<span class="s-health-metric"><span class="s-health-metric-top"><span>${name}</span><b>${value}</b></span><span class="s-health-meter is-ok"><span style="width:${percent}%"></span></span><small class="s-health-reserved is-ok">${reserved}</small></span>`;
// The row as resources/views/health/nodes.blade.php writes it, with the tester's numbers.
const row = `<div class="s-health-node is-ok"><span class="s-health-node-name"><b>icarus</b><span class="s-badge s-health-pill">Healthy</span></span>
${metric('CPU', '2.4%', 2, 'Reserved 800% of 2400%')}${metric('RAM', '12.2 / 59.4 GB', 20, 'Reserved 24.0 of 60.0 GB')}${metric('Storage', '106.6 / 1832.7 GB', 6, 'Reserved 40.0 of 1464.8 GB')}
<span class="s-health-metric"><span class="s-health-metric-top"><span>Network</span><b>↓ 7.9 KB/s / ↑ 58.3 KB/s</b></span><small>Used ↓ 544.7 MB / ↑ 2.6 GB</small></span></div>`;
const page = (width) => `<!doctype html><html class="dark"><head><meta charset="utf-8">
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/components.css"><link rel="stylesheet" href="file://${css}/simplify.css">
<style>${palette} body{margin:0;padding:16px}</style></head><body><div class="s-health" style="width:${width}px"><section class="s-health-nodes"><div class="s-health-list">${row}</div></section></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  window.read = () => { const top = (el) => Math.round(el.getBoundingClientRect().top);
    const metrics = [...document.querySelectorAll('.s-health-metric')];
    document.getElementById('out').textContent = JSON.stringify({
      label: metrics.map((m) => top(m.querySelector('.s-health-metric-top > span'))),
      value: metrics.map((m) => top(m.querySelector('.s-health-metric-top > b'))),
      small: metrics.map((m) => top(m.querySelector('small'))),
      columns: getComputedStyle(document.querySelector('.s-health-node')).gridTemplateColumns.split(' ').length }); };
</script></body></html>`;

// A browser at the exact width over the DevTools pipe, so no package is needed.
const run = (html, width) => new Promise((resolve, reject) => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-node-lines-'));
  const file = path.join(dir, 'page.html');
  fs.writeFileSync(file, html);
  const browser = spawn(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--hide-scrollbars', '--remote-debugging-pipe', '--user-data-dir=' + path.join(dir, 'profile'), 'about:blank'], { stdio: ['ignore', 'ignore', 'ignore', 'pipe', 'pipe'] });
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
    await send('Runtime.evaluate', { expression: 'window.read()' });
    for (let tries = 0; tries < 200; tries++) {
      const { result } = await send('Runtime.evaluate', { expression: "document.getElementById('out')?.textContent || ''", returnByValue: true });
      if (result?.value) return finish(JSON.parse(result.value));
      await new Promise((done) => setTimeout(done, 50));
    }
    finish(null);
  })().catch(reject);
});

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail ?? null)}`); if (!ok) failures++; };
const same = (list) => !!list && list.every((value) => Math.abs(value - list[0]) <= 1);
(async () => {
  // The tester's card (1078 px) and the audit's laptop width (about 840 px for the card).
  for (const width of [1078, 840]) {
    const at = await run(page(width), width + 32);
    check(`Health node row ${width}px: every label on one line (K-B159)`, same(at?.label), at);
    check(`Health node row ${width}px: every value on one line, Network's too`, same(at?.value), at);
    check(`Health node row ${width}px: Reserved and Used on one line`, same(at?.small), at);
  }
  const phone = await run(page(358), 390);
  check('Health node row on a phone keeps two columns', phone?.columns === 2, phone);
  process.exit(failures ? 1 : 0);
})();
