<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $gym->name }}</title>
    <link rel="stylesheet" href="/gym.css">
    <script src="/gym.js" defer></script>
    @stack('scripts')
</head>
<body>
<aside class="sidebar" id="side">
    <a class="brand" href="{{ route('home') }}"><span class="logo"><x-icon name="gym" :size="24"/></span><span>{{ $gym->name }}<small>Management</small></span></a>
    <nav aria-label="Workspace">
        <span class="nav-section">WORKSPACE</span>
        <a class="nav-link {{ request()->routeIs('home') ? 'current' : '' }}" href="{{ route('home') }}"><x-icon name="home"/> {{ $user->role === 'member' ? 'Member portal' : 'Overview' }}</a>
        @if($user->role === 'member')
            @if($allowed('schedule'))<a class="nav-link {{ request()->routeIs('training*') ? 'current' : '' }}" href="{{ route('training') }}"><x-icon name="training"/>Training schedule</a>@endif
            @if($allowed('progress'))<a class="nav-link {{ request()->routeIs('member.progress') ? 'current' : '' }}" href="{{ route('member.progress') }}"><x-icon name="reports"/>Monthly statement</a>@endif
        @else
            @foreach(\App\Gym\Gym::STAFF as $route => $label)
                @if($allowed($route))
                    <a class="nav-link {{ request()->routeIs($route.'*') ? 'current' : '' }}" href="{{ route($route) }}"><x-icon :name="$route"/>{{ $label }}</a>
                @endif
            @endforeach
        @endif
        @if($user->role === 'admin')
            <span class="nav-section administration">ADMINISTRATION</span>
            <a class="nav-link {{ request()->routeIs('staff*') ? 'current' : '' }}" href="{{ route('staff') }}"><x-icon name="members"/>Staff accounts</a>
            <a class="nav-link {{ request()->routeIs('settings*') ? 'current' : '' }}" href="{{ route('settings') }}"><x-icon name="settings"/>Admin settings</a>
        @endif
    </nav>
    <div class="sidebar-footer">
        <a class="profile-link" href="{{ route('profile') }}"><span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><span><strong>{{ $user->name }}</strong><small>{{ ucfirst($user->role) }} account</small></span></a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="text-button" type="submit">Sign out</button></form>
    </div>
</aside>
<div class="workspace">
    <header class="topbar">
        <div><button type="button" class="icon-button menu" data-menu aria-controls="side" aria-expanded="false" aria-label="Toggle navigation"><x-icon name="menu"/></button><strong>@yield('title')</strong></div>
        @if($allowed('members') && $user->role !== 'member')
            <div class="head-actions">
                <form class="global-search" action="{{ route('members') }}"><x-icon name="search" :size="16"/><input name="q" placeholder="Search members…" aria-label="Search members"></form>
                <a class="button primary" href="{{ route('members', ['new' => 1]) }}"><x-icon name="plus" :size="17"/>Add member</a>
            </div>
        @endif
    </header>
    <main class="main">
        @include('gym.feedback')
        @yield('content')
    </main>
</div>
</body>
</html>
