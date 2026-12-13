// An offline server shows no player count: its status badge already says Offline, and "0 / 0" read as a broken count
// (K-B108, belzebub58). Usage: node tests/player-count.cjs
const fs = require('fs');
const path = require('path');
global.window = { addEventListener() {} };
global.document = { addEventListener() {}, querySelector: () => null };
global.localStorage = { getItem: () => null, setItem() {} };
global.requestAnimationFrame = () => 0;
global.cancelAnimationFrame = () => {};
require(path.join(__dirname, '../resources/js/dashboard.js'));
let failed = 0;
const check = (label, ok, detail) => {
  if (!ok) failed++;
  console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${ok ? '' : ': ' + JSON.stringify(detail)}`);
};
const d = window.pelicanSimplify({}, { servers: [], user: 'jeroen' });

check('an offline server has no player count', d.playerCount({ status: 'offline', players: 0, max_players: 0 }) === '', d.playerCount({ status: 'offline', players: 0, max_players: 0 }));
check('a running server keeps its count', d.playerCount({ status: 'running', players: 3, max_players: 20 }) === '3 / 20', d.playerCount({ status: 'running', players: 3, max_players: 20 }));
check('a running server with nobody on shows 0 of its maximum', d.playerCount({ status: 'running', players: 0, max_players: 20 }) === '0 / 20');
// Without a maximum only the count, never "3 / 0" (K-B145, Factorio with MAX_SLOTS 0).
check('a maximum of 0 shows only the count', d.playerCount({ status: 'running', players: 3, max_players: 0 }) === '3', d.playerCount({ status: 'running', players: 3, max_players: 0 }));
check('no maximum shows only the count', d.playerCount({ status: 'running', players: 3 }) === '3', d.playerCount({ status: 'running', players: 3 }));
check('a maximum that is no number shows only the count', d.playerCount({ status: 'running', players: 3, max_players: 'x' }) === '3', d.playerCount({ status: 'running', players: 3, max_players: 'x' }));
check('an unknown count is a dash', d.playerCount({ status: 'running' }) === '—');

// Every place that shows the count hides it when there is none, so no empty badge or gap is left.
const root = path.join(__dirname, '..');
for (const file of ['resources/views/dashboard/overview.blade.php', 'resources/views/pages/server.blade.php']) {
  const source = fs.readFileSync(path.join(root, file), 'utf8');
  const uses = [...source.matchAll(/<span[^>]*x-text="playerCount\((\w+)\)"[^>]*>/g)];
  check(`${file} shows the count`, uses.length > 0, uses.length);
  for (const [tag, name] of uses) {
    const own = new RegExp(`x-show="[^"]*playerCount\\(${name}\\)`).test(tag);
    const item = source.slice(Math.max(0, source.lastIndexOf('<span', source.indexOf(tag) - 1)), source.indexOf(tag));
    check(`${file}: the count hides when it is empty`, own || new RegExp(`x-show="[^"]*playerCount\\(${name}\\)`).test(item), tag);
  }
}

process.exit(failed ? 1 : 0);
