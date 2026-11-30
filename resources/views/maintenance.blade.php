@php
    use Simplify\Core\Support\Assets;
    use Simplify\Core\WebApp\WebApp;

    $t = 'simplify::maintenance.';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ __($t.'page_title') }} - {{ $name }}</title>
    @if ($favicon = WebApp::favicon())
        <link rel="icon" href="{{ $favicon }}">
    @endif
    <link rel="stylesheet" href="{{ Assets::url('tokens.css') }}">
    <script>
        // The colour mode the panel uses for this browser: Simplify's choice, Filament's, else the device's.
        try {
            const choice = localStorage.getItem('pelicanSimplify.theme') || localStorage.getItem('filament:theme:mode') || 'system';
            const dark = choice === 'dark' || choice === 'oled' || (choice === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.classList.toggle('ps-oled', choice === 'oled');
        } catch {}
        @if ($livewire)
        // Livewire shows this answer in a frame over a page that was open: the whole tab shows the maintenance page instead.
        try { if (window.top !== window) window.top.location.reload(); } catch {}
        @endif
    </script>
    <style>
        html { color-scheme: light; }
        html.dark { color-scheme: dark; }
        body {
            margin: 0; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; box-sizing: border-box;
            padding: max(24px, env(safe-area-inset-top)) max(16px, env(safe-area-inset-right)) max(24px, env(safe-area-inset-bottom)) max(16px, env(safe-area-inset-left));
            background: var(--ps-bg); color: var(--ps-ink); font: var(--ps-text)/1.5 var(--ps-font);
        }
        .m-card {
            box-sizing: border-box; width: 100%; max-width: 420px; padding: 28px 24px; display: grid; gap: 12px; justify-items: center;
            text-align: center; background: var(--ps-surface); border: 1px solid var(--ps-line); border-radius: var(--ps-radius-xl);
        }
        .m-brand { font-weight: 800; font-size: var(--ps-text-lg); letter-spacing: -.01em; overflow-wrap: anywhere; }
        .m-icon {
            width: 48px; height: 48px; border-radius: var(--ps-radius-lg); display: grid; place-items: center;
            background: color-mix(in srgb, var(--ps-warn) 14%, transparent); color: var(--ps-warn);
        }
        .m-icon svg { width: 26px; height: 26px; }
        h1 { margin: 0; font-size: var(--ps-text-lg); text-wrap: balance; }
        p { margin: 0; color: var(--ps-muted); max-width: 34ch; overflow-wrap: anywhere; }
        .m-message { color: var(--ps-ink); white-space: pre-line; }
        .m-small { font-size: var(--ps-text-sm); }
        .m-count { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
        .m-count span {
            display: grid; gap: 2px; min-width: 58px; padding: 8px 6px; border-radius: var(--ps-radius); background: var(--ps-raised);
            font-size: var(--ps-text-xs); color: var(--ps-muted); text-transform: uppercase; letter-spacing: .06em;
        }
        .m-count b { font-size: var(--ps-text-xl); color: var(--ps-ink); font-variant-numeric: tabular-nums; letter-spacing: 0; }
        .m-link {
            font: inherit; font-size: 13px; color: var(--ps-ink); text-decoration: underline; text-underline-offset: 3px;
            background: none; border: 0; padding: 0; cursor: pointer;
        }
        form { display: inline; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
    <main class="m-card">
        <span class="m-brand">{{ $name }}</span>
        <span class="m-icon" aria-hidden="true">{{ svg('tabler-tools') }}</span>
        <h1>{{ __($t.'page_heading') }}</h1>
        <p class="m-message">{{ $message }}</p>

        @if ($until !== null)
            @if ($countdown && $until->isFuture())
                <div class="m-count" data-m-count role="timer">
                    <span><b data-m-part="h">00</b>{{ __($t.'hours') }}</span>
                    <span><b data-m-part="m">00</b>{{ __($t.'min') }}</span>
                    <span><b data-m-part="s">00</b>{{ __($t.'sec') }}</span>
                </div>
            @endif
            <p class="m-small" data-m-back @if ($until->isPast()) hidden @endif>
                {{-- The time in the browser's own time zone. --}}
                {!! str_replace('@time', '<time data-m-time datetime="'.e($until->toIso8601String()).'">'.e($until->format('H:i')).'</time>', e(__($t.'back_at', ['time' => '@time']))) !!}
                · {{ __($t.'reopens') }}
            </p>
            <p class="m-small" data-m-longer @if ($until->isFuture()) hidden @endif>{{ __($t.'longer') }}</p>
        @endif

        @if ($user !== null)
            <p class="m-small">
                {{ __($t.'signed_in', ['name' => $user->username ?? $user->email]) }}
                @if ($logout)
                    ·
                    <form method="POST" action="{{ $logout }}">
                        @csrf
                        <button type="submit" class="m-link">{{ __($t.'sign_out') }}</button>
                    </form>
                @endif
            </p>
        @elseif ($login)
            <p class="m-small"><a class="m-link" href="{{ $login }}">{{ __($t.'sign_in') }}</a></p>
        @endif
    </main>

    <script>
        (() => {
            const until = @js($until?->getTimestampMs());
            const time = document.querySelector('[data-m-time]');
            if (time) time.textContent = new Date(time.getAttribute('datetime')).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            const parts = Object.fromEntries([...document.querySelectorAll('[data-m-part]')].map((el) => [el.dataset.mPart, el]));
            const pad = (n) => String(n).padStart(2, '0');
            let ended = until !== null && until <= Date.now();
            const tick = () => {
                const left = until === null ? 0 : Math.max(0, Math.round((until - Date.now()) / 1000));
                if (parts.h) {
                    parts.h.textContent = pad(Math.floor(left / 3600));
                    parts.m.textContent = pad(Math.floor((left % 3600) / 60));
                    parts.s.textContent = pad(left % 60);
                }
                if (until !== null && left === 0 && !ended) {
                    ended = true;
                    check();
                    document.querySelector('[data-m-count]')?.setAttribute('hidden', '');
                    document.querySelector('[data-m-back]')?.setAttribute('hidden', '');
                    document.querySelector('[data-m-longer]')?.removeAttribute('hidden');
                }
            };
            // The panel opens again by itself: the page looks every half minute, and right at the expected end, and shows
            // the panel once it is open.
            async function check() {
                try {
                    const answer = await fetch(location.href, { method: 'HEAD', cache: 'no-store', credentials: 'same-origin' });
                    if (answer.status !== 503) location.reload();
                } catch {}
            }
            tick();
            setInterval(tick, 1000);
            setInterval(check, 30000);
        })();
    </script>
</body>
</html>
