@php
    $anggotaTim = $timPraktik['anggota'] ?? [];
    $jumlahOnline = (int) ($timPraktik['online_count'] ?? 0);
    $jumlahTotal = (int) ($timPraktik['total_count'] ?? count($anggotaTim));
    $ringkasan = $timPraktik['ringkasan'] ?? 'Belum ada petugas terdaftar.';
    $bolehKelola = $bolehKelolaTim ?? false;
@endphp

<section data-tim-praktik data-tim-url="{{ route('dashboard.tim-praktik') }}"
    class="dashboard-widget-card flex h-full min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="flex shrink-0 items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-[13.5px] font-semibold text-slate-800">Tim praktik hari ini</h2>
                <span class="tim-live" data-tim-live title="Status diperbarui otomatis tanpa memuat ulang halaman">
                    <span class="tim-live-dot" aria-hidden="true"></span>
                    Live
                </span>
            </div>
            <p class="mt-1 text-[11px] leading-4 text-slate-600" data-tim-ringkas aria-live="polite">{{ $ringkasan }}</p>
        </div>
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600">
            <i data-lucide="users" class="size-5"></i>
        </span>
    </div>

    <x-empty-state data-tim-kosong="1" icon="users" title="Belum ada petugas"
        description="Akun dokter, resepsionis, dan administrator akan tampil di sini." @class(['flex-1', 'hidden' => count($anggotaTim) > 0]) />

    <ul data-tim-daftar
        class="dashboard-scrollbar max-h-[320px] min-h-0 flex-1 divide-y divide-slate-50 overflow-y-auto overscroll-contain @if (count($anggotaTim) === 0) hidden @endif"
        aria-label="Daftar petugas praktik beserta status kehadiran">
        @foreach ($anggotaTim as $petugas)
            @include('dashboard.partials.tim-praktik-item', ['petugas' => $petugas])
        @endforeach
    </ul>

    {{-- Klon untuk petugas baru yang muncul saat polling (markup sama dengan render awal). --}}
    <template data-tim-template>
        @include('dashboard.partials.tim-praktik-item', ['petugas' => []])
    </template>

    @if ($bolehKelola)
        <div class="mt-auto shrink-0 border-t border-slate-100 px-5 py-3">
            <a href="{{ route('pengguna.index') }}"
                class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold text-teal-700 hover:underline">
                Kelola tim praktik <i data-lucide="arrow-right" class="size-3.5"></i>
            </a>
        </div>
    @endif
</section>
