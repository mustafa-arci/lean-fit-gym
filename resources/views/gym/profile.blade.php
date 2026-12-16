@extends('gym.layout')
@section('title','My account')
@section('content')
<div class="page-heading"><div><h1>My account</h1><p>{{ $user->name }} · {{ $user->email }}</p></div></div>
<section class="panel"><div class="panel-heading"><h2>Profile details</h2></div><form method="post" action="{{ route('profile.details') }}">@csrf @method('PUT')
<div class="form-grid"><label>Full name<input name="name" required value="{{ old('name',$user->name) }}"></label>
<label>Sign-in email<input type="email" name="email" required value="{{ old('email',$user->email) }}"></label>
<label>Confirm with current password<input type="password" name="current_password" autocomplete="current-password" required></label></div>
<div class="form-actions"><button class="button primary">Save profile</button></div></form></section>
<section class="panel"><div class="panel-heading"><h2>Change password</h2></div><form method="post" action="{{ route('profile.save') }}">@csrf
<div class="form-grid"><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>New password<input type="password" name="password" autocomplete="new-password" minlength="12" required></label>
<label>Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></label></div>
<div class="form-actions"><button class="button primary">Change password</button></div>
</form></section>
@endsection
