// The overview's list on a phone hides each card's footer, and with it the player count, which compact and cards still
// show (Khion 8-12). On a phone the list puts the count beside CPU and RAM instead; wider screens keep the footer and
// never show it twice. dashboard.js listPlayers gives only a real count, never "—" or an offline server's empty one.
// Needs Chrome or Chromium (GitHub's runners have Chrome).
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/phone-list-players.cjs (set CHROME)'); process.exit(1); }


const root = path.join(__dirname, '..', 'resources');
const css = path.join(root, 'css');
const dashboard = fs.readFileSync(path.join(root, 'js', 'dashboard.js'), 'utf8').replace(/<\/script/gi, '<\\/script');

// One list card as overview.blade.php draws it, with the CPU and RAM metrics and the player count.
const metric = (name, value) => `<div class="ps-card-mini-metric"><span class="ps-card-usage-label"><span class="ps-card-metric-name"><svg aria-hidden="true"></svg><span>${name}</span></span><strong>${value}</strong></span><svg class="ps-card-graph" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true"></svg></div>`;
const page = `<!doctype html><html><head><meta charset="utf-8">
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/components.css"><link rel="stylesheet" href="file://${css}/dashboard.css">
<style>*,::before,::after{box-sizing:border-box}body{margin:0}</style>
</head><body><div class="ps"><div class="ps-server-grid is-list">
<div class="ps-server-entry has-power"><article class="ps-server-card"><button class="ps-server-open">
<div class="ps-card-head"><span class="ps-card-icons"><span class="ps-card-icon"></span></span></div>
<div class="ps-card-title"><div class="ps-card-title-row"><h3>Deckzwabbers Survival</h3></div></div>
<div class="ps-card-usage">${metric('CPU', '100.0%')}${metric('RAM', '12.5 GB')}<span class="ps-card-players"><svg aria-hidden="true"></svg><strong>12 / 100</strong></span></div>
</button></article></div>
</div></div>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>window.Alpine = window.Alpine || { data() {} };</script>
<script>${dashboard}</script>
<script>
  addEventListener('load', () => {
    const d = window.pelicanSimplify({}, { servers: [], user: 'jeroen' });
    const players = document.querySelector('.ps-card-players'), card = document.querySelector('.ps-server-card').getBoundingClientRect();
    const box = players.getBoundingClientRect();
    document.getElementById('out').textContent = JSON.stringify({
      shown: getComputedStyle(players).display !== 'none' && box.width > 0,
      inside: box.left >= card.left - 0.5 && box.right <= card.right + 0.5 && box.top >= card.top - 0.5 && box.bottom <= card.bottom + 0.5,
      wide: document.documentElement.scrollWidth > innerWidth,
      // One line with CPU and RAM: the list card keeps its height (K-B142, compare: 96 px, at most +10%).
      oneLine: Math.abs(box.top - document.querySelector('.ps-card-mini-metric').getBoundingClientRect().top) < 4,
      cardHeight: Math.round(card.height),
      // Only the small charts give way: every number stays whole.
      numbers: [...document.querySelectorAll('.ps-card-usage strong')].every((el) => { const r = el.getBoundingClientRect(), u = document.querySelector('.ps-card-usage').getBoundingClientRect(); return r.width > 0 && r.left >= u.left - 0.5 && r.right <= u.right + 0.5 && el.scrollWidth <= el.clientWidth + 1; }),
      online: typeof d.listPlayers === 'function' ? d.listPlayers({ status: 'running', players: 12, max_players: 20 }) : null,
      offline: typeof d.listPlayers === 'function' ? d.listPlayers({ status: 'offline', players: 0, max_players: 20 }) : null,
      unknown: typeof d.listPlayers === 'function' ? d.listPlayers({ status: 'running' }) : null,
    });
  });
</script></body></html>`;

// A browser at the exact width over the DevTools pipe (--window-size stops at 500 wide), so no package is needed.
const run = (html, width, height) => new Promise((resolve, reject) => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-phone-list-'));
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
  const phone = await run(page, 390, 800);
  check('phone 390, list: the player count shows beside CPU and RAM', !!phone && phone.shown, phone);
  check('phone 390, list: the player count stays inside its card', !!phone && phone.inside, phone);
  check('phone 390, list: the page does not get wider', !!phone && !phone.wide, phone);
  check('phone 390, list: the player count stays on the line of CPU and RAM, so the card keeps its height (K-B142)', !!phone && phone.oneLine, phone);
  check('phone 390, list: CPU, RAM and the player count are whole, only the charts give way (K-B142)', !!phone && phone.numbers, phone);
  const small = await run(page, 360, 800);
  check('phone 360, list: the player count still shows on one line with CPU and RAM (K-B142)', !!small && small.shown && small.oneLine && small.numbers && small.inside && !small.wide, small);
  const desktop = await run(page, 1200, 800);
  check('desktop 1200, list: no second player count (the footer has it)', !!desktop && !desktop.shown, desktop);
  check('listPlayers: a running server gives "12 / 20"', !!phone && phone.online === '12 / 20', phone);
  check('listPlayers: an offline server gives nothing', !!phone && phone.offline === '', phone);
  check('listPlayers: no count yet gives nothing, never "—"', !!phone && phone.unknown === '', phone);
  if (failures) { console.error(`${failures} phone list player check(s) failed`); process.exit(1); }
  console.log('Phone list: the player count shows beside CPU and RAM.');
})();
