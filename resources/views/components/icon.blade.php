@props(['name', 'size' => 19])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
@case('gym')<path d="M6 5v14m12-14v14M3 9v6m18-6v6M6 12h12m-15-3h3m-3 6h3m12-6h3m-3 6h3"/>@break
@case('home')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>@break
@case('members')<circle cx="9" cy="7" r="4"/><path d="M2 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1m0-17a4 4 0 0 1 0 8m4 9v-1a5 5 0 0 0-2-4"/>@break
@case('plans')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M6 15h4"/>@break
@case('payments')<path d="M20 8V6H6a3 3 0 0 0 0 6h15v7H6a3 3 0 0 1-3-3V9m18 3h-4v4h4"/>@break
@case('accounts')<path d="m3 9 9-5 9 5M4 10h16M6 10v7m4-7v7m4-7v7m4-7v7M4 17h16M3 21h18"/>@break
@case('reports')<path d="M4 19h16M7 16v-4m5 4V7m5 9v-7"/>@break
@case('training')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4m8-4v4M3 10h18m-13 5h2m4 0h2"/>@break
@case('checkins')<path d="M10 17l5-5-5-5m5 5H3m10-8h7v16h-7"/>@break
@case('settings')<path d="M4 7h7m4 0h5M4 17h3m4 0h9"/><circle cx="13" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>@break
@case('search')<circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/>@break
@case('arrow')<path d="M4 12h15m-6-6 6 6-6 6"/>@break
@case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
@case('plus')<path d="M12 5v14M5 12h14"/>@break
@case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
@case('qr')<rect x="3" y="3" width="6" height="6" rx="1"/><rect x="15" y="3" width="6" height="6" rx="1"/><rect x="3" y="15" width="6" height="6" rx="1"/><path d="M15 15h3v3h3m-6 3h.01M21 14v1"/>@break
@endswitch
</svg>
