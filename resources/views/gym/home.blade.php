@extends('gym.layout')
@section('title','Overview')
@section('content')
<div class="page-heading"><div><h1>Gym overview</h1><p>Members, finances, and visits at a glance.</p></div><span class="date-chip"><x-icon name="training" :size="16"/>{{ \App\Gym\Gym::today()->format('l, F j, Y') }}</span></div>
<section class="hero"><div><h2>Welcome to {{ $gym->name }}</h2><p>Log arrivals or open your member directory.</p><div class="actions"><a class="button white" href="{{ route('checkins') }}"><x-icon name="checkins" :size="17"/>Check in a member</a><a class="button glass" href="{{ route('members') }}">View members <x-icon name="arrow" :size="16"/></a></div></div></section>
<div class="metrics">
    @foreach([['members','Active members',number_format($memberCount),'Current memberships'],['payments','Monthly income',$money($income),'Recorded this month'],['checkins','Check-ins today',number_format($checkins),'Recorded arrivals'],['clock','Expiring soon',number_format($expiring),'Next 7 days']] as [$icon,$label,$value,$note])
        <article class="metric"><span class="metric-icon tone-{{ $loop->index }}"><x-icon :name="$icon"/></span><span>{{ $label }}</span><strong>{{ $value }}</strong><small>{{ $note }}</small></article>
    @endforeach
</div>
<div class="split">
    <section class="panel"><div class="panel-heading"><div><h2>Check-in activity</h2><p>Daily member visits · Last 7 days</p></div></div>
        <div class="activity-chart">
            @foreach($activity as $day)
                <div class="activity-point"><strong>{{ $day['count'] }}</strong><span style="--height:{{ $day['count'] / max(1, $activity->max('count')) * 100 }}%" aria-hidden="true"></span><small>{{ $day['label'] }}</small></div>
            @endforeach
        </div>
    </section>
    <section class="panel"><div class="panel-heading"><div><h2>Recent members</h2><p>Latest additions</p></div><a class="link" href="{{ route('members') }}">View all <x-icon name="arrow" :size="14"/></a></div>
        <div class="recent-list">
            @forelse($recent as $member)
                <a href="{{ route('members',['edit'=>$member->id]) }}"><span class="avatar">{{ mb_substr($member->name,0,1) }}</span><span><strong>{{ $member->name }}</strong><small>{{ $member->email }}</small></span></a>
            @empty
                <p class="empty">No members yet. Add your first member after creating a membership plan.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
