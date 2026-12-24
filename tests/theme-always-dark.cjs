// Always dark (Settings › Appearance, tester Markus 14-12): everyone sees the dark look, whatever they chose, and only
// OLED can still be chosen. The own choice stays stored, so turning Always dark off gives it back. This page runs
// head.blade.php's script with Always dark on, core.js and Filament 5's own start-up logic, the way a reload does.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/theme-always-dark.cjs (set CHROME)'); process.exit(1); }

const root = path.join(__dirname, '..');
const core = fs.readFileSync(path.join(root, 'resources/js/core.js'), 'utf8').replace(/<\/script/gi, '<\\/script');
// The script part of head.blade.php, which reads the page's own values from meta[name=simplify-look].
const headBlade = fs.readFileSync(path.join(root, 'resources/views/head.blade.php'), 'utf8');
const headScript = ([...headBlade.matchAll(/<script>([\s\S]*?)<\/script>/g)].map((m) => m[1]).find((code) => code.includes('ps-panel-theme')) || '');
const says = (alwaysDark) => `<meta name="simplify-look" content="${alwaysDark ? 'always-dark' : ''}">`;

const page = `<!doctype html><html><head><meta charset="utf-8"><meta name="theme-color" content="#fff"></head>
<body><pre id="out"></pre>
<script>
  window.filamentStart = () => {
    const i = localStorage.getItem('filament:theme:mode') ?? 'system';
    const dark = i === 'dark' || (i === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
    return dark;
  };
  // Someone who chose Light before Always dark was turned on.
  localStorage.clear();
  localStorage.setItem('filament:theme:mode', 'light');
  localStorage.setItem('pelicanSimplify.theme', 'light');
</script>
${says(true)}
<script id="head">${headScript}</script>
<script>${core}</script>
<script>
  const out = {};
  out.attribute = document.documentElement.hasAttribute('data-ps-always-dark');
  out.classBefore = document.documentElement.classList.contains('dark');
  out.filament = window.filamentStart();
  out.filamentKey = localStorage.getItem('filament:theme:mode');
  out.ownChoice = localStorage.getItem('pelicanSimplify.theme');
  out.alwaysDark = SimplifyTheme.alwaysDark();
  out.dark = SimplifyTheme.dark();
  SimplifyTheme.set('dark');
  SimplifyTheme.set('light');
  out.afterLight = SimplifyTheme.preference();
  SimplifyTheme.set('system');
  out.afterSystem = SimplifyTheme.preference();
  SimplifyTheme.set('oled');
  out.afterOled = SimplifyTheme.preference();
  out.oledClass = document.documentElement.classList.contains('ps-oled');
  addEventListener('error', (event) => { out.error = event.message; });
</script>
<!-- K-B164: Always dark is turned off and someone clicks a menu link. wire:navigate runs the next page's script in this window. -->
<script>document.querySelector('meta[name="simplify-look"]').outerHTML = ${JSON.stringify(says(false))};</script>
<script>${headScript}</script>
<script>
  out.attributeAfterNavigate = document.documentElement.hasAttribute('data-ps-always-dark');
  document.getElementById('out').textContent = JSON.stringify(out);
</script></body></html>`;
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-always-dark-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
fs.rmSync(dir, { recursive: true, force: true });
const json = (dom.match(/<pre id="out">(.*?)<\/pre>/s) || [])[1] || '{}';
const got = JSON.parse(json.replace(/&quot;/g, '"').replace(/&amp;/g, '&'));

const failures = [];
const check = (ok, what) => ok || failures.push(what);
check(got.attribute === true && got.classBefore === true, 'the page is dark before paint and marked html[data-ps-always-dark]');
check(got.filament === true && got.filamentKey === 'dark', `Filament starts dark too (key ${got.filamentKey})`);
check(got.ownChoice === 'light', `the own choice stays stored for when Always dark is turned off (got ${got.ownChoice})`);
check(got.alwaysDark === true && got.dark === true, 'core.js knows Always dark and is dark');
check(got.afterLight === 'dark' && got.afterSystem === 'dark', `Light and System cannot be chosen (got ${got.afterLight}, ${got.afterSystem})`);
check(got.error === undefined && got.attributeAfterNavigate === false, `the next page's script runs in the same window and turns Always dark off (${got.error})`);
check(got.afterOled === 'oled' && got.oledClass === true, 'OLED can still be chosen');

if (failures.length) {
  console.log('FAIL Always dark:\n - ' + failures.join('\n - '));
  process.exit(1);
}
console.log('PASS Always dark: dark before paint for Simplify and Filament, Light and System blocked, OLED kept, own choice kept');
