// K-B173 (Jeroen 24-12): after a refresh the Admin menu had the theme's font (Inter), after a click in it another one
// (Segoe UI on Windows), until the next refresh. wire:navigate gives <html> the attributes of the next page as the server
// sent it, so every class a script had set was gone, and it does not run a script again that it already ran. The test
// does the same swap (Livewire 4.4, js/plugins/navigate/page.js) with head.blade.php's own script, core.js and the real
// CSS. tests/panel/browser.cjs checks it in a real panel. Needs Chrome or Chromium.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/look-after-click.cjs (set CHROME)'); process.exit(1); }

const root = path.join(__dirname, '..');
const core = fs.readFileSync(path.join(root, 'resources/js/core.js'), 'utf8').replace(/<\/script/gi, '<\\/script');
const headBlade = fs.readFileSync(path.join(root, 'resources/views/head.blade.php'), 'utf8');
const headScript = ([...headBlade.matchAll(/<script>([\s\S]*?)<\/script>/g)].map((m) => m[1]).find((code) => code.includes('ps-panel-theme')) || '');
const tokens = path.join(root, 'resources/css/tokens.css');

const page = `<!doctype html><html lang="en" class="fi"><head><meta charset="utf-8"><meta name="simplify-look" content="panel-theme">
<style>:root { --font-family: 'Panel Font'; }</style><link rel="stylesheet" href="file://${tokens}">
<script>localStorage.clear(); localStorage.setItem('pelicanSimplify.theme', 'oled');</script>
<script>${headScript}</script><script>${core}</script></head>
<body><div class="ps" id="menu" style="font-family: var(--ps-font)">Menu</div><pre id="out"></pre>
<script>
  const html = document.documentElement;
  const seen = () => ({ classes: [...html.classList].sort().join(' '), alwaysDark: html.hasAttribute('data-ps-always-dark'), font: getComputedStyle(document.getElementById('menu')).fontFamily.split(',')[0].replace(/["']/g, '') });
  // What Livewire does on a click: tell the page, swap the attributes of <html> and the head's meta tags, run what was
  // left for right after the swap, and later say that the page is there.
  const click = (says) => {
    const swapped = [];
    document.dispatchEvent(new CustomEvent('livewire:navigating', { detail: { onSwap: (run) => swapped.push(run) } }));
    for (const { name } of [...html.attributes]) if (!['lang', 'class'].includes(name)) html.removeAttribute(name);
    html.setAttribute('class', 'fi');
    document.querySelector('meta[name="simplify-look"]').content = says;
    swapped.forEach((run) => run());
    const before = seen();
    document.dispatchEvent(new CustomEvent('livewire:navigated'));
    return { before, after: seen() };
  };
  addEventListener('load', () => {
    const out = { refresh: seen(), click: click('panel-theme') };
    out.plain = click('');
    out.back = click('panel-theme');
    SimplifyTheme.set('light');
    out.light = click('panel-theme');
    out.always = click('panel-theme always-dark');
    // Without a theme, Simplify's parts have the font Filament loads (K-B174); a font chosen in Themes wins (its Css.php).
    out.own = click('').after.font;
    const theme = document.createElement('style');
    theme.textContent = ':root:root:root, :root:root :is(.ps, .ps-ui) { --ps-font: "Theme Font", sans-serif; --font-family: "Theme Font", sans-serif; }';
    document.head.append(theme);
    out.chosen = [click('').after.font, click('panel-theme').after.font];
    document.getElementById('out').textContent = JSON.stringify(out);
  });
</script></body></html>`;
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-look-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
fs.rmSync(dir, { recursive: true, force: true });
const got = JSON.parse(((dom.match(/<pre id="out">(.*?)<\/pre>/s) || [])[1] || 'null').replace(/&quot;/g, '"').replace(/&amp;/g, '&'));

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
if (!got) {
  check('measured', false, null);
} else {
  const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
  check('after a refresh the theme\'s font and OLED are there', got.refresh.font === 'Panel Font' && got.refresh.classes === 'dark fi ps-oled ps-panel-theme', got.refresh);
  check('after a click they still are, already before the page is drawn', same(got.click.before, got.refresh) && same(got.click.after, got.refresh), got.click);
  check('a page without the theme drops it, and the way back brings it again', !got.plain.after.classes.includes('ps-panel-theme') && same(got.back.before, got.refresh), { plain: got.plain, back: got.back });
  check('someone on Light stays light', got.light.before.classes === 'fi ps-panel-theme' && same(got.light.before, got.light.after), got.light);
  check('Always dark holds after a click', got.always.before.alwaysDark && got.always.before.classes === 'dark fi ps-panel-theme', got.always);
  check('without a theme Simplify has the font Filament loads, "Inter Variable" (K-B174)', got.own === 'Inter Variable', got.own);
  check('a font chosen in Themes wins', got.chosen.every((font) => font === 'Theme Font'), got.chosen);
}
if (failures) { console.error(`FAIL ${failures} check(s) of the look after a click`); process.exit(1); }
console.log('PASS a click in a menu keeps the font and colours of a refresh');
