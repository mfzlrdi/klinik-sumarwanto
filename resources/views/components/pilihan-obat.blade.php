@props(['obat', 'terpilih' => null])

<option value="">- Pilih obat -</option>
@foreach ($obat as $o)
    @php
        $metaObat = collect([$o->kekuatan_obat, $o->bentuk_sediaan])->filter()->implode(' · ');
        if ($o->satuan_obat) {
            $metaObat = $metaObat !== '' ? $metaObat.' · per '.$o->satuan_obat : 'per '.$o->satuan_obat;
        }
    @endphp
    <option value="{{ $o->id_obat }}"
        data-nama="{{ $o->nama_obat }}"
        data-meta="{{ $metaObat }}"
        data-satuan="{{ $o->satuan_obat ?? '' }}"
        data-stok="{{ $o->stok }}"
        data-stok-min="{{ $o->stok_minimum }}"
        data-status-stok="{{ $o->statusStok() }}"
        data-label-stok="{{ $o->labelStatusStok() }}"
        @selected($terpilih == $o->id_obat)>{{ $o->namaLengkap() }}</option>
@endforeach
