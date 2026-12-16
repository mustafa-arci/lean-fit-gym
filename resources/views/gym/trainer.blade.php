@extends('gym.layout')
@section('title','Overview')
@section('content')
<div class="page-heading"><div><h1>Trainer workspace</h1><p>Welcome, {{ $user->name }}.</p></div></div>
<div class="metrics">
    @forelse(array_intersect_key(\App\Gym\Gym::STAFF, array_flip($user->permissions())) as $route=>$label)
        <a class="metric module" href="{{ route($route) }}"><span class="metric-icon"><x-icon :name="$route"/></span><strong>{{ $label }}</strong><x-icon name="arrow"/></a>
    @empty
        <p class="empty">Your administrator can grant access to gym tools.</p>
    @endforelse
</div>
@endsection
