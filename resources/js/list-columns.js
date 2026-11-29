/* Lists in columns (V67, simplify.css "Columns in line"): where a row of a list is one line, the whole list shares one
   set of columns and Pelican's column titles stand over them. Two things CSS cannot do are done here.
   1. A row puts its picture and its name first, whatever their place in Pelican's table. A title has no picture or
      badge to tell those columns by, so the first row tells which they are and their titles are marked.
   2. A text that is cut off in its column shows whole on hover (Simplify's own tooltip, core.js).
   Only in Simplify's lists (the Admin page, a server's pages, host mode's frame). */
(() => {
  if (window.SimplifyListColumns) return;
  window.SimplifyListColumns = true;
  const ours = () => document.documentElement.classList.contains('ps-frame') || !!document.querySelector('.ps-server-top, .ps-admin-top');
  const ROW = ':scope > tbody > .fi-ta-row:not(.fi-ta-group-header-row, .fi-ta-summary-row, .fi-ta-summary-header-row, .fi-ta-individual-search-row)';
  const buttons = (cell) => cell.classList.contains('fi-ta-actions-cell') || !!cell.querySelector('.fi-ta-actions');
  /** The same test as simplify.css has for a row's name: the first column with plain text. */
  const plain = (cell) => !cell.classList.contains('fi-ta-selection-cell') && !buttons(cell) && !cell.querySelector('img, .fi-badge, select, .fi-ta-icon');

  const mark = () => {
    if (!ours()) return;
    for (const table of document.querySelectorAll('.fi-ta-table')) {
      const titles = table.querySelector(':scope > thead > tr:last-child');
      const row = table.querySelector(ROW);
      if (!titles || !row) continue;
      const cells = [...row.children];
      const name = cells.findIndex(plain);
      [...titles.children].forEach((title, index) => {
        const cell = cells[index];
        const kind = index === name ? 'name' : cell && !buttons(cell) && cell.querySelector('img') ? 'picture' : '';
        if ((title.getAttribute('data-ps-col') || '') === kind) return;
        if (kind) title.setAttribute('data-ps-col', kind);
        else title.removeAttribute('data-ps-col');
      });
    }
  };

  // A cut-off text: the cell, or the title over it, gets Simplify's tooltip while it is cut and loses it when it fits.
  document.addEventListener('pointerover', (event) => {
    const cell = event.target instanceof Element ? event.target.closest('.fi-ta-table > tbody > .fi-ta-row > .fi-ta-cell, .fi-ta-table > thead > tr > th') : null;
    if (!cell || !ours() || buttons(cell)) return;
    const cut = [cell, ...cell.querySelectorAll('.fi-ta-text-item')].some((el) => el.scrollWidth > el.clientWidth + 1);
    if (cut) {
      cell.setAttribute('data-tip', cell.textContent.replace(/\s+/g, ' ').trim());
      cell.setAttribute('data-ps-cut', '');
    } else if (cell.hasAttribute('data-ps-cut')) {
      cell.removeAttribute('data-tip');
      cell.removeAttribute('data-ps-cut');
    }
  }, { capture: true, passive: true });

  let queued = 0;
  const queue = () => (queued ||= requestAnimationFrame(() => { queued = 0; mark(); }));
  // Livewire redraws a list in place (a sort, a search, the next page) and takes the marks along. wire:navigate puts
  // a new <body> in place, so every page that comes in is watched anew (K-B113).
  let observer = null;
  const start = () => {
    observer?.disconnect();
    observer = new MutationObserver(queue);
    observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-ps-col'] });
    mark();
  };
  document.addEventListener('livewire:navigated', start);
  if (document.readyState === 'loading') addEventListener('DOMContentLoaded', start);
  else start();
})();
