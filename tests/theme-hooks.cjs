// Simplify's stable classes and tokens (resources/theme-hooks.json, ADDONS.md "Stable classes and tokens"): a theme
// or custom CSS built on them must keep working after an update (Jeroen 14-12). Fails when
// - a class in the list is not in Simplify's own markup any more, or a token is not in tokens.css;
// - a name was dropped from the list without a deprecation (tests/theme-hooks.names holds every name ever promised);
// - a deprecated name is gone before its new name is there, or the CHANGELOG does not say it.
// Run: node tests/theme-hooks.cjs
const fs = require('node:fs');
const path = require('node:path');

const root = path.join(__dirname, '..');
const read = (file) => fs.readFileSync(path.join(root, file), 'utf8');
const files = (dir, ext) => fs.readdirSync(path.join(root, dir), { withFileTypes: true, recursive: true })
  .filter((entry) => entry.isFile() && ext.some((e) => entry.name.endsWith(e)))
  .map((entry) => path.join(entry.parentPath ?? entry.path, entry.name));
const markup = [...files('resources/views', ['.blade.php']), ...files('resources/overrides', ['.blade.php']), ...files('resources/js', ['.js']), ...files('src', ['.php'])]
  .map((file) => fs.readFileSync(file, 'utf8')).join('\n');
const css = files('resources/css', ['.css']).map((file) => fs.readFileSync(file, 'utf8')).join('\n');
const hooks = JSON.parse(read('resources/theme-hooks.json'));
const tokens = new Set([...read('resources/css/tokens.css').matchAll(/(--ps-[a-z0-9-]+)\s*:/g)].map((m) => m[1]));

let failures = 0;
const check = (name, ok, detail) => { if (!ok) { console.log(`FAIL ${name}${detail === undefined ? '' : ' ' + JSON.stringify(detail)}`); failures++; } };
const word = (name) => new RegExp(`(^|[\\s"'\`.:{(\\[,])${name.replace(/[-.]/g, '\\$&')}(?=$|[\\s"'\`.:}),\\]>+\\[])`, 'm');
// A class is in the markup on its own; a variant "block.is-x" also needs the variant in the markup.
// A part named in the markup from a value ('ps-card-part-'+metric.key) counts when its family is built that way.
const built = (part) => markup.includes(`'${part.slice(0, part.lastIndexOf('-') + 1)}'+`);
const inMarkup = (entry) => entry.split('.').every((part) => word(part).test(markup) || built(part) || (part.startsWith('s-') && word(part).test(css)));

const promised = new Set();
const ids = new Set();
const KINDS = ['colour', 'length', 'text-size', 'font', 'number', 'shadow', 'time', 'easing'];
const PAGES = ['everywhere', 'overview', 'server', 'admin'];
const className = (name) => /^(ps|s)-[a-z0-9-]+$/.test(name);
for (const block of hooks.blocks) {
  check(`block ${block.id} has one id`, !ids.has(block.id));
  ids.add(block.id);
  check(`block ${block.id} has a name, does, a page, since and an owner`, !!block.name && !!block.does && PAGES.includes(block.page) && Number.isInteger(block.since) && !!block.owner, block);
  check(`block ${block.id} is its own class`, block.class === block.id && className(block.class), block.class);
  for (const part of [{ class: block.class, does: block.does }, ...block.parts]) {
    promised.add(part.class);
    check(`class ${part.class} (${block.id}) says what it is`, !!part.does, part);
    check(`class ${part.class} has a prefix (ps-, s-)`, className(part.class), part.class);
    check(`class ${part.class} (${block.id}) is in Simplify's markup`, inMarkup(part.class));
  }
  for (const state of block.states) {
    promised.add(state.selector);
    // A state is a variant class (.ps-btn.is-primary) or a data attribute on the block (.ps-server-card[data-status]).
    const data = state.selector.match(/^\.((?:ps|s)-[a-z0-9-]+)\[(data-[a-z-]+)\]$/);
    const [base, ...variants] = data ? [data[1]] : state.selector.replace(/^\./, '').split('.');
    check(`state ${state.selector} (${block.id}) is a class with is-/has- variants or a data attribute, and says what it is`, className(base) && (data || (variants.length > 0 && variants.every((v) => /^(is|has)-[a-z0-9-]+$/.test(v)))) && !!state.does, state);
    check(`state ${state.selector} (${block.id}) is in Simplify's markup`, inMarkup([base, ...variants].join('.')) && (!data || new RegExp(`:?${data[2]}=`).test(markup)));
  }
  for (const variable of block.vars) {
    promised.add(variable.name);
    check(`variable ${variable.name} (${block.id}) says what it is and its kind`, !!variable.does && KINDS.includes(variable.kind), variable);
    check(`variable ${variable.name} (${block.id}) is defined`, tokens.has(variable.name) || new RegExp(`${variable.name}\\s*:`).test(css), variable.name);
  }
}
const listed = hooks.tokens.map((token) => token.name);
for (const token of hooks.tokens) {
  promised.add(token.name);
  check(`token ${token.name} is in tokens.css, says what it is and its kind`, tokens.has(token.name) && !!token.does && KINDS.includes(token.kind), token);
}
check('every token in tokens.css is in the list', [...tokens].every((t) => listed.includes(t)), [...tokens].filter((t) => !listed.includes(t)));

// A deprecated name stays in the code next to its new name until the version it goes, and the CHANGELOG says so.
const changelog = read('CHANGELOG.md');
for (const old of hooks.deprecated) {
  check(`deprecated ${old.name} names its new name, since and until`, !!old.name && !!old.use && !!old.since && !!old.until, old);
  check(`deprecated ${old.name} still works`, old.name.startsWith('--') ? tokens.has(old.name) || css.includes(old.name + ':') : inMarkup(old.name.replace(/^\./, '')), old.name);
  check(`deprecated ${old.name}: the new name ${old.use} is in the list`, promised.has(old.use), old.use);
  check(`deprecated ${old.name} is in the CHANGELOG`, changelog.includes(old.name), old.name);
}
const deprecated = new Set(hooks.deprecated.map((old) => old.name));

// Every name ever promised: removing one from the list is only allowed through "deprecated".
const names = read('tests/theme-hooks.names').split('\n').map((line) => line.trim()).filter((line) => line && !line.startsWith('#'));
const gone = names.filter((name) => !promised.has(name) && !deprecated.has(name));
check('no promised name left the list without a deprecation', gone.length === 0, gone);
const unlisted = [...promised].filter((name) => !names.includes(name));
check('every name in the list is in tests/theme-hooks.names (add new names there)', unlisted.length === 0, unlisted);

// Every text size follows --ps-text-scale (one knob for a theme): no size in plain pixels in Simplify's CSS.
const plain = files('resources/css', ['.css']).filter((file) => !file.endsWith('tokens.css')).flatMap((file) => [...fs.readFileSync(file, 'utf8').matchAll(/font(?:-size)?:[^;{}]*?(?<![\d.(/])\d+(?:\.\d+)?px(?!\s*\*)/g)].map((m) => path.basename(file) + ': ' + m[0]));
check('every text size scales with --ps-text-scale', plain.length === 0, plain.slice(0, 5));

// ADDONS.md points to the list and states the promise.
const addons = read('ADDONS.md');
check('ADDONS.md names resources/theme-hooks.json', addons.includes('resources/theme-hooks.json'));

if (failures) process.exit(1);
console.log(`PASS ${promised.size} stable classes and tokens in ${hooks.blocks.length} blocks, all in the code and none dropped`);
