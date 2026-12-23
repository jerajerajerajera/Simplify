{{-- Pages that share one item in the server menu (ServerMenu), as tabs above their pages. --}}
<nav class="ps-segmented ps-page-tabs" aria-label="{{ $label }}">
    @foreach ($tabs as $tab)
        <a href="{{ $tab['url'] }}" wire:navigate @if ($tab['active']) aria-current="page" @endif>{{ $tab['label'] }}</a>
    @endforeach
</nav>
