{{--
    Pelican's Health page in Simplify's look (Simplify puts this file before Pelican's own view). The page class, its
    refresh button and its data stay Pelican's: $checkResults and $lastRanAt.
--}}
@php
    $results = collect($checkResults?->storedCheckResults ?? []);
    $bad = $results->filter(fn ($result) => in_array(strtolower((string) $result->status), \Simplify\Core\Health\HostHealth::ATTENTION, true));
    $good = $results->diffKeys($bad);
    $stale = $lastRanAt && $lastRanAt->diffInMinutes() > 5;
    $label = function ($result): string {
        $key = 'admin/health.results.'.preg_replace('/\s+/', '', mb_strtolower((string) $result->label)).'.label';

        return trans()->has($key) ? trans($key) : (string) $result->label;
    };
    $icons = [
        'cache' => 'tabler-stack-2', 'database' => 'tabler-database', 'debugmode' => 'tabler-bug', 'environment' => 'tabler-box',
        'nodeversions' => 'tabler-server-2', 'panelversion' => 'tabler-shield-check', 'queue' => 'tabler-list-details',
        'schedule' => 'tabler-clock', 'useddiskspace' => 'tabler-device-floppy',
    ];
    $icon = fn ($result) => $icons[preg_replace('/\s+/', '', mb_strtolower((string) $result->label))] ?? 'tabler-heartbeat';
    $text = fn ($result) => trim((string) ($result->notificationMessage ?: $result->shortSummary));
    $fix = \Simplify\Core\Health\HealthFix::class;
    // What Simplify needs from this server, the same list as the setup's first step (V68): all good folds up to one line.
    $system = \Simplify\Core\Support\SystemCheck::all();
    $missing = array_values(array_filter($system, fn (array $check) => ! $check['ok']));
    // Every node with its own CPU, RAM, storage and network, the same numbers as Host health on the overview.
    $host = \Simplify\Core\Health\HostHealth::snapshot();
    $limits = \Simplify\Core\Health\HostHealth::limits();
    $nodes = $host['nodes'] ?? [];
    $d = fn (string $key, array $values = []) => __('simplify::dashboard.dashboard.'.$key, $values);
    $metricNames = ['cpu' => $d('cpu'), 'memory' => $d('ram'), 'disk' => $d('storage')];
@endphp
<x-filament-panels::page>
    <div class="s-card s-health">
        @if ($nodes)
            <section class="s-health-nodes" aria-label="{{ __('simplify::dashboard.health.page.nodes') }}">
                <div class="s-health-sum">
                    <span @class(['s-health-dot', 'is-warn' => ($host['state'] ?? '') === 'warning' || ($host['state'] ?? '') === 'unavailable', 'is-bad' => ($host['state'] ?? '') === 'critical'])></span>
                    <span>{{ __('simplify::dashboard.health.page.nodes') }}</span>
                    <span class="s-health-sep" aria-hidden="true"></span>
                    <span>{{ trans_choice('simplify::js.dashboard.hosts_reporting', (int) ($host['hosts'] ?? 0), ['available' => (int) ($host['available'] ?? 0), 'count' => (int) ($host['hosts'] ?? 0)]) }}</span>
                    @isset($host['checked_at'])
                        <span class="s-health-when">{{ trans('admin/health.checked', ['time' => \Illuminate\Support\Carbon::createFromTimestamp((int) $host['checked_at'])->diffForHumans()]) }}</span>
                    @endisset
                </div>
                <div class="s-health-list">
                    @foreach ($nodes as $node)
                        @php($row = \Simplify\Core\Health\NodeRows::of($node, $limits))
                        @php($tone = ['critical' => 'bad', 'warning' => 'warn'][$node['state'] ?? ''] ?? ($row['reporting'] ? 'ok' : 'bad'))
                        <div class="s-health-node is-{{ $tone }}">
                            <span class="s-health-node-name">
                                <b title="{{ $node['name'] }}">{{ $node['name'] }}</b>
                                <span class="s-badge s-health-pill">{{ $node['label'] ?? '' }}</span>
                            </span>
                            @if ($row['reporting'])
                                @foreach ($row['metrics'] as $kind => $metric)
                                    <span class="s-health-metric">
                                        <span class="s-health-metric-top"><span>{{ $metricNames[$kind] }}</span><b>{{ $metric['value'] }}</b></span>
                                        <span class="s-health-meter is-{{ $metric['load'] ?: 'none' }}"><span style="width: {{ round($metric['percent'] ?? 0, 1) }}%"></span></span>
                                        @if ($metric['reserved'])
                                            <small class="s-health-reserved is-{{ $metric['reserved']['state'] }}">{{ $metric['reserved']['limit'] === null ? $d('reserved_no_limit', ['amount' => $metric['reserved']['amount']]) : $d('reserved_of', ['amount' => $metric['reserved']['amount'], 'limit' => $metric['reserved']['limit']]) }}</small>
                                        @endif
                                    </span>
                                @endforeach
                                <span class="s-health-metric">
                                    <span class="s-health-metric-top"><span>{{ $d('network') }}</span><b>{{ $row['rate'] }}</b></span>
                                    <small>{{ $d('used', ['amount' => $row['traffic']]) }}</small>
                                </span>
                            @else
                                <span class="s-health-node-silent">@if ($node['problem'] ?? null)<span class="s-health-node-problem">{{ $node['problem'] }}.</span> @endif{{ __('simplify::dashboard.health.page.node_back') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
        @if ($results->isEmpty())
            <p class="s-health-empty">{{ __('simplify::dashboard.health.page.not_run') }}</p>
        @else
            <div class="s-health-sum">
                @if ($bad->isNotEmpty())
                    <span class="s-health-dot is-bad"></span><span>{{ trans_choice('simplify::dashboard.health.page.attention', $bad->count(), ['count' => $bad->count()]) }}</span>
                    <span class="s-health-sep" aria-hidden="true"></span>
                @endif
                <span class="s-health-dot"></span><span>{{ __('simplify::dashboard.health.page.ok', ['count' => $good->count()]) }}</span>
                @if ($lastRanAt)
                    <span class="s-health-when @if ($stale) is-stale @endif">{{ trans('admin/health.checked', ['time' => $lastRanAt->diffForHumans()]) }}</span>
                @endif
            </div>

            @if ($bad->isNotEmpty())
                <div class="s-health-list">
                    @foreach ($bad as $result)
                        @php($action = $fix::for((string) $result->label))
                        <div class="s-health-row is-{{ strtolower((string) $result->status) === 'warning' ? 'warn' : 'bad' }}">
                            <span class="s-health-icon"><x-filament::icon :icon="$icon($result)" /></span>
                            <span class="s-health-text"><b>{{ $label($result) }}</b><small>{{ $text($result) }}</small></span>
                            @if ($action)
                                <a class="s-btn s-health-fix" href="{{ $action['url'] }}" @if ($action['external']) target="_blank" rel="noopener" @endif>{{ $action['label'] }}</a>
                            @endif
                            {{-- An add-on such as Explain puts its own button for this error here (ADDONS.md, Errors). --}}
                            <span class="s-health-actions">{{ \Filament\Support\Facades\FilamentView::renderHook('simplify::problem.actions', scopes: ['simplify-problem', 'simplify-problem:simplify:health:'.$fix::key((string) $result->label)]) }}</span>
                            <span class="s-badge s-health-pill">{{ __('simplify::dashboard.health.page.status.'.strtolower((string) $result->status)) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($good->isNotEmpty())
                @if ($bad->isNotEmpty())
                    <span class="s-health-label">{{ __('simplify::dashboard.health.page.all_good') }}</span>
                @endif
                <div class="s-health-grid">
                    @foreach ($good as $result)
                        <div class="s-health-row is-{{ strtolower((string) $result->status) === 'ok' ? 'ok' : 'skip' }}">
                            <span class="s-health-icon"><x-filament::icon :icon="$icon($result)" /></span>
                            <span class="s-health-text"><b>{{ $label($result) }}</b><small>{{ $text($result) }}</small></span>
                            <span class="s-badge s-badge-ok s-health-pill">{{ __('simplify::dashboard.health.page.status.'.strtolower((string) $result->status)) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        <details class="s-health-system" @if ($missing) open @endif>
            <summary class="s-health-sum">
                <x-filament::icon icon="tabler-chevron-right" class="s-health-chevron" />
                <span>{{ __('simplify::setup.checks.title') }}</span>
                <span class="s-health-sep" aria-hidden="true"></span>
                <span @class(['s-health-dot', 'is-bad' => $missing])></span>
                <span>{{ __($missing ? 'simplify::setup.checks.attention' : 'simplify::setup.checks.ready_all') }}</span>
                <span class="s-health-when">{{ __('simplify::setup.checks.passed', ['passed' => count($system) - count($missing), 'total' => count($system)]) }}</span>
            </summary>
            <div class="s-health-system-body">
                @if ($missing)
                    <div class="s-health-list">
                        @foreach ($missing as $check)
                            <div class="s-health-row is-warn">
                                <span class="s-health-icon"><x-filament::icon icon="tabler-alert-triangle" /></span>
                                <span class="s-health-text"><b>{{ $check['text'] }}</b>@if ($check['fix'] !== '')<small>{{ $check['fix'] }}</small>@endif @isset($check['code'])<code class="s-code">{{ $check['code'] }}</code>@endisset</span>
                                <span class="s-badge s-health-pill">{{ __('simplify::setup.checks.missing') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="s-health-grid">
                    @foreach ($system as $check)
                        @continue(! $check['ok'])
                        <div class="s-health-row is-ok">
                            <span class="s-health-icon"><x-filament::icon icon="tabler-circle-check" /></span>
                            <span class="s-health-text"><b title="{{ $check['text'] }}">{{ $check['text'] }}</b></span>
                        </div>
                    @endforeach
                </div>
            </div>
        </details>
    </div>
</x-filament-panels::page>
