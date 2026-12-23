{{-- News from an add-on's page in the server menu: a number as it is, anything else (a new version) as a dot with its text. --}}
@if (($item['badge'] ?? '') !== '')
    @if (ctype_digit($item['badge']))
        <span class="ps-menu-count">{{ $item['badge'] }}</span>
    @else
        <span class="ps-menu-dot" role="img" data-tip="{{ $item['badge_tip'] ?: $item['badge'] }}" aria-label="{{ $item['badge_tip'] ?: $item['badge'] }}"></span>
    @endif
@endif
