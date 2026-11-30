// Customize's choices and Reset layout (resources/js/dashboard.js) without a panel. Usage: node tests/customize-reset.cjs
// K-B65 (betatester, 9-11, 2.0.0-beta.11): Simplify kept these choices under PelicanSimplify's name, so a browser that
// ran PelicanSimplify opened server pages with its old bigger console and full width. Simplify keeps them under its own
// name now, takes over only the old choices that cannot change a page's layout, and Reset layout puts all back.
const path = require('path');
const store = {};
global.window = { addEventListener() {} };
const classes = new Set();
global.document = { addEventListener() {}, querySelector: () => null, documentElement: { classList: { remove: (c) => classes.delete(c) } } };
global.localStorage = { getItem: (k) => (k in store ? store[k] : null), setItem: (k, v) => (store[k] = String(v)), removeItem: (k) => delete store[k] };
require(path.join(__dirname, '../resources/js/dashboard.js'));
let failed = 0;
const check = (label, ok, detail) => {
  if (!ok) failed++;
  console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${ok ? '' : ': ' + JSON.stringify(detail)}`);
};
const make = () => window.pelicanSimplify({}, { servers: [], user: 'kirby' });

// A browser that ran PelicanSimplify.
store['pelicanSimplify.overviewAppearance.kirby'] = JSON.stringify({ serverBiggerConsole: true, fullWidth: true, serverFullWidth: true, healthPlace: 'bottom', columns: '4', cardWidth: 'wide', halloween: false, showQuickActions: false });
const a = make();
a.restoreOverviewPreferences();
const p = a.overviewPreferences;
check('the old bigger console does not come over', p.serverBiggerConsole === false, p);
check('the old full width does not come over', p.fullWidth === false, p);
check('the old place of Health does not come over', p.healthPlace === 'top-bar', p);
check('safe old choices come over (columns, card width, seasons, quick actions)', p.columns === '4' && p.cardWidth === 'wide' && p.halloween === false && p.quickActions === 'off', p);
check('they are kept under Simplify\'s own name', JSON.parse(store['simplify.overview.kirby'] || 'null')?.columns === '4', store);

// From then on Simplify's own choices count, a bigger console too.
a.setOverviewPreference('serverBiggerConsole', true);
const b = make();
b.restoreOverviewPreferences();
check('a choice made in Simplify stays', b.overviewPreferences.serverBiggerConsole === true, b.overviewPreferences);
check('the old choices are not read again', b.overviewPreferences.fullWidth === false, b.overviewPreferences);

// Reset layout.
classes.add('ps-console-big');
b.resetOverviewPreferences();
const def = make().overviewPreferences;
check('Reset layout puts every choice back', JSON.stringify(b.overviewPreferences) === JSON.stringify(def), b.overviewPreferences);
check('and keeps that on this device', JSON.parse(store['simplify.overview.kirby']).serverBiggerConsole === false && JSON.parse(store['simplify.overview.kirby']).columns === 'auto', store['simplify.overview.kirby']);
check('and takes the bigger console off the page at once', !classes.has('ps-console-big'));

// A new browser: nothing saved, the standard choices.
for (const k of Object.keys(store)) delete store[k];
const c = make();
c.restoreOverviewPreferences();
check('a new browser starts from the standard choices', JSON.stringify(c.overviewPreferences) === JSON.stringify(def), c.overviewPreferences);

// An add-on's standard layout (Addon::overviewDefaults, for a theme): full width, 4 columns, wide cards. Only known
// choices and values count; what someone chose stays theirs and Reset goes back to the add-on's standard.
const themed = (user) => window.pelicanSimplify({}, { servers: [], user, overview_defaults: { fullWidth: true, columns: 4, cardWidth: 'wide', healthPlace: 'nowhere', unknown: true } });
for (const k of Object.keys(store)) delete store[k];
const t = themed('kirby');
t.restoreOverviewPreferences();
check('an add-on sets the standard layout', t.overviewPreferences.fullWidth === true && t.overviewPreferences.columns === '4' && t.overviewPreferences.cardWidth === 'wide', t.overviewPreferences);
check('an unknown value or choice of an add-on is left out', t.overviewPreferences.healthPlace === 'top-bar' && !('unknown' in t.overviewPreferences), t.overviewPreferences);
t.setOverviewPreference('columns', '3');
const t2 = themed('kirby');
t2.restoreOverviewPreferences();
check('a choice of your own beats the add-on', t2.overviewPreferences.columns === '3' && t2.overviewPreferences.fullWidth === true, t2.overviewPreferences);
t2.resetOverviewPreferences();
check('Reset goes back to the add-on\'s standard', t2.overviewPreferences.columns === '4' && t2.overviewPreferences.cardWidth === 'wide', t2.overviewPreferences);
// Someone who visited before the add-on came: every value was stored, so only the ones that differ from Simplify's own
// standard count as chosen.
for (const k of Object.keys(store)) delete store[k];
store['simplify.overview.anna'] = JSON.stringify({ ...def, cardWidth: 'narrow' });
const t3 = themed('anna');
t3.restoreOverviewPreferences();
check('after an update the add-on\'s standard applies, an old own choice stays', t3.overviewPreferences.fullWidth === true && t3.overviewPreferences.columns === '4' && t3.overviewPreferences.cardWidth === 'narrow', t3.overviewPreferences);

// The game badge in the corner of each card (tester, rc.1): on by default, can be switched off and stays off, and a
// theme can hide it for everyone.
for (const k of Object.keys(store)) delete store[k];
const g = make();
g.restoreOverviewPreferences();
check('the game badge shows by default', g.overviewPreferences.showGame === true, g.overviewPreferences);
g.setOverviewPreference('showGame', false);
const g2 = make();
g2.restoreOverviewPreferences();
check('switched off, the game badge stays hidden', g2.overviewPreferences.showGame === false, g2.overviewPreferences);
for (const k of Object.keys(store)) delete store[k];
const g3 = window.pelicanSimplify({}, { servers: [], user: 'kirby', overview_defaults: { showGame: false } });
g3.restoreOverviewPreferences();
check('a theme can hide the game badge for everyone', g3.overviewPreferences.showGame === false, g3.overviewPreferences);

if (failed) { console.log(`${failed} failed`); process.exit(1); }
