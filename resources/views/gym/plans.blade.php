@extends('gym.layout')
@section('title','Membership plans')
@section('content')
<div class="page-heading"><div><h1>Membership plans</h1><p>Set prices and membership lengths.</p></div></div>
<section class="panel"><div class="panel-heading"><h2>{{ $edit ? 'Edit plan' : 'Add a plan' }}</h2>@if($edit)<a class="link" href="{{ route('plans') }}">Add new plan</a>@endif</div>
<form action="{{ $edit ? route('plans.update',$edit->id) : route('plans.store') }}" method="post">@csrf @if($edit) @method('PUT') @endif
    <div class="form-grid"><label>Plan name<input required name="name" maxlength="80" value="{{ old('name',$edit?->name) }}"></label>
        <label>Duration (days)<input name="days" type="number" required min="1" max="3650" value="{{ old('days',$edit?->days ?? 30) }}"></label>
        <label>Price ({{ $gym->currency }})<input name="price" type="number" required min="0" step=".01" value="{{ old('price',$edit ? $edit->price/100 : '') }}"></label>
    </div><div class="form-actions"><button class="button primary">Save plan</button></div>
</form></section>
<section class="panel"><div class="panel-heading"><h2>Available plans</h2></div><div class="table-wrap"><table><thead><tr><th>Name</th><th>Duration</th><th>Price</th><th>Action</th></tr></thead><tbody>
@forelse($plans as $plan)<tr><td>{{ $plan->name }}</td><td>{{ $plan->days }} days</td><td>{{ $money($plan->price) }}</td><td><a class="link" href="{{ route('plans',['edit'=>$plan->id]) }}">Edit</a></td></tr>
@empty<tr><td class="empty" colspan="4">No plans created yet.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
