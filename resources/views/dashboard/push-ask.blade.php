{{-- The installed app asks once per device whether it may send notifications (checkPushAsk in dashboard.js): a sheet on a
     phone, a window on a computer. Closing it any way counts as "Not now"; the bell keeps a line to turn them on. --}}
<template x-teleport="body">
    <div class="ps-modal-layer ps-ui ps-push-ask" :class="{'dark': themeDark}" x-show="pushAsk" x-cloak x-transition:enter="ps-t-in" x-transition:enter-start="ps-t-from" x-transition:leave="ps-t-out" x-transition:leave-end="ps-t-from" :data-open="pushAsk" x-on:click.self="answerPushAsk(false)" x-on:keydown.escape.window="pushAsk && answerPushAsk(false)" :style="accentStyle('overview')">
        <section class="ps-modal is-sm" role="dialog" aria-modal="true" aria-labelledby="ps-push-ask-title" tabindex="-1" x-effect="pushAsk && $nextTick(() => $el.focus())">
            <header class="ps-modal-head"><h2 id="ps-push-ask-title">{{ __('simplify::push.ask_title') }}</h2></header>
            <div class="ps-modal-body">
                <p>{{ __('simplify::push.ask_text', ['name' => \Simplify\Core\WebApp\WebApp::name()]) }}</p>
                <ul>
                    <li><svg aria-hidden="true"><use href="#ps-message"/></svg><span><strong>{{ __('simplify::push.messages') }}</strong><small>{{ __('simplify::push.ask_messages') }}</small></span></li>
                    <li><svg aria-hidden="true"><use href="#ps-bell"/></svg><span><strong>{{ __('simplify::push.pelican') }}</strong><small>{{ __('simplify::push.ask_pelican') }}</small></span></li>
                    @if (user()?->isRootAdmin())
                        <li><svg aria-hidden="true"><use href="#ps-download"/></svg><span><strong>{{ __('simplify::push.updates') }}</strong><small>{{ __('simplify::push.ask_updates') }}</small></span></li>
                    @endif
                </ul>
                <p class="ps-push-ask-later">{{ __('simplify::push.ask_later') }}</p>
            </div>
            <footer class="ps-modal-foot">
                <button type="button" class="ps-btn" x-on:click="answerPushAsk(false)">{{ __('simplify::dashboard.ui.not_now') }}</button>
                <button type="button" class="ps-btn is-primary" x-on:click="answerPushAsk(true)">{{ __('simplify::push.turn_on') }}</button>
            </footer>
        </section>
    </div>
</template>
