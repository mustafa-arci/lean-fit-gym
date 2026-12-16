@php
    $weightChange = $current && $previous ? round($current->weight - $previous->weight, 2) : null;
    $waistChange = $current?->waist !== null && $previous?->waist !== null ? round($current->waist - $previous->waist, 2) : null;
    $read = fn($value,$unit) => $value === null ? '—' : number_format($value,2).' '.$unit;
    $change = fn($value,$unit) => $value === null ? '—' : ($value > 0 ? '+' : '').number_format($value,2).' '.$unit;
@endphp
<section class="panel">
    <div class="panel-heading"><div><h2>Monthly summary</h2>@if($previous)<p>Change compared with {{ \Illuminate\Support\Carbon::parse($previous->month)->format('F Y') }}</p>@endif</div></div>
    <div class="table-wrap"><table><tbody>
        <tr><th>Weight</th><td>{{ $read($current?->weight,'kg') }}</td><th>Weight change</th><td>{{ $change($weightChange,'kg') }}</td></tr>
        <tr><th>Waist</th><td>{{ $read($current?->waist,'cm') }}</td><th>Waist change</th><td>{{ $change($waistChange,'cm') }}</td></tr>
        <tr><th>Height</th><td>{{ $read($current?->height,'cm') }}</td>@if($visits!==null)<th>Check-ins</th><td>{{ $visits }}</td>@else<td colspan="2"></td>@endif</tr>
    </tbody></table></div>
    @if($current?->notes)<p class="empty"><strong>Progress notes</strong><br>{{ $current->notes }}</p>@endif
</section>
@if($payments!==null)
<section class="panel">
    <div class="panel-heading"><h2>Payment statement</h2><strong>{{ $money($payments->sum('amount')) }}</strong></div>
    <div class="table-wrap"><table><thead><tr><th>Paid on</th><th>Method</th><th>Amount</th></tr></thead><tbody>
    @forelse($payments as $payment)<tr><td>{{ $payment->paid_on }}</td><td>{{ $payment->method }}</td><td>{{ $money($payment->amount) }}</td></tr>
    @empty<tr><td colspan="3" class="empty">No payments recorded for the selected month.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endif
