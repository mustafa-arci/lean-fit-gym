@extends('gym.layout')
@section('title','Training')
@section('content')
<div class="page-heading"><div><h1>Training schedule</h1><p>See who’s training, what they’re doing, and when.</p></div></div>
@unless($past)
<section class="panel"><div class="panel-heading"><h2>{{ $role==='member' ? 'Choose an activity' : 'Assign training' }}</h2></div>
@if($trainers->isEmpty())<p class="empty">A trainer with Training access is needed to schedule a session.</p>
@elseif($role!=='member' && $members->isEmpty())<p class="empty">Add a current member before scheduling a session.</p>
@else<form action="{{ route('training.store') }}" method="post">@csrf
<div class="form-grid">
    <label>Game or activity<input name="activity" required maxlength="100" placeholder="e.g. Badminton" value="{{ old('activity') }}"></label>
    <label>Day<input name="day" type="date" required min="{{ $today }}" value="{{ old('day',$today) }}"></label>
    @if($role!=='member')<label>Member<select aria-label="Member" name="member_id" required><option value="">Choose a member</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected((int)old('member_id')===$member->id)>{{ $member->name }}</option>@endforeach</select></label>@endif
    @if($role!=='trainer')<label>Trainer<select aria-label="Trainer" name="trainer_id" required><option value="">Choose a trainer</option>@foreach($trainers as $trainer)<option value="{{ $trainer->id }}" @selected((int)old('trainer_id')===$trainer->id)>{{ $trainer->name }}</option>@endforeach</select></label>@endif
</div><div class="form-actions"><button class="button primary">Schedule training</button></div></form>@endif
</section>
@endunless
<section class="panel"><div class="panel-heading"><h2>{{ $past?'Past sessions':'Upcoming sessions' }}</h2><div class="actions"><a class="button" href="{{ route('training') }}">Upcoming</a><a class="button" href="{{ route('training',['past'=>1]) }}">Past sessions</a></div></div>
<div class="table-wrap"><table><thead><tr><th>Day</th><th>Game</th><th>Member</th><th>Trainer</th><th>Selected by</th>@unless($past)<th>Action</th>@endunless</tr></thead><tbody>
@forelse($sessions as $session)<tr><td>{{ $session->day }}</td><td><strong>{{ $session->activity }}</strong></td><td>{{ $session->member }}</td><td>{{ $session->trainer }}</td><td>{{ ucfirst($session->selected_by) }}</td>
@unless($past)<td><form action="{{ route('training.cancel',$session->id) }}" method="post">@csrf @method('DELETE')<button class="button">Cancel</button></form></td>@endunless
</tr>@empty<tr><td colspan="{{ $past?5:6 }}" class="empty">No sessions on this schedule.</td></tr>@endforelse
</tbody></table></div>@include('gym.pager',['pages'=>$sessions])</section>
@endsection
