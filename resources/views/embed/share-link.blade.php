{{-- On every page that What you share touches: where the choice of what is shared stands (V75). Root admins only, as that page. --}}
@if (\Simplify\Core\Embed\Filament\EmbedSettings::canAccess())
    @php($page = \Simplify\Core\Support\MenuPath::to('website', 'website_share'))
    <div class="ps-about">
        <x-filament::icon icon="tabler-info-circle" />
        <div>{{ __('simplify::embed.share.link') }} <a href="{{ \Simplify\Core\Embed\Filament\EmbedSettings::getUrl(['part' => 'share'], panel: 'admin') }}">{{ $page }}</a></div>
    </div>
@endif
