@props([
    'akun' => null,
    'nama' => null,
    'foto' => null,
    'inisial' => null,
    'ukuran' => 'size-9',
    'teks' => 'text-[11px]',
    'warna' => 'bg-teal-solid text-white',
])

@php
    $nama = $nama ?? $akun?->nama_lengkap ?? 'Pengguna';
    $foto = $foto ?? $akun?->urlFotoProfil();
    $inisialTampil = $inisial ?? collect(preg_split('/\s+/', trim($nama)))
        ->filter()
        ->take(2)
        ->map(fn ($bagian) => mb_strtoupper(mb_substr($bagian, 0, 1)))
        ->implode('');
@endphp

<span {{ $attributes->merge(['class' => "relative inline-grid $ukuran aspect-square shrink-0 place-items-center overflow-hidden rounded-full font-display $teks font-bold $warna"]) }} title="{{ $nama }}">
    @if ($foto)
        <img
            src="{{ $foto }}"
            alt="Foto profil {{ $nama }}"
            loading="lazy"
            decoding="async"
            onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden'); this.parentElement?.classList.replace('ring-slate-200/80', 'ring-teal-200/80');"
            class="aspect-square size-full bg-slate-100 object-cover object-center">
        <span class="hidden select-none" aria-hidden="true">{{ $inisialTampil }}</span>
    @else
        {{ $inisialTampil }}
    @endif
</span>
