// Hover on buttons felt slow (K-B146): the hover colour faded in over --ps-fast (.15s) and tooltips waited 350ms. Now a
// hovered control has no transition (it lands at once) while the control itself keeps its .15s, so fading back stays
// soft. Touch screens keep their timing. Needs Chrome or Chromium (GitHub's runners have Chrome).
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/hover-speed.cjs (set CHROME)'); process.exit(1); }



const css = path.join(__dirname, '..', 'resources', 'css');
const controls = {
  'ps-btn': '<div class="ps"><button class="ps-btn" data-hover id="ps-btn">Save</button><button class="ps-btn" id="ps-btn-rest">Save</button></div>',
  'ps-chip': '<div class="ps"><button class="ps-chip" data-hover id="ps-chip">All</button></div>',
  'ps-menu-item': '<div class="ps-ui"><a class="ps-menu-item" data-hover id="ps-menu-item">Console</a></div>',
  's-btn': '<div class="s-card"><button class="s-btn" data-hover id="s-btn">Save</button><button class="s-btn" id="s-btn-rest">Save</button></div>',
  'fi-icon-btn': '<div class="fi-ta-header-toolbar"><button class="fi-icon-btn" data-hover id="fi-icon-btn">x</button></div>',
  // K-B157: a server card's border faded in over --ps-slow, the editable server name over --ps-fast.
  'ps-server-card': '<div class="ps"><div class="ps-server-grid"><article class="ps-server-card" data-hover id="ps-server-card">Card</article><article class="ps-server-card" id="ps-server-card-rest">Card</article></div></div>',
  'ps-name': '<div class="ps"><div class="ps-game-title"><h2 class="is-editable" data-hover id="ps-name">Survival</h2></div></div>',
};
const page = `<!doctype html><html><head><meta charset="utf-8">
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/components.css">
<link rel="stylesheet" href="file://${css}/dashboard.css"><link rel="stylesheet" href="file://${css}/simplify.css">
</head><body>${Object.values(controls).join('')}
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  // Longest duration of a transition, in seconds; -1 when the forced hover did not take.
  const longest = (id) => { const el = document.getElementById(id); return el.hasAttribute('data-hover') && !el.matches(':hover') ? -1 : Math.max(...getComputedStyle(el).transitionDuration.split(',').map(parseFloat)); };
  window.read = () => { document.getElementById('out').textContent = JSON.stringify(Object.fromEntries(
    [...${JSON.stringify(Object.keys(controls))}, 'ps-btn-rest', 's-btn-rest', 'ps-server-card-rest'].map((id) => [id, longest(id)]))); };
</script></body></html>`;

// Headless Chrome reports no mouse, so the kind of screen is set at start: a mouse (hover, fine pointer) or a finger.
const screen = (touch) => '--blink-settings=' + (touch ? 'primaryHoverType=1,availableHoverTypes=1,primaryPointerType=2,availablePointerTypes=2' : 'primaryHoverType=2,availableHoverTypes=2,primaryPointerType=4,availablePointerTypes=4');
// A browser at the exact width over the DevTools pipe (--window-size stops at 500 wide), so no package is needed.
const run = (html, width, height, touch) => new Promise((resolve, reject) => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-hover-speed-'));
  const file = path.join(dir, 'page.html');
  fs.writeFileSync(file, html);
  const browser = spawn(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--hide-scrollbars', '--remote-debugging-pipe', screen(touch), '--user-data-dir=' + path.join(dir, 'profile'), 'about:blank'], { stdio: ['ignore', 'ignore', 'ignore', 'pipe', 'pipe'] });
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
    await new Promise((done) => setTimeout(done, 300));
    await send('DOM.enable'); await send('CSS.enable');
    const { root } = await send('DOM.getDocument', { depth: -1 });
    const { nodeIds } = await send('DOM.querySelectorAll', { nodeId: root.nodeId, selector: '[data-hover]' });
    for (const nodeId of nodeIds) await send('CSS.forcePseudoState', { nodeId, forcedPseudoClasses: ['hover'] });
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
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
(async () => {
  for (const [label, width] of [['computer', 1280], ['narrow window', 560]]) {
    const mouse = await run(page, width, 800, false);
    for (const id of Object.keys(controls)) check(`${label}: a hovered ${id} changes colour at once (${['ps-server-card', 'ps-name'].includes(id) ? 'K-B157' : 'K-B146'})`, !!mouse && mouse[id] === 0, mouse);
    check(`${label}: a server card that is not hovered keeps its soft fade back (K-B157)`, !!mouse && mouse['ps-server-card-rest'] > 0, mouse);
    check(`${label}: a button that is not hovered keeps its soft fade back`, !!mouse && mouse['ps-btn-rest'] > 0 && mouse['s-btn-rest'] > 0, mouse);
  }
  const touch = await run(page, 390, 800, true);
  check('touch screen: a tapped button keeps its timing', !!touch && touch['ps-btn'] > 0 && touch['s-btn'] > 0, touch);
  // The power buttons that slide in under the mouse on a server card, and what moves up for them: --ps-fast, not
  // --ps-slow (K-B157, regisseur 15-12).
  const dash = fs.readFileSync(path.join(css, 'dashboard.css'), 'utf8');
  const slide = ['.ps-overview-power-wrap {', '.ps-server-open {', '.ps-card-head {', '.ps-card-graph {', '.ps-card-background {', '.ps-offline-artwork {']
    .map((rule) => [rule, (dash.split('\n').find((line) => line.startsWith(rule)) || '').match(/transition:[^;]*/)?.[0] || '']);
  check('the power buttons slide in within 0.15s (K-B157)', slide.every(([, t]) => t.includes('var(--ps-fast)') && !t.includes('--ps-slow')), slide);
  const core = fs.readFileSync(path.join(__dirname, '..', 'resources', 'js', 'core.js'), 'utf8');
  const delay = Number(core.match(/'pointerover'[^\n]*enterTip\(event, (\d+)\)/)?.[1]);
  check('a tooltip under the mouse shows after 200ms, not 350ms (K-B146)', delay === 200, delay);
  process.exit(failures ? 1 : 0);
})();
