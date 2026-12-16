@extends('gym.layout')
@section('title','Members')
@section('content')
<div class="page-heading"><div><h1>Members</h1><p>Manage contact details and membership dates.</p></div></div>
@if(request()->boolean('new') || $edit || $errors->any())
    <section class="panel">
        <div class="panel-heading"><h2>{{ $edit ? 'Edit member' : 'Add member' }}</h2><div class="actions">
            @if($edit)<a class="button" href="{{ route('members.progress',$edit->id) }}">Monthly progress</a><a class="button" href="{{ route('members.card',$edit->id) }}">Print card</a>@endif
            <a class="button" href="{{ route('members') }}">Close</a>
        </div></div>
        @if($plans->isEmpty())
            <p class="empty">Create a membership plan first. @if($allowed('plans')) <a class="link" href="{{ route('plans') }}">Add a plan</a>@endif</p>
        @else
            <form method="post" action="{{ $edit ? route('members.update',$edit->id) : route('members.store') }}">@csrf @if($edit) @method('PUT') @endif
                <div class="form-grid">
                    <label>Full name<input name="name" required maxlength="120" value="{{ old('name',$edit?->name) }}"></label>
                    <label>Email<input name="email" type="email" required value="{{ old('email',$edit?->email) }}"></label>
                    <label>Phone <small>optional</small><input name="phone" type="tel" value="{{ old('phone',$edit?->phone) }}"></label>
                    <label>Membership plan<select aria-label="Membership plan" name="plan_id" required><option value="">Choose a plan</option>@foreach($plans as $plan)<option value="{{ $plan->id }}" @selected((int)old('plan_id',$edit?->plan_id)===$plan->id)>{{ $plan->name }} · {{ $plan->days }} days</option>@endforeach</select></label>
                    <label>Start date<input type="date" name="starts_on" required value="{{ old('starts_on',$edit?->starts_on ?? $today) }}"></label>
                    <label>End date <small>defaults to the plan duration</small><input type="date" name="ends_on" value="{{ old('ends_on',$edit?->ends_on) }}"></label>
                </div>
                @unless($edit)
                    <h3 class="fields-heading">Starting measurements</h3><div class="form-grid">@include('gym.measurement-fields', ['current'=>null])</div>
                @endunless
                <div class="form-actions"><button class="button primary" type="submit">{{ $edit ? 'Save member' : 'Add member' }}</button></div>
            </form>
        @endif
    </section>
@endif
<section class="panel">
    <div class="panel-heading"><div><h2>Member directory</h2><p>{{ $members->total() }} {{ Str::plural('member', $members->total()) }}</p></div>
        <form class="filters" action="{{ route('members') }}">
            <input name="q" type="search" placeholder="Name, email or ID" aria-label="Search directory" value="{{ request('q') }}">
            <select name="status" aria-label="Membership status"><option value="">All statuses</option>@foreach(['active','upcoming','expired'] as $status)<option @selected(request('status')===$status) value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select>
            <button class="button">Filter</button>
        </form>
    </div>
    <div class="table-wrap"><table><thead><tr><th>Member</th><th>Member ID</th><th>Plan</th><th>Ends on</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    @forelse($members as $member)
        @php($status = $member->starts_on > $today ? 'upcoming' : ($member->ends_on < $today ? 'expired' : 'active'))
        <tr>
            <td><div class="table-person"><span class="avatar">{{ mb_substr($member->name,0,1) }}</span><span><strong>{{ $member->name }}</strong><small>{{ $member->email }}</small></span></div></td>
            <td><code>{{ \App\Gym\Gym::displayCode($member->code) }}</code></td><td>{{ $member->plan }}</td><td>{{ $member->ends_on }}</td><td><span class="status {{ $status }}">{{ ucfirst($status) }}</span></td>
            <td><div class="actions"><a class="link" href="{{ route('members',['edit'=>$member->id]) }}">Edit</a><a class="link" href="{{ route('members.progress',$member->id) }}">Progress</a><a class="link" href="{{ route('members.card',$member->id) }}">Print card</a></div></td>
        </tr>
    @empty<tr><td colspan="6" class="empty">No members found.</td></tr>@endforelse
    </tbody></table></div>
    @include('gym.pager',['pages'=>$members])
</section>
@endsection
