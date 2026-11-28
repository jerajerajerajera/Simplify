// The RSS panel on the status page (EmbedController::frame) on a phone, in a real browser without a panel: its words
// and the address row stay inside the panel, and the panel stays on the screen, also with a long German text in a wide
// monospace font (VoiceCrack93 28-11, K-B112). Needs Chrome or Chromium (GitHub's runners have Chrome).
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/embed-feed-pop.cjs (set CHROME)'); process.exit(1); }

const root = path.join(__dirname, '..');
const controller = fs.readFileSync(path.join(root, 'src', 'Embed', 'EmbedController.php'), 'utf8');
const block = controller.slice(controller.indexOf("$style .= 'body{padding:24px"), controller.indexOf('$night ='));
const css = [...block.matchAll(/'([^']*)'/g)].map((m) => m[1]).join('');
const night = [...controller.slice(controller.indexOf('$night ='), controller.indexOf('$style .= match ($theme)')).matchAll(/'([^']*)'/g)].map((m) => m[1]).join('');
const de = fs.readFileSync(path.join(root, 'lang', 'de', 'embed-list.php'), 'utf8');
const text = (key) => de.match(new RegExp(`'${key}' => '([^']*)'`))[1];

const cases = [
  { name: 'German, system font', own: '' },
  { name: 'German, a wide monospace font of the admin\'s own CSS', own: 'body,h1,.feed-pop{font-family:"Courier New",monospace;letter-spacing:.06em}' },
];
const failures = [];
for (const test of cases) {
  const html = `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>${css}${night}${test.own}</style></head><body>
<header class="page-head"><h1>Server von VoiceNation Panel</h1><details class="page-feed" open><summary>RSS</summary><div class="feed-pop">
<b>${text('feed_title')}</b><p>${text('feed_help')}</p><div class="feed-addr"><code>https://panel.voicenation.example/status/feed.xml</code><button type="button">${text('copy')}</button></div></div></details></header>
<pre id="out"></pre><script>
const pop = document.querySelector('.feed-pop').getBoundingClientRect();
const out = [...document.querySelectorAll('.feed-pop > *, .feed-addr > *')].map((el) => { const r = el.getBoundingClientRect(); return { tag: el.tagName, left: r.left - pop.left, right: pop.right - r.right }; });
document.getElementById('out').textContent = JSON.stringify({ popLeft: pop.left, popRight: pop.right, screen: innerWidth, out });
</script></body></html>`;
  const file = path.join(os.tmpdir(), `simplify-feed-pop-${process.pid}-${Math.random().toString(36).slice(2)}.html`);
  fs.writeFileSync(file, html);
  let dom;
  try {
    dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--hide-scrollbars', '--window-size=390,844', '--virtual-time-budget=1500', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
  } finally {
    fs.rmSync(file, { force: true });
  }
  const json = dom.match(/<pre id="out">([^<]*)<\/pre>/);
  if (!json) { failures.push(`${test.name}: no result`); continue; }
  const r = JSON.parse(json[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&'));
  if (r.popLeft < 0 || r.popRight > r.screen) failures.push(`${test.name}: the panel leaves the screen (${Math.round(r.popLeft)}–${Math.round(r.popRight)} of ${r.screen})`);
  for (const part of r.out) {
    if (part.left < -0.5 || part.right < -0.5) failures.push(`${test.name}: ${part.tag} runs ${Math.round(-Math.min(part.left, part.right))}px outside the panel`);
  }
}
if (failures.length) { console.error('FAIL embed-feed-pop:\n  ' + failures.join('\n  ')); process.exit(1); }
console.log('RSS panel: its words and address stay inside it on a phone.');
