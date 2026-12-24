// V67: a list's columns stay in line. Each row used to lay out its own columns, so a longer name or node pushed the
// rest of that row aside and nothing stood under each other (Jeroen 29-11).
// In a real browser against resources/css/simplify.css and resources/js/list-columns.js, without a panel, with a table as Filament 5 draws it (a
// header row, a group's heading, checkboxes, a picture column): where a row is one line, every column starts at the
// same place in every row and under its own title, a long text is cut inside its column, the name comes first and
// the row's buttons last; next to a menu in a narrow window and on a phone the list is rows without titles, as
// before. Needs Chrome or Chromium.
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/list-columns.cjs (set CHROME)'); process.exit(1); }

const css = path.join(__dirname, '..', 'resources', 'css');
const text = (name, value) => `<td class="fi-ta-cell fi-ta-cell-${name}" data-col="${name}"><div class="fi-ta-col"><div class="fi-ta-text fi-ta-text-item fi-size-sm">${value}</div></div></td>`;
const badge = (name, value) => `<td class="fi-ta-cell fi-ta-cell-${name}" data-col="${name}"><div class="fi-ta-col"><div class="fi-ta-text fi-ta-text-item fi-ta-text-has-badges"><span class="fi-badge" style="display: inline-block; padding: 2px 8px">${value}</span></div></div></td>`;
const box = '<td class="fi-ta-cell fi-ta-selection-cell"><input type="checkbox" style="width: 16px; height: 16px; margin: 0"></td>';
const picture = '<td class="fi-ta-cell fi-ta-cell-icon" data-col="icon"><div class="fi-ta-col"><img src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" style="width: 32px; height: 32px"></div></td>';
const buttons = '<td class="fi-ta-cell" data-col="actions"><div class="fi-ta-actions"><button class="fi-icon-btn" style="width: 30px; height: 30px"></button><button class="fi-icon-btn" style="width: 30px; height: 30px"></button></div></td>';
const title = (name, label, sortable = true) => `<th class="fi-ta-header-cell fi-ta-header-cell-${name}" data-col="${name}">${sortable ? `<button type="button" class="fi-ta-header-cell-sort-btn">${label}<svg class="fi-icon" viewBox="0 0 20 20"></svg></button>` : label}</th>`;
// Servers, as Pelican lists them for an admin: the state first, then the name, the node, the egg, the owner, the address.
const server = (state, name, node, egg, owner, address) => `<tr class="fi-ta-row">${box}${badge('condition', state)}${text('name', name)}${text('node', node)}${text('egg', egg)}${text('owner', owner)}${text('address', address)}${buttons}</tr>`;
const servers = `<table class="fi-ta-table" id="servers"><thead><tr class="fi-ta-table-head-groups-row"><th></th></tr><tr><th class="fi-ta-cell fi-ta-selection-cell"><input type="checkbox" style="width: 16px; height: 16px; margin: 0"></th>${title('condition', 'Condition', false)}${title('name', 'Name')}${title('node', 'Node')}${title('egg', 'Egg')}${title('owner', 'Username')}${title('address', 'Primary allocation')}<th class="fi-ta-actions-header-cell fi-ta-empty-header-cell"></th></tr></thead>
<tbody class="fi-ta-records"><tr class="fi-ta-row fi-ta-group-header-row"><td class="fi-ta-cell fi-ta-group-selection-cell"></td><td colspan="7" class="fi-ta-group-header-cell"><div class="fi-ta-group-header">Node: Amsterdam</div></td></tr>
${server('Running', 'Survival SMP', 'Amsterdam', 'Paper', 'jeroen', 'play.example.com:25565')}
${server('Offline', 'Creative Builds', 'Amsterdam', 'Paper', 'sam', 'play.example.com:25566')}
${server('Running', 'All the Mods 10: To the Sky, season 3 (whitelist)', 'Frankfurt 2 (backup node)', 'Forge', 'alexandra.vandenberg', 'a-very-long-address-for-this-one-server.play.example.com:25567')}
${server('Never started', 'Palworld Island', 'Home', 'Palworld', 'mo', '10.0.0.4:8211')}</tbody></table>`;
// Eggs: no checkboxes, a picture in the row's margin, then the name and a count.
const egg = (name, count) => `<tr class="fi-ta-row">${picture}${text('name', name)}${text('servers', count)}${buttons}</tr>`;
const eggs = `<table class="fi-ta-table" id="eggs"><thead><tr>${title('icon', '', false)}${title('name', 'Name')}${title('servers', 'Servers')}<th class="fi-ta-actions-header-cell fi-ta-empty-header-cell"></th></tr></thead>
<tbody class="fi-ta-records">${egg('Paper', '12')}${egg('Generic Python with a long name', '1')}</tbody></table>`;
// A choice in a row (Pelican's "Primary allocation", K-B188 and K-B189), drawn as Filament's select.js does. The first
// row's list is open, over the rows under it.
const choice = (value, open = false) => `<td class="fi-ta-cell" data-col="address"><div class="fi-ta-col"><div class="fi-ta-select"><div class="fi-input-wrp"><div class="fi-select-input"><div class="fi-select-input-ctn"><button type="button" class="fi-select-input-btn" aria-expanded="${open}"><div class="fi-select-input-value-ctn"><span class="fi-select-input-value-label">${value}</span></div></button><span class="fi-sr-only">${value}</span><div class="fi-dropdown-panel" style="${open ? '' : 'display: none'}"><div class="fi-select-input-option">10.0.0.4:8211</div><div class="fi-select-input-option">10.0.0.4:8212</div></div></div></div></div></div></div></td>`;
const chosen = (id, addresses) => `<table class="fi-ta-table" id="${id}"><thead><tr>${title('condition', 'Condition', false)}${title('name', 'Name')}${title('egg', 'Egg')}${title('owner', 'Username')}${title('address', 'Primary allocation')}<th class="fi-ta-actions-header-cell fi-ta-empty-header-cell"></th></tr></thead>
<tbody class="fi-ta-records">${addresses.map((address, index) => `<tr class="fi-ta-row">${badge('condition', 'Running')}${text('name', 'Server ' + index)}${text('egg', 'Vanilla Minecraft')}${text('owner', 'jeroen')}${choice(address, index === 0)}${buttons}</tr>`).join('')}</tbody></table>`;
const choices = chosen('choices', ['play.example.com:25565', 'play.somelonghost.example:25574', 'test-modswars-season-three.eu-west.voicenation-example.net:25567', 'None']);
const plainChoices = chosen('short', ['10.0.0.4:8211', 'play.somehost.example:25574']);
const page = (frame) => `<!doctype html><html class="${frame ? 'ps-frame' : 'ps-shell ps-shell-menu'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/simplify.css">
<style>/* What Filament's own sheet gives these parts, as far as the layout goes. */ .fi-ta-col { display: flex; width: 100%; } .fi-ta-text { width: 100%; } .fi-ta-select { width: 100%; min-width: 192px; } .fi-input-wrp { border: 1px solid; } .fi-select-input-ctn { position: relative; } .fi-select-input-btn { display: flex; box-sizing: border-box; width: 100%; min-height: 36px; padding: 6px 32px 6px 12px !important; font: 14px/24px sans-serif; text-align: start; } .fi-select-input-value-ctn { display: flex; width: 100%; align-items: center; text-wrap: wrap; word-break: break-word; } .fi-select-input-value-label { flex: 1; } .fi-sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; } .fi-dropdown-panel { position: absolute; z-index: 20; top: 40px; left: 0; width: 100%; background: Canvas; } .fi-select-input-option { padding: 8px; } button { margin: 0; padding: 0; border: 0; background: none; }
body { margin: 0; font: 14px sans-serif; } .fi-main { margin: 0 ${frame ? '12px' : '36px 0 312px'}; } table { border-collapse: collapse; } @media (max-width: 600px) { .fi-main { margin: 0 12px; } }</style></head><body><div class="ps ps-admin-top"></div>
<main class="fi-main"><div class="fi-ta-ctn"><div class="fi-ta-content-ctn">${servers}${eggs}${choices}${plainChoices}</div></div></main>
<pre id="out" style="position:fixed;top:0;left:0;margin:0;width:0;height:0;overflow:hidden"></pre>
<script>${fs.readFileSync(path.join(__dirname, '..', 'resources', 'js', 'list-columns.js'), 'utf8')}</script>
<script>
  addEventListener('load', () => setTimeout(() => {
    const left = (el) => Math.round(el.getBoundingClientRect().left), right = (el) => Math.round(el.getBoundingClientRect().right);
    const measure = (id, columns) => {
      const table = document.getElementById(id), head = table.querySelector('thead > tr:last-child');
      const rows = [...table.querySelectorAll('tbody > .fi-ta-row:not(.fi-ta-group-header-row)')];
      const out = { titles: getComputedStyle(table.querySelector('thead')).display !== 'none' && head.getBoundingClientRect().height > 0, columns: {}, order: [], inside: true, lines: 1 };
      const main = document.querySelector('.fi-main').getBoundingClientRect();
      for (const name of columns) {
        const cells = rows.map((row) => row.querySelector('[data-col="' + name + '"]'));
        const th = head.querySelector('[data-col="' + name + '"]');
        out.columns[name] = { rows: [...new Set(cells.map(left))], title: th ? left(th) : null, cut: cells.some((cell) => { const item = cell.querySelector('.fi-ta-text-item'); return item && item.scrollWidth > item.clientWidth + 1 && getComputedStyle(item).textOverflow === 'ellipsis' && getComputedStyle(item).overflowX === 'hidden'; }), width: Math.max(...cells.map((cell) => cell.getBoundingClientRect().width)) };
        out.inside = out.inside && cells.every((cell) => cell.getBoundingClientRect().left >= main.left - 1 && cell.getBoundingClientRect().right <= main.right + 1);
      }
      out.order = columns.slice().sort((a, b) => out.columns[a].rows[0] - out.columns[b].rows[0]);
      out.lines = Math.max(...rows.map((row) => new Set(columns.map((name) => { const r = row.querySelector('[data-col="' + name + '"]').getBoundingClientRect(); return Math.round((r.top + r.height / 2 - row.getBoundingClientRect().top) / 12); })).size));
      out.buttonsEnd = rows.every((row) => Math.abs(right(row.querySelector('[data-col="actions"]')) - (Math.round(row.getBoundingClientRect().right) - parseFloat(getComputedStyle(row).paddingInlineEnd))) <= 1);
      out.group = (() => { const group = table.querySelector('.fi-ta-group-header-row'); return group ? Math.round(group.getBoundingClientRect().width) >= Math.round(table.getBoundingClientRect().width) - 1 : true; })();
      out.box = (() => { const input = rows[0].querySelector('input'); if (!input) return true; const b = input.getBoundingClientRect(); return document.elementFromPoint(b.left + b.width / 2, b.top + b.height / 2) === input; })();
      return out;
    };
    // The tooltip of a cut-off text: hovering the long address gives the cell the whole text, a short one nothing.
    const hover = (cell) => { cell.dispatchEvent(new PointerEvent('pointerover', { bubbles: true })); return cell.getAttribute('data-tip'); };
    const tips = { long: hover(document.querySelectorAll('#servers tbody [data-col="address"]')[2]), short: hover(document.querySelector('#servers tbody [data-col="egg"]')) };
    document.getElementById('out').textContent = JSON.stringify({
      tips,
      servers: measure('servers', ['name', 'condition', 'node', 'egg', 'owner', 'address', 'actions']),
      eggs: measure('eggs', ['icon', 'name', 'servers', 'actions']),
      choices: measure('choices', ['name', 'condition', 'egg', 'owner', 'address', 'actions']),
      choice: (() => {
        const list = document.querySelector('#choices .fi-dropdown-panel'), option = list.lastElementChild.getBoundingClientRect();
        const field = (wrp) => { const box = wrp.querySelector('.fi-select-input-value-ctn'), label = box.firstElementChild, range = document.createRange(); range.selectNodeContents(label); const clip = wrp.closest('.fi-ta-cell'), c = clip.getBoundingClientRect(), w = wrp.getBoundingClientRect(); return { width: Math.round(w.width), lines: Math.round(label.getBoundingClientRect().height / 24), cut: label.scrollWidth > label.clientWidth + 1, end: getComputedStyle(box, '::after').content, whole: getComputedStyle(clip).overflow === 'visible' || (w.top >= c.top && w.bottom <= c.bottom), tip: hover(clip) }; };
        return { fields: [...document.querySelectorAll('#choices .fi-input-wrp')].map(field), short: [...document.querySelectorAll('#short .fi-input-wrp')].map(field), list: list.contains(document.elementFromPoint(option.left + 20, option.top + option.height / 2)), padding: getComputedStyle(list.lastElementChild).paddingTop };
      })(),
      sideways: document.documentElement.scrollWidth > innerWidth,
    });
  }, 300));
</script></body></html>`;

let failures = 0;
const check = (name, ok, detail) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(detail)}`); if (!ok) failures++; };
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-list-columns-'));
const run = (frame, size) => {
  const file = path.join(dir, (frame ? 'frame' : 'shell') + '.html');
  fs.writeFileSync(file, page(frame));
  const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--allow-file-access-from-files', `--window-size=${size}`, '--virtual-time-budget=2000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
  const found = dom.match(/<pre id="out"[^>]*>([^<]*)<\/pre>/);
  return found && found[1] ? JSON.parse(found[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&')) : null;
};
// [where, window, in columns]
for (const [frame, size, columns] of [[false, '1440,900', true], [false, '1101,900', true], [true, '700,900', true], [false, '1000,900', false], [false, '390,844', false]]) {
  const where = `${frame ? 'frame' : 'beside the menu'} ${size}`;
  const out = run(frame, size);
  if (!out) { check(`${where}: measured`, false, null); continue; }
  check(`${where}: nothing runs out of the page`, !out.sideways && out.servers.inside && out.eggs.inside, { sideways: out.sideways });
  for (const [list, data] of [['Servers', out.servers], ['Eggs', out.eggs]]) {
    const names = Object.keys(data.columns);
    if (!columns) {
      check(`${where}, ${list}: rows without titles, as before`, !data.titles && data.lines > 1, { titles: data.titles, lines: data.lines });
      continue;
    }
    check(`${where}, ${list}: every column starts at the same place in every row`, names.every((name) => data.columns[name].rows.length === 1), data.columns);
    check(`${where}, ${list}: every title stands over its column`, data.titles && names.filter((name) => name !== 'actions' && name !== 'icon').every((name) => data.columns[name].title === data.columns[name].rows[0]), data.columns);
    check(`${where}, ${list}: a row is one line, the group's heading a full line, the checkbox takes its click`, data.lines === 1 && data.group && data.box, { lines: data.lines, group: data.group, box: data.box });
    check(`${where}, ${list}: the name comes first and the row's buttons end the row`, data.order.filter((name) => name !== 'icon')[0] === 'name' && data.order[data.order.length - 1] === 'actions' && data.buttonsEnd, { order: data.order, buttonsEnd: data.buttonsEnd });
  }
  // K-B188, K-B189: an address in a choice is one line; a long one keeps its port and shows whole on hover.
  const [first, second, long, none] = out.choice.fields;
  check(`${where}: an address in a choice stands on one line`, [...out.choice.fields, ...out.choice.short].every((field) => field.lines === 1), out.choice);
  // The narrow frame has no room for more than the smallest field; there an address ends in … with its port sooner.
  if (!frame) check(`${where}: an address of a usual length shows whole`, !first.cut && !second.cut && !none.cut && out.choice.short.every((field) => !field.cut && field.end === 'none' && field.tip === null), out.choice);
  check(`${where}: a long address ends in … with its port, and hovering gives all of it`, long.cut && long.end === '":25567"' && long.tip === 'test-modswars-season-three.eu-west.voicenation-example.net:25567' && long.width <= 22 * 16, long);
  check(`${where}: the choice's field and its open list are not cut off by the row`, out.choice.fields.every((field) => field.whole) && out.choice.list && out.choice.padding === '8px', { list: out.choice.list, padding: out.choice.padding, fields: out.choice.fields });
  check(`${where}: the list with choices stays inside the page`, out.choices.inside, out.choices.columns);
  if (columns) {
    check(`${where}: the choices are one column, as wide as their text needs`, new Set(out.choice.fields.map((field) => field.width)).size === 1 && out.choices.columns.address.rows.length === 1 && out.choices.columns.address.title === out.choices.columns.address.rows[0] && out.choice.short[0].width === out.choice.short[1].width && out.choice.short[0].width <= first.width, out.choice);
    // 16rem is the widest a column gets (--ps-list-cap); the long address is cut inside it.
    check(`${where}: a long text is cut inside its column, not wider than the limit`, out.servers.columns.address.cut && out.servers.columns.address.width <= 16 * 16 + 1, out.servers.columns.address);
    check(`${where}: hovering a cut-off text gives the whole text, a text that fits gives none`, out.tips.long === 'a-very-long-address-for-this-one-server.play.example.com:25567' && out.tips.short === null, out.tips);
    check(`${where}: a short column is as wide as its text, not a share of the row`, out.servers.columns.egg.width < 120, out.servers.columns.egg);
  }
}
fs.rmSync(dir, { recursive: true, force: true });
if (failures) { console.error(`FAIL ${failures} list column check(s)`); process.exit(1); }
console.log('PASS a list keeps its columns in line where a row is one line');
