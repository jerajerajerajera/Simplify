// One page style (V73, Jeroen 24-12; resources/css/page.css, resources/js/page.js): the page's buttons by name with one
// main button and the rest behind ⋯, a group's names in a grid only while there is room (else one list with straight
// rows, and always on a phone), and what explains the page in a box of its own. Also K-B176: an open ⋯ hid the page's
// title row and took the page's padding away.
// And K-B177: between a phone and a tablet the Admin menu was invisible, with its empty column still there.
// And K-B185: the band behind the title row leaves the scrollbar's side of the page free.
// Needs Chrome or Chromium (GitHub's runners have Chrome).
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/page-style.cjs (set CHROME)'); process.exit(1); }

const read = (file) => fs.readFileSync(path.join(__dirname, '..', 'resources', file), 'utf8').replace(/<\/(script|style)/gi, '<\\/$1');
const icon = '<svg viewBox="0 0 24 24" width="20" height="20"><path d="M4 12h16"/></svg>';
const button = (name, action, color = 'gray') => `<button type="button" class="fi-icon-btn fi-color-${color}" aria-label="${name}" wire:click="${action}" onclick="window.pressed.push('${name}')">${icon}</button>`;
const group = (name) => `<div class="fi-grid-col"><div class="fi-sc-component"><div class="fi-sc-section"><section class="fi-section fi-collapsible fi-collapsed fi-section-has-header"><header class="fi-section-header"><div class="fi-section-header-text-ctn"><h3 class="fi-section-header-heading">${name}</h3></div></header></section></div></div></div>`;
const grid = (id, names) => `<div class="fi-grid" id="${id}">${names.map(group).join('')}</div>`;
const page = `<!doctype html><html class="dark ps-page"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<style>${read('css/tokens.css')}</style><style>${read('css/dashboard.css')}</style><style>${read('css/simplify.css')}</style><style>${read('css/page.css')}</style>
<style>.fi-grid { display: grid; gap: 24px; } .fi-section-header { display: flex; } .fi-main { padding: 20px; } .fi-ac { display: flex; }</style>
<style id="own" media="not all">.fi-btn { background: rgb(1, 2, 3); color: rgb(4, 5, 6); border-radius: 3px; } .fi-input-wrp { background: rgb(1, 2, 3); } .fi-badge { background: rgb(1, 2, 3); }</style></head>
<body><div class="ps ps-admin-top"></div><div class="fi-layout"><div class="ps ps-admin-side"><aside class="ps-host-side ps-side-menu">Menu</aside></div><div class="fi-main-ctn"><main class="fi-main"><div class="fi-page">
<header class="fi-header"><div><h1 class="fi-header-heading">Edit Moderator</h1><p class="fi-header-subheading">What people with this role can do.</p></div>
<div class="fi-header-actions-ctn"><div class="fi-ac">${button('Delete', "mountAction('delete')", 'danger')}${button('Import', "mountAction('import')")}${button('Save', 'save', 'primary')}</div></div></header>
<div class="fi-page-content"><button type="button" class="fi-btn">Test</button><div class="fi-input-wrp">x</div><span class="fi-badge">x</span>${grid('short', ['Role', 'User', 'Node', 'Egg', 'Mount', 'Plugin'])}
${grid('long', ['A name so long that two of them never fit beside each other in the page, however wide a screen people have on their desk or on their wall at home', 'Another name so long that two of them never fit beside each other in the page, however wide a screen people have on their desk or wall'])}</div>
</div></main></div></div>
<pre id="out"></pre>
<script>window.pressed = [];</script>
<script>${read('js/sheet.js')}</script><script>${read('js/row-actions.js')}</script><script>${read('js/page.js')}</script>
<script>
  const wait = (ms) => new Promise((r) => setTimeout(r, ms));
  const shown = (el) => !!el && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden' && el.offsetWidth > 2;
  (async () => {
    await wait(300);
    const tool = (name) => document.querySelector('.fi-header [aria-label="' + name + '"]');
    const r = { phone: matchMedia('(max-width: 600px)').matches };
    r.tools = ['Delete', 'Import', 'Save'].map((name) => tool(name).dataset.psTool).join();
    r.byName = getComputedStyle(tool('Save'), '::after').content;
    r.about = document.querySelector('.fi-header-subheading').dataset.psAbout;
    const tiles = (id) => [...document.querySelectorAll('#' + id + ' > *')].map((el) => el.dataset.psTile).join();
    r.short = tiles('short');
    r.long = tiles('long');
    const menu = getComputedStyle(document.querySelector('.ps-side-menu'));
    r.menu = [menu.position, menu.visibility, menu.transform].join(' ');
    r.lines = new Set([...document.querySelectorAll('#short > *')].map((el) => Math.round(el.getBoundingClientRect().top))).size;
    r.corners = [...document.querySelectorAll('#long .fi-section')].map((el) => { const s = getComputedStyle(el); return [s.borderTopLeftRadius, s.borderBottomLeftRadius].map((v) => parseFloat(v) > 0).join('/'); }).join();
    document.getElementById('own').media = 'all';
    const plain = (selector) => getComputedStyle(document.querySelector('.fi-page-content ' + selector));
    r.own = [plain('.fi-btn').backgroundColor, plain('.fi-btn').color, plain('.fi-btn').borderTopLeftRadius, plain('.fi-input-wrp').backgroundColor, plain('.fi-badge').backgroundColor].join(' ');
    document.getElementById('own').media = 'not all';
    const look = () => getComputedStyle(document.querySelector('.fi-header')).display + ' ' + getComputedStyle(document.querySelector('.fi-main')).padding;
    const before = look();
    const more = document.querySelector('.ps-page-more');
    more.click();
    await wait(80);
    r.items = [...document.querySelectorAll('.ps-row-sheet .ps-menu-item')].map((b) => b.textContent.trim()).join();
    r.same = look() === before && !before.startsWith('none');
    [...document.querySelectorAll('.ps-row-sheet .ps-menu-item')].find((b) => b.textContent.trim() === 'Delete')?.click();
    await wait(300);
    r.pressed = window.pressed.join();
    // Health's rows, and an Admin page with a subtitle but no buttons (Pelican's Welcome).
    const row = (extra) => '<div class="s-health-row is-bad"><span class="s-health-icon">i</span><span class="s-health-text">Queue jobs running failed. Check meta for more.</span>' + extra + '<span class="s-badge s-health-pill">Failed</span></div>';
    document.querySelector('.fi-page-content').innerHTML = '<div class="s-card s-health"><div class="s-health-list">' + row('<span class="s-health-actions"></span>') + row('<a class="s-btn s-health-fix">Open nodes</a><span class="s-health-actions"></span>') + '</div></div>';
    const left = (selector) => Math.round(document.querySelector(selector).getBoundingClientRect().left);
    r.pill = left('.s-health-row:first-child .s-health-pill') - left('.s-health-row:first-child .s-health-text');
    r.pillBeside = left('.s-health-row:last-child .s-health-pill') > left('.s-health-row:last-child .s-health-fix');
    document.documentElement.classList.add('ps-shell', 'ps-shell-menu');
    document.querySelector('.ps-admin-side').insertAdjacentHTML('beforeend', '<nav class="ps-admin-crumb"><strong class="ps-admin-crumb-part">Welcome</strong></nav>');
    document.querySelector('.fi-header').innerHTML = '<div><h1 class="fi-header-heading">Welcome</h1><p class="fi-header-subheading" data-ps-about="line">Version: 1.0.0</p></div>';
    await wait(300);
    r.under = Math.round(document.querySelector('.fi-header-subheading').getBoundingClientRect().top - document.querySelector('.fi-header').getBoundingClientRect().top);
    const box = document.querySelector('.fi-main-ctn'), band = getComputedStyle(box, '::before');
    r.band = band.position === 'sticky' ? box.clientWidth - parseFloat(band.width) : null;
    document.getElementById('out').textContent = JSON.stringify(r);
  })().catch((e) => (document.getElementById('out').textContent = JSON.stringify({ error: String(e) })));
</script></body></html>`;
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-page-style-'));
const file = path.join(dir, 'page.html');
fs.writeFileSync(file, page);
const open = (size) => {
  const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', `--window-size=${size}`, '--virtual-time-budget=5000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
  const raw = (dom.match(/<pre id="out">([^<]*)<\/pre>/) || [])[1] || 'null';
  return JSON.parse(raw.replace(/&quot;/g, '"').replace(/&amp;/g, '&')) || {};
};
let failures = 0;
const check = (name, ok, r) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(r)}`); if (!ok) failures++; };
try {
  const wide = open('1280,900');
  check('a computer: Save is the main button, Import has its name, Delete is behind ⋯', wide.tools === 'folded,named,main' && /Save/.test(wide.byName), wide);
  check('a sentence about the page is a box of its own', wide.about === 'box', wide);
  check('six short names are a grid of four beside each other', wide.short === '4,4,4,4,4,4' && wide.lines === 2, wide);
  check('names that do not fit beside each other are one list', wide.long === 'list first,list last', wide);
  check('only the outer corners of that list are round', wide.corners === 'true/false,false/true', wide);
  check('K-B176: an open ⋯ leaves the page and its title row as they were', wide.same === true, wide);
  check('⋯ presses the page\'s own button', wide.items === 'Delete' && wide.pressed === 'Delete', wide);
  check('a theme\'s own CSS on a plain class still wins (Themes › Developer)', wide.own === 'rgb(1, 2, 3) rgb(4, 5, 6) 3px rgb(1, 2, 3) rgb(1, 2, 3)', wide);
  check('K-B185: the band behind the title row stays off the scrollbar, and off nothing but the page\'s empty side', wide.band >= 8 && wide.band <= 20, wide);
  const narrow = open('700,900');
  check('K-B177: beside a page of 601 to 760 px the Admin menu is there', narrow.phone === false && narrow.menu === 'static visible none', narrow);
  const phone = open('390,844');
  check('a phone: only Save and ⋯', phone.phone === true && phone.tools === 'folded,folded,main' && phone.items === 'Delete,Import', phone);
  check('a phone: short names are one list too', phone.short === 'list first,list,list,list,list,list last' && phone.lines === 6, phone);
  check('K-B176 on a phone', phone.same === true, phone);
  check('K-B178: on a phone a health check\'s result stands under its text, with or without a button', phone.pill === 0 && phone.pillBeside === true, phone);
  check('K-B179: on a phone a subtitle stands under the breadcrumb\'s row, also without buttons', phone.under >= 48, phone);
} finally {
  fs.rmSync(dir, { recursive: true, force: true });
}
if (failures) process.exit(1);
