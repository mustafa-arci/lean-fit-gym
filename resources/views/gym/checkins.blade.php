@extends('gym.layout')
@section('title','Check-ins')
@section('content')
<div class="page-heading"><div><h1>Check-ins</h1><p>Log arrivals and see who visited the gym.</p></div><a class="button primary" href="{{ route('kiosk') }}">Open self-service check-in <x-icon name="arrow" :size="16"/></a></div>
<section class="panel"><div class="panel-heading"><h2>Check in a member</h2></div>
@if($members->isEmpty())<p class="empty">There are no active members today.</p>@else
<form action="{{ route('checkins.store') }}" method="post">@csrf
    <div class="form-grid"><label>Member<select aria-label="Member" name="member_id" required><option value="">Choose an active member</option>@foreach($members as $member)<option value="{{ $member->id }}">{{ $member->name }} · {{ $member->email }}</option>@endforeach</select></label></div>
    <div class="form-actions"><button class="button primary">Check in</button></div>
</form>@endif</section>
<section class="panel"><div class="panel-heading"><h2>Visit history</h2></div><div class="table-wrap"><table><thead><tr><th>Member</th><th>Day</th><th>Time</th><th>Method</th></tr></thead><tbody>
@forelse($visits as $visit)<tr><td>{{ $visit->name }}</td><td>{{ $visit->visited_on }}</td><td>{{ \Illuminate\Support\Carbon::parse($visit->arrived_at,'UTC')->timezone($gym->timezone)->format('g:i A') }}</td><td>{{ strtoupper($visit->method) }}</td></tr>
@empty<tr><td colspan="4" class="empty">No check-ins recorded.</td></tr>@endforelse
</tbody></table></div>@include('gym.pager',['pages'=>$visits])</section>
@endsection
