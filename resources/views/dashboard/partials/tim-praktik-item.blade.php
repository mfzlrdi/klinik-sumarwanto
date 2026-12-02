@php
    // Partial ini dipakai untuk render awal (server) sekaligus sebagai <template> klon
    // untuk pembaruan real-time, sehingga markup hanya ada di satu tempat.
    $id = (int) ($petugas['id'] ?? 0);
    $nama = (string) ($petugas['nama'] ?? '');
    $peran = (string) ($petugas['peran'] ?? '');
    $jam = (string) ($petugas['jam_praktik'] ?? '');
    $avatar = $petugas['avatar_url'] ?? null;
    $inisial = (string) ($petugas['inisial'] ?? '');
    $online = (bool) ($petugas['is_online'] ?? false);
    $aktif = (bool) ($petugas['is_aktif'] ?? true);
    $statusLabel = (string) ($petugas['status_label'] ?? '');
    $statusJudul = (string) ($petugas['status_judul'] ?? '');
@endphp

<li data-tim-item data-id="{{ $id }}" data-online="{{ $online ? '1' : '0' }}" data-status-aktif="{{ $aktif ? '1' : '0' }}"
    class="flex items-center gap-3 px-5 py-2.5 transition-colors duration-150 hover:bg-slate-50/70">
    <span data-field="avatar" data-foto="{{ $avatar }}"
        class="relative inline-grid size-10 aspect-square shrink-0 place-items-center overflow-hidden rounded-full bg-teal-soft font-display text-[11px] font-bold text-teal-800 transition-opacity duration-200 {{ $online ? '' : 'opacity-75' }}">
        <img data-field="foto" @if ($avatar) src="{{ $avatar }}" @endif
            alt="{{ $avatar ? 'Foto ' . $nama : '' }}" loading="lazy" decoding="async"
            onerror="this.classList.add('hidden'); this.alt = ''; this.nextElementSibling?.classList.remove('hidden');"
            class="aspect-square size-full bg-slate-100 object-cover object-center @if (! $avatar) hidden @endif">
        <span data-field="inisial" @class(['select-none', 'hidden' => (bool) $avatar]) aria-hidden="true">{{ $inisial }}</span>
    </span>

    <span class="min-w-0 flex-1">
        <span data-field="nama" class="block truncate text-[12.5px] font-semibold text-slate-700">{{ $nama }}</span>
        <span class="mt-0.5 block truncate text-[11px] text-slate-400">
            <span data-field="peran">{{ $peran }}</span>
            <span aria-hidden="true"> · </span>
            <span data-field="jam">{{ $jam }}</span>
        </span>
    </span>

    <span data-field="status" data-online="{{ $online ? '1' : '0' }}" data-status-aktif="{{ $aktif ? '1' : '0' }}"
        class="tim-status shrink-0" title="{{ $statusJudul }}" aria-label="{{ $statusJudul }}">
        <span class="tim-status-dot" aria-hidden="true"></span>
        <span data-field="status-teks">{{ $statusLabel }}</span>
    </span>
</li>
