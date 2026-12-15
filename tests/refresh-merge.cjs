// The overview's refresh every 15 s (K-B156): it writes only what changed into the server objects the cards already
// show, instead of a new list that made Alpine draw every card again (and held up a hover in that moment).
// Usage: node tests/refresh-merge.cjs
const path = require('path');
global.window = { addEventListener() {} };
global.document = { addEventListener() {}, querySelector: () => null, hidden: false };
global.localStorage = { getItem: () => null, setItem() {} };
global.requestAnimationFrame = () => 0;
global.cancelAnimationFrame = () => {};
require(path.join(__dirname, '../resources/js/dashboard.js'));
let failed = 0;
const check = (label, ok, detail) => {
  if (!ok) failed++;
  console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${ok ? '' : ': ' + JSON.stringify(detail)}`);
};
const server = (uuid, cpu, extra = {}) => ({ uuid, name: 'Server ' + uuid, node_id: 1, status: 'running', usage: { cpu_percent: cpu, memory_bytes: 1 }, allocations: ['1.2.3.4:25565'], motd: 'hi', ...extra });
let fresh = [];
const wire = { listing: async () => fresh, hostHealth: async () => ({}) };

(async () => {
  const d = window.pelicanSimplify(wire, { servers: [server('a', 5), server('b', 7)], user: 'jeroen', features: {} });
  d.boot.servers[0].badges = ['Owner'];
  const [a, b] = d.boot.servers, list = d.boot.servers;

  fresh = [server('a', 40), server('b', 7, { motd: undefined })].map((s) => JSON.parse(JSON.stringify(s)));
  await d.refreshOverview();
  check('the cards keep their server objects', d.boot.servers[0] === a && d.boot.servers[1] === b, d.boot.servers);
  check('the list stays the same list while no server came or went', d.boot.servers === list);
  check('a changed number is written in', a.usage.cpu_percent === 40, a.usage);
  check('a value that is gone is gone', !('motd' in b), b);
  check('the badges stay (the listing does not send them)', JSON.stringify(a.badges) === '["Owner"]', a.badges);
  check('an unchanged list keeps its array', Array.isArray(a.allocations) && a.allocations[0] === '1.2.3.4:25565');

  fresh = [server('a', 40), server('b', 7), server('c', 1)];
  await d.refreshOverview();
  check('a new server makes a new list, with the old objects in it', d.boot.servers !== list && d.boot.servers[0] === a && d.boot.servers[2].uuid === 'c', d.boot.servers.map((s) => s.uuid));
  check('a new server starts without badges', JSON.stringify(d.boot.servers[2].badges) === '[]', d.boot.servers[2]);

  fresh = [server('b', 9)];
  await d.refreshOverview();
  check('a server that is gone leaves the list', d.boot.servers.length === 1 && d.boot.servers[0] === b && b.usage.cpu_percent === 9, d.boot.servers);
  if (failed) process.exit(1);
})();
