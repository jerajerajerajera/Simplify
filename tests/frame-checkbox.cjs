// Pelican's checkboxes inside Simplify (simplify.css, "Checkboxes of Pelican's pages") on a page in a frame without
// .ps, such as the Create server popup or a Pelican list: Simplify's colours are left out there (top of simplify.css),
// so the box had no edge and no fill while off (SM-B18, K-B144). Pelican's own grey and primary stand in. With .ps on
// the page the box keeps Simplify's colours. Needs Chrome or Chromium (GitHub's runners have Chrome).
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/frame-checkbox.cjs (set CHROME)'); process.exit(1); }



const css = path.join(__dirname, '..', 'resources', 'css');
// Filament 4 defines its palette on :root as whole colours (--gray-400, --primary-600).
const page = (withPs) => `<!doctype html><html class="ps-frame"><head><meta charset="utf-8">
<style>:root{--gray-400:oklch(0.705 0.015 286.067);--primary-600:oklch(0.546 0.245 262.881)}body{margin:0;background:#fff}</style>
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/simplify.css">
</head><body>${withPs ? '<div class="ps"></div>' : ''}
<label><input type="checkbox" class="fi-checkbox-input" id="off"> Off</label>
<label><input type="checkbox" class="fi-checkbox-input" id="on" checked> On</label>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  addEventListener('load', () => {
    const style = (id) => getComputedStyle(document.getElementById(id));
    const off = style('off'), on = style('on');
    const seen = (colour) => !!colour && colour !== 'rgba(0, 0, 0, 0)' && colour !== 'transparent';
    document.getElementById('out').textContent = JSON.stringify({
      edge: parseFloat(off.borderTopWidth) > 0 && seen(off.borderTopColor), offEdge: off.borderTopColor, appearance: off.appearance,
      fill: seen(on.backgroundColor), onFill: on.backgroundColor,
      tokens: getComputedStyle(document.documentElement).getPropertyValue('--ps-line-strong').trim(),
    });
  });
</script></body></html>`;

// A browser at the exact width over the DevTools pipe (--window-size stops at 500 wide), so no package is needed.
const run = (html, width, height) => new Promise((resolve, reject) => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-frame-checkbox-'));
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
    await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: false });
    await send('Page.navigate', { url: 'file://' + file });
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
  const bare = await run(page(false), 600, 400);
  check('frame without .ps: an unticked checkbox has a visible edge (K-B144)', !!bare && bare.appearance === 'none' && bare.edge, bare);
  check('frame without .ps: a ticked checkbox is filled (K-B144)', !!bare && bare.fill, bare);
  const own = await run(page(true), 600, 400);
  check('frame with .ps: the checkbox keeps Simplify\'s colours', !!own && own.edge && own.fill && own.tokens !== '', own);
  if (failures) { console.error(`${failures} frame checkbox check(s) failed`); process.exit(1); }
  console.log('Frame checkboxes: an edge and a fill, with or without Simplify\'s colours.');
})();
