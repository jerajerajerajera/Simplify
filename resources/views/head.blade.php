<link rel="stylesheet" href="{{ \Simplify\Core\Support\Assets::url('tokens.css') }}">
<link rel="stylesheet" href="{{ \Simplify\Core\Support\Assets::url('simplify.css') }}">
<link rel="stylesheet" href="{{ \Simplify\Core\Support\Assets::url('page.css') }}">
<link rel="manifest" href="{{ route('simplify.manifest') }}">
<meta name="theme-color" media="(prefers-color-scheme: light)" content="{{ \Simplify\Core\WebApp\WebApp::LIGHT }}">
<meta name="theme-color" media="(prefers-color-scheme: dark)" content="{{ \Simplify\Core\WebApp\WebApp::DARK }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ \Simplify\Core\WebApp\WebApp::name() }}">
<link rel="apple-touch-icon" href="{{ \Simplify\Core\WebApp\WebApp::icon(180)[0] }}">
@if ($simplifyFavicon = \Simplify\Core\WebApp\WebApp::favicon())
{{-- The admin's own browser tab icon (Settings › Look) on every page, Pelican's too: it replaces the panel's own. --}}
<link rel="icon" href="{{ $simplifyFavicon }}" data-simplify-favicon>
<script>document.querySelectorAll('link[rel~="icon"]:not([data-simplify-favicon])').forEach((link) => link.remove());</script>
@endif
<script src="{{ \Simplify\Core\Support\Assets::url('pull.js') }}" defer></script>
<script src="{{ \Simplify\Core\Support\Assets::url('sheet.js') }}" defer></script>
<script>window.simplifyUnsavedText = @js([...__('simplify::js.unsaved'), 'cancel' => __('simplify::js.common.cancel')]);</script>
<script src="{{ \Simplify\Core\Support\Assets::url('unsaved.js') }}" defer></script>
<script>window.simplifySortText = @js(__('simplify::js.sort'));</script>
<script src="{{ \Simplify\Core\Support\Assets::url('sort.js') }}" defer></script>
<script>window.simplifyRowText = @js(__('simplify::js.row'));</script>
<script src="{{ \Simplify\Core\Support\Assets::url('row-actions.js') }}" defer></script>
<script src="{{ \Simplify\Core\Support\Assets::url('list-columns.js') }}" defer></script>
<script src="{{ \Simplify\Core\Support\Assets::url('page.js') }}" defer></script>
<script src="{{ \Simplify\Core\Support\Assets::url('admin-loading.js') }}" defer></script>
{{-- What this page says about its look, for the script below. A meta tag, because wire:navigate always takes the next page's. --}}
<meta name="simplify-look" content="{{ implode(' ', array_keys(array_filter(['panel-theme' => \Simplify\Core\Support\PanelTheme::active(), 'always-dark' => (bool) \Simplify\Core\Support\PanelSettings::get('always_dark')]))) }}">
<script>
    // Before paint on every page, so a page reached with wire:navigate has the same colours and font as after a refresh:
    // a theme plugin's palette (tokens.css .ps-panel-theme) and OLED (core.js). Grey Admin pages and a black overview after
    // going back and forth came from the overview setting the theme class later (Jeroen 5-11).
    // Always dark (Settings › Appearance): the dark look for everyone, OLED stays; the own choice is kept for when it is
    // turned off again, only Filament's keys follow (core.js hides the switches by html[data-ps-always-dark]).
    // In a block of its own: wire:navigate runs this script again in the same window when the next page's differs, and a
    // second const outside it is an error (K-B164).
    {
        const simplifyLook = () => {
            const root = document.documentElement;
            const says = (document.querySelector('meta[name="simplify-look"]')?.content || '').split(' ');
            const alwaysDark = says.includes('always-dark');
            root.classList.toggle('ps-panel-theme', says.includes('panel-theme'));
            root.toggleAttribute('data-ps-always-dark', alwaysDark);
            if (alwaysDark) root.classList.add('dark');
            try {
                let choice = localStorage.getItem('pelicanSimplify.theme');
                if (alwaysDark && choice !== 'oled') choice = 'dark';
                root.classList.toggle('ps-oled', choice === 'oled');
                // Filament 5 sets the class dark from its own key when Alpine starts; Simplify's choice wins (K-B98).
                if (['light', 'dark', 'oled', 'system'].includes(choice)) {
                    localStorage.setItem('filament:theme:mode', choice === 'oled' ? 'dark' : choice);
                    localStorage.setItem('theme', choice === 'oled' ? 'dark' : choice);
                }
            } catch {}
            if (window.SimplifyTheme) root.classList.toggle('dark', window.SimplifyTheme.dark());
            // A page inside host mode's frame drops Pelican's own menus; it keeps that through every link it follows.
            const frame = window.frameElement?.dataset;
            if (frame?.psFrame) {
                root.classList.add('ps-frame');
                root.dataset.psFrame = frame.psFrame;
                // Host mode lists the settings tabs in its tree, so the page leaves out its own tab menu.
                if (frame.psTree) root.dataset.psTree = '1';
            }
        };
        simplifyLook();
        // wire:navigate gives <html> the next page's own attributes, without the classes set here, and does not run a script
        // it already ran: a click in the menu took the theme's font and colours away until a refresh (K-B173). Set again
        // right after the swap, before paint, and once more when the page is ready.
        if (!window.simplifyLookWatch) {
            window.simplifyLookWatch = true;
            document.addEventListener('livewire:navigating', (event) => event.detail?.onSwap?.(simplifyLook));
            document.addEventListener('livewire:navigated', simplifyLook);
        }
    }
</script>
<script>
    try {
        if (window.frameElement?.dataset.psFrame) {
            // A page's search and buttons (Save on the settings too) go into host mode's title bar (frame.js).
            if (window.frameElement.dataset.psFrame === 'native') document.head.append(Object.assign(document.createElement('script'), { src: @js(\Simplify\Core\Support\Assets::url('frame.js')), defer: true }));
            // A Pelican settings tab inside Simplify's settings grows with its form: one scrollbar for the whole page.
            if (window.frameElement.dataset.psTab) {
                addEventListener('DOMContentLoaded', () => new ResizeObserver(() => (window.frameElement.style.height = Math.ceil(document.body.getBoundingClientRect().height) + 'px')).observe(document.body));
            }
        }
    } catch {}
    // The Admin page and the account pages (V52): Simplify's header, the admin menu beside, Pelican's page as a card
    // (simplify.css, html.ps-shell). The legacy panel (?simplify_legacy=1) shows them as Pelican does.
    @if (\Simplify\Core\Filament\Admin\AdminTop::here())
    if (!window.frameElement) document.documentElement.classList.add('ps-shell'@if (\Simplify\Core\Filament\Admin\AdminTop::menu()), 'ps-shell-menu'@endif);
    @else
    // Not in Simplify's frame (the legacy panel, K-B33): nothing of the frame may hide Pelican's top bar and sidebar.
    if (!window.frameElement) document.documentElement.classList.remove('ps-shell', 'ps-shell-menu');
    @endif
    // The page style (page.css, V73): every page inside Simplify's frame, a server's pages too; never the legacy panel,
    // Simplify's own overview or a popup's frame.
    document.documentElement.classList.toggle('ps-page', !window.frameElement && @js(\Simplify\Core\Filament\PageStyle::on()));
    // wire:navigate keeps <html> as it was: the page that came in says by its header and menu whether it is one.
    if (!window.simplifyShellWatch) {
        window.simplifyShellWatch = true;
        document.addEventListener('livewire:navigated', () => {
            if (window.frameElement) return;
            const root = document.documentElement;
            root.classList.toggle('ps-shell', !!document.querySelector('[x-persist="simplify-admin-top"]'));
            root.classList.toggle('ps-shell-menu', !!document.querySelector('[x-persist="simplify-admin-side"]'));
            root.classList.toggle('ps-page', !!document.querySelector('[x-persist="simplify-admin-top"], [x-persist^="simplify-server-"]'));
        });
    }
    if ('serviceWorker' in navigator && window.isSecureContext) {
        addEventListener('load', () => navigator.serviceWorker.register(@js(route('simplify.worker')), { scope: @js(\Simplify\Core\WebApp\WebApp::scope()) }).catch(() => {}));
    }
    // Simplify's own admin pages (settings, Health, the form pages, the end of the setup) get the height the window leaves them, so the page never scrolls:
    // the card scrolls inside (simplify.css). In host mode's frame the frame itself already has the window's height.
    // The end of the setup is one card in host mode too, so it fits there as well. The settings on a phone scroll with the page.
    // Once per window: wire:navigate runs this script again when the next page's head differs (overview ↔ Admin page).
    if (!window.simplifyFitWatch) {
        window.simplifyFitWatch = true;
        // Read again on every page: wire:navigate also goes between the overview and the Admin page (html.ps-shell).
        const fitCards = () => document.documentElement.matches('.ps-frame, .ps-shell') ? '.s-done' : '.s-settings-tabs.fi-vertical, .s-health, .s-fit, .s-done';
        let queued = 0;
        const fit = () => {
            queued = 0;
            for (const card of document.querySelectorAll(fitCards())) {
                card.style.removeProperty('--s-fit');
                // On a phone the settings' menu sits above the settings, so a fitted card would leave them a few lines: the page scrolls.
                if (innerWidth <= 600 && card.matches('.s-settings-tabs')) continue;
                const box = card.getBoundingClientRect();
                // In the Admin page's card (html.ps-shell) the card scrolls, not the page: fit what is left of the card (on a
                // low window that can be less than the page's usual minimum).
                const shell = card.closest('html.ps-shell:not(.ps-frame) .fi-layout > .fi-main-ctn');
                if (shell) {
                    const room = shell.getBoundingClientRect();
                    const tall = Math.max(160, Math.floor(room.bottom - box.top - (shell.scrollHeight - shell.scrollTop - (box.bottom - room.top))));
                    let fitted = tall;
                    card.style.setProperty('--s-fit', fitted + 'px');
                    // Whatever still grows with the card (its paddings, a page's minimum height) is taken off again.
                    for (let i = 0; i < 3; i++) {
                        const over = shell.scrollHeight - shell.clientHeight;
                        if (over <= 0 || fitted <= 160) break;
                        fitted = Math.max(160, fitted - over);
                        card.style.setProperty('--s-fit', fitted + 'px');
                    }
                    continue;
                }
                const below = document.documentElement.scrollHeight - (box.bottom + scrollY);
                const height = Math.max(320, Math.floor(innerHeight - (box.top + scrollY) - below));
                card.style.setProperty('--s-fit', height + 'px');
                // Whatever still grows with the page (a layout's minimum height, a footer pushed down) is taken off again.
                const over = document.documentElement.scrollHeight - innerHeight;
                if (over > 0) card.style.setProperty('--s-fit', Math.max(320, height - over) + 'px');
            }
        };
        const queue = () => (queued ||= requestAnimationFrame(fit));
        // A new card, or Livewire redrawing one without its height, measures again; wire:navigate brings a new body.
        const lost = (change) => change.type === 'attributes'
            ? change.target.matches(fitCards()) && !change.target.style.getPropertyValue('--s-fit')
            : [...change.addedNodes].some((node) => node.nodeType === 1 && (node.matches(fitCards()) || node.querySelector(fitCards())));
        const watch = new MutationObserver((changes) => changes.some(lost) && queue());
        const start = () => { queue(); watch.disconnect(); watch.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] }); };
        addEventListener('resize', queue);
        document.addEventListener('livewire:navigated', start);
        addEventListener('DOMContentLoaded', start);
        // Whatever comes later on a first visit with nothing cached (fonts, Livewire starting, Pelican's footer) changes
        // what is left under the card, without the page telling: measure again when they are there, and a few times
        // after the page loaded.
        document.addEventListener('livewire:initialized', queue);
        document.fonts?.ready.then(queue);
        addEventListener('load', () => [0, 300, 1000, 2500].forEach((ms) => setTimeout(queue, ms)));
    }
</script>
@if (\Simplify\Core\Support\PanelSettings::get('always_dark'))
{{-- Always dark: Pelican's own light/dark switch goes too. --}}
<style>.fi-theme-switcher { display: none !important; }</style>
@endif
