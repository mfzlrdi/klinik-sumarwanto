@props([
    'label' => 'Simpan',
    'loadingText' => 'Menyimpan...',
    'successText' => 'Data Tersimpan',
    'toastJudul' => '',
    'disabled' => false,
])

<button
    type="submit"
    data-tombol-simpan
    data-state="idle"
    data-label-awal="{{ $label }}"
    data-loading-text="{{ $loadingText }}"
    data-success-text="{{ $successText }}"
    @if ($toastJudul !== '') data-toast-judul="{{ $toastJudul }}" @endif
    @disabled($disabled)
    {{ $attributes->merge([
        'class' => 'tombol-simpan relative inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-[12.5px] font-semibold text-white shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 disabled:cursor-not-allowed disabled:opacity-55',
    ]) }}
>
    <span class="tombol-simpan-ripple-wrap" aria-hidden="true">
        <span class="tombol-simpan-ripple" data-tombol-simpan-ripple></span>
    </span>
    <span class="tombol-simpan-ikon relative inline-flex size-4 shrink-0 items-center justify-center" aria-hidden="true">
        <svg class="tombol-simpan-svg-spinner" viewBox="0 0 24 24" fill="none" focusable="false">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.28" stroke-width="2.4" />
            <path d="M12 3a9 9 0 0 1 9 9" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" />
        </svg>
        <svg class="tombol-simpan-svg-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"
            stroke-linecap="round" stroke-linejoin="round" focusable="false">
            <path class="tombol-simpan-check-path" pathLength="1" d="M5 12.75l4.25 4.25L19 7.25" />
        </svg>
    </span>
    <span class="tombol-simpan-teks" data-tombol-simpan-teks>{{ $label }}</span>
</button>
