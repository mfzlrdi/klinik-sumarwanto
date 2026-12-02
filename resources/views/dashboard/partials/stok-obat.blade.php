@php
    $daftarObat = $obatMenipis['daftar'] ?? collect();
    $totalObat = $obatMenipis['total'] ?? $daftarObat->count();
@endphp

<section class="flex h-[420px] min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition-shadow hover:shadow-[0_18px_40px_-28px_rgba(15,23,42,.35)]">
    <div class="flex shrink-0 items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="text-[13.5px] font-semibold text-slate-800">Stok obat perlu dipantau</h2>
            <p class="mt-0.5 text-[11px] text-slate-400">
                @if ($totalObat > 0)
                    {{ $totalObat }} jenis perlu restock.
                @else
                    Semua stok obat dalam kondisi aman.
                @endif
            </p>
        </div>
        <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $totalObat > 0 ? 'bg-rose-50 text-rose-500' : 'bg-emerald-50 text-emerald-600' }}">
            <i data-lucide="package" class="size-5"></i>
        </span>
    </div>

    @if ($daftarObat->isEmpty())
        <div class="flex flex-1 flex-col items-center justify-center px-5 py-8 text-center">
            <span class="mx-auto grid size-11 place-items-center rounded-full bg-emerald-50 text-emerald-600">
                <i data-lucide="circle-check" class="size-5"></i>
            </span>
            <p class="mt-3 text-[12.5px] font-semibold text-slate-700">Semua stok obat dalam kondisi aman</p>
            <p class="mt-1 text-[11px] leading-5 text-slate-400">Tidak ada obat aktif yang habis atau berada pada batas minimum.</p>
        </div>
    @else
        <ul class="dashboard-scrollbar max-h-[300px] divide-y divide-slate-50 overflow-y-auto overscroll-contain">
            @foreach ($daftarObat as $item)
                @php
                    $habis = $item->statusStok() === 'habis';
                    $mendekati = $item->mendekatiBatasMinimum();
                    $persenMin = $item->persenStokMinimum();
                    $lebarBar = $item->persenBarStok();
                @endphp
                <li class="px-5 py-3 transition-colors hover:bg-slate-50/70">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-lg {{ $habis ? 'bg-rose-50 text-rose-500' : 'bg-amber-50 text-amber-600' }}">
                            <i data-lucide="pill" class="size-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-[12.5px] font-semibold text-slate-700">{{ $item->namaLengkap() }}</span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $habis ? 'bg-rose-50 text-rose-700 ring-rose-200/80' : 'bg-amber-50 text-amber-800 ring-amber-200/80' }}">
                                    {{ $habis ? 'Habis' : 'Menipis' }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-[10.5px] text-slate-400">
                                Stok: <span class="font-semibold tabular-nums {{ $habis ? 'text-rose-600' : 'text-amber-700' }}">{{ $item->stok }} {{ $item->satuan_obat }}</span>
                                · Min: <span class="font-medium text-slate-500 tabular-nums">{{ $item->batasStokMinimum() }}</span>
                                @if ($mendekati)
                                    <span class="text-amber-700">(Mendekati batas)</span>
                                @else
                                    <span class="text-slate-400 tabular-nums">({{ $persenMin }}%)</span>
                                @endif
                            </p>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="stok-bar-tumbuh h-full rounded-full {{ $habis ? 'bg-rose-500' : 'bg-amber-500' }}" style="width: {{ $lebarBar }}%"></div>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($bolehKelolaStok ?? false)
            <div class="shrink-0 border-t border-slate-100 px-5 py-3">
                <a href="{{ route('obat.index', ['stok' => 'perlu_restock', 'status' => 'aktif']) }}" class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold text-teal-700 hover:underline">
                    Kelola stok obat <i data-lucide="arrow-right" class="size-3.5"></i>
                </a>
            </div>
        @elseif ($bolehBeriTahu ?? false)
            <div class="shrink-0 border-t border-slate-100 px-5 py-3">
                <form method="POST" action="{{ route('stok.notifikasi') }}" data-confirm data-confirm-title="Beri tahu administrator?" data-confirm-message="Administrator akan menerima notifikasi tentang {{ $totalObat }} jenis obat yang perlu restock." data-confirm-label="Ya, kirim" data-confirm-ikon="bell-ring">
                    @csrf
                    <button type="submit" class="inline-flex w-full items-center justify-between gap-2 rounded-lg bg-rose-50 px-3 py-2 text-[11.5px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-200 transition-colors hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-400">
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="bell-ring" class="size-3.5"></i>Beri tahu administrator</span>
                        <i data-lucide="send" class="size-3.5"></i>
                    </button>
                </form>
            </div>
        @endif
    @endif
</section>
