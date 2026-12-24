{{-- The feed's address, while the feed is shared (What you share). --}}
<div>
    <strong>{{ __('simplify::embed.settings.feed') }}</strong>
    <p class="se-muted">{{ __('simplify::embed.settings.feed_help', ['url' => \Simplify\Core\Embed\Services\StatusAddress::pageUrl('feed.xml')]) }}</p>
</div>
