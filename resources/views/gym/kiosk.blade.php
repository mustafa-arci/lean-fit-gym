<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Member check-in · {{ $gym->name }}</title><link rel="stylesheet" href="/gym.css">
@if($scan)<script src="/vendor/qr/jsQR.js" defer></script><script src="/kiosk.js" defer></script>@endif
</head><body class="standalone">
<main class="entry-shell">
    <div class="entry-photo"><div class="brand"><span class="logo"><x-icon name="gym" :size="24"/></span><span>{{ $gym->name }}</span></div></div>
    <section class="entry-content"><h1>Member check-in</h1>
        <nav class="actions kiosk-nav" aria-label="Check-in method"><a class="button {{ !$scan?'active':'' }}" href="{{ route('kiosk') }}"><x-icon name="plans" :size="17"/>Member ID</a><a class="button {{ $scan?'active':'' }}" href="{{ route('kiosk',['method'=>'qr']) }}"><x-icon name="qr" :size="17"/>QR code</a></nav>
        @include('gym.feedback')
        @if($scan)
            <p>Show your QR code to the camera or choose a saved QR image.</p>
            <div class="scanner" data-scanner data-url="{{ route('kiosk.qr',absolute:false) }}">@csrf
                <div class="notice" data-result role="status" aria-live="polite" hidden></div><video muted playsinline hidden></video>
                <div class="stack"><button class="button primary" type="button" data-camera>Start camera</button><label>Choose QR image<input type="file" accept="image/*"></label></div>
            </div>
        @else
            <form class="stack" method="post" action="{{ route('kiosk.id') }}">@csrf
                <label>Member ID<input name="member_code" required maxlength="24" autocomplete="off" autocapitalize="characters" placeholder="XXXX-XXXX-XXXX" autofocus></label>
                <button type="submit" class="button primary"><x-icon name="checkins"/>Check in</button>
            </form>
        @endif
        <a class="link entry-link" href="{{ route('home') }}">Return to the gym app</a>
    </section>
</main></body></html>
