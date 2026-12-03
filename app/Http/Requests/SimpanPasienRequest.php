<?php

namespace App\Http\Requests;

use App\Models\Pasien;
use App\Support\NormalisasiPasien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class SimpanPasienRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pasien = $this->pasienRoute();

        if ($pasien !== null) {
            return Gate::allows('update', $pasien);
        }

        return Gate::allows('create', Pasien::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_lengkap' => is_string($this->input('nama_lengkap')) ? trim($this->input('nama_lengkap')) : $this->input('nama_lengkap'),
            'nomor_identitas' => NormalisasiPasien::nik($this->input('nomor_identitas')),
            'nomor_telepon' => NormalisasiPasien::telepon($this->input('nomor_telepon')),
            'alamat' => is_string($this->input('alamat')) ? trim($this->input('alamat')) : $this->input('alamat'),
            'alamat_email' => is_string($this->input('alamat_email')) ? trim($this->input('alamat_email')) : $this->input('alamat_email'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'nomor_identitas' => ['nullable', 'digits:16'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['nullable', 'in:laki_laki,perempuan'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'regex:/^0\d{9,14}$/'],
            'alamat_email' => ['nullable', 'email', 'max:190'],
            'catatan_administratif' => ['nullable', 'string'],
            'konfirmasi_telepon_duplikat' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_identitas.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'nomor_telepon.regex' => 'Nomor telepon harus diawali angka 0 dan terdiri dari 10–15 digit angka.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap',
            'nomor_identitas' => 'nomor identitas (NIK)',
            'tanggal_lahir' => 'tanggal lahir',
            'jenis_kelamin' => 'jenis kelamin',
            'nomor_telepon' => 'nomor telepon',
            'alamat_email' => 'alamat email',
            'konfirmasi_telepon_duplikat' => 'konfirmasi nomor telepon keluarga',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $pasienEdit = $this->pasienRoute();
            $ignoreId = $pasienEdit?->id_pasien;

            $nik = $this->input('nomor_identitas');
            if (is_string($nik) && $nik !== '' && ! $validator->errors()->has('nomor_identitas')) {
                $bentrokNik = Pasien::query()
                    ->select(['id_pasien', 'nama_lengkap', 'nomor_rekam_medis'])
                    ->where('nomor_identitas', $nik)
                    ->when($ignoreId !== null, fn ($q) => $q->where('id_pasien', '!=', $ignoreId))
                    ->first();

                if ($bentrokNik !== null) {
                    $validator->errors()->add(
                        'nomor_identitas',
                        "NIK sudah terdaftar atas nama {$bentrokNik->nama_lengkap} ({$bentrokNik->nomor_rekam_medis}). Satu NIK hanya dapat dimiliki satu pasien."
                    );

                    if ($this->hasSession()) {
                        $this->session()->flash('nik_duplikat_pasien', [
                            'id_pasien' => $bentrokNik->id_pasien,
                            'nama_lengkap' => $bentrokNik->nama_lengkap,
                            'nomor_rekam_medis' => $bentrokNik->nomor_rekam_medis,
                            'url_kunjungan' => route('kunjungan.create', ['pasien_id' => $bentrokNik->id_pasien]),
                            'url_detail' => route('pasien.show', $bentrokNik),
                        ]);
                    }
                }
            }

            $telepon = $this->input('nomor_telepon');
            if (is_string($telepon) && $telepon !== '' && ! $validator->errors()->has('nomor_telepon')) {
                $teleponLama = $pasienEdit !== null
                    ? NormalisasiPasien::telepon($pasienEdit->nomor_telepon)
                    : null;

                // Mode Edit: jika nomor telepon tidak berubah, izinkan penyimpanan tanpa meminta centang ulang.
                $teleponSamaSepertiSebelumnya = $pasienEdit !== null && $teleponLama === $telepon;

                if (! $teleponSamaSepertiSebelumnya) {
                    $queryTelepon = Pasien::query()
                        ->select(['id_pasien', 'nama_lengkap', 'nomor_rekam_medis'])
                        ->where('nomor_telepon', $telepon)
                        ->when($ignoreId !== null, fn ($q) => $q->where('id_pasien', '!=', $ignoreId));

                    $totalBentrok = (clone $queryTelepon)->count();

                    if ($totalBentrok > 0) {
                        $daftarBentrok = $queryTelepon
                            ->orderBy('id_pasien')
                            ->limit(3)
                            ->get()
                            ->map(fn (Pasien $p): array => [
                                'id_pasien' => $p->id_pasien,
                                'nama_lengkap' => $p->nama_lengkap,
                                'nomor_rekam_medis' => $p->nomor_rekam_medis,
                                'url_kunjungan' => route('kunjungan.create', ['pasien_id' => $p->id_pasien]),
                            ])
                            ->all();

                        $sudahKonfirmasi = $this->boolean('konfirmasi_telepon_duplikat');

                        if (! $sudahKonfirmasi) {
                            $validator->errors()->add(
                                'konfirmasi_telepon_duplikat',
                                'Nomor telepon ini sudah digunakan oleh pasien lain. Centang konfirmasi nomor HP keluarga untuk melanjutkan.'
                            );
                        }

                        if ((! $sudahKonfirmasi || $validator->errors()->isNotEmpty()) && $this->hasSession()) {
                            $this->session()->flash('peringatan_telepon_duplikat', [
                                'total' => $totalBentrok,
                                'daftar_pasien' => $daftarBentrok,
                            ]);
                        }
                    }
                }
            }
        });
    }

    /**
     * Ambil atribut biodata bersih yang siap disimpan ke tabel pasien.
     *
     * @return array<string, mixed>
     */
    public function dataPasien(): array
    {
        return Arr::except($this->validated(), ['konfirmasi_telepon_duplikat']);
    }

    private function pasienRoute(): ?Pasien
    {
        $pasien = $this->route('pasien');

        return $pasien instanceof Pasien ? $pasien : null;
    }
}
