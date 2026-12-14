{{-- The plugins that Update all or Update selected will update, in the order they go, with each version (PluginBatch). --}}
<ul class="ps-plugin-batch">
    @foreach ($rows as $row)
        <li><span>{{ $row['name'] }}</span><small>{{ $row['from'] }}@if ($row['to']) → {{ $row['to'] }}@endif</small></li>
    @endforeach
</ul>
