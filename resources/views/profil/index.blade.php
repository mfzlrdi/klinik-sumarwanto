@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    @php
        $errorProfil = $errors->getBag('profil');
        $inisial = $pengguna->inisial();
        $urlFoto = $pengguna->urlFotoProfil();

        $daftarTab = [
            ['kunci' => 'akun', 'label' => 'Data Akun', 'ikon' => 'user-round', 'deskripsi' => 'Nama & email'],
            ['kunci' => 'keamanan', 'label' => 'Keamanan', 'ikon' => 'shield-check', 'deskripsi' => 'Kata sandi'],
        ];
        if ($punyaProfilDokter) {
            $daftarTab[] = ['kunci' => 'profesi', 'label' => 'Data Profesi', 'ikon' => 'stethoscope', 'deskripsi' => 'SIP & telepon'];
        }
    @endphp

    <x-page-header judul="Profil Saya" deskripsi="Kelola data akun, keamanan, dan data profesi Anda. Perubahan langsung diterapkan setelah disimpan." />

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-4">
            <div class="flex gap-1 overflow-x-auto rounded-xl border border-slate-200 bg-white p-1 shadow-sm" role="tablist" aria-label="Bagian profil">
                @foreach ($daftarTab as $t)
                    <a href="{{ route('profil.index', ['tab' => $t['kunci']]) }}" role="tab" aria-selected="{{ $tab === $t['kunci'] ? 'true' : 'false' }}" @class([
                        'inline-flex shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-[12px] font-semibold transition-colors',
                        'bg-teal-solid text-white shadow-sm' => $tab === $t['kunci'],
                        'text-slate-500 hover:bg-slate-100 hover:text-slate-700' => $tab !== $t['kunci'],
                    ])>
                        <i data-lucide="{{ $t['ikon'] }}" class="size-4"></i>
                        <span>{{ $t['label'] }}</span>
                    </a>
                @endforeach
            </div>

            @if ($tab === 'akun')
                <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" data-profil-form="akun" class="animate-fade-in rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="bagian" value="akun">

                    <div class="mb-5 flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600"><i data-lucide="id-card" class="size-4"></i></span>
                        <div>
                            <h2 class="text-[13.5px] font-semibold text-slate-800">Data Akun</h2>
                            <p class="text-[11px] text-slate-600">Nama dan alamat email yang digunakan untuk masuk.</p>
                        </div>
                    </div>

                    <div class="mb-5 flex flex-col gap-4 rounded-xl border border-slate-100 bg-slate-50/60 p-4 sm:flex-row sm:items-center">
                        <div class="relative shrink-0" data-profil-foto>
                            <span class="grid size-20 place-items-center overflow-hidden rounded-full bg-teal-solid font-display text-[22px] font-bold text-white ring-4 ring-white">
                                <img
                                    data-foto-preview
                                    @if ($urlFoto) src="{{ $urlFoto }}" @endif
                                    data-foto-alt="Foto profil {{ $pengguna->nama_lengkap }}"
                                    alt="{{ $urlFoto ? 'Foto profil ' . $pengguna->nama_lengkap : '' }}"
                                    onerror="this.classList.add('hidden'); this.removeAttribute('src'); this.alt = ''; this.nextElementSibling?.classList.remove('hidden'); this.nextElementSibling?.setAttribute('aria-hidden', 'false');"
                                    class="aspect-square size-full bg-slate-100 object-cover object-center {{ $urlFoto ? '' : 'hidden' }}">
                                <span data-foto-inisial class="select-none {{ $urlFoto ? 'hidden' : '' }}" aria-hidden="{{ $urlFoto ? 'true' : 'false' }}">{{ $inisial }}</span>
                            </span>
                            <span class="absolute -bottom-1 -right-1 flex size-7 items-center justify-center rounded-full bg-teal-solid text-white ring-2 ring-white"><i data-lucide="camera" class="size-3.5"></i></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[12.5px] font-semibold text-slate-700">Foto profil</p>
                            <p class="mt-0.5 text-[11px] leading-4 text-slate-600">Format JPG, PNG, atau WebP. Maksimal 2 MB. Foto akan tampil di navbar dan profil Anda.</p>
                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                <button type="button" data-foto-pilih class="inline-flex items-center gap-1.5 rounded-lg border border-teal-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-teal-700 transition-colors hover:bg-teal-50">
                                    <i data-lucide="upload" class="size-3.5"></i>Pilih foto
                                </button>
                                <input id="foto_profil" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-foto-input>
                                <button type="button" data-foto-hapus class="{{ $urlFoto ? '' : 'hidden' }} inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-rose-600 transition-colors hover:bg-rose-50">
                                    <i data-lucide="trash-2" class="size-3.5"></i>Hapus
                                </button>
                                <span data-foto-nama class="hidden truncate text-[11px] text-slate-500"></span>
                            </div>
                            <input type="hidden" name="hapus_foto" value="0" data-foto-hapus-field>
                            <p data-foto-error class="mt-1.5 hidden text-[11px] text-rose-600"></p>
                            @if ($errorProfil->has('foto_profil'))
                                <p class="mt-1.5 text-[11px] text-rose-600">{{ $errorProfil->first('foto_profil') }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="nama_lengkap" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Nama lengkap <span class="text-rose-500">*</span></label>
                            <input id="nama_lengkap" name="nama_lengkap" data-profil-field="nama_lengkap" type="text" value="{{ old('nama_lengkap', $pengguna->nama_lengkap) }}" autocomplete="name" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-500 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <p data-profil-error="nama_lengkap" class="mt-1.5 text-[11px] text-rose-600 {{ $errorProfil->has('nama_lengkap') ? '' : 'hidden' }}">{{ $errorProfil->first('nama_lengkap') }}</p>
                        </div>
                        <div>
                            <label for="alamat_email" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Alamat email <span class="text-rose-500">*</span></label>
                            <input id="alamat_email" name="alamat_email" data-profil-field="alamat_email" data-profil-email-url="{{ route('profil.validasi') }}" type="email" value="{{ old('alamat_email', $pengguna->alamat_email) }}" autocomplete="email" inputmode="email" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-500 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <p data-profil-error="alamat_email" class="mt-1.5 text-[11px] text-rose-600 {{ $errorProfil->has('alamat_email') ? '' : 'hidden' }}">{{ $errorProfil->first('alamat_email') }}</p>
                            <p data-profil-email-info class="mt-1.5 hidden text-[11px]"></p>
                            <p class="mt-1.5 text-[10.5px] text-slate-600">Gunakan alamat email aktif. Email ini dipakai untuk masuk ke aplikasi.</p>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                            <i data-lucide="save" class="size-4"></i>Simpan Data Akun
                        </button>
                    </div>
                </form>
            @endif

            @if ($tab === 'keamanan')
                <form method="POST" action="{{ route('profil.update') }}" data-profil-form="keamanan" class="animate-fade-in rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="bagian" value="keamanan">

                    <div class="mb-5 flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><i data-lucide="shield-check" class="size-4"></i></span>
                        <div>
                            <h2 class="text-[13.5px] font-semibold text-slate-800">Keamanan</h2>
                            <p class="text-[11px] text-slate-600">Ubah kata sandi akun Anda secara berkala.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="kata_sandi_sekarang" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Kata sandi saat ini <span class="text-rose-500">*</span></label>
                            <div data-password-toggle class="relative">
                                <input id="kata_sandi_sekarang" name="kata_sandi_sekarang" data-profil-field="kata_sandi_sekarang" type="password" autocomplete="current-password" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 pr-11 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                <button type="button" data-password-toggle="kata_sandi_sekarang" aria-label="Tampilkan kata sandi" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-500 transition-colors hover:text-teal-700"><i data-lucide="eye" class="size-4"></i></button>
                            </div>
                            <p data-profil-error="kata_sandi_sekarang" class="mt-1.5 text-[11px] text-rose-600 {{ $errorProfil->has('kata_sandi_sekarang') ? '' : 'hidden' }}">{{ $errorProfil->first('kata_sandi_sekarang') }}</p>
                        </div>

                        <div>
                            <label for="kata_sandi" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Kata sandi baru <span class="text-rose-500">*</span></label>
                            <div data-password-toggle class="relative">
                                <input id="kata_sandi" name="kata_sandi" data-profil-field="kata_sandi" type="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 pr-11 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                <button type="button" data-password-toggle="kata_sandi" aria-label="Tampilkan kata sandi" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-500 transition-colors hover:text-teal-700"><i data-lucide="eye" class="size-4"></i></button>
                            </div>
                            <div class="mt-2 flex items-center gap-2">
                                <div class="flex flex-1 gap-1" aria-hidden="true">
                                    @for ($i = 0; $i < 4; $i++)
                                        <span data-sandi-bar class="h-1 flex-1 rounded-full bg-slate-200 transition-colors duration-300"></span>
                                    @endfor
                                </div>
                                <span data-sandi-info class="min-w-[62px] text-right text-[10.5px] font-medium text-slate-600"></span>
                            </div>
                            <p data-profil-error="kata_sandi" class="mt-1.5 text-[11px] text-rose-600 {{ $errorProfil->has('kata_sandi') ? '' : 'hidden' }}">{{ $errorProfil->first('kata_sandi') }}</p>
                            <p class="mt-1.5 text-[10.5px] text-slate-600">Minimal 8 karakter, mengandung huruf dan angka.</p>
                        </div>

                        <div>
                            <label for="kata_sandi_confirmation" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Konfirmasi kata sandi baru <span class="text-rose-500">*</span></label>
                            <div data-password-toggle class="relative">
                                <input id="kata_sandi_confirmation" name="kata_sandi_confirmation" data-profil-field="kata_sandi_confirmation" type="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 pr-11 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                <button type="button" data-password-toggle="kata_sandi_confirmation" aria-label="Tampilkan kata sandi" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-500 transition-colors hover:text-teal-700"><i data-lucide="eye" class="size-4"></i></button>
                            </div>
                            <p data-profil-error="kata_sandi_confirmation" class="mt-1.5 text-[11px] text-rose-600 {{ $errorProfil->has('kata_sandi_confirmation') ? '' : 'hidden' }}">{{ $errorProfil->first('kata_sandi_confirmation') }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                            <i data-lucide="shield-check" class="size-4"></i>Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            @endif

            @if ($tab === 'profesi' && $punyaProfilDokter)
                <form method="POST" action="{{ route('profil.update') }}" data-profil-form="profesi" class="animate-fade-in rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="bagian" value="profesi">

                    <div class="mb-5 flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-violet-50 text-violet-600"><i data-lucide="stethoscope" class="size-4"></i></span>
                        <div>
                            <h2 class="text-[13.5px] font-semibold text-slate-800">Data Profesi Dokter</h2>
                            <p class="text-[11px] text-slate-600">Data ini muncul pada dokumen pemeriksaan dan resep.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="nomor_sip" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Nomor SIP</label>
                            <input id="nomor_sip" name="nomor_sip" data-profil-field="nomor_sip" type="text" value="{{ old('nomor_sip', $pengguna->dokter->nomor_sip) }}" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-500 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20" placeholder="Contoh: SIP-001/2026">
                            <p data-profil-error="nomor_sip" class="mt-1.5 text-[11px] text-rose-600 {{ $errorProfil->has('nomor_sip') ? '' : 'hidden' }}">{{ $errorProfil->first('nomor_sip') }}</p>
                        </div>
                        <div>
                            <label for="nomor_telepon_profesional" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Telepon profesional</label>
                            <input id="nomor_telepon_profesional" name="nomor_telepon_profesional" data-profil-field="nomor_telepon_profesional" type="tel" value="{{ old('nomor_telepon_profesional', $pengguna->dokter->nomor_telepon_profesional) }}" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-500 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20" placeholder="Contoh: 081200000001">
                            <p data-profil-error="nomor_telepon_profesional" class="mt-1.5 text-[11px] text-rose-600 {{ $errorProfil->has('nomor_telepon_profesional') ? '' : 'hidden' }}">{{ $errorProfil->first('nomor_telepon_profesional') }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                            <i data-lucide="save" class="size-4"></i>Simpan Data Profesi
                        </button>
                    </div>
                </form>
            @endif
        </div>

        <aside class="space-y-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center gap-3">
                    <x-avatar :akun="$pengguna" ukuran="size-12" teks="text-[13px]" />
                    <div class="min-w-0">
                        <p class="truncate text-[13.5px] font-semibold text-slate-800">{{ $pengguna->nama_lengkap }}</p>
                        <p class="mt-0.5 truncate text-[11.5px] text-slate-600">{{ $pengguna->alamat_email }}</p>
                    </div>
                </div>
                <dl class="mt-4 space-y-2.5 border-t border-slate-100 pt-4 text-[11.5px]">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Peran</dt>
                        <dd class="text-right font-semibold text-slate-700">{{ $pengguna->namaPeran() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Status akun</dt>
                        <dd class="inline-flex items-center gap-1.5 font-semibold {{ $pengguna->status_aktif ? 'text-emerald-600' : 'text-rose-600' }}">
                            <span class="size-1.5 rounded-full bg-current"></span>{{ $pengguna->status_aktif ? 'Aktif' : 'Nonaktif' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Terakhir masuk</dt>
                        <dd class="text-right font-semibold text-slate-700">{{ $pengguna->terakhir_masuk_pada?->translatedFormat('j M Y · H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl border border-teal-100 bg-teal-50/60 p-4">
                <p class="flex items-center gap-2 text-[12px] font-semibold text-teal-800"><i data-lucide="shield-check" class="size-4"></i>Keamanan akun</p>
                <p class="mt-1.5 text-[11.5px] leading-5 text-teal-700">Gunakan kata sandi yang kuat dan jangan bagikan akses akun kepada orang lain. Aktivitas akun tercatat untuk keamanan informasi pasien.</p>
            </section>
        </aside>
    </div>
@endsection
