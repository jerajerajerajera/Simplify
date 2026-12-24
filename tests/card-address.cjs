// A server card's corner label (its address, or its version) that is wider than the corner ends in "…" inside the label.
// The text ran on over the edge of the card (K-B184, VoiceCrack93: test-modswars.voicenation.net).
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
if (!chrome) { console.error('FAIL no Chrome or Chromium found for tests/card-address.cjs (set CHROME)'); process.exit(1); }

const css = path.join(__dirname, '..', 'resources', 'css');
const card = (id, text) => `<article class="ps-server-card" id="${id}" style="position:relative;width:300px"><button class="ps-server-open"><div class="ps-card-badges ps-identity-badges">
<span class="ps-badge is-strong ps-card-part-game"><span>Minecraft</span></span><span class="ps-badge ps-status ps-card-part-status offline"><i></i><span>Offline</span></span>
<span class="ps-badge ps-card-part-badge">${text}</span></div></button></article>`;
const page = `<!doctype html><html dir="DIR"><head><meta charset="utf-8">
<link rel="stylesheet" href="file://${css}/tokens.css"><link rel="stylesheet" href="file://${css}/components.css"><link rel="stylesheet" href="file://${css}/dashboard.css">
<style>*,::before,::after{box-sizing:border-box}</style></head>
<body><div class="ps"><div class="ps-server-grid">${card('long', 'test-modswars-with-a-long-name.voicenation.net')}${card('short', 'Paper 1.21.1')}</div></div><pre id="out"></pre>
<script>
  const look = (id) => {
    const card = document.getElementById(id), label = card.querySelector('.ps-card-part-badge'), s = getComputedStyle(label), a = card.getBoundingClientRect(), b = label.getBoundingClientRect();
    return { inside: b.left >= a.left && b.right <= a.right, cut: label.scrollWidth > label.clientWidth, dots: s.overflow === 'hidden' && s.textOverflow === 'ellipsis' && s.display === 'block', height: Math.round(b.height), beside: Math.round(card.querySelector('.ps-card-part-status').getBoundingClientRect().height) };
  };
  addEventListener('load', () => { document.getElementById('out').textContent = JSON.stringify({ long: look('long'), short: look('short') }); });
</script></body></html>`;
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'simplify-card-address-'));
let failures = 0;
const check = (name, ok, r) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' ' + JSON.stringify(r)}`); if (!ok) failures++; };
try {
  for (const direction of ['ltr', 'rtl']) {
    const file = path.join(dir, direction + '.html');
    fs.writeFileSync(file, page.replace('DIR', direction));
    const dom = execFileSync(chrome, ['--headless', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-background-networking', '--window-size=900,700', '--virtual-time-budget=3000', '--dump-dom', 'file://' + file], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], timeout: 60000 });
    const r = JSON.parse(((dom.match(/<pre id="out">([^<]*)<\/pre>/) || [])[1] || '{}').replace(/&quot;/g, '"'));
    check(`${direction}: a long address stays in its label and ends in "…"`, r.long?.inside && r.long.cut && r.long.dots, r);
    check(`${direction}: a short label shows whole and is as high as the status above it`, r.short?.inside && !r.short.cut && r.short.height === r.short.beside, r);
  }
} finally {
  fs.rmSync(dir, { recursive: true, force: true });
}
if (failures) process.exit(1);
