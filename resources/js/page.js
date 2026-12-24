/* One page style (V73, page.css): what CSS cannot tell by itself about a page inside Simplify's frame (html.ps-page).
   1. The buttons beside the title and in a list's toolbar: one main button, the others by name while there is room.
      Deleting, reordering and what does not fit go behind ⋯ (row-actions.js draws its menu); on a phone everything but
      the main one does. A list's own buttons stand beside the title too, as copies that press the list's button.
   2. The breadcrumb gives way in steps: its group keeps only the icon, then the steps in between go.
   3. Groups that are only a name until you open them (sign-in providers, a role's permissions) are tiles in a grid. The
      longest name on one line and the room there is decide how many stand beside each other; no room for two makes it
      one list, and on a phone it always is.
   4. Fields that stand under each other in one column keep a readable width.
   5. A sentence about the page that is no setting is marked, so it gets a box of its own at the top.
   Livewire redraws parts in place and drops marks it does not know: every redraw marks the page again, before it shows. */
(() => {
  if (window.SimplifyPage) return;
  window.SimplifyPage = true;
  const root = document.documentElement;
  const phone = matchMedia('(max-width: 600px)');
  const ours = () => root.classList.contains('ps-page');
  const shown = (el) => el.getClientRects().length > 0;
  const mark = (el, name, value) => {
    if (value === null) el.hasAttribute(name) && el.removeAttribute(name);
    else if (el.getAttribute(name) !== value) el.setAttribute(name, value);
  };

  // --- 1. Buttons ---------------------------------------------------------------------------------------------------
  // Read from what a button does, not from its text, which is translated.
  const MAIN = '[wire\\:click="save"], [wire\\:click="create"], [type="submit"], .s-save-button, [wire\\:click^="mountAction(\'create\'"], [wire\\:click^="mountAction(\'new_file\'"], [wire\\:click^="mountAction(\'invite\'"], a[href$="/create"]';
  const REORDER = '[wire\\:click^="toggleTableReordering"]';
  const BULK = '[x-show="getSelectedRecordsCount()"]';
  // Red in a list's bar is a button that cannot be used now (no room for another backup), not one that deletes.
  const quiet = (el) => el.matches(REORDER) || (el.classList.contains('fi-color-danger') && !el.closest('.fi-ta-header-toolbar > .fi-ta-actions > :not(.ps-page-tools)'));
  /** The buttons in a row of them: a wrapped one (Upload) by its wrapper; no dropdowns, no filter with a menu of its own, no bulk actions. */
  const tools = (box) => [...box.children].filter((el) => !el.matches('.ps-page-more, .ps-page-tools, .ps-filter, .fi-modal, .fi-dropdown, template, ' + BULK)
    && !el.matches('.fi-icon-btn:has(+ .fi-btn[class*="fi-labeled-from-"])') && (el.matches('a, button') || el.querySelector(':scope > :is(a, button)')));
  const press = (el) => (el.matches('a, button') ? el : el.querySelector(':scope > .fi-dropdown-trigger :is(a, button)') || el.querySelector(':scope > :is(a, button)'));
  const name = (el) => window.SimplifyRowActions?.label(press(el)) || '';

  const moreButton = (box, title) => {
    let more = box.querySelector(':scope > .ps-page-more');
    if (more) return more;
    more = document.createElement('button');
    more.type = 'button';
    more.className = 'fi-icon-btn ps-page-more';
    more.setAttribute('aria-label', window.simplifyRowText?.more || 'More actions');
    more.setAttribute('aria-haspopup', 'menu');
    more.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h.01M12 12h.01M19 12h.01"/></svg>';
    more.addEventListener('click', () => window.SimplifyRowActions?.open(folded(box).map(press), more, title()));
    box.append(more);
    return more;
  };
  const all = (box) => [...tools(box), ...(box.querySelector(':scope > .ps-page-tools')?.children || [])];
  const folded = (box) => [...all(box), ...[...box.children].filter((el) => el.matches('.fi-dropdown'))].filter((el) => el.dataset.psTool === 'folded');

  /** Marks the main button, and folds away what has no place: `room` in pixels for all of them, at most `most` by name. */
  const arrange = (box, room, most, title) => {
    const list = all(box);
    // Without a Save or a New the page's own blue button is the main one (Go to the panel, after the setup).
    const blue = list.filter((el) => press(el).matches('.fi-btn.fi-color-primary'));
    const main = list.findLast((el) => press(el).matches(MAIN) || el.dataset.psMain !== undefined) || (blue.length === 1 ? blue[0] : undefined);
    const gap = parseFloat(getComputedStyle(box).columnGap) || 8;
    const others = list.filter((el) => el !== main);
    const fixed = [...box.children].filter((el) => !list.includes(el) && !el.matches('.ps-page-more, .ps-page-tools') && shown(el));
    let left = room - [main, ...fixed].filter(Boolean).reduce((sum, el) => sum + el.offsetWidth + gap, 0);
    const folds = new Set(others.filter((el) => quiet(press(el))));
    const free = others.filter((el) => !folds.has(el));
    const width = free.reduce((sum, el) => sum + el.offsetWidth + gap, 0);
    // A lone button is worth more by its name than behind ⋯.
    if (!main && others.length === 1 && !quiet(press(others[0]))) folds.clear();
    else if (phone.matches) main || free.length > 1 ? free.forEach((el) => folds.add(el)) : null;
    else if (free.length > most || width > left - (folds.size ? 44 : 0)) {
      left -= 44;
      free.forEach((el, index) => {
        left -= el.offsetWidth + gap;
        if (index >= most || left < 0) folds.add(el);
      });
    }
    // Beside ⋯ a second menu of the page's own (Themes) only confuses: its choices go behind the same ⋯ (row-actions.js).
    const menus = [...box.children].filter((el) => el.matches('.fi-ac > .fi-dropdown'));
    for (const el of menus) mark(el, 'data-ps-tool', folds.size ? 'folded' : null);
    for (const el of list) mark(el, 'data-ps-tool', el === main ? 'main' : folds.has(el) ? 'folded' : 'named');
    if (folds.size) moreButton(box, title);
    else box.querySelector(':scope > .ps-page-more')?.remove();
  };

  /** The page's own list, not one inside a form, a tab or a relation manager: those keep their toolbar. */
  const mainTable = (page) => [...page.querySelectorAll('.fi-ta')].find((el) => !el.parentElement.closest('.fi-resource-relation-managers, .fi-resource-relation-manager, .fi-sc-tabs, .fi-section, .fi-modal, .fi-ta'));

  /** Copies of the buttons in `from`, put in the box `to()` gives; the real ones stay where Livewire put them, out of sight. */
  const lift = (from, holder, to) => {
    const sources = from ? tools(from) : [];
    let place = holder.querySelector('.ps-page-tools');
    if (from) mark(from, 'data-ps-lifted', sources.length ? '' : null);
    if (!sources.length) return void place?.remove();
    if (!place) {
      place = document.createElement('div');
      place.className = 'ps-page-tools';
      to().append(place);
    }
    const state = JSON.stringify(sources.map((el) => [name(el), press(el).disabled, press(el).className, press(el).matches(MAIN), press(el).getAttribute('href')]));
    if (place.psState === state) return;
    place.psState = state;
    place.replaceChildren(...sources.map((el) => {
      const source = press(el);
      // A link stays a link: it opens in a new tab, and Create server still opens as Simplify's popup (server.js).
      const link = source.matches('a[href]');
      const copy = document.createElement(link ? 'a' : 'button');
      if (link) copy.href = source.href;
      else copy.type = 'button';
      if (link && source.target) copy.target = source.target;
      copy.className = 'fi-icon-btn' + (quiet(source) ? ' fi-color-danger' : '');
      if (!link) copy.disabled = source.disabled || source.getAttribute('aria-disabled') === 'true';
      copy.setAttribute('aria-label', name(el));
      if (source.matches(MAIN)) copy.dataset.psMain = '';
      const icon = source.querySelector('svg:not(.fi-loading-indicator)');
      if (icon) copy.append(icon.cloneNode(true));
      copy.addEventListener('click', (event) => {
        if (link && (event.ctrlKey || event.metaKey || event.shiftKey)) return;
        event.preventDefault();
        source.click();
      });
      return copy;
    }));
  };
  const row = (parent, outer, inner, first) => {
    const holder = document.createElement('div');
    holder.className = outer;
    if (inner) holder.innerHTML = '<div class="' + inner + '"></div>';
    first ? parent.prepend(holder) : parent.append(holder);
    return inner ? holder.firstChild : holder;
  };

  // --- 2. Breadcrumb ------------------------------------------------------------------------------------------------
  const crumbWidth = (crumb) => [...crumb.children].filter(shown).reduce((sum, part) => sum + part.offsetWidth
    + [part, ...part.querySelectorAll('span, strong')].reduce((more, el) => Math.max(more, el.scrollWidth - el.clientWidth), 0) + 3, 8);
  const buttons = () => {
    const page = document.querySelector('.fi-main .fi-page');
    if (!page) return;
    const header = page.querySelector('.fi-header');
    const crumb = document.querySelector('.ps-admin-crumb');
    const shell = root.classList.contains('ps-shell');
    const HEAD = '.fi-header-actions-ctn .fi-ac';
    const bar = mainTable(page)?.querySelector('.fi-ta-header-toolbar');
    // In Admin a list's buttons stand beside the title; a server's page has no title, so there they start the list's bar.
    if (shell && header) lift(bar?.querySelector(':scope > .fi-ta-actions'), header, () => header.querySelector(HEAD) || row(header, 'fi-header-actions-ctn', 'fi-ac'));
    else if (bar && header) lift(header.querySelector(HEAD), bar, () => bar.querySelector(':scope > .fi-ta-actions') || row(bar, 'fi-ta-actions', '', true));
    const box = header?.querySelector(HEAD + ':not([data-ps-lifted])');
    const title = () => header?.querySelector('.fi-header-heading')?.textContent.trim() || '';
    if (box) {
      if (crumb && shown(crumb)) {
        mark(crumb, 'data-ps-room', null);
        root.style.removeProperty('--ps-crumb-max');
        const room = header.clientWidth;
        const wanted = crumbWidth(crumb);
        arrange(box, room - wanted - 16, 4, title);
        const taken = [...box.children].flatMap((el) => (el.matches('.ps-page-tools') ? [...el.children] : [el]))
          .filter((el) => shown(el) && el.dataset.psTool !== 'folded').reduce((sum, el) => sum + el.offsetWidth + 8, 0);
        const max = room - taken - 16;
        root.style.setProperty('--ps-crumb-max', Math.floor(max) + 'px');
        for (const step of ['icon', 'last']) if (crumbWidth(crumb) > max) mark(crumb, 'data-ps-room', step);
      } else arrange(box, header.clientWidth - 160, 4, title);
      root.style.setProperty('--ps-head-w', box.offsetWidth + 'px');
    } else {
      root.style.removeProperty('--ps-head-w');
      root.style.removeProperty('--ps-crumb-max');
      if (crumb) mark(crumb, 'data-ps-room', null);
    }
    for (const list of page.querySelectorAll('.fi-ta-header-toolbar > .fi-ta-actions:not([data-ps-lifted])')) {
      if (list.closest('.fi-modal') || !shown(list) || !all(list).length) continue;
      const rest = [...list.parentElement.children].filter((el) => el !== list && shown(el)).reduce((sum, el) => sum + Math.min(el.scrollWidth, 200) + 12, 0);
      arrange(list, list.parentElement.clientWidth - rest - 32, 2, title);
    }
  };

  // --- 3. Tiles -----------------------------------------------------------------------------------------------------
  const known = new WeakSet();
  const widths = new WeakMap();
  /** A group's name on one line, with its icon, count and arrow. */
  const natural = (section) => {
    const head = section.querySelector(':scope > .fi-section-header');
    const key = head.textContent + getComputedStyle(head).fontSize;
    if (widths.get(section)?.[0] === key) return widths.get(section)[1];
    const copy = head.cloneNode(true);
    copy.querySelector('.fi-section-header-description')?.remove();
    copy.setAttribute('x-ignore', '');
    copy.classList.add('ps-page-measure');
    head.after(copy);
    const width = Math.ceil(copy.getBoundingClientRect().width);
    copy.remove();
    widths.set(section, [key, width]);
    return width;
  };
  const tiles = () => {
    const grids = new Map();
    for (const section of document.querySelectorAll('.fi-main .fi-page-content .fi-section.fi-collapsible')) {
      if (section.closest('.fi-modal, .fi-fo-repeater')) continue;
      const cell = section.closest('.fi-grid-col');
      const grid = cell?.parentElement;
      if (!grid?.classList.contains('fi-grid')) continue;
      grids.has(grid) || grids.set(grid, new Map());
      grids.get(grid).set(cell, section);
    }
    for (const [grid, cells] of grids) {
      const children = [...grid.children].filter((el) => shown(el));
      const runs = [];
      children.forEach((cell, index) => {
        if (!cells.has(cell)) return;
        const last = runs.at(-1);
        last && last.at(-1) === children[index - 1] ? last.push(cell) : runs.push([cell]);
      });
      const groups = runs.filter((run) => run.length > 1 && (known.has(run[0]) || run.some((cell) => cells.get(cell).classList.contains('fi-collapsed'))));
      mark(grid, 'data-ps-tiles', groups.length ? '' : null);
      const inside = new Map();
      for (const run of groups) {
        run.forEach((cell) => known.add(cell));
        const sections = run.map((cell) => cells.get(cell));
        const told = sections.some((section) => section.querySelector(':scope > .fi-section-header .fi-section-header-description'));
        const widest = Math.max(told ? 300 : 0, ...sections.map(natural));
        const most = told || run.length === 2 ? 2 : run.length > 5 ? 4 : 3;
        const columns = phone.matches ? 1 : Math.max(1, Math.min(most, Math.floor((grid.clientWidth + 10) / (widest + 10))));
        run.forEach((cell, index) => inside.set(cell, columns > 1 ? String(columns)
          : 'list' + (index === 0 ? ' first' : '') + (index === run.length - 1 ? ' last' : '')));
      }
      for (const cell of grid.children) mark(cell, 'data-ps-tile', inside.get(cell) ?? null);
    }
  };

  // --- 4. One column ------------------------------------------------------------------------------------------------
  const columns = () => {
    const boxes = new Map();
    for (const field of document.querySelectorAll('.fi-main .fi-page-content .fi-fo-field')) {
      if (field.closest('.fi-modal, .fi-fo-repeater, .fi-ta') || field.parentElement.closest('.fi-fo-field') || !shown(field)) continue;
      const box = field.closest('.fi-section-content, .fi-fieldset, .fi-sc-tabs-tab, .fi-sc-wizard-step, .fi-page-content');
      boxes.has(box) || boxes.set(box, []);
      boxes.get(box).push(Math.round(field.getBoundingClientRect().left));
    }
    for (const [box, lefts] of boxes) mark(box, 'data-ps-column', box.clientWidth > 640 && Math.max(...lefts) - Math.min(...lefts) < 30 ? '' : null);
  };

  // --- 5. What only explains ------------------------------------------------------------------------------------------
  const FULL = /[.!?…。！？।։؟]\s*$/;
  /** A sentence about the page itself is a box of its own (page.css); a few words, such as "Not checked yet", a grey line. */
  const about = () => {
    const page = document.querySelector('.fi-main .fi-page');
    if (!page) return;
    const kind = (text) => (FULL.test(text) ? 'box' : text.trim() ? 'line' : null);
    for (const head of page.querySelectorAll('.fi-ta-header')) {
      const told = head.querySelector('.fi-ta-header-description');
      const more = [...head.querySelectorAll('input, button, a')].some(shown);
      mark(head, 'data-ps-about', told && !more && !head.querySelector('.fi-ta-header-heading')?.textContent.trim() ? kind(told.textContent) : null);
    }
    const under = page.querySelector('.fi-header-subheading');
    if (under) mark(under, 'data-ps-about', under.querySelector('.ps-about') ? 'own' : kind(under.textContent));
    // A group with the page's own name repeats the title: its name goes, and its text is about the page.
    const last = [...document.querySelectorAll('.ps-admin-crumb > :is(.ps-admin-crumb-group.is-last, .ps-admin-crumb-part:last-of-type) :is(span, strong)')].at(-1);
    const heading = page.querySelector('.fi-header-heading');
    const here = (last || (heading && shown(heading) ? heading : null))?.textContent.trim() || '';
    for (const section of page.querySelectorAll('.fi-page-content .fi-section')) {
      if (section.closest('.ps-about, .fi-modal, .ps') || section.parentElement.closest('.fi-section')) continue;
      const head = section.querySelector(':scope > .fi-section-header');
      const title = head?.querySelector('.fi-section-header-heading')?.textContent.trim() || '';
      const same = !!head && !section.classList.contains('fi-collapsible') && (title === '' || title === here);
      const text = head?.querySelector('.fi-section-header-description')?.textContent || '';
      const tools = !!head && [...head.querySelectorAll('input, button, a')].some((el) => shown(el) && !el.closest('.fi-section-header-description'));
      mark(section, 'data-ps-about', same ? (tools && text.trim() ? 'line' : kind(text)) || 'none' : null);
    }
  };
  /** The page you are on is in sight in the menu, also far down a long one. */
  const reveal = () => {
    const item = [...document.querySelectorAll('.ps-server-menu [aria-current="page"]')].findLast(shown);
    const menu = item?.closest('.ps-server-menu');
    if (menu) menu.scrollTop += Math.max(0, item.getBoundingClientRect().bottom - menu.getBoundingClientRect().bottom + 12);
  };

  const draw = () => {
    if (!ours()) return;
    about();
    buttons();
    tiles();
    columns();
  };
  let queued = 0;
  const later = () => (queued ||= requestAnimationFrame(() => { queued = 0; draw(); }));
  // wire:navigate puts a new <body> in place, so every page that comes in is watched anew (K-B113).
  let observer = null, sizes = null;
  const start = () => {
    observer?.disconnect();
    sizes?.disconnect();
    if (!ours()) return;
    draw();
    setTimeout(reveal, 60);
    observer = new MutationObserver(later);
    const main = document.querySelector('.fi-main');
    if (main) observer.observe(main, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-ps-tool', 'data-ps-lifted', 'data-ps-tile', 'data-ps-tiles', 'data-ps-column', 'data-ps-about', 'disabled'] });
    sizes = new ResizeObserver(later);
    for (const el of [main, document.querySelector('.ps-admin-crumb')]) el && sizes.observe(el);
  };
  phone.addEventListener?.('change', later);
  document.fonts?.ready.then(later);
  document.addEventListener('alpine:initialized', later);
  document.addEventListener('livewire:navigated', start);
  if (document.readyState === 'loading') addEventListener('DOMContentLoaded', start);
  else start();
})();
