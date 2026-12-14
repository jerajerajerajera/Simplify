{{-- admin › Health › Nodes: one row per node, as under Host health on the overview. Comes after what needs a fix, so on a
     phone those buttons stay in the window (audit host-phone-health). --}}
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
