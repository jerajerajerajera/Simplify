// K-B191 (Toolkit thread 25-12): from a server to another page and Back in the browser gave hundreds of JavaScript errors
// ("item is not defined") and drew every list of the server's top twice, once more on each Back. Livewire keeps a page as
// text and takes the rows Alpine drew (x-for, x-if) out first, but not in a part with x-persist. The test does the same
// swap (Livewire 4.4, js/plugins/navigate/index.js and persist.js) with core.js; tests/panel/browser.cjs does it in a
// real panel. Needs Chrome or Chromium.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/back-rows.cjs (set CHROME)'); process.exit(1); }

const core = fs.readFileSync(path.join(__dirname, '..', 'resources/js/core.js'), 'utf8').replace(/<\/script/gi, '<\\/script');
const page = `<!doctype html><html lang="en"><head><meta charset="utf-8"><script>${core}</script></head>
<body><div id="body"><div x-persist="server-a"><template id="for"></template><p class="row">1</p><p class="row">2</p><template id="old"></template><p class="row">3</p><template id="if"></template><p class="row">4</p><b>fixed</b></div>
<div x-persist="menu"><template id="menu"></template><p class="row">5</p></div></div><pre id="out"></pre>
<script>
  const body = document.getElementById('body');
  // What Alpine keeps on a template: x-for a Map (an object in older versions), x-if its element.
  const alpine = () => {
    const next = (id, n = 1) => { const all = []; let el = document.getElementById(id); while (el && n--) all.push(el = el.nextElementSibling); return all; };
    if (document.getElementById('for')) {
      document.getElementById('for')._x_lookup = new Map(next('for', 2).map((el, i) => [i, el]));
      document.getElementById('old')._x_lookup = { 0: next('old')[0] };
      document.getElementById('if')._x_currentIfEl = next('if')[0];
    }
    document.getElementById('menu')._x_lookup = new Map([[0, next('menu')[0]]]);
  };
  const seen = () => ({ rows: [...body.querySelectorAll('.row')].map((el) => el.textContent).join(' '), fixed: body.querySelectorAll('b').length });
  // Tell the page, keep it as text, put the next one in place with the parts that stay, then what was left for the swap.
  const go = (html) => {
    const swapped = [];
    document.dispatchEvent(new CustomEvent('livewire:navigating', { detail: { onSwap: (run) => swapped.push(run) } }));
    const text = body.innerHTML, parts = {};
    body.querySelectorAll('[x-persist]').forEach((el) => { parts[el.getAttribute('x-persist')] = el; el.remove(); });
    body.innerHTML = html;
    body.querySelectorAll('[x-persist]').forEach((el) => { const old = parts[el.getAttribute('x-persist')]; if (old) el.replaceWith(old); });
    swapped.forEach((run) => run());
    return text;
  };
  addEventListener('load', () => {
    const out = {};
    alpine();
    out.first = seen();
    const kept = go('<div x-persist="menu"></div>');
    out.away = seen();
    go(kept);
    out.back = seen();
    // Livewire without onSwap: nothing breaks.
    document.dispatchEvent(new CustomEvent('livewire:navigating'));
    out.done = true;
    document.getElementById('out').textContent = JSON.stringify(out);
  });
</script></body></html>`;
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-back-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
fs.rmSync(dir, { recursive: true, force: true });
const got = JSON.parse(((dom.match(/<pre id="out">(.*?)<\/pre>/s) || [])[1] || 'null').replace(/&quot;/g, '"').replace(/&amp;/g, '&'));

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
check('measured', !!got && got.done && got.first.rows === '1 2 3 4 5', got);
if (got) {
  check('a part that stays keeps its rows', got.away.rows === '5', got.away);
  check('Back: the part from the kept page starts without its drawn rows, the one that stayed keeps them', got.back.rows === '5' && got.back.fixed === 1, got.back);
}
if (failures) { console.error(`FAIL ${failures} check(s) of Back in the browser`); process.exit(1); }
console.log('PASS Back in the browser draws every list once');
