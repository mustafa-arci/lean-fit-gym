@extends('gym.layout')
@section('title','Monthly progress')
@section('content')
<div class="page-heading no-print"><div><h1>Monthly progress</h1><p>{{ $member->name }} · {{ $month->format('F Y') }}</p></div>
    <div class="actions">
        @if($staff)<a class="button" href="{{ route('members',['edit'=>$member->id]) }}">Back to member</a>
        @else
            <a class="button" href="{{ route('home') }}">Back to portal</a>
            <a class="button" href="{{ route('member.progress',['format'=>'print','month'=>$month->format('Y-m')]) }}" target="_blank" rel="noopener">Print statement</a>
            <a class="button primary" href="{{ route('member.progress',['format'=>'pdf','month'=>$month->format('Y-m')]) }}">Download PDF</a>
        @endif
    </div>
</div>
<section class="panel no-print"><div class="panel-heading"><form class="filters" action="{{ $staff ? route('members.progress',$member->id) : route('member.progress') }}">
    <label>Statement month<input name="month" type="month" required max="{{ $today->format('Y-m') }}" value="{{ $month->format('Y-m') }}"></label><button class="button">View statement</button>
</form></div></section>
@if($staff)<section class="panel no-print"><div class="panel-heading"><h2>{{ $current ? 'Update monthly measurements' : 'Record monthly measurements' }}</h2></div>
<form action="{{ route('members.measurement',$member->id) }}" method="post">@csrf
    <div class="form-grid"><label>Measurement date<input name="measured_on" type="date" required max="{{ $today->toDateString() }}" value="{{ old('measured_on',$current?->measured_on ?? ($month->isSameMonth($today) ? $today->toDateString() : $month->toDateString())) }}"></label>
    @include('gym.measurement-fields')</div><div class="form-actions"><button class="button primary">Save measurements</button></div>
</form></section>@endif
@include('gym.statement-data')
<section class="panel"><div class="panel-heading"><div><h2>Measurement trends</h2><p>12 months ending {{ $month->format('F Y') }}</p></div></div>@include('gym.charts')</section>
@endsection
