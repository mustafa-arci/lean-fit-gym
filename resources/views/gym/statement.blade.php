<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Monthly progress · {{ $month->format('F Y') }}</title>
<style>
@page{margin:14mm}
body{font:10pt "DejaVu Sans",Arial,sans-serif;color:#29233b;margin:0}
header{border-top:4pt solid #653be3;padding-top:9pt;margin-bottom:14pt}h1{font-size:22pt;margin:4pt 0}h2{font-size:13pt;margin:0 0 6pt}p{margin:3pt 0}
.panel{margin-bottom:12pt}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:4pt;border-bottom:1px solid #eee9f3}th{background:#f5f1fb}
.chart-export{border:1px solid #ebe7f3;margin:6pt 0;padding:7pt;page-break-inside:avoid}
.chart-export img{width:100%;height:auto;display:block}
.empty{color:#625c72}
@media screen { body{max-width:720px;margin:20px auto;padding:16px} }
@media print { [data-print]{display:none} }
</style>
@if($browserPrint ?? false)<script src="/gym.js" defer></script>@endif
</head><body>
@if($browserPrint ?? false)<button type="button" data-print>Print or save as PDF</button>@endif
<header><strong>{{ $gym->name }}</strong><h1>Monthly progress statement</h1><p>{{ $member->name }} · {{ $month->format('F Y') }}</p></header>
@include('gym.statement-data')
<section class="panel"><h2>Weight and waist trends</h2><p>{{ $chart[0]['month'] }} – {{ $chart[11]['month'] }}</p>
@foreach(['weight'=>['Weight (kg)','#653be3'],'waist'=>['Waist (cm)','#0d766e']] as $key=>[$label,$color])
    <div class="chart-export"><strong>{{ $label }}</strong>
        @if(collect($chart)->whereNotNull($key)->isNotEmpty())
            <img alt="{{ $label }} by month" src="data:image/svg+xml;base64,{{ base64_encode(view('gym.chart-image',compact('chart','key','color'))->render()) }}">
        @else <p class="empty">No readings in this period.</p> @endif
    </div>
@endforeach
</section></body></html>
