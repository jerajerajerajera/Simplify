// Text fits its box in every language (K-B115), in a real panel (checks.yml, job browser): the plugin's English texts
// are replaced by the longest translation of every key (tests/lib/longest-lang.php, once per word and once per whole
// text), and a real browser opens the overview with Customize and the account menu, a server's console and every page
// of its menu, the phone's More sheet, and Simplify's own Admin and account pages with every settings tab, on a
// desktop (1440), a narrow window (1100) and a phone (390). No text may stick out of its box: a button, a badge, a
// tab, a tile, a card or a cell of a row (tests/lib/text-out.cjs). Shortening with "…" is fine.
// Writes a screenshot of every screen with a finding to --out. The last line says "All steps passed" or lists the failures.
// node tests/panel/text-fit.cjs --base http://127.0.0.1:8001 --urls panel/urls.json --out result --texts word
const fs = require('fs'), path = require('path');
const { chromium } = require('playwright');
const { textOut } = require('../lib/text-out.cjs');
const arg = (n, d) => { const i = process.argv.indexOf('--' + n); return i > 0 ? process.argv[i + 1] : d; };
const base = arg('base', 'http://127.0.0.1:8001'), out = arg('out', 'result'), texts = arg('texts', 'word');
const urls = JSON.parse(fs.readFileSync(arg('urls'), 'utf8'));
const EMAIL = 'demo@example.com', PASSWORD = 'DemoPassword123!'; // the audit's seed.php
const SERVER = 'Survival SMP';
const STANDS = { d1440: { width: 1440, height: 900 }, d1100: { width: 1100, height: 800 }, phone390: { width: 390, height: 844 } };
fs.mkdirSync(out, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const rel = (u) => u.replace(/^https?:\/\/[^/]+/, '');
const failures = new Map();
let page, stand, screens = 0;

const settle = async (ms = 600) => { await page.waitForLoadState('networkidle', { timeout: 5000 }).catch(() => {}); await sleep(ms); };
const goto = async (url) => { await page.goto(base + rel(url), { waitUntil: 'domcontentloaded' }); await settle(); };
// Alpine's data on Simplify's root, to open a menu the way a click does without knowing its translated label.
const alpine = (body) => page.evaluate((b) => { const el = document.querySelector('.ps'); return el && window.Alpine ? new Function('d', b)(window.Alpine.$data(el)) : null; }, body).catch(() => null);
const check = async (screen) => {
  screens++;
  const found = await page.evaluate(textOut).catch((e) => [{ text: String(e.message).slice(0, 80), box: 'page', px: 0, side: 'x', boxW: 0 }]);
  for (const frame of page.frames().slice(1)) found.push(...await frame.evaluate(textOut).catch(() => []));
  // The MOTD is the server's own line, shown as the game shows it: one line of a fixed width, cut off at the end.
  for (let i = found.length - 1; i >= 0; i--) if (/ps-motd/.test(found[i].box)) found.splice(i, 1);
  if (!found.length) return;
  await page.screenshot({ path: path.join(out, `text-fit-${texts}-${stand}-${screen}.png`) }).catch(() => {});
  // One line per text and box of a stand: the first screen it shows on, and on how many more.
  for (const f of found) {
    const key = `${stand}|${f.box}|${f.text}`;
    if (failures.has(key)) failures.get(key).more++;
    else failures.set(key, { more: 0, line: `${stand} ${screen}: "${f.text}" sticks ${f.px}px ${f.side === 'x' ? 'sideways' : 'up or down'} out of ${f.box} (${f.boxW}px wide${f.hidden ? ', cut off there' : ''})` });
  }
};

async function run() {
  await goto('/login');
  await page.fill('#form\\.login', EMAIL); await page.fill('#form\\.password', PASSWORD);
  await page.locator('button[type=submit]').first().click();
  await page.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 30000 }).catch(() => {});
  if (page.url().includes('/login')) throw new Error('login failed');
  const phone = STANDS[stand].width <= 600;

  // The overview, Customize with each of its tabs, and the account menu.
  await goto('/'); await check('overview');
  await alpine(`${phone ? 'd.navMenu=true; ' : ''}d.appearanceMenu=true`); await sleep(600); await check('customize');
  const tabs = await page.locator('#ps-overview-appearance-menu [data-tab]').evaluateAll((all) => all.map((t) => t.dataset.tab)).catch(() => []);
  for (const tab of tabs) { await page.locator(`#ps-overview-appearance-menu [data-tab="${tab}"]`).first().click().catch(() => {}); await sleep(350); await check('customize-' + tab); }
  await page.keyboard.press('Escape'); await alpine('d.appearanceMenu=false; d.navMenu=false; d.accountMenu=true'); await sleep(500); await check('account-menu');
  await page.keyboard.press('Escape');

  // A server: the console, the phone's More sheet, and every page of the server menu (Simplify's and the add-ons').
  await goto(urls.servers[SERVER]); await sleep(2000); await check('server-console');
  if (phone) { await page.locator('.ps-power-more, [aria-controls="ps-phone-more-menu"]').first().click().catch(() => {}); await sleep(600); await check('server-more-sheet'); await page.keyboard.press('Escape'); }
  for (const p of urls.server[SERVER] || []) { if (!p.url) continue; await goto(p.url); await sleep(600); await check('server-' + p.title.toLowerCase().replace(/[^a-z0-9]+/g, '-')); }

  // Simplify's own pages: the account pages, the Admin pages, and every tab of the settings.
  for (const p of urls.app || []) { if (rel(p.url) === '/') continue; await goto(p.url); await check('app-' + p.title.toLowerCase().replace(/[^a-z0-9]+/g, '-')); }
  for (const p of (urls.admin || []).filter((x) => /^Simplify\\/.test(x.class))) {
    await goto(p.url); const id = 'admin-' + p.title.toLowerCase().replace(/[^a-z0-9]+/g, '-'); await check(id);
    const others = await page.locator('.s-settings-nav a.s-settings-nav-item[href]').evaluateAll((all) => all.map((a) => a.href)).catch(() => []);
    for (const [i, href] of [...new Set(others)].entries()) { if (rel(href) === rel(page.url())) continue; await goto(href); await check(`${id}-tab${i + 1}`); }
  }
}

(async () => {
  const browser = await chromium.launch({ args: ['--no-sandbox'] });
  for (stand of Object.keys(STANDS)) {
    const context = await browser.newContext({ viewport: STANDS[stand], colorScheme: 'dark', deviceScaleFactor: 1 });
    page = await context.newPage();
    try { await run(); } catch (e) { failures.set(stand + '|stopped', { more: 0, line: `${stand}: the round stopped: ${String(e.message).slice(0, 300)}` }); }
    await context.close();
    await sleep(13000); // Pelican throttles logins: three in a row within a minute is its limit with the other browser steps.
  }
  await browser.close();
  console.log(`${screens} screens with the longest ${texts} of every text`);
  if (failures.size) { console.log('FAIL text sticks out of its box:\n  ' + [...failures.values()].map((f) => f.line + (f.more ? ` (and on ${f.more} more screens)` : '')).join('\n  ')); process.exit(1); }
  console.log('All steps passed');
})();
