@pushOnce('scripts')<script src="/trend.js" defer></script>@endPushOnce
@php($recorded = collect($chart)->whereNotNull('weight')->isNotEmpty())
@if($recorded)
<div data-trend>
    <script type="application/json">@json($chart)</script>
    <div class="panel-heading"><label>Month<select data-chart-month>@foreach($chart as $index=>$point)<option value="{{ $index }}">{{ $point['month'] }}</option>@endforeach</select></label></div>
    <div class="chart-grid">
        @foreach(['weight'=>['Weight','kg'],'waist'=>['Waist','cm']] as $key=>[$label,$unit])
            <div class="chart-block" data-series="{{ $key }}" data-unit="{{ $unit }}"><h3>{{ $label }} ({{ $unit }})</h3><output aria-live="polite"></output><canvas role="img" aria-label="{{ $label }} by month. Exact readings are available below."></canvas></div>
        @endforeach
    </div>
    <details class="chart-values"><summary>View monthly readings</summary><div class="table-wrap">
        <table><thead><tr><th>Month</th><th>Weight (kg)</th><th>Waist (cm)</th></tr></thead><tbody>
        @foreach($chart as $point)<tr><td>{{ $point['month'] }}</td><td>{{ $point['weight']===null?'—':number_format($point['weight'],2) }}</td><td>{{ $point['waist']===null?'—':number_format($point['waist'],2) }}</td></tr>@endforeach
        </tbody></table></div></details>
</div>
@else<p class="empty">No measurements recorded in this period.</p>@endif
