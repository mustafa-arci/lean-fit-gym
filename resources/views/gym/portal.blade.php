@extends('gym.layout')
@section('title','Member portal')
@section('content')
<div class="page-heading"><div><h1>Member portal</h1><p>Welcome, {{ $member->name }}.</p></div>
    <div class="actions">@if($allowed('membership'))<a class="button" href="{{ route('member.card') }}">Print member card</a>@endif <a class="button primary" href="{{ route('kiosk') }}">Open check-in</a></div>
</div>
<div class="split even">
@if($allowed('membership'))
<section class="panel"><div class="panel-heading"><div><h2>Your membership</h2><p>{{ $member->plan }}</p></div>
@php($status = $member->starts_on > $today ? 'upcoming' : ($member->ends_on < $today ? 'expired' : 'active'))
<span class="status {{ $status }}">{{ ucfirst($status) }}</span></div>
<div class="table-wrap"><table><thead><tr><th>Member ID</th><th>Start date</th><th>End date</th></tr></thead><tbody><tr><td><code>{{ \App\Gym\Gym::displayCode($member->code) }}</code></td><td>{{ $member->starts_on }}</td><td>{{ $member->ends_on }}</td></tr></tbody></table></div>
<div class="form-body"><a class="link" href="{{ route('member.card') }}"><x-icon name="qr" :size="16"/>View check-in QR code</a></div>
</section>
@endif
@if($allowed('schedule'))
<section class="panel"><div class="panel-heading"><div><h2>Next training session</h2><p>{{ $nextSession ? $nextSession->day : 'No upcoming session' }}</p></div><a class="link" href="{{ route('training') }}">Training schedule</a></div>
@if($nextSession)<p class="empty"><strong>{{ $nextSession->activity }}</strong> with {{ $nextSession->trainer }}</p>@endif
</section>
@endif
</div>
@if($allowed('progress'))
    <section class="panel">
        <div class="panel-heading"><div><h2>Monthly measurement trends</h2><p>Weight and waist · Last 12 months</p></div>
            <div class="actions"><a class="link" href="{{ route('member.progress') }}">Monthly statement</a><a class="link" href="{{ route('member.progress','pdf') }}">Download PDF</a></div>
        </div>
        @include('gym.charts')
    </section>
@endif
<div class="split even">
@if($payments!==null)<section class="panel"><div class="panel-heading"><h2>Recent payments</h2></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Method</th><th>Amount</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->paid_on }}</td><td>{{ $payment->method }}</td><td>{{ $money($payment->amount) }}</td></tr>@empty<tr><td class="empty" colspan="3">No payments recorded yet.</td></tr>@endforelse
</tbody></table></div></section>@endif
@if($visits!==null)<section class="panel"><div class="panel-heading"><h2>Recent check-ins</h2></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Method</th></tr></thead><tbody>
@forelse($visits as $visit)<tr><td>{{ $visit->visited_on }}</td><td>{{ strtoupper($visit->method) }}</td></tr>@empty<tr><td class="empty" colspan="2">No visits recorded yet.</td></tr>@endforelse
</tbody></table></div></section>@endif
</div>
@endsection
