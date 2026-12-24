{{-- What you share (V75): details as rows, places as columns, a box where a place can show a detail. On a phone the
     places stand under each detail. Below it an example of what each place gets, drawn from the boxes as they are now;
     the state is detail => place => true or false (Sharing), saved with Save. --}}
@php($t = 'simplify::embed.share.')
@php($list = 'simplify::embed-list.')
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="se-share" x-data="{
        share: $wire.$entangle(@js($getStatePath())),
        tab: 'status',
        on(item, place) { return !! this.share?.[item]?.[place] && (! ['note', 'node'].includes(item) || !! this.share?.incidents?.[place]) },
        set(item, place, value) {
            this.share = { ...this.share, [item]: { ...this.share[item], [place]: value } };
            this.tab = place === 'web' && ['about', 'motd'].includes(item) ? 'api' : place;
        },
        defaults() { this.share = @js($defaults) },
        title(place) { return this.on('node', place) ? @js(__($list.'node_down', ['name' => 'nl-02'])) : @js(__($list.'machine_down')) },
        text(place) {
            return [@js(__($list.'alert_down_body', ['time' => '15:42'])), @js(__($list.'machine_servers', ['names' => 'Creative, Survival'])),
                this.on('note', place) ? @js(__($t.'sample_note')) : ''].filter(Boolean).join(' ');
        },
        detail(place, online) {
            return ['Minecraft', this.on('version', place) ? 'Paper 1.21.4' : '', online && this.on('players', place) ? @js(__($list.'players', ['count' => 12, 'max' => 40])) : ''].filter(Boolean).join(' · ');
        },
        api() {
            const is = (item, value) => this.on(item, 'web') ? value : null;
            return JSON.stringify({
                servers: [{ id: 'a1b2c3d4', name: 'Lobby', game: 'Minecraft', state: 'online', players: is('players', 12), max_players: is('players', 40), software: is('version', 'Paper'), version: is('version', '1.21.4'),
                    modpack: is('modpack', { name: 'Example Pack', version: '1.8.4' }), address: is('join', 'lobby.example.com'), uptime: is('uptime', { percent: 99.8 }), description: is('about', '…'), motd: is('motd', '…') }],
                incidents: this.on('incidents', 'web') ? [{ name: 'Creative, Survival', node: is('node', 'nl-02'), note: this.on('note', 'web') ? @js(__($t.'sample_note')) : null }] : [],
                upcoming: this.on('upcoming', 'web') ? [{ name: 'Lobby', action: 'restart' }] : [],
            }, null, 2);
        },
    }">
        <div class="se-share-top">
            <p>{{ __($t.'intro') }}</p>
            <button type="button" class="s-btn s-btn-small" x-on:click="defaults()">{{ __($t.'defaults') }}</button>
        </div>
        <p class="se-muted">{{ __($t.'always', ['page' => \Simplify\Core\Support\MenuPath::to('website', 'website_servers')]) }}</p>
        <table class="se-share-table">
            <thead>
                <tr>
                    <th scope="col">{{ __($t.'detail') }}</th>
                    @foreach ($places as $place)
                        <th scope="col">
                            {{ $place['label'] }}
                            @if (isset($place['url']))
                                <a href="{{ $place['url'] }}">{{ $place['help'] }}</a>
                            @elseif ($place['help'] !== '')
                                <small>{{ $place['help'] }}</small>
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            @foreach ($groups as $group)
                <tbody>
                    <tr class="se-share-group"><th colspan="{{ count($places) + 1 }}" scope="rowgroup">{{ $group['label'] }}</th></tr>
                    @foreach ($group['rows'] as $row)
                        <tr class="se-share-row">
                            <th scope="row">{{ $row['label'] }}@if ($row['help'] !== '')<small>{{ $row['help'] }}</small>@endif</th>
                            @foreach ($places as $key => $place)
                                @if (in_array($key, $row['places'], true))
                                    <td>
                                        <label>
                                            <input type="checkbox" class="fi-checkbox-input" data-share="{{ $row['key'] }}.{{ $key }}" aria-label="{{ $row['label'] }}: {{ $place['label'] }}"
                                                @if (in_array($row['key'], \Simplify\Core\Embed\Services\Sharing::OF_INCIDENT, true)) x-bind:disabled="! share?.incidents?.[@js($key)]" @endif
                                                x-bind:checked="!! share?.[@js($row['key'])]?.[@js($key)]"
                                                x-on:change="set(@js($row['key']), @js($key), $event.target.checked)">
                                            <span>{{ $place['label'] }}</span>
                                        </label>
                                    </td>
                                @else
                                    <td class="is-none"></td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
        <p class="se-muted se-share-nobox">{{ __($t.'no_box') }}</p>

        <section class="se-share-example">
            <h3>{{ __($t.'preview') }}</h3>
            <p class="se-muted">{{ __($t.'preview_help') }}</p>
            <div class="se-share-tabs">
                @foreach ($places as $key => $place)
                    <button type="button" class="s-btn s-btn-small" x-bind:class="tab === @js($key) && 'is-on'" x-bind:aria-pressed="tab === @js($key)" x-on:click="tab = @js($key)">{{ $place['label'] }}</button>
                    @if ($key === \Simplify\Core\Embed\Services\Sharing::WEB)
                        <button type="button" class="s-btn s-btn-small" x-bind:class="tab === 'api' && 'is-on'" x-bind:aria-pressed="tab === 'api'" x-on:click="tab = 'api'">API</button>
                    @endif
                @endforeach
            </div>
            @foreach (['web', 'status'] as $place)
                <div class="se-share-out" x-show="tab === @js($place)" @if ($place !== 'status') x-cloak @endif>
                    @if ($place === 'status')
                        <div class="se-share-box is-bad" x-show="on('incidents', 'status')"><b x-text="title('status')"></b><span x-text="text('status')"></span></div>
                    @endif
                    @foreach (['Survival' => false, 'Lobby' => true] as $name => $online)
                        <div class="se-share-box">
                            <div class="se-share-line"><b>{{ $name }}</b><span class="{{ $online ? 'is-up' : 'is-down' }}">{{ __($list.($online ? 'online' : 'offline')) }}</span></div>
                            <span x-text="detail(@js($place), @js($online))"></span>
                            <span x-show="on('modpack', @js($place))">Example Pack 1.8.4</span>
                            <code x-show="on('join', @js($place))">{{ strtolower($name) }}.example.com</code>
                            <span x-show="on('uptime', @js($place))">{{ __($list.'uptime', ['percent' => $online ? '100%' : '99.2%']) }}</span>
                        </div>
                    @endforeach
                    @if ($place === 'status')
                        <div class="se-share-box" x-show="on('upcoming', 'status')"><b>{{ __($list.'upcoming') }}</b><span>{{ __($list.'restart') }} · Lobby · 04:00</span></div>
                    @endif
                </div>
            @endforeach
            <pre class="se-share-out" x-show="tab === 'api'" x-cloak x-text="api()"></pre>
            @foreach (array_diff(array_keys($places), ['web', 'status']) as $place)
                <div class="se-share-out" x-show="tab === @js($place)" x-cloak>
                    <div class="se-share-box is-bad" x-show="on('incidents', @js($place))"><b x-text="title(@js($place))"></b><span x-text="text(@js($place))"></span></div>
                    <p class="se-muted" x-show="! on('incidents', @js($place))">{{ __($t.'nothing') }}</p>
                </div>
            @endforeach
        </section>

        <section class="se-share-example">
            <h3>{{ __($t.'also') }}</h3>
            <ul>
                @foreach ($also as $one)
                    <li>{{ $one['text'] }}@if ($one['url'] !== '') <a href="{{ $one['url'] }}" class="se-link">{{ __('simplify::menu.areas.settings') }}</a>@endif</li>
                @endforeach
            </ul>
        </section>
    </div>
</x-dynamic-component>
<style>
    .se-share { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; }
    .se-share p { margin: 0; }
    .se-share .se-muted, .se-share small { color: var(--s-muted); font-size: 13px; }
    .se-share-top { display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: flex-start; justify-content: space-between; }
    .se-share-top p { flex: 1 1 320px; max-width: 88ch; }
    .se-share-table { width: 100%; border-collapse: collapse; }
    .se-share-table thead th { width: 112px; padding: 4px 8px 8px; font-size: 13px; font-weight: 600; text-align: center; vertical-align: bottom; border-bottom: 1px solid var(--s-line); }
    .se-share-table thead th:first-child { width: auto; padding-inline-start: 0; text-align: start; }
    .se-share-table thead :is(small, a) { display: block; font-size: 12px; font-weight: 400; }
    .se-share-table thead a { text-decoration: underline; }
    .se-share-group th { padding: 18px 0 6px; font-size: 14px; font-weight: 600; text-align: start; border-bottom: 1px solid var(--s-line); }
    .se-share-row th { padding: 8px 12px 8px 0; font-weight: 500; text-align: start; overflow-wrap: anywhere; }
    [dir="rtl"] .se-share-row th { padding: 8px 0 8px 12px; }
    .se-share-row th small { display: block; font-weight: 400; max-width: 60ch; }
    .se-share-row + .se-share-row > * { border-top: 1px solid var(--s-line); }
    .se-share-row label { display: grid; place-items: center; min-height: 44px; cursor: pointer; }
    .se-share-row label:has(:disabled) { opacity: .45; cursor: default; }
    .se-share-row label span { display: none; }
    .se-share-example { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; margin-top: 12px; }
    .se-share-example h3 { margin: 0; padding-bottom: 6px; font-size: 14px; font-weight: 600; border-bottom: 1px solid var(--s-line); }
    .se-share-example ul { display: grid; gap: 4px; margin: 0; padding-inline-start: 18px; list-style: disc; font-size: 14px; }
    .se-share-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
    .se-share-tabs .is-on { background: var(--s-accent); color: var(--ps-on-accent, #fff); border-color: transparent; }
    .se-share-out { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; }
    .se-share-box { display: grid; gap: 2px; padding: 10px 14px; border: 1px solid var(--s-line); border-radius: 10px; font-size: 13px; overflow-wrap: anywhere; }
    .se-share-box b { font-size: 14px; font-weight: 600; }
    .se-share-box.is-bad { border-color: var(--ps-danger, #dc2626); }
    .se-share-box.is-bad b, .se-share-box .is-down { color: var(--ps-danger, #dc2626); }
    .se-share-box .is-up { color: var(--ps-ok, #15803d); }
    .se-share-box .is-up, .se-share-box .is-down { font-weight: 600; }
    .se-share-line { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; }
    pre.se-share-out { margin: 0; padding: 10px 14px; border: 1px solid var(--s-line); border-radius: 10px; font: 12.5px/1.55 ui-monospace, Menlo, Consolas, monospace; white-space: pre-wrap; overflow-wrap: anywhere; }
    .se-share [x-cloak] { display: none; }
    @media (max-width: 700px) {
        .se-share-table, .se-share-table tbody, .se-share-group, .se-share-group th, .se-share-row th { display: block; }
        .se-share-table thead, .se-share-row td.is-none, .se-share-nobox { display: none; }
        .se-share-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 12px; padding: 10px 0; }
        .se-share-row th, [dir="rtl"] .se-share-row th { grid-column: 1 / -1; padding: 0 0 2px; }
        .se-share-row + .se-share-row { border-top: 1px solid var(--s-line); }
        .se-share-row + .se-share-row > * { border-top: 0; }
        .se-share-row label { display: flex; gap: 10px; align-items: center; }
        .se-share-row label span { display: inline; min-width: 0; font-size: 14px; overflow-wrap: anywhere; }
    }
</style>
