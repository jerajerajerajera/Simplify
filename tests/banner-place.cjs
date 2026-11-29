// Where a server's background sits in its card (dashboard.js placeStyle) without a panel. Usage: node tests/banner-place.cjs
const path = require('path');
global.window = { addEventListener() {} };
global.document = { addEventListener() {}, querySelector: () => null, documentElement: { classList: { remove() {} } } };
global.localStorage = { getItem: () => null, setItem() {}, removeItem() {} };
require(path.join(__dirname, '../resources/js/dashboard.js'));
let failed = 0;
const check = (label, ok, detail) => {
  if (!ok) failed++;
  console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${ok ? '' : ': ' + JSON.stringify(detail)}`);
};
const page = window.pelicanSimplify({}, { servers: [], user: 'kirby' });
const none = page.placeStyle(null);
check('a server without a place gets no style, so its card looks as before', Object.keys(none).length === 0, none);
const s = page.placeStyle({ x: 20, y: 75, zoom: 150 });
check('x and y are the object-position, and the zoom grows from that point', s.objectPosition === '20% 75%' && s.transformOrigin === '20% 75%' && s.scale === '1.5', s);
const odd = page.placeStyle({ x: -10, y: 'top', zoom: 1000 });
check('values out of range or not a number stay within range', odd.objectPosition === '0% 50%' && odd.scale === '3', odd);
process.exit(failed ? 1 : 0);
