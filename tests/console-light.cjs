// K-B172: on a light console (a theme that lets the console follow it) Pelican's white letters were gone: xterm draws the
// output on a canvas, so the theme's colours never reached it. The terminal now takes the console's ink and darker
// colours when --ps-console-card is light, follows a switch between light and dark while the page is open, and keeps
// Pelican's own colours on a dark console. The words "Connected to Wings" read on both. The test uses a stand-in for
// xterm that keeps its options. Needs Chrome or Chromium.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/console-light.cjs (set CHROME)'); process.exit(1); }

const resources = path.join(__dirname, '..', 'resources');
const page = `<!doctype html><html class="light-theme"><head><meta charset="utf-8">
<link rel="stylesheet" href="file://${resources}/css/tokens.css"><link rel="stylesheet" href="file://${resources}/css/dashboard.css">
<style>
  /* What Themes writes with the console on "follow", in two ways a colour can be written. */
  html.light-theme:not(.dark) { --ps-console-card: #ffffff; --ps-console-ink: #10241c; }
  html.mixed-theme:not(.dark) { --ps-console-card: color-mix(in srgb, #ffffff 90%, #2e7d32); --ps-console-ink: rgb(16 36 28); }
</style>
<script>
  window.Simplify = { t: (key) => key, tc: (key) => key };
  class Fake {
    constructor(options) { this.options = options; this.disposed = false; }
    open(parent) { this.element = document.createElement('div'); this.element.className = 'xterm'; parent.append(this.element); }
    dispose() { this.disposed = true; }
  }
  window.Xterm = { Terminal: Fake };
</script>
<script src="file://${resources}/js/server.js"></script></head><body>
<div id="terminal"><div class="ps-console-title ps"><span class="ps-console-dot connected"></span><span class="ps-console-state">Connected to Wings</span></div></div><div id="second"></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>
  const html = document.documentElement;
  const wait = () => new Promise((done) => setTimeout(done, 30));
  // Pelican's own colours, a few of them.
  const options = () => ({ allowTransparency: true, theme: { background: 'rgba(19,26,32,0.7)', yellow: '#FAED70', white: '#d0d0d0', brightWhite: '#ffffff' } });
  const probe = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
  const luminance = (colour) => {
    probe.clearRect(0, 0, 1, 1); probe.fillStyle = colour; probe.fillRect(0, 0, 1, 1);
    const [r, g, b] = [...probe.getImageData(0, 0, 1, 1).data].map((v) => v / 255).map((v) => (v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4));
    return .2126 * r + .7152 * g + .0722 * b;
  };
  const contrast = (a, b) => { const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x); return Math.round((hi + .05) / (lo + .05) * 10) / 10; };
  const NAMES = ['foreground', 'black', 'red', 'green', 'yellow', 'blue', 'magenta', 'cyan', 'white', 'brightBlack', 'brightRed', 'brightGreen', 'brightYellow', 'brightBlue', 'brightMagenta', 'brightCyan', 'brightWhite'];
  const seen = (term, card) => ({
    theme: term.options.theme, ratio: term.options.minimumContrastRatio,
    low: NAMES.filter((name) => term.options.theme[name] && contrast(term.options.theme[name], card) < 4.5),
    state: contrast(getComputedStyle(document.querySelector('.ps-console-state')).color, card),
  });
  addEventListener('load', async () => {
    const out = {};
    const term = new window.Xterm.Terminal(options());
    term.open(document.getElementById('terminal'));
    out.light = seen(term, '#ffffff');
    html.classList.add('dark'); await wait();
    out.dark = seen(term, '#131a20');
    html.classList.remove('dark'); await wait();
    out.back = seen(term, '#ffffff');
    // Another class on <html> (a bigger console, a loading page) leaves the terminal alone: a new theme redraws it all.
    const same = term.options.theme;
    html.classList.add('ps-console-big'); await wait();
    out.untouched = term.options.theme === same;
    // A colour written as a mix, for a second terminal.
    html.classList.replace('light-theme', 'mixed-theme');
    const mixed = new window.Xterm.Terminal(options());
    mixed.open(document.getElementById('second'));
    out.mixed = { theme: mixed.options.theme, ratio: mixed.options.minimumContrastRatio };
    // A terminal that is gone no longer follows: closed by Pelican, or taken away with its page.
    await wait();
    const kept = mixed.options.theme, gone = term.options.theme;
    mixed.dispose(); document.getElementById('terminal').remove();
    html.classList.add('dark'); await wait();
    out.gone = { disposed: mixed.disposed, closed: mixed.options.theme === kept, removed: term.options.theme === gone };
    document.getElementById('out').textContent = JSON.stringify(out);
  });
</script></body></html>`;

// A browser at the exact width over the DevTools pipe, so no package is needed.
const run = (html, width) => new Promise((resolve, reject) => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-console-light-'));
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
    const clear = (theme) => /, 0\)$/.test(theme.background);
    check('on a light console the output has the console\'s ink', out.light.theme.foreground === 'rgb(16, 36, 28)' && clear(out.light.theme), out.light);
    check('every colour of the output reads on a light card, and xterm keeps a server\'s own colours readable', out.light.low.length === 0 && out.light.ratio === 4.5 && out.light.theme.background === 'rgba(255, 255, 255, 0)', out.light);
    check('"Connected to Wings" reads on a light and a dark console', out.light.state >= 4.5 && out.dark.state >= 4.5, { light: out.light.state, dark: out.dark.state });
    check('a dark console keeps Pelican\'s own colours, also after a switch on the open page', out.dark.theme.yellow === '#FAED70' && out.dark.theme.brightWhite === '#ffffff' && !out.dark.theme.foreground && out.dark.ratio === 1 && clear(out.dark.theme), out.dark);
    check('back to light, the dark letters are back', JSON.stringify(out.back) === JSON.stringify(out.light), out.back);
    check('another class on the page leaves the terminal alone', out.untouched, out);
    check('a colour written as a mix counts too', out.mixed.ratio === 4.5 && out.mixed.theme.foreground === 'rgb(16, 36, 28)', out.mixed);
    check('a terminal that is gone no longer follows the page', out.gone.disposed && out.gone.closed && out.gone.removed, out.gone);
  }
  if (failures) { console.error(`FAIL ${failures} light console check(s)`); process.exit(1); }
  console.log('PASS the output of the console reads on a light and a dark console');
})();
