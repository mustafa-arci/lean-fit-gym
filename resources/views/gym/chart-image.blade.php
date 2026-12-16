@php
    $values = array_column($chart,$key);
    $readings = array_filter($values,fn($value)=>$value!==null);
    $low = min($readings)-.5;
    $high = max($readings)+.5;
    $x = fn($i)=>round(40+$i*474/11,2);
    $y = fn($v)=>round(12+($high-$v)*77/($high-$low),2);
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="530" height="110" viewBox="0 0 530 110">
@for($i=0;$i<=4;$i++)
    @php($tick = $low+($high-$low)*$i/4)
    <line x1="40" x2="514" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" stroke="#e8e3f1"/>
    <text x="34" y="{{ $y($tick)+3 }}" text-anchor="end" font-size="10" fill="#625c72">{{ round($tick,1) }}</text>
@endfor
@foreach($chart as $i=>$point)
    <text x="{{ $x($i) }}" y="103" text-anchor="middle" font-size="10" fill="#625c72">{{ $point['label'] }}</text>
    @if($values[$i]!==null)
        @if($i>0 && $values[$i-1]!==null)<line x1="{{ $x($i-1) }}" x2="{{ $x($i) }}" y1="{{ $y($values[$i-1]) }}" y2="{{ $y($values[$i]) }}" stroke="{{ $color }}" stroke-width="2"/>@endif
        <circle cx="{{ $x($i) }}" cy="{{ $y($values[$i]) }}" r="3" fill="{{ $color }}"/>
    @endif
@endforeach
</svg>
