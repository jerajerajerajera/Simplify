/* A click in the Admin menu answers at once (Jeroen 29-11). The menu's links load the page next to the menu
   (wire:navigate), and until that page was there nothing moved: the old page stood still, for seconds on a page that
   asks the nodes or the Hub. From the click until the new page is in, <html> carries ps-admin-loading: simplify.css
   takes the old page away and shows the loading icon in its place, and the menu (pages/admin-side.blade.php) marks
   the clicked page and puts it in the breadcrumb. Only where the Admin menu is; a leave that is stopped (unsaved
   changes, unsaved.js) changes nothing. */
(() => {
  if (window.SimplifyAdminLoading) return;
  window.SimplifyAdminLoading = true;
  const root = document.documentElement;
  let timer = 0;
  const done = () => {
    clearTimeout(timer);
    root.classList.remove('ps-admin-loading');
  };
  // On window, after the listeners on document: unsaved.js has then had its say (preventDefault) about this leave.
  window.addEventListener('livewire:navigate', (event) => {
    if (event.defaultPrevented || !document.querySelector('.ps-admin-side')) return;
    root.classList.add('ps-admin-loading');
    // A page that never comes (the connection dropped) must not leave an empty place for good.
    clearTimeout(timer);
    timer = setTimeout(done, 20000);
  });
  document.addEventListener('livewire:navigated', done);
  window.addEventListener('pageshow', done);
})();
