<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Member card · {{ $gym->name }}</title><link rel="stylesheet" href="/gym.css"><script src="/vendor/qr/qrcode.js" defer></script><script src="/card-qr.js" defer></script><script src="/gym.js" defer></script></head>
<body class="standalone"><main>
<div class="card-actions"><a class="link" href="{{ $user->role==='member' ? route('home') : route('members') }}">Back</a><button type="button" class="button primary" data-print>Print member card</button><a class="button" data-download download="member-check-in-qr.png" hidden>Download QR</a></div>
<article class="member-card">
    <div><strong>{{ $gym->name }}</strong><h2>{{ $member->name }}</h2><p>Member ID</p><code>{{ \App\Gym\Gym::displayCode($member->code) }}</code></div>
    <canvas role="img" aria-label="Member check-in QR code" data-qr="GYM-CHECKIN:1:{{ $member->code }}"></canvas>
</article>
</main></body></html>
