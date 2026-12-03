// K-B126: on a holiday the snow and the holiday icon showed as plain 300 by 150 SVGs at the top left while the page
// loaded, and pushed the overview down for a moment (found by Lighthouse on 1-12, the first snow day). Nothing seasonal
// may show before seasons.css is there; once it has loaded the holiday comes. This checks dashboard.js (loadSeasons,
// seasonsToday) directly, on a day with a holiday, without a panel. Usage: node tests/seasons-load.cjs
const path = require('path');
const head = [];
const store = {};
global.window = { addEventListener() {} };
global.document = {
  addEventListener() {},
  querySelector: () => null,
  documentElement: { lang: 'en', classList: { add() {}, remove() {} } },
  head: { append: (el) => head.push(el) },
  getElementById: (id) => head.find((el) => el.id === id) || null,
  createElement: (tag) => ({ tag, listeners: {}, addEventListener(type, fn) { (this.listeners[type] ||= []).push(fn); } }),
};
global.localStorage = { getItem: (k) => (k in store ? store[k] : null), setItem: (k, v) => (store[k] = String(v)), removeItem: (k) => delete store[k] };
global.setTimeout = () => 0;
require(path.join(__dirname, '../resources/js/dashboard.js'));
// Christmas today, as seasons.js would say on 25 December.
window.simplifySeasonFiles = { css: '/simplify/assets/seasons.css', js: '/simplify/assets/seasons.js' };
window.SimplifySeasons = { active: () => [{ key: 'christmas' }], days: () => [] };

let failed = 0;
const check = (label, ok, detail) => {
  if (!ok) failed++;
  console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${ok ? '' : ': ' + JSON.stringify(detail)}`);
};
const page = window.pelicanSimplify({}, { servers: [], user: 'kirby', appearance: {} });
page.server = { uuid: 'x' }; // no bats or sounds after loading
page.restoreOverviewPreferences?.();

// seasons.js is there, its stylesheet is still on its way.
page.loadSeasons();
const sheet = document.getElementById('ps-seasons-css');
check('seasons.css is asked for', !!sheet && sheet.href === window.simplifySeasonFiles.css, head);
// The snow (seasons.blade.php: season('christmas')) and the icon by the panel name (header.blade.php: seasonBadges()).
check('no snowflake before seasons.css has loaded', page.season('christmas') === false && page.seasonKeys() === '', { today: page.seasonsToday(), keys: page.seasonKeys() });
check('no holiday icon before seasons.css has loaded', page.seasonBadges().length === 0, page.seasonBadges());

// The stylesheet arrives.
sheet.sheet = {};
(sheet.onload || (() => {}))();
(sheet.listeners.load || []).forEach((fn) => fn());
check('once seasons.css is there, the snow shows', page.season('christmas') === true && page.seasonKeys() === 'christmas', { keys: page.seasonKeys(), loaded: page.seasonsLoaded });
check('and the holiday icon', page.seasonBadges().length === 1, page.seasonBadges());

if (failed) {
  console.log(`FAIL ${failed} seasonal loading checks`);
  process.exit(1);
}
console.log('PASS nothing seasonal shows before its stylesheet');
