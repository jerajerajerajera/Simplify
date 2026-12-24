/* Phones: a row of a list keeps one button and ⋯ (Jeroen 5-11). With many buttons (Egg Updates gives an egg Test
   first and Update next to Pelican's Edit, Export and Duplicate) a row was wider than the screen, so the page slid
   sideways. On a phone a row with more than two buttons shows only its main one (a coloured one, such as Update) and
   ⋯; ⋯ opens a sheet with every button by its name, and a tap there presses the row's own button. Computers keep the
   row as it is. Only in Simplify's lists (the Admin page, a server's pages, host mode's frame).
   A row's Filament "Actions" group (Admin › Plugins: Enable, Disable, Uninstall…) is not one button: Filament 4 opens it
   on mousedown, under a trigger that is hidden here, so the sheet lists the group's own items instead, set apart by a
   line (K-B114).
   The ⋯ beside a page's title and in a list's toolbar (page.js, V73) opens the same list: SimplifyRowActions.open(). On a
   computer it is a menu under the button instead of a sheet. */
(() => {
  if (window.SimplifyRowActions) return;
  window.SimplifyRowActions = { open: (buttons, more, title = '') => openSheet(buttons, more, title), label: (el) => label(el) };
  const phone = matchMedia('(max-width: 600px)');
  const MAIN = /\bfi-color-(success|warning|danger|info)\b/;
  const words = () => window.simplifyRowText || {};
  const ours = () => document.documentElement.classList.contains('ps-frame') || !!document.querySelector('.ps-server-top, .ps-admin-top');

  const tooltip = (el) => el.getAttribute('x-tooltip')?.match(/content:\s*'((?:[^'\\]|\\.)*)'/)?.[1]?.replace(/\\'/g, "'") || '';
  const label = (el) => (el.getAttribute('aria-label') || el.getAttribute('title') || tooltip(el) || el.textContent || '').replace(/\s+/g, ' ').trim();
  /** A row's own buttons: links and buttons in its actions, not those inside a dropdown or a modal, nor ⋯ itself. */
  const actions = (box) => [...box.querySelectorAll(':scope :is(a, button)')]
    .filter((el) => !el.closest('.fi-dropdown-panel, .fi-modal') && !el.classList.contains('ps-row-more') && el.closest('.fi-ta-actions') === box);

  /** The trigger of a Filament dropdown (an ActionGroup): its items, one array per list; null for any other button. */
  const groupLists = (el) => {
    const dropdown = el.closest('.fi-dropdown-trigger')?.parentElement;
    if (!dropdown?.classList.contains('fi-dropdown')) return null;
    // A teleported panel (x-float.teleport) lives under <body>; Alpine keeps it as the dropdown's ref.
    const panel = dropdown._x_refs?.panel || dropdown.querySelector(':scope > .fi-dropdown-panel');
    if (!panel) return null;
    const lists = [...panel.querySelectorAll('.fi-dropdown-list')]
      .map((list) => [...list.querySelectorAll('.fi-dropdown-list-item')].filter((entry) => entry.closest('.fi-dropdown-list') === list))
      .filter((list) => list.length);
    return lists.length ? lists : null;
  };
  const closeSheet = (layer) => {
    if (!layer?.isConnected) return;
    const sheet = layer.querySelector('.ps-dropdown');
    sheet.classList.add('ps-t-out', 'ps-t-from');
    setTimeout(() => layer.remove(), 220);
  };
  const rowTitle = (box) => box.closest('.fi-ta-row')?.querySelector('.fi-ta-cell .fi-ta-text, .fi-ta-cell')?.textContent.replace(/\s+/g, ' ').trim() || '';
  /** On a computer: under ⋯, inside the window, and gone with a click beside it. */
  const place = (layer, sheet, more) => {
    const at = more.getBoundingClientRect();
    layer.classList.add('is-menu');
    sheet.style.top = Math.max(8, Math.min(at.bottom + 6, innerHeight - sheet.offsetHeight - 8)) + 'px';
    sheet.style.left = Math.max(8, Math.min(at.right - sheet.offsetWidth, innerWidth - sheet.offsetWidth - 8)) + 'px';
    more.setAttribute('aria-expanded', 'true');
    const beside = (event) => {
      if (layer.isConnected && (layer.contains(event.target) || more.contains(event.target))) return;
      closeSheet(layer);
      more.removeAttribute('aria-expanded');
      document.removeEventListener('pointerdown', beside, true);
    };
    document.addEventListener('pointerdown', beside, true);
  };
  const openSheet = (buttons, more, title) => {
    const own = document.querySelector('.ps-row-sheet');
    if (own && more.hasAttribute('aria-expanded')) {
      more.removeAttribute('aria-expanded');
      return closeSheet(own);
    }
    document.querySelectorAll('.ps-row-sheet').forEach((old) => old.remove());
    const layer = document.createElement('div');
    layer.className = 'ps ps-row-sheet' + (document.documentElement.classList.contains('dark') ? ' dark' : '');
    const sheet = document.createElement('div');
    sheet.className = 'ps-dropdown ps-row-sheet-menu ps-t-in ps-t-from';
    sheet.setAttribute('role', 'menu');
    if (title) {
      const head = document.createElement('strong');
      head.className = 'ps-dropdown-title';
      head.textContent = title;
      sheet.append(head);
    }
    const add = (action, name) => {
      const item = document.createElement('button');
      item.type = 'button';
      item.className = 'ps-menu-item' + (/\bfi-color-danger\b/.test(action.className) ? ' is-danger' : '');
      item.setAttribute('role', 'menuitem');
      item.disabled = action.disabled || action.getAttribute('aria-disabled') === 'true' || action.classList.contains('fi-disabled');
      const icon = action.querySelector('svg:not(.fi-loading-indicator)');
      if (icon) item.append(icon.cloneNode(true));
      const text = document.createElement('span');
      text.textContent = name;
      item.append(text);
      // The sheet goes at once: while it is open, sheet.js would take the button's press for a tap beside it.
      item.addEventListener('click', () => {
        layer.remove();
        if (action.tagName === 'FORM') action.requestSubmit();
        else action.click();
      });
      sheet.append(item);
    };
    const line = () => {
      if (sheet.lastElementChild?.classList.contains('ps-menu-item')) sheet.append(document.createElement('hr'));
    };
    for (const action of buttons) {
      const lists = groupLists(action);
      if (!lists) {
        add(action, label(action));
        continue;
      }
      for (const list of lists) {
        line();
        for (const entry of list) add(entry, label(entry.querySelector('.fi-dropdown-list-item-label') || entry));
      }
      line();
    }
    if (sheet.lastElementChild?.tagName === 'HR') sheet.lastElementChild.remove();
    // Escape (also what sheet.js sends for a tap beside the sheet or a swipe down) closes it; focus goes back to ⋯.
    sheet.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      closeSheet(layer);
      more.focus();
    });
    layer.append(sheet);
    document.body.append(layer);
    if (!phone.matches) place(layer, sheet, more);
    requestAnimationFrame(() => requestAnimationFrame(() => sheet.classList.remove('ps-t-from')));
    sheet.querySelector('.ps-menu-item')?.focus();
  };

  const moreButton = (box) => {
    const more = document.createElement('button');
    more.type = 'button';
    more.className = 'fi-icon-btn ps-row-more';
    more.setAttribute('aria-label', words().more || 'More actions');
    more.setAttribute('aria-haspopup', 'menu');
    more.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M11 12a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M18 12a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/></svg>';
    more.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      openSheet(actions(box), more, rowTitle(box));
    });
    return more;
  };

  const fold = () => {
    if (!ours()) return;
    for (const box of document.querySelectorAll('.fi-ta-row .fi-ta-actions')) {
      const own = actions(box);
      const many = phone.matches && own.length > 2;
      box.classList.toggle('ps-row-folded', many);
      own.forEach((el) => el.classList.remove('ps-row-main'));
      if (!many) continue;
      const main = own.find((el) => MAIN.test(el.className) && !el.disabled);
      main?.classList.add('ps-row-main');
      if (!box.querySelector(':scope > .ps-row-more, :scope .ps-row-more')) box.append(moreButton(box));
    }
  };
  let queued = 0;
  const queue = () => (queued ||= requestAnimationFrame(() => { queued = 0; fold(); }));
  // wire:navigate puts a new <body> in place, so every page that comes in is watched anew (K-B113).
  let observer = null;
  const start = () => {
    observer?.disconnect();
    observer = new MutationObserver(queue);
    observer.observe(document.body, { childList: true, subtree: true });
    fold();
  };
  phone.addEventListener?.('change', queue);
  document.addEventListener('livewire:navigated', start);
  if (document.readyState === 'loading') addEventListener('DOMContentLoaded', start);
  else start();
})();
