@props([
    'varian' => 'tunggal',
    'kelas' => 'size-4',
])

<span class="notif-btn-ikon {{ $kelas }}" aria-hidden="true">
    <span class="notif-btn-spinner" aria-hidden="true"></span>
    <svg class="notif-check-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"
        stroke-linecap="round" stroke-linejoin="round" focusable="false">
        @if ($varian === 'ganda')
            <path class="notif-check-path notif-check-path--utama" pathLength="1" d="M3.5 12.75l4 4L15.5 7.5" />
            <path class="notif-check-path notif-check-path--kedua" pathLength="1" d="M10.5 15.75l1.5 1.5L20.5 7.5" />
        @else
            <path class="notif-check-path notif-check-path--utama" pathLength="1" d="M5 12.75l4.25 4.25L19 7.25" />
        @endif
    </svg>
</span>
