{{-- Email is one line in the admin menu: Pelican's page sends it, Simplify's sets how it looks. This switch stands on both;
     on Pelican's page only while its mail tab is open (the address says so, as the page draws its tabs itself). --}}
@php($pages = \Simplify\Core\Filament\Admin\Pages\Settings::class)
@php($mail = $pages::pelicanTabUrl('mail'))
<nav class="ps-segmented ps-page-tabs" aria-label="{{ __('simplify::menu.pages.email') }}" @if ($sending) x-data x-show="new URLSearchParams(location.search).get('tab') === new URL(@js($mail), location.origin).searchParams.get('tab')" x-cloak @endif>
    <a href="{{ $mail }}" wire:navigate @if ($sending) aria-current="page" @endif>{{ __('simplify::menu.email_sending') }}</a>
    <a href="{{ $pages::getUrl(['tab' => 'emails'], panel: 'admin') }}" wire:navigate @if (! $sending) aria-current="page" @endif>{{ __('simplify::menu.email_design') }}</a>
</nav>
