// The tokens per part (tokens.css) for themes: every part keeps the rounding it had, and one token changes only its own
// part. Needs Chrome or Chromium.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/radius-tokens.cjs (set CHROME)'); process.exit(1); }

const css = path.join(__dirname, '..', 'resources', 'css');
const links = ['tokens', 'components', 'dashboard', 'simplify'].map((f) => `<link rel="stylesheet" href="file://${css}/${f}.css">`).join('');
// Each part, what it measured before the tokens per part (px), and the token that now rounds it.
const parts = [
  ['button', '<button class="ps-btn">A</button>', 10, '--ps-radius-btn'],
  ['small button', '<button class="ps-btn is-sm">A</button>', 7, '--ps-radius-btn'],
  ['field', '<div class="ps-field"><input></div>', 10, '--ps-radius-field', 'input'],
  ['badge', '<span class="ps-badge">A</span>', 999, '--ps-radius-badge'],
  ['chip', '<span class="ps-chip">A</span>', 999, '--ps-radius-badge'],
  ['card', '<div class="ps-card">A</div>', 14, '--ps-radius-card'],
  ['panel', '<div class="ps-panel">A</div>', 10, '--ps-radius-card'],
  ['server card', '<div class="ps-server-card">A</div>', 20, '--ps-radius-card'],
  ['dropdown', '<div class="ps-dropdown" style="display:block;position:static">A</div>', 14, '--ps-radius-popup'],
  ['tooltip', '<div class="ps-tooltip">A</div>', 8, '--ps-radius-popup'],
];
const page = (style) => `<html><head><meta charset="utf-8">${links}<style>:root{${style}}</style></head><body><div class="ps">
${parts.map(([name, html], i) => `<div id="p${i}">${html}</div>`).join('')}
<button class="ps-btn" id="h1">A</button><button class="ps-btn is-sm" id="h2">A</button>
</div><pre id="out"></pre>
<script>addEventListener('load', () => setTimeout(() => {
  const parts = ${JSON.stringify(parts.map((p) => p[4] || null))};
  const r = parts.map((sel, i) => { const box = document.querySelector('#p' + i); const el = sel ? box.querySelector(sel) : box.firstElementChild; return parseFloat(getComputedStyle(el).borderTopLeftRadius); });
  const h = ['#h1', '#h2'].map((s) => Math.round(document.querySelector(s).getBoundingClientRect().height));
  document.getElementById('out').textContent = JSON.stringify({ r, h });
}, 300));</script></body></html>`;

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-radius-'));
const measure = (style) => {
  const file = path.join(dir, 'page.html');
  fs.writeFileSync(file, '<!doctype html>' + page(style));
  const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--hide-scrollbars', '--window-size=1280,900', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
  return JSON.parse((dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/) || [])[1]?.replace(/&quot;/g, '"') || 'null');
};
const standard = measure('');
parts.forEach(([name, , px], i) => check(`the ${name} is rounded as before (${px}px)`, standard && Math.abs(standard.r[i] - px) < 0.05, standard?.r[i]));
check('buttons keep their height', standard && standard.h[0] === 38 && standard.h[1] === 30, standard?.h);
// A theme sets one token per part: only that part changes.
for (const token of ['--ps-radius-btn', '--ps-radius-field', '--ps-radius-badge', '--ps-radius-card', '--ps-radius-popup']) {
  const square = measure(`${token}: 0px`);
  parts.forEach(([name, , px, own], i) => {
    if (own === token) check(`${token}: 0 squares the ${name}`, square && square.r[i] === 0, square?.r[i]);
    else if (name === 'button' || name === 'card' || name === 'badge') check(`${token}: 0 leaves the ${name} alone`, square && Math.abs(square.r[i] - px) < 0.05, square?.r[i]);
  });
}
const big = measure('--ps-btn-h: 46px; --ps-btn-h-sm: 38px');
check('--ps-btn-h sets the height of buttons', big && big.h[0] === 46 && big.h[1] === 38, big?.h);
fs.rmSync(dir, { recursive: true, force: true });
if (failures) { console.error(`FAIL ${failures} rounding check(s)`); process.exit(1); }
console.log('PASS one rounding per part, the standard unchanged');
