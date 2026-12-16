<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · {{ $gym->name }}</title><link rel="stylesheet" href="/gym.css"></head>
<body class="standalone">
<main class="entry-shell">
    <div class="entry-photo"><div class="brand"><span class="logo"><x-icon name="gym" :size="24"/></span><span>{{ $gym->name }}</span></div></div>
    <div class="entry-content">
        <h1>Sign in</h1><p>Access your gym workspace.</p>
        @include('gym.feedback')
        <form class="stack" method="post" action="{{ route('login') }}">@csrf
            <label>Email<input name="email" type="email" required autocomplete="username" value="{{ old('email') }}"></label>
            <label>Password<input name="password" type="password" required autocomplete="current-password"></label>
            <button class="button primary" type="submit">Sign in</button>
        </form>
        <a class="link entry-link" href="{{ route('kiosk') }}">Open member check-in <x-icon name="arrow" :size="16"/></a>
    </div>
</main>
</body></html>
