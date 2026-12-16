@extends('gym.layout')
@section('title','Admin settings')
@section('content')
<div class="page-heading"><div><h1>Admin settings</h1><p>Manage the gym’s identity, time zone, and currency display.</p></div></div>
<section class="panel"><div class="panel-heading"><h2>Gym settings</h2></div>
<form action="{{ route('settings.save') }}" method="post">@csrf
    <div class="form-grid">
        <label>Gym name<input name="name" required maxlength="80" value="{{ old('name',$gym->name) }}"></label>
        <label>Time zone<select aria-label="Time zone" name="timezone" required>@foreach(DateTimeZone::listIdentifiers() as $timezone)<option @selected(old('timezone',$gym->timezone)===$timezone)>{{ $timezone }}</option>@endforeach</select></label>
        <label>Currency display<input name="currency" maxlength="8" required value="{{ old('currency',$gym->currency) }}"></label>
    </div>
    <div class="form-actions"><button class="button primary">Save settings</button></div>
</form></section>
@endsection
