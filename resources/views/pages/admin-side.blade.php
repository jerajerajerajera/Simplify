@php($folding = array_values(array_diff(array_column($sections, 'key'), ['extensions'])))
@php($u = fn (string $key, array $values = []) => __('simplify::dashboard.ui.'.$key, $values))
{{-- The Admin page's menu (AdminSide, V52): the admin pages as a tree. It keeps its place while its links load the
     page next to it (wire:navigate), and its breadcrumb (All servers › group › page) is the page's title (Jeroen 3-11).
     On a computer the tree sits left of the page, both straight on the background as on the overview. On a phone the
     bottom bar's Admin opens it as a page of its own with Health at the bottom; the group in the breadcrumb, Admin
     again or a swipe from the left edge bring it back. --}}
<div class="ps server-active ps-admin-side" :class="{'menu-open': open, 'dark': dark}" x-data="{
        open: false,
        dark: window.SimplifyTheme?.dark() ?? document.documentElement.classList.contains('dark'),
        // The groups you opened stay open, on every page and next time (per browser).
        branches: (() => { try { return JSON.parse(localStorage.getItem('simplify-admin-open')) || {}; } catch { return {}; } })(),
        remember() { this.$watch('branches', (open) => { try { localStorage.setItem('simplify-admin-open', JSON.stringify(open)); } catch {} }); },
        here: '',
        path: '',
        crumb: null,
        // The page name in the breadcrumb opens the other pages of its group, for the groups that hold settings, in the
        // menu's own order; it took the place of the row of tabs over the settings (Jeroen 29-11).
        switcher: false,
        siblings() { return this.crumb?.page && !this.crumb.sub && ['look', 'website', 'connections', 'settings'].includes(this.crumb.key) ? this.pages.filter((page) => page[0] === this.crumb.key && page[2] && page[4] && page[7] === null) : []; },
        go(url) { this.switcher = false; window.Livewire?.navigate ? Livewire.navigate(url) : (location.href = url); },
        {{-- [group, page, address, group name, page name, icon, colour, name under the page]: an alias is another address of a page. --}}
        pages: @js(collect($sections)->flatMap(fn ($section) => [
            ...collect($section['pages'])->map(fn ($page) => [$section['key'], $page['key'] ?? '', $page['url'] ?? '', $section['label'], ! ($section['single'] ?? false) ? $page['label'] : '', $section['icon'], $section['color'], null]),
            ...collect($section['aliases'] ?? [])->map(fn ($alias) => [$section['key'], $alias['under'], $alias['url'], $section['label'], ! ($section['single'] ?? false) ? (string) (collect($section['pages'])->firstWhere('key', $alias['under'])['label'] ?? '') : '', $section['icon'], $section['color'], $alias['label']]),
        ])->values()),
        // Where you are; with `to`, where a click in the menu is taking you, so the menu and the breadcrumb answer at
        // once while that page loads (admin-loading.js shows the loading icon in the page's place).
        locate(slide = false, to = null) {
            const where = to ? new URL(to, location.href) : location;
            if (to && where.origin !== location.origin) return;
            // Simplify's settings without a tab in the address open on Appearance, whichever of their lines comes first.
            const settings = @js(parse_url(\Simplify\Core\Filament\Admin\Pages\Settings::getUrl(panel: 'admin'), PHP_URL_PATH));
            const bare = where.pathname.replace(/\/$/, '') === settings && !/[?&](tab|page|addon)=/.test(where.search);
            const at = bare ? settings + '?tab=appearance' : where.pathname + where.search;
            let best = ['', '', ''], length = -1;
            for (const page of this.pages) {
                if (!page[2]) continue;
                const url = new URL(page[2], location.origin), path = url.pathname.replace(/\/$/, '');
                const full = path + url.search;
                const score = at === full || (url.search && at.startsWith(full)) ? full.length + 1000 : (at === path || at.startsWith(path + '/') || at.startsWith(path + '?')) ? path.length : -1;
                if (score > length) { best = page; length = score; }
            }
            // A click that leaves the Admin pages (All servers, a server) keeps the menu as it is until that page is there.
            if (to && length < 0) return;
            this.path = where.pathname.replace(/\/$/, '');
            this.here = length < 0 ? '' : best[0] + '/' + best[1];
            if (best[0]) this.branches[best[0]] = true;
            // The breadcrumb: the group, its page, and on a page under it (an edit page) Pelican's own title.
            const title = to ? '' : document.querySelector('.fi-main .fi-header-heading')?.textContent.trim() ?? '';
            const exact = length >= 1000 || (best[2] && at.replace(/\/$/, '') === new URL(best[2], location.origin).pathname.replace(/\/$/, ''));
            this.switcher = false;
            // On a settings page that is a tab of its own page, the switcher stands for the page's own row of tabs; a page
            // under it (Setup done, an edit page) has no such row and no switcher.
            document.documentElement.classList.toggle('ps-crumb-tabs', length >= 0 && /[?&]tab=/.test(best[2])
                && this.path === new URL(best[2], location.origin).pathname.replace(/\/$/, ''));
            this.crumb = length < 0 ? (title ? { key: '', group: title, icon: 'shield', color: 'currentColor', page: '', sub: '' } : null)
                : { key: best[0], group: best[3], page: best[4], icon: best[5], color: best[6], sub: best[7] || (exact || title === best[4] || title === best[3] ? '' : title) };
            // Admin in the bottom bar comes with #menu: the menu as a page (phones). Livewire also sends navigated on the first load.
            // After a tap in the menu (navigated) the menu slides away over the page; on the first load it is just there.
            this.slide(where.hash === '#menu' && this.phone(), slide);
        },
        phone() { return matchMedia('(max-width: 600px)').matches; },
        // Every switch between the menu and the page slides on a phone, as an app does (sheet.js, Jeroen 4-11).
        slide(on, move = true) {
            if (on === this.open) return;
            const change = () => { this.open = on; return new Promise((done) => this.$nextTick(done)); };
            move && window.simplifyAdminSlide ? window.simplifyAdminSlide(on, change) : change();
        },
        // The panel's accent, as the header (AdminTop) has it, for New in the bottom bar and the menu.
        // At once, so New is never grey for a moment on a slow phone, and again when the header has a new colour (K-B165).
        accent() { const take = () => { const top = document.querySelector('.ps-admin-top'); if (!top) return; const css = getComputedStyle(top); for (const key of ['--ps-accent', '--ps-on-accent']) { const value = css.getPropertyValue(key).trim(); if (value) this.$root.style.setProperty(key, value); } }; take(); this.$nextTick(take); },
        // A swipe from the left edge to the right brings the menu back (phones; the menu is beside the page elsewhere).
        swipe() {
            let start = null;
            addEventListener('touchstart', (e) => { const t = e.touches[0]; start = !this.open && this.phone() && e.touches.length === 1 && t.clientX <= 24 ? [t.clientX, t.clientY] : null; }, { passive: true });
            addEventListener('touchend', (e) => { const t = e.changedTouches[0]; if (start && t.clientX - start[0] > 70 && Math.abs(t.clientY - start[1]) < t.clientX - start[0]) this.slide(true); start = null; }, { passive: true });
        },
        // The breadcrumb's width, so the page's own buttons on its row (simplify.css) start after it.
        crumbWidth() { const crumb = this.$root.querySelector('.ps-admin-crumb'); if (crumb) new ResizeObserver(() => document.documentElement.style.setProperty('--ps-crumb-w', crumb.offsetWidth + 'px')).observe(crumb); },
        // The group in the breadcrumb: on a phone back to the menu, on a computer its branch in the tree beside the page.
        group() { if (this.phone()) this.slide(true); else if (this.crumb?.key) this.branches[this.crumb.key] = true; },
        all() { return @js($folding).every((key) => this.branches[key]); },
        toggleAll() { const on = !this.all(); for (const key of @js($folding)) this.branches[key] = on; },
     }"
     x-init="locate(); remember(); swipe(); accent(); crumbWidth()" x-on:livewire:navigate.window="$event.defaultPrevented || locate(true, $event.detail?.url)" x-on:livewire:navigated.window="locate(true)" x-on:simplify:admin-menu.window="slide(!open)" x-on:simplify:theme.window="dark = $event.detail.dark; accent()" x-on:keydown.escape.window="slide(false)">
    <div class="ps-host-backdrop" x-show="open" x-cloak x-on:click="slide(false)"></div>
    {{-- Where you are, as the page's title: group › page. It starts at the group (Jeroen 30-11): the way back to your
         servers is the panel's name at the top and, on a phone, the bottom bar. --}}
    <nav class="ps-admin-crumb" aria-label="{{ $u('admin_sections') }}" x-show="crumb && !open" x-cloak>
        <button type="button" class="ps-admin-crumb-group" aria-controls="ps-admin-side" :aria-expanded="open" x-on:click.stop="group()" :class="{'is-last': !crumb?.page && !crumb?.sub}" :style="'--ps-tone: ' + (crumb?.color ?? 'currentColor')"><svg aria-hidden="true"><use :href="'#ps-' + (crumb?.icon ?? 'shield')"/></svg><span x-text="crumb?.group"></span></button>
        <template x-if="siblings().length > 1">
            <span class="ps-admin-crumb-part ps-admin-crumb-switch" x-on:click.outside="switcher = false" x-on:keydown.escape.stop="switcher = false">
                <svg class="ps-admin-crumb-sep" aria-hidden="true"><use href="#ps-chevron"/></svg>
                <button type="button" class="ps-admin-crumb-pick" :class="{'is-last': !crumb?.sub}" aria-haspopup="menu" :aria-expanded="switcher" x-on:click.stop="switcher = !switcher"><span x-text="crumb?.page"></span><svg aria-hidden="true"><use href="#ps-chevron-down"/></svg></button>
                <div class="ps-dropdown ps-admin-crumb-menu" role="menu" :aria-label="crumb?.group" x-show="switcher" x-cloak x-transition:enter="ps-t-in" x-transition:enter-start="ps-t-from" x-transition:leave="ps-t-out" x-transition:leave-end="ps-t-from">
                    <template x-for="page in siblings()" :key="page[1]">
                        <a class="ps-menu-item" role="menuitem" :href="page[2]" :aria-current="here === page[0] + '/' + page[1] ? 'page' : null" x-on:click.prevent="go(page[2])"><span x-text="page[4]"></span><svg class="ps-admin-crumb-check" aria-hidden="true" x-show="here === page[0] + '/' + page[1]"><use href="#ps-check"/></svg></a>
                    </template>
                </div>
            </span>
        </template>
        <template x-for="part in [siblings().length > 1 ? '' : crumb?.page, crumb?.sub].filter(Boolean)" :key="part">
            <span class="ps-admin-crumb-part"><svg class="ps-admin-crumb-sep" aria-hidden="true"><use href="#ps-chevron"/></svg><strong x-text="part"></strong></span>
        </template>
    </nav>
    <aside id="ps-admin-side" class="ps-host-side ps-side-menu" aria-label="{{ $u('admin_sections') }}">
        <div class="ps-host-side-scroll" wire:navigate:scroll>
            {{-- A section with one page opens it (AdminTree single); the others fold open and shut. Pelican plugins and Simplify add-ons stay a group, so a plugin shows its own name. --}}
            <nav class="ps-host-tree" aria-label="{{ $u('admin_sections') }}">
                @if (collect($sections)->contains(fn ($section) => ! ($section['single'] ?? false) && $section['key'] !== 'extensions'))
                <button type="button" class="ps-host-expand" x-on:click="toggleAll()" x-text="all() ? @js($u('collapse_all')) : @js($u('expand_all'))">{{ $u('expand_all') }}</button>
                @endif
                @foreach ($sections as $section)
                    <div @class(['ps-host-group', 'is-apart' => $section['apart'] ?? false]) wire:key="section-{{ $section['key'] }}" :class="{'is-open': branches[@js($section['key'])]}" style="--ps-tone: {{ $section['color'] }}">
                        @if ($section['single'] ?? false)
                            <a class="ps-host-group-head ps-side-menu-group" href="{{ $section['pages'][0]['url'] }}" wire:navigate :aria-current="here === @js($section['key'].'/'.($section['pages'][0]['key'] ?? '')) ? 'page' : null">
                                <svg class="ps-side-menu-icon" aria-hidden="true"><use href="#ps-{{ $section['icon'] }}"/></svg><span class="ps-side-menu-label">{{ $section['label'] }}</span>
                            </a>
                        @elseif ($section['key'] === 'extensions')
                            {{-- Pelican plugins: a heading with its plugins under it, never folded; past five, Show more (Jeroen 5-11). --}}
                            <div class="ps-host-group-head ps-side-menu-group is-heading">
                                <svg class="ps-side-menu-icon" aria-hidden="true"><use href="#ps-{{ $section['icon'] }}"/></svg><span class="ps-side-menu-label">{{ $section['label'] }}</span>
                            </div>
                            <div class="ps-host-branch is-list" x-data="{ more: @js(count($section['pages']) <= 5) }">
                                @foreach ($section['pages'] as $page)
                                    <a class="ps-host-leaf ps-side-menu-link" href="{{ $page['url'] }}" wire:navigate :aria-current="here === @js($section['key'].'/'.($page['key'] ?? '')) ? 'page' : null" @if ($loop->index >= 5) x-show="more || here === @js($section['key'].'/'.($page['key'] ?? ''))" x-cloak @endif>
                                        <span class="ps-side-menu-label">{{ $page['label'] }}</span>
                                    </a>
                                @endforeach
                                @if (count($section['pages']) > 5)
                                    <button type="button" class="ps-host-more" x-show="!more" x-on:click="more = true">{{ $u('show_more') }}</button>
                                @endif
                            </div>
                        @else
                            <button type="button" class="ps-host-group-head ps-side-menu-group" :aria-expanded="!!branches[@js($section['key'])]" x-on:click="branches[@js($section['key'])] = !branches[@js($section['key'])]">
                                <svg class="ps-side-menu-icon" aria-hidden="true"><use href="#ps-{{ $section['icon'] }}"/></svg><span class="ps-side-menu-label">{{ $section['label'] }}</span>
                                <svg class="ps-host-group-chevron" aria-hidden="true"><use href="#ps-chevron"/></svg>
                            </button>
                            <div class="ps-host-branch" x-show="branches[@js($section['key'])]" x-cloak>
                                @foreach ($section['pages'] as $page)
                                    <a class="ps-host-leaf ps-side-menu-link" href="{{ $page['url'] }}" wire:navigate :aria-current="here === @js($section['key'].'/'.($page['key'] ?? '')) ? 'page' : null">
                                        <span class="ps-side-menu-label">{{ $page['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </nav>
        </div>
        {{-- Health at the bottom: state, CPU and RAM (root admins), and one mark per health check of Pelican. --}}
        @if ($healthUrl !== null)
            <div class="ps-host-health-bar" :class="{'is-current': here.startsWith('health/')}">
                <a class="ps-host-health-open" href="{{ $healthUrl }}" wire:navigate>
                    <span class="ps-host-health-state"><svg class="ps-health-heart {{ $healthWord['state'] }}" aria-hidden="true"><use href="#ps-heart"/></svg><strong>{{ $healthWord['label'] !== '' ? $healthWord['label'] : $u('health') }}</strong>@if ($health !== [])<small>{{ $u('hosts_available', ['available' => $health['available'] ?? 0, 'count' => $health['hosts'] ?? 0]) }}</small>@endif</span>
                    @if ($health !== [])
                        <span class="ps-host-health-meters">
                            @foreach (['cpu' => is_numeric($health['cpu_percent'] ?? null) ? (float) $health['cpu_percent'] : null, 'ram' => ($health['memory_total'] ?? 0) > 0 ? 100 * $health['memory_used'] / $health['memory_total'] : null] as $kind => $percent)
                                <span><span>{{ $u($kind) }} <b>{{ $percent === null ? '—' : number_format($percent, 1).'%' }}</b></span><span class="ps-meter {{ $percent === null ? '' : \Simplify\Core\Health\HostHealth::loadState($percent) }}"><span style="width: {{ min(100, max(0, (int) $percent)) }}%"></span></span></span>
                            @endforeach
                        </span>
                    @endif
                </a>
                @if ($checks !== [])
                    <div class="ps-health-grid" role="group" aria-label="{{ $u('current_health_checks') }}">
                        @foreach ($checks as $check)
                            <a class="ps-health-check is-{{ $check['status'] }}" href="{{ $healthUrl }}" wire:navigate data-tip="{{ $check['label'].($check['status'] === 'ok' ? '' : ': '.($check['message'] ?: $check['status'])) }}" aria-label="{{ $check['label'].': '.$check['status'] }}">
                                <svg aria-hidden="true"><use href="#ps-{{ $check['status'] === 'ok' ? 'check' : 'alert' }}"/></svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </aside>
    {{-- Phones: the bottom bar, as on the overview; Admin opens the Admin menu as a page. --}}
    <nav class="ps-tabbar" aria-label="{{ $u('phone_navigation') }}">
        <a class="ps-tab" href="{{ $overviewUrl }}" wire:navigate><svg aria-hidden="true"><use href="#ps-grid"/></svg><span>{{ $u('servers') }}</span></a>
        @if ($create)
            <button type="button" class="ps-tab" x-on:click="open = false; $dispatch('simplify:create')"><span class="ps-tab-plus"><svg aria-hidden="true"><use href="#ps-plus"/></svg></span><span>{{ $u('new') }}</span></button>
        @endif
        <button type="button" class="ps-tab is-active" aria-current="page" aria-controls="ps-admin-side" :aria-expanded="open" x-on:click.stop="slide(true)"><svg aria-hidden="true"><use href="#ps-shield"/></svg><span>{{ $u('admin') }}</span></button>
    </nav>
</div>
