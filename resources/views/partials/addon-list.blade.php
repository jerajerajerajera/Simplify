{{-- Every add-on as a section that opens: first what it does, then its settings. An add-on that gives its settings
     as a form (Addon::settingsForm) shows it here; an older one links to its own settings page. --}}
<div class="s-addons">
    @forelse (\Simplify\Core\Filament\Admin\Pages\Settings::addonRows() as $addon)
        {{-- wire:ignore.self keeps a section open or closed while the page updates. --}}
        <details class="s-addon" wire:ignore.self wire:key="addon-{{ $addon['id'] }}" @if (request()->query('addon') === $addon['id']) open @endif>
            <summary class="s-addon-head">
                <x-filament::icon icon="tabler-chevron-right" class="s-addon-chevron" />
                <x-filament::icon :icon="$addon['icon']" class="s-row-icon" />
                <span class="s-addon-name">{{ $addon['name'] }}</span>
                @if ($addon['form'] || $addon['url'])
                    <span class="s-addon-tag">{{ __('simplify::settings.addons.open') }}</span>
                @endif
            </summary>
            <div class="s-addon-body">
                @if ($addon['description'] !== '')
                    <p class="s-muted">{{ $addon['description'] }}</p>
                @endif
                @if ($addon['form'])
                    {{-- Enter in a field must not submit Simplify's own form around it. --}}
                    <div class="s-addon-form" x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
                        @livewire($addon['form'], key('addon-form-'.$addon['id']))
                    </div>
                @elseif ($addon['url'])
                    <div><a class="s-btn" href="{{ $addon['url'] }}">{{ __('simplify::settings.addons.open') }}</a></div>
                @endif
            </div>
        </details>
    @empty
        <p class="s-muted">{{ __('simplify::settings.addons.none') }}</p>
    @endforelse
    {{-- Simplify's add-ons not installed yet, as in the setup's first step, so that list is not only in the setup (V68). --}}
    @php($catalog = \Simplify\Core\Addons\Catalog::all(app(\Simplify\Core\Addons\AddonRegistry::class)))
    @php($available = array_filter($catalog, fn (array $addon) => ! $addon['installed']))
    @if ($available)
        <div class="s-addons-available">
            <div class="s-addons-available-head">
                <span>{{ __('simplify::settings.addons.available') }}</span>
                <span class="s-muted">{{ __('simplify::setup.addons_count', ['installed' => count($catalog) - count($available), 'total' => count($catalog)]) }}</span>
            </div>
            @foreach ($available as $addon)
                <div class="s-row s-addon-offer" style="--s-tone: {{ $addon['tone'] }}" wire:key="available-{{ $addon['id'] }}">
                    <span class="s-addon-offer-icon"><x-filament::icon :icon="$addon['icon']" /></span>
                    <div class="s-row-text">
                        <span class="s-addon-name">{{ $addon['name'] }}</span>
                        <span class="s-row-fix s-muted">{{ $addon['description'] }}</span>
                    </div>
                    <a class="s-btn" href="{{ $addon['url'] }}" target="_blank" rel="noopener">{{ __('simplify::setup.hub') }} <x-filament::icon icon="tabler-external-link" /></a>
                </div>
            @endforeach
        </div>
    @endif
</div>
