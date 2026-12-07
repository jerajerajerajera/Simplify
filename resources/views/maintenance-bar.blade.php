@php
    $t = 'simplify::maintenance.';
    $key = $until === null ? 'bar' : ($autoOff ? 'bar_auto' : 'bar_until');
    $time = $until === null ? '' : '<time datetime="'.e($until->toIso8601String()).'" x-data x-text="new Date($el.getAttribute(\'datetime\')).toLocaleTimeString([], { hour: \'2-digit\', minute: \'2-digit\' })">'.e($until->format('H:i')).'</time>';
@endphp

{{-- For root admins and roles with "bypass maintenance": the panel is closed for everyone else. --}}
<div class="ps-maintenance-bar mb-3" data-simplify-maintenance>
    <x-filament::callout icon="tabler-tools" color="warning">
        <x-slot name="heading">{!! str_replace('@time', $time, e(__($t.$key, ['time' => '@time']))) !!}</x-slot>

        @if ($settings)
            <x-slot name="controls">
                <form method="POST" action="{{ $settings }}">
                    @csrf
                    <x-filament::button type="submit" color="warning" size="sm">{{ __($t.'bar_link') }}</x-filament::button>
                </form>
            </x-slot>
        @endif
    </x-filament::callout>
</div>
