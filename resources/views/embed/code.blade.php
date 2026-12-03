{{-- The code to paste into another website, with copy buttons and a preview of the saved list. --}}
@if ($show === null)
    <p class="se-muted">{{ __('simplify::embed.code.pick_first') }}</p>
@else
    @php($snippet = \Simplify\Core\Embed\Services\Snippet::make(url('/'), $show))
    @php($pageLink = \Simplify\Core\Embed\Services\Snippet::pageLink($show))
    <div class="se-code" x-data="{
        copied: null,
        async take(key, text) {
            try {
                await navigator.clipboard.writeText(text);
                this.copied = key;
            } catch (e) {
                const range = document.createRange();
                range.selectNodeContents(this.$refs[key]);
                getSelection().removeAllRanges();
                getSelection().addRange(range);
                this.copied = key + '-selected';
            }
            setTimeout(() => this.copied = null, 1800);
        },
    }">
        {{-- The page link goes to the status page's own address while /status on the panel is off, and is left out without one. --}}
        @php($snippet['page'] = $pageLink ?? '')
        @foreach ($pageLink === null ? ['script', 'iframe'] : ['script', 'iframe', 'page'] as $key)
            <div class="se-block">
                <div class="se-head">
                    <strong>{{ __('simplify::embed.code.'.$key) }}</strong>
                    <button type="button" class="s-btn s-btn-small" x-on:click="take({{ \Illuminate\Support\Js::from($key) }}, {{ \Illuminate\Support\Js::from($snippet[$key]) }})">
                        <x-filament::icon :icon="$key === 'page' ? 'tabler-link' : 'tabler-copy'" />
                        <span x-text="copied === {{ \Illuminate\Support\Js::from($key) }} ? {{ \Illuminate\Support\Js::from(__('simplify::embed.code.copied')) }} : (copied === {{ \Illuminate\Support\Js::from($key.'-selected') }} ? {{ \Illuminate\Support\Js::from(__('simplify::embed.code.selected')) }} : {{ \Illuminate\Support\Js::from(__('simplify::embed.code.'.($key === 'page' ? 'copy_link' : 'copy'))) }})">
                            {{ __('simplify::embed.code.'.($key === 'page' ? 'copy_link' : 'copy')) }}
                        </span>
                    </button>
                </div>
                <pre x-ref="{{ $key }}">{{ $snippet[$key] }}</pre>
                <p class="se-muted">
                    {{ __('simplify::embed.code.'.$key.'_help') }}
                    @if ($key === 'page')
                        <a href="{{ $snippet['page'] }}" target="_blank" rel="noopener" class="se-link">{{ __('simplify::embed.code.open') }}</a>
                    @endif
                </p>
            </div>
        @endforeach
        {{-- The preview loads only once it is on screen, so the page itself is ready at once, and is only as big as the cards (up to 420px tall). --}}
        <div class="se-block" x-data="{ shown: false }" x-intersect.once="shown = true">
            <strong>{{ __('simplify::embed.code.preview') }}</strong>
            <iframe
                x-bind:src="shown ? {{ \Illuminate\Support\Js::from(str_replace('page=1', 'page=0', \Simplify\Core\Embed\Services\Snippet::make(url('/'), $show)['page'])) }} : null"
                title="{{ __('simplify::embed.code.preview') }}"
                class="se-preview"
                x-on:load="const fit = () => { try { const doc = $el.contentDocument, host = doc.getElementById('simplify-servers'); $el.style.width = ''; const right = Math.max(0, ...[...(host?.shadowRoot ?? host)?.querySelectorAll('.card') ?? []].map((card) => card.getBoundingClientRect().right)); if (right) $el.style.width = Math.ceil(right + 2) + 'px'; $el.style.height = Math.min(420, Math.max(80, doc.body.scrollHeight)) + 'px' } catch {} }; fit(); try { new ResizeObserver(fit).observe($el.contentDocument.body) } catch {}"
            ></iframe>
        </div>
    </div>
@endif
<style>
    .se-code { display: grid; gap: 16px; }
    .se-block { display: grid; gap: 6px; }
    .se-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .se-code pre { margin: 0; padding: 10px 12px; border-radius: 8px; background: #0b0b0e; color: #e4e4e7; font: 12.5px/1.55 ui-monospace, Menlo, Consolas, monospace; white-space: pre-wrap; overflow-wrap: anywhere; }
    .se-muted { margin: 0; font-size: 13px; color: rgb(113 113 122); }
    .se-link { font-weight: 600; text-decoration: underline; }
    .se-preview { display: block; width: 100%; max-width: 100%; height: 420px; border: 0; background: transparent; color-scheme: normal; }
</style>
