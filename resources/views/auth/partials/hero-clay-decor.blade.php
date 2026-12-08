@php
    $cariAset = static function (array $kandidat): ?string {
        foreach ($kandidat as $relatif) {
            if (is_file(public_path($relatif))) {
                return $relatif;
            }
        }

        return null;
    };

    $asetPerisai = $cariAset([
        'images/login/shield-3d.webp',
        'images/login/shield-3d.png',
        'images/login/clay-shield.webp',
    ]);
    $asetKapsul = $cariAset([
        'images/login/capsule-3d.webp',
        'images/login/capsule-3d.png',
        'images/login/clay-capsule.webp',
    ]);
    $asetHati = $cariAset(['images/login/heart-3d.webp', 'images/login/heart-3d.png', 'images/login/clay-heart.webp']);
@endphp

{{-- Lapisan 1: Layered Organic Waves & Liquid Metaballs monokromatik teal (Inline SVG + matte grain) --}}
<svg class="login-fluid-waves" viewBox="0 0 800 960" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <defs>
        {{-- Kanan atas: 3 lapisan gelombang organik monokromatik yang tegas & berlapis --}}
        <linearGradient id="teal-wave-tr-shadow" x1="420" y1="-20" x2="800" y2="540"
            gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#053833" stop-opacity="0.62" />
            <stop offset="10%" stop-color="#084c45" stop-opacity="0.34" />
            <stop offset="20%" stop-color="#0a5b53" stop-opacity="0" />
        </linearGradient>
        <linearGradient id="teal-wave-tr-mid" x1="460" y1="-10" x2="800" y2="470"
            gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#2cb6a6" stop-opacity="0.72" />
            <stop offset="55%" stop-color="#198b7e" stop-opacity="0.54" />
            <stop offset="100%" stop-color="#0d655b" stop-opacity="0.16" />
        </linearGradient>
        <linearGradient id="teal-wave-tr-bright" x1="560" y1="-10" x2="805" y2="340"
            gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#53d6c5" stop-opacity="0.58" />
            <stop offset="60%" stop-color="#24a596" stop-opacity="0.42" />
            <stop offset="100%" stop-color="#147c71" stop-opacity="0.08" />
        </linearGradient>

        {{-- Kiri tengah-bawah: Liquid Metaballs & gelombang organik di sekeliling kapsul 3D --}}
        <linearGradient id="teal-meta-left-deep" x1="0" y1="420" x2="310" y2="940"
            gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#053934" stop-opacity="0.64" />
            <stop offset="25%" stop-color="#0a524b" stop-opacity="0.42" />
            <stop offset="40%" stop-color="#0e645b" stop-opacity="0.08" />
        </linearGradient>
        <radialGradient id="teal-meta-left-main" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse"
            gradientTransform="translate(115 620) rotate(32) scale(235 205)">
            <stop offset="0%" stop-color="#45ccb9" stop-opacity="0.68" />
            <stop offset="48%" stop-color="#1e998b" stop-opacity="0.56" />
            <stop offset="85%" stop-color="#106b61" stop-opacity="0.34" />
            <stop offset="100%" stop-color="#094f48" stop-opacity="0.06" />
        </radialGradient>
        <radialGradient id="teal-meta-left-upper" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse"
            gradientTransform="translate(88 468) rotate(24) scale(118 96)">
            <stop offset="0%" stop-color="#5be0ce" stop-opacity="0.64" />
            <stop offset="56%" stop-color="#22a192" stop-opacity="0.48" />
            <stop offset="100%" stop-color="#0f6c62" stop-opacity="0.1" />
        </radialGradient>
        <radialGradient id="teal-meta-orb" cx="0.32" cy="0.28" r="0.74" gradientUnits="objectBoundingBox">
            <stop offset="0%" stop-color="#6ae7d6" stop-opacity="0.72" />
            <stop offset="55%" stop-color="#25a899" stop-opacity="0.52" />
            <stop offset="100%" stop-color="#0f6d63" stop-opacity="0.18" />
        </radialGradient>
    </defs>

    {{-- Kanan atas: 3 lapisan Organic Waves & Liquid Metaballs melingkupi Perisai 3D --}}
    <path d="M404 -20C436 86 508 142 566 210C620 274 636 378 724 446C758 472 784 486 820 494V-20H404Z"
        fill="url(#teal-wave-tr-shadow)" />
    <path d="M466 -20C494 74 562 124 618 188C670 248 686 338 762 396C786 414 804 422 820 426V-20H466Z"
        fill="url(#teal-wave-tr-mid)" stroke="#aef7ed" stroke-opacity="0.16" stroke-width="1.4" />
    <path d="M566 -20C588 54 644 98 696 154C740 202 752 276 820 318V-20H566Z" fill="url(#teal-wave-tr-bright)"
        stroke="#d2fff8" stroke-opacity="0.2" stroke-width="1.2" />
    {{-- Metaballs / liquid droplets kanan atas & kanan tengah --}}
    <path d="M624 316C658 294 708 308 726 346C744 384 720 428 684 438C646 448 608 424 600 386C592 354 602 330 624 316Z"
        fill="url(#teal-meta-orb)" stroke="#bdfaf1" stroke-opacity="0.16" stroke-width="1.2" />
    <circle cx="578" cy="256" r="18" fill="url(#teal-meta-orb)" />
    <circle cx="748" cy="458" r="24" fill="url(#teal-meta-orb)" />
    <circle cx="662" cy="472" r="11" fill="#5ce0ce" fill-opacity="0.34" />

    {{-- Kiri tengah hingga kiri bawah: 3 lapisan Organic Waves & Liquid Metaballs membingkai Kapsul 3D --}}
    <path d="M-20 434C62 414 146 444 206 502C268 562 316 648 286 742C260 822 178 864 114 918C76 950 38 972 -20 980V434Z"
        fill="url(#teal-meta-left-deep)" />
    <path d="M-20 498C52 482 118 504 172 552C228 602 268 672 242 752C218 824 146 854 90 904C52 938 22 964 -20 980V498Z"
        fill="url(#teal-meta-left-main)" stroke="#b3f7ee" stroke-opacity="0.18" stroke-width="1.4" />
    {{-- Liquid metaball menyatu di atas-kiri kapsul 3D --}}
    <path d="M26 408C68 386 126 406 144 448C160 484 144 522 164 556C124 568 78 552 44 528C4 500 -10 428 26 408Z"
        fill="url(#teal-meta-left-upper)" stroke="#c8fcf5" stroke-opacity="0.18" stroke-width="1.2" />

    {{-- Metaball aksen kanan bawah di atas Hati 3D --}}
    <circle cx="628" cy="686" r="22" fill="url(#teal-meta-orb)" stroke="#bdfaf1" stroke-opacity="0.14"
        stroke-width="1.1" />
    <circle cx="574" cy="738" r="11" fill="#5fe2d0" fill-opacity="0.36" />
</svg>

<svg class="login-matte-grain" aria-hidden="true" focusable="false">
    <filter id="login-matte-noise">
        <feTurbulence type="fractalNoise" baseFrequency="0.85" numOctaves="2" stitchTiles="stitch" />
    </filter>
    <rect width="100%" height="100%" filter="url(#login-matte-noise)" />
</svg>

{{-- Lapisan 2: Pola dot grid tipis dengan radial fade mask di area negatif tengah-atas --}}
<div class="login-dot-grid" aria-hidden="true"></div>

{{-- Lapisan 3: Panggung lantai (2 elips konsentris + pendaran cahaya ke atas di bawah karakter 3D) --}}
<div class="login-floor-stage" aria-hidden="true">
    <span class="login-floor-spotlight"></span>
    <span class="login-floor-ring login-floor-ring--outer"></span>
    <span class="login-floor-ring login-floor-ring--inner"></span>
    <span class="login-floor-core"></span>
</div>

{{-- Lapisan 4: 3 elemen 3D matte clay medis penyeimbang ruang kosong (desktop lg+) --}}
<div class="login-clay-scene" aria-hidden="true">
    {{-- 1. Perisai Medis 3D - Kanan Atas --}}
    <div class="login-clay-item login-clay-item--shield" data-parallax-depth="0.95">
        <div class="login-clay-float login-clay-float--a">
            @if ($asetPerisai !== null)
                <img src="{{ asset($asetPerisai) }}" alt="" width="88" height="88" decoding="async"
                    class="login-clay-art">
            @else
                <svg class="login-clay-art" viewBox="0 0 112 112" width="88" height="88" fill="none"
                    focusable="false">
                    <defs>
                        <linearGradient id="clay-shield-rim" x1="18" y1="12" x2="94"
                            y2="100" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#f7fffd" />
                            <stop offset="55%" stop-color="#c6e3dd" />
                            <stop offset="100%" stop-color="#8ab8b0" />
                        </linearGradient>
                        <radialGradient id="clay-shield-body" cx="0" cy="0" r="1"
                            gradientUnits="userSpaceOnUse"
                            gradientTransform="translate(40 30) rotate(52) scale(76 72)">
                            <stop offset="0%" stop-color="#ffffff" />
                            <stop offset="48%" stop-color="#eef8f6" />
                            <stop offset="86%" stop-color="#cbe4df" />
                            <stop offset="100%" stop-color="#aed2cb" />
                        </radialGradient>
                        <radialGradient id="clay-shield-spec" cx="0" cy="0" r="1"
                            gradientUnits="userSpaceOnUse"
                            gradientTransform="translate(42 26) rotate(22) scale(30 16)">
                            <stop offset="0%" stop-color="#ffffff" stop-opacity="0.92" />
                            <stop offset="100%" stop-color="#ffffff" stop-opacity="0" />
                        </radialGradient>
                        <linearGradient id="clay-cross-mint" x1="42" y1="36" x2="72"
                            y2="74" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#60e2cf" />
                            <stop offset="52%" stop-color="#1ca493" />
                            <stop offset="100%" stop-color="#0f7368" />
                        </linearGradient>
                    </defs>
                    <path
                        d="M58 14.5C69.5 21.8 81 24.4 90.4 25.4C93.8 25.8 96.4 28.6 96.4 32.1V55.2C96.4 76.7 81.4 93.3 59.8 100.8C58.6 101.2 57.4 101.2 56.2 100.8C34.6 93.3 19.6 76.7 19.6 55.2V32.1C19.6 28.6 22.2 25.8 25.6 25.4C35 24.4 46.5 21.8 58 14.5Z"
                        fill="url(#clay-shield-rim)" />
                    <path
                        d="M55 11.5C66.2 18.6 77.6 21.2 86.8 22.2C90.2 22.6 92.8 25.4 92.8 28.9V51.8C92.8 73.1 78.1 89.5 56.8 96.9C55.6 97.3 54.4 97.3 53.2 96.9C31.9 89.5 17.2 73.1 17.2 51.8V28.9C17.2 25.4 19.8 22.6 23.2 22.2C32.4 21.2 43.8 18.6 55 11.5Z"
                        fill="url(#clay-shield-body)" />
                    <ellipse cx="43" cy="30" rx="22" ry="11"
                        fill="url(#clay-shield-spec)" />
                    <path
                        d="M52.5 39.5H61.5C63.4 39.5 65 41.1 65 43V50.5H72.5C74.4 50.5 76 52.1 76 54V63C76 64.9 74.4 66.5 72.5 66.5H65V74C65 75.9 63.4 77.5 61.5 77.5H52.5C50.6 77.5 49 75.9 49 74V66.5H41.5C39.6 66.5 38 64.9 38 63V54C38 52.1 39.6 50.5 41.5 50.5H49V43C49 41.1 50.6 39.5 52.5 39.5Z"
                        fill="#0a5149" fill-opacity="0.16" />
                    <path
                        d="M50.5 37H59.5C61.4 37 63 38.6 63 40.5V48H70.5C72.4 48 74 49.6 74 51.5V60.5C74 62.4 72.4 64 70.5 64H63V71.5C63 73.4 61.4 75 59.5 75H50.5C48.6 75 47 73.4 47 71.5V64H39.5C37.6 64 36 62.4 36 60.5V51.5C36 49.6 37.6 48 39.5 48H47V40.5C47 38.6 48.6 37 50.5 37Z"
                        fill="url(#clay-cross-mint)" />
                    <path d="M50.5 40.2H59C59.8 40.2 60.4 40.8 60.4 41.6V46" stroke="#c4fff5" stroke-opacity="0.55"
                        stroke-width="2.2" stroke-linecap="round" />
                </svg>
            @endif
        </div>
    </div>

    {{-- 2. Kapsul Obat 3D - Kiri Tengah --}}
    <div class="login-clay-item login-clay-item--capsule" data-parallax-depth="0.8">
        <div class="login-clay-float login-clay-float--b">
            @if ($asetKapsul !== null)
                <img src="{{ asset($asetKapsul) }}" alt="" width="82" height="82" decoding="async"
                    class="login-clay-art">
            @else
                <svg class="login-clay-art" viewBox="0 0 112 112" width="82" height="82" fill="none"
                    focusable="false">
                    <defs>
                        <linearGradient id="clay-cap-white" x1="20" y1="22" x2="62"
                            y2="64" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#ffffff" />
                            <stop offset="56%" stop-color="#ebf6f4" />
                            <stop offset="100%" stop-color="#bedad5" />
                        </linearGradient>
                        <linearGradient id="clay-cap-mint" x1="50" y1="44" x2="94"
                            y2="90" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#6ae7d4" />
                            <stop offset="48%" stop-color="#22ab99" />
                            <stop offset="100%" stop-color="#0f7368" />
                        </linearGradient>
                        <linearGradient id="clay-cap-shine" x1="24" y1="24" x2="82"
                            y2="82" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#ffffff" stop-opacity="0.88" />
                            <stop offset="100%" stop-color="#ffffff" stop-opacity="0.06" />
                        </linearGradient>
                        <clipPath id="clay-capsule-clip">
                            <rect x="16" y="34" width="80" height="44" rx="22"
                                transform="rotate(-32 56 56)" />
                        </clipPath>
                    </defs>
                    <g clip-path="url(#clay-capsule-clip)">
                        <rect x="6" y="18" width="52" height="76" transform="rotate(-32 56 56)"
                            fill="url(#clay-cap-white)" />
                        <rect x="55" y="18" width="54" height="76" transform="rotate(-32 56 56)"
                            fill="url(#clay-cap-mint)" />
                        <line x1="56" y1="24" x2="56" y2="88"
                            transform="rotate(-32 56 56)" stroke="#084841" stroke-opacity="0.18"
                            stroke-width="2.4" />
                        <line x1="58" y1="24" x2="58" y2="88"
                            transform="rotate(-32 56 56)" stroke="#ffffff" stroke-opacity="0.35"
                            stroke-width="1.5" />
                        <rect x="14" y="64" width="84" height="18" transform="rotate(-32 56 56)"
                            fill="#063d37" fill-opacity="0.16" />
                        <rect x="26" y="40" width="56" height="8" rx="4"
                            transform="rotate(-32 56 56)" fill="url(#clay-cap-shine)" />
                    </g>
                    <rect x="16.75" y="34.75" width="78.5" height="42.5" rx="21.25"
                        transform="rotate(-32 56 56)" stroke="#ffffff" stroke-opacity="0.32" stroke-width="1.5" />
                </svg>
            @endif
        </div>
    </div>

    {{-- 3. Hati & Aksen Detak 3D - Kanan Bawah --}}
    <div class="login-clay-item login-clay-item--heart" data-parallax-depth="1.1">
        <div class="login-clay-float login-clay-float--c">
            @if ($asetHati !== null)
                <img src="{{ asset($asetHati) }}" alt="" width="84" height="84" decoding="async"
                    class="login-clay-art">
            @else
                <svg class="login-clay-art" viewBox="0 0 112 112" width="84" height="84" fill="none"
                    focusable="false">
                    <defs>
                        <linearGradient id="clay-heart-rim" x1="20" y1="20" x2="96"
                            y2="96" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#f2fffc" />
                            <stop offset="55%" stop-color="#bedfd9" />
                            <stop offset="100%" stop-color="#84b5ad" />
                        </linearGradient>
                        <radialGradient id="clay-heart-body" cx="0" cy="0" r="1"
                            gradientUnits="userSpaceOnUse"
                            gradientTransform="translate(38 34) rotate(48) scale(76 70)">
                            <stop offset="0%" stop-color="#ffffff" />
                            <stop offset="50%" stop-color="#eaf7f4" />
                            <stop offset="86%" stop-color="#c3e1dc" />
                            <stop offset="100%" stop-color="#a2cbc4" />
                        </radialGradient>
                        <radialGradient id="clay-heart-spec" cx="0" cy="0" r="1"
                            gradientUnits="userSpaceOnUse"
                            gradientTransform="translate(38 36) rotate(-18) scale(18 12)">
                            <stop offset="0%" stop-color="#ffffff" stop-opacity="0.92" />
                            <stop offset="100%" stop-color="#ffffff" stop-opacity="0" />
                        </radialGradient>
                        <linearGradient id="clay-pulse-line" x1="28" y1="56" x2="84"
                            y2="56" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#3bcbb8" />
                            <stop offset="50%" stop-color="#149686" />
                            <stop offset="100%" stop-color="#0f7469" />
                        </linearGradient>
                    </defs>
                    <path
                        d="M58.5 96.8C57.6 97.5 56.4 97.5 55.5 96.8C39.2 84.8 18.5 68.5 18.5 46.8C18.5 32.5 29.6 22 43.2 22C50.7 22 57.1 25.5 60.5 30.8C63.9 25.5 70.3 22 77.8 22C91.4 22 102.5 32.5 102.5 46.8C102.5 68.5 81.8 84.8 58.5 96.8Z"
                        fill="url(#clay-heart-rim)" />
                    <path
                        d="M56 93.4C55.1 94.1 53.9 94.1 53 93.4C37.1 81.6 16.5 65.5 16.5 44.3C16.5 30.3 27.4 20 40.8 20C48.2 20 54.4 23.6 56 29.1C57.6 23.6 63.8 20 71.2 20C84.6 20 95.5 30.3 95.5 44.3C95.5 65.5 74.9 81.6 56 93.4Z"
                        fill="url(#clay-heart-body)" />
                    <ellipse cx="38" cy="36" rx="16" ry="10"
                        transform="rotate(-18 38 36)" fill="url(#clay-heart-spec)" />
                    <path d="M31 55.5H43.5L48.5 43.5L55 66.5L60.5 49.5L64.5 55.5H81" stroke="#084841"
                        stroke-opacity="0.16" stroke-width="5.2" stroke-linecap="round" stroke-linejoin="round"
                        transform="translate(1 2)" />
                    <path d="M31 55.5H43.5L48.5 43.5L55 66.5L60.5 49.5L64.5 55.5H81" stroke="url(#clay-pulse-line)"
                        stroke-width="4.6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            @endif
        </div>
    </div>
</div>
