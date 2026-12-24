{{-- Settings › Add-ons: every installed add-on with what it does and a button to its settings, and the add-ons not
     installed yet. Each add-on's settings are a leaf of their own under Simplify add-ons (stable check 13-12): with
     ?addon=<id> this place shows only that add-on, its explanation and its settings form (Addon::settingsForm). --}}
@php($rows = \Simplify\Core\Filament\Admin\Pages\Settings::addonRows())
@php($one = isset($only) ? collect($rows)->firstWhere('id', $only) : null)
<div class="s-addons">
    @if ($one)
        <div class="s-addon-page" wire:key="addon-page-{{ $one['id'] }}">
            @if ($one['description'] !== '')
                <div class="ps-about"><x-filament::icon icon="tabler-info-circle" /><div>{{ $one['description'] }}</div></div>
            @endif
            {{-- Enter in a field must not submit Simplify's own form around it. --}}
            <div class="s-addon-form" x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
                @livewire($one['form'], key('addon-form-'.$one['id']))
            </div>
        </div>
    @else
        @forelse ($rows as $addon)
            @php($to = \Simplify\Core\Filament\Admin\Pages\Settings::addonLeafUrl($addon))
            <div class="s-row s-addon-row" wire:key="addon-{{ $addon['id'] }}">
                <x-filament::icon :icon="$addon['icon']" class="s-row-icon" />
                <div class="s-row-text">
                    <span class="s-addon-name">{{ $addon['name'] }}</span>
                    @if ($addon['description'] !== '')
                        <span class="s-row-fix s-muted">{{ $addon['description'] }}</span>
                    @endif
                </div>
                @if ($to)
                    <a class="s-btn" href="{{ $to }}" wire:navigate>{{ __('simplify::settings.addons.open') }}</a>
                @endif
            </div>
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
    @endif
</div>
