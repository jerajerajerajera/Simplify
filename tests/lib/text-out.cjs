// Text that sticks out of its box. Runs inside a page: `page.evaluate(textOut)` or pasted into a test page as
// `(${textOut})()`. Returns one line per text: which text, by how many pixels, out of which box.
//
// A box is an element people see the edge of (a border, a background, a shadow), one that clips, or a cell of a row
// or grid (leaving it means lying over the neighbour). Every piece of text
// must lie inside each box around it, up to the first pane that scrolls. Text that a box shortens with "…" counts as
// inside: that is the box doing its work.
const textOut = (opts = {}) => {
  const slackX = opts.slackX ?? 1.5, slackY = opts.slackY ?? 3, scope = opts.root ? document.querySelector(opts.root) : document.body;
  if (!scope) return [];
  const skip = opts.skip || 'script, style, noscript, svg, canvas, select, option, textarea, .xterm, .sr-only, .fi-sr-only, [x-cloak], [aria-hidden="true"], [inert]';
  const name = (el) => (el.id ? '#' + el.id : (typeof el.className === 'string' && el.className.trim() ? '.' + el.className.trim().split(/\s+/).slice(0, 3).join('.') : el.tagName.toLowerCase())).slice(0, 70);
  const seen = (el) => { if (el.checkVisibility && !el.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true })) return false; const shut = el.closest('details:not([open])'); if (shut && !el.closest('summary')) return false; for (let a = el; a && a.nodeType === 1; a = a.parentElement) { const c = getComputedStyle(a); if (c.display === 'none' || c.visibility === 'hidden' || c.opacity === '0') return false; } return true; };
  const alpha = (colour) => { const m = /rgba?\(([^)]+)\)/.exec(colour); if (!m) return colour && colour !== 'transparent' ? 1 : 0; const p = m[1].split(/[,/ ]+/).filter(Boolean); return p.length > 3 ? parseFloat(p[3]) : 1; };
  const edge = (cs) => ['Top', 'Right', 'Bottom', 'Left'].some((s) => parseFloat(cs['border' + s + 'Width']) > 0 && cs['border' + s + 'Style'] !== 'none' && alpha(cs['border' + s + 'Color']) > 0);
  const isBox = (cs) => edge(cs) || alpha(cs.backgroundColor) > 0 || cs.backgroundImage !== 'none' || cs.boxShadow !== 'none';
  const out = [], told = new Set();
  const walker = document.createTreeWalker(scope, NodeFilter.SHOW_TEXT);
  for (let node = walker.nextNode(); node; node = walker.nextNode()) {
    const value = node.nodeValue.replace(/\s+/g, ' ').trim();
    const parent = node.parentElement;
    if (!value || !parent || parent.closest(skip) || !seen(parent)) continue;
    const range = document.createRange(); range.selectNodeContents(node);
    const rects = [...range.getClientRects()].filter((r) => r.width > 0.5 && r.height > 0.5);
    if (!rects.length) continue;
    const t = { left: Math.min(...rects.map((r) => r.left)), right: Math.max(...rects.map((r) => r.right)), top: Math.min(...rects.map((r) => r.top)), bottom: Math.max(...rects.map((r) => r.bottom)) };
    let boxes = 0;
    for (let a = parent; a && a !== document.documentElement; a = a.parentElement) {
      const cs = getComputedStyle(a);
      // Placed on purpose (a badge on a corner, a tooltip, a ticker): its own box still counts, the boxes around it do not.
      const placed = /(absolute|fixed|sticky)/.test(cs.position) || cs.transform !== 'none' || cs.animationName !== 'none';
      const clipsX = cs.overflowX !== 'visible', clipsY = cs.overflowY !== 'visible';
      // A cell of a row or a grid is a box too, with or without an edge: text that leaves its cell lies over the next one.
      const cell = a.parentElement && /flex|grid/.test(getComputedStyle(a.parentElement).display) && cs.position !== 'absolute' && cs.position !== 'fixed';
      if (isBox(cs) || clipsX || clipsY || cell) {
        const b = a.getBoundingClientRect();
        // A box folded shut (a closed group, a sheet off the screen) shows none of its text.
        if ((clipsX && b.width < 4) || (clipsY && b.height < 4)) break;
        if (b.width >= 4 && b.height >= 4) {
          const scrollsX = /(auto|scroll)/.test(cs.overflowX), scrollsY = /(auto|scroll)/.test(cs.overflowY);
          const dots = cs.textOverflow === 'ellipsis' && clipsX, clamp = cs.webkitLineClamp !== 'none' && cs.webkitLineClamp !== '';
          const dx = scrollsX || dots ? 0 : Math.max(t.right - b.right, b.left - t.left), dy = scrollsY || clamp ? 0 : Math.max(t.bottom - b.bottom, b.top - t.top);
          // Cut with "…" is inside the box, but a label of which less than the share in opts.dots shows says nothing any more.
          if (dots && opts.dots && a.scrollWidth > a.clientWidth + 1 && a.clientWidth / a.scrollWidth < opts.dots && !told.has('…' + value)) { told.add('…' + value); out.push({ text: value.slice(0, 60), box: name(a), of: name(parent), px: Math.round(100 * a.clientWidth / a.scrollWidth), side: 'dots', hidden: true, boxW: Math.round(b.width), at: [Math.round(t.left), Math.round(t.top)] }); }
          if (dx > slackX || dy > slackY) {
            const key = name(a) + '|' + value.slice(0, 40);
            if (!told.has(key)) { told.add(key); out.push({ text: value.slice(0, 60), box: name(a), of: name(parent), px: Math.round(Math.max(dx, dy) * 10) / 10, side: dx > slackX ? 'x' : 'y', hidden: dx > slackX ? clipsX : clipsY, boxW: Math.round(b.width), at: [Math.round(t.left), Math.round(t.top)] }); }
            break;
          }
          if (scrollsX || scrollsY) break;
          // What a box cuts off (with "…", a line clamp or plainly) is not there for the boxes around it.
          if (clipsX) { t.left = Math.max(t.left, b.left); t.right = Math.min(t.right, b.right); }
          if (clipsY) { t.top = Math.max(t.top, b.top); t.bottom = Math.min(t.bottom, b.bottom); }
          if (t.right - t.left < 1 || t.bottom - t.top < 1) break;
          if (++boxes >= (opts.depth ?? 4)) break;
        }
      }
      if (placed) break;
    }
  }
  return out;
};
module.exports = { textOut };
