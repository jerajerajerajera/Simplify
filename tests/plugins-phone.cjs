// K-B113 (Jeroen 29-11, phone, Admin › Plugins): the search stood alone on a second row as a magnifier that ran out
// of the page. The phone's two rows counted on Simplify's "Sort by" menu being there; after a click in the Admin menu
// (wire:navigate puts a new <body> in place) sort.js no longer watched the page, a list that loads after its page got
// no menu, and Filament's own rule for the second part of a toolbar pushed the search to the right edge.
// In a real browser against resources/css/simplify.css and resources/js/sort.js, without a panel, at 360, 390 and 440
// pixels: (1) the magnifier stands in the row of the filter and the import buttons, inside the page, with and without
// "Sort by"; "Sort by" has the row under it; (2) tapped, the search opens over that whole row; (3) a list that comes
// in after wire:navigate still gets its "Sort by". Needs Chrome or Chromium.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/plugins-phone.cjs (set CHROME)'); process.exit(1); }

const root = path.join(__dirname, '..', 'resources');
const sort = fs.readFileSync(path.join(root, 'js', 'sort.js'), 'utf8').replace(/<\/script/gi, '<\\/script');
// Filament's table of Admin › Plugins: the import buttons in its header, then the toolbar with the reorder button and
// Simplify's category filter, and the search. The title row holds the sort buttons "Sort by" is made from.
const table = `<div class="fi-ta-ctn"><div class="fi-ta-header-ctn">
<div class="fi-ta-header"><div class="fi-ta-actions"><button class="fi-icon-btn tool import"></button><button class="fi-icon-btn tool import"></button><button class="fi-icon-btn tool import"></button></div></div>
<div class="fi-ta-header-toolbar"><div class="fi-ta-actions"><button class="fi-icon-btn tool"></button><div class="ps-filter ps-category-filter"><button class="ps-filter-button tool" style="width: 80px"></button></div></div>
<div class="search-group"><div class="fi-ta-search-field"><div class="fi-input-wrp"><div class="fi-input-wrp-content-ctn"><input class="fi-input" type="search" placeholder="Search"></div></div></div></div></div></div>
<div class="fi-ta-content-ctn"><table class="fi-ta-table"><thead><tr><th class="fi-ta-header-cell"><button class="fi-ta-header-cell-sort-btn">Name</button></th><th class="fi-ta-header-cell"><button class="fi-ta-header-cell-sort-btn">Author</button></th></tr></thead>
<tbody><tr class="fi-ta-row"><td class="fi-ta-cell"><span class="fi-ta-text">Simplify</span></td><td class="fi-ta-cell"><span class="fi-ta-text">jera</span></td></tr></tbody></table></div></div>`;
// What Filament's own sheet gives these parts, as far as the layout goes (tables/resources/css/container.css).
const filament = `.fi-ta-header { display: flex; flex-direction: column; gap: 12px; padding: 16px; } .fi-ta-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.fi-ta-header-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 16px; }
.fi-ta-header-toolbar > * { display: flex; min-height: 36px; align-items: center; column-gap: 16px; } .fi-ta-header-toolbar > :nth-child(1) { flex-shrink: 0; } .fi-ta-header-toolbar > :nth-child(2) { margin-inline-start: auto; }
.fi-ta-search-field { display: flex; } .fi-input-wrp { display: flex; width: 100%; border: 1px solid gray; border-radius: 8px; box-sizing: border-box; } .fi-input-wrp-content-ctn { flex: 1; min-width: 0; } .fi-input { box-sizing: border-box; width: 100%; height: 34px; border: 0; padding: 0 12px; }
.tool { box-sizing: border-box; width: 36px; height: 36px; margin: 0; padding: 0; }`;
const page = (withSort) => `<!doctype html><html class="ps-shell ps-shell-menu"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="file://${root}/css/tokens.css"><style>${filament}</style><link rel="stylesheet" href="file://${root}/css/simplify.css">
<style>body { margin: 0; } .fi-main { margin: 0 12px; }</style></head><body><div class="ps ps-admin-top"></div><main class="fi-main">${withSort ? table : ''}</main>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<template id="later">${table}</template>
<script>/* Headless Chrome's own clock (--virtual-time-budget) draws no frames, so nothing asked per frame would run. */ window.requestAnimationFrame = (run) => setTimeout(run, 16);</script>
<script>${withSort ? sort : ''}</script>
<script>
  const wait = (ms) => new Promise((done) => setTimeout(done, ms));
  const rect = (el) => { const r = el.getBoundingClientRect(); return { left: Math.round(r.left), right: Math.round(r.right), top: Math.round(r.top), bottom: Math.round(r.bottom), width: Math.round(r.width) }; };
  const measure = () => {
    const main = rect(document.querySelector('.fi-main'));
    const search = rect(document.querySelector('.fi-ta-search-field .fi-input-wrp'));
    const imports = [...document.querySelectorAll('.import')].map(rect), filter = rect(document.querySelector('.ps-filter-button'));
    const menu = document.querySelector('.s-sort'), sortBox = menu ? rect(menu) : null;
    const others = [...imports, filter, rect(document.querySelector('.fi-ta-header-toolbar .fi-icon-btn'))];
    return { main, search, sort: sortBox, row: imports.every((r) => Math.abs(r.top - filter.top) <= 6), searchRow: Math.abs(search.top - filter.top) <= 6,
      inside: [search, ...others, ...(sortBox ? [sortBox] : [])].every((r) => r.left >= main.left - 1 && r.right <= main.right + 1 && r.width > 0),
      apart: others.every((r) => search.right <= r.left + 1 || r.right <= search.left + 1), sortUnder: !sortBox || sortBox.top >= filter.bottom - 1 };
  };
  addEventListener('load', async () => {
    const r = {};
    if (${withSort ? 'true' : 'false'}) {
      await wait(200);
      r.closed = measure();
      document.querySelector('.fi-ta-search-field input').focus(); await wait(100);
      r.open = measure();
      document.querySelector('.fi-ta-search-field input').blur(); await wait(100);
      // wire:navigate: a new <body> with a list that comes in after the page showed.
      const body = document.createElement('body');
      body.innerHTML = '<div class="ps ps-admin-top"></div><main class="fi-main"></main><pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>';
      const later = document.getElementById('later').innerHTML;
      document.body.replaceWith(body);
      document.dispatchEvent(new CustomEvent('livewire:navigated', { bubbles: true }));
      await wait(150);
      document.querySelector('.fi-main').innerHTML = later; await wait(300);
      r.navigated = { sort: !!document.querySelector('.fi-ta-header-toolbar .s-sort') };
    } else {
      document.querySelector('.fi-main').innerHTML = document.getElementById('later').innerHTML; await wait(200);
      r.closed = measure();
    }
    document.getElementById('out').textContent = JSON.stringify(r);
  });
</script></body></html>`;

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-plugins-phone-'));
const run = (withSort, size) => {
  const file = path.join(dir, `page-${withSort ? 'sort' : 'plain'}.html`);
  fs.writeFileSync(file, page(withSort));
  const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', `--window-size=${size}`, '--virtual-time-budget=4000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
  const found = dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/);
  return found && found[1] ? JSON.parse(found[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&')) : null;
};
const fits = (m) => !!m && m.row && m.searchRow && m.inside && m.apart && m.sortUnder && m.search.width >= 30;
for (const size of ['360,800', '390,844', '440,956']) {
  const plain = run(false, size);
  check(`${size}: without "Sort by" the magnifier stands in the row of the filter and the import buttons, inside the page (K-B113)`, !!plain && fits(plain.closed), plain);
  const sorted = run(true, size);
  check(`${size}: with "Sort by" the same row, and "Sort by" under it`, !!sorted && fits(sorted.closed) && !!sorted.closed.sort, sorted && sorted.closed);
  check(`${size}: tapped, the search opens over the whole row`, !!sorted && sorted.open.search.width >= sorted.open.main.width - 2 && sorted.open.search.left >= sorted.open.main.left - 1 && sorted.open.search.right <= sorted.open.main.right + 1, sorted && sorted.open);
  check(`${size}: a list that comes in after wire:navigate gets its "Sort by" (K-B113)`, !!sorted && sorted.navigated.sort, sorted && sorted.navigated);
}
fs.rmSync(dir, { recursive: true, force: true });
if (failures) { console.error(`FAIL ${failures} Plugins phone check(s)`); process.exit(1); }
console.log('PASS the Plugins list on a phone keeps its search in the row of its buttons');
