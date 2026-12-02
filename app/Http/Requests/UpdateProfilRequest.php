<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class UpdateProfilRequest extends FormRequest
{
    protected $errorBag = 'profil';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Bagian profil yang sedang diperbarui: akun, keamanan, atau profesi.
     */
    public function bagian(): string
    {
        $bagian = (string) $this->input('bagian', 'akun');

        return in_array($bagian, ['akun', 'keamanan', 'profesi'], true) ? $bagian : 'akun';
    }

    /**
     * Aturan diubah sesuai bagian formulir. Data profesi (SIP & telepon) hanya untuk dokter.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->bagian() === 'keamanan') {
            return [
                'kata_sandi_sekarang' => ['required', 'string'],
                'kata_sandi' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
                'kata_sandi_confirmation' => ['required', 'string'],
            ];
        }

        if ($this->bagian() === 'profesi') {
            $punyaProfilDokter = $this->user()->memilikiPeran('dokter') && $this->user()->dokter !== null;

            return [
                'nomor_sip' => $punyaProfilDokter ? ['nullable', 'string', 'max:50'] : ['prohibited'],
                'nomor_telepon_profesional' => $punyaProfilDokter ? ['nullable', 'string', 'max:30'] : ['prohibited'],
            ];
        }

        return [
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:120'],
            'alamat_email' => ['required', 'email', 'max:190', 'unique:pengguna,alamat_email,'.$this->user()->id_pengguna.',id_pengguna'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->bagian() !== 'keamanan' || $validator->errors()->has('kata_sandi_sekarang')) {
                    return;
                }

                if (! Hash::check((string) $this->input('kata_sandi_sekarang'), $this->user()->kata_sandi)) {
                    $validator->errors()->add('kata_sandi_sekarang', 'Kata sandi saat ini tidak sesuai.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 karakter.',
            'alamat_email.required' => 'Alamat email wajib diisi.',
            'alamat_email.email' => 'Format email tidak valid.',
            'alamat_email.unique' => 'Email sudah digunakan akun lain.',
            'foto_profil.image' => 'Berkas foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Foto profil harus berformat JPG, PNG, atau WebP.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2 MB.',
            'hapus_foto.boolean' => 'Permintaan hapus foto tidak valid.',
            'kata_sandi.required' => 'Kata sandi baru wajib diisi.',
            'kata_sandi.min' => 'Kata sandi baru minimal 8 karakter.',
            'kata_sandi.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'kata_sandi_sekarang.required' => 'Kata sandi saat ini wajib diisi.',
            'nomor_sip.max' => 'Nomor SIP maksimal 50 karakter.',
            'nomor_telepon_profesional.max' => 'Telepon profesional maksimal 30 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap',
            'alamat_email' => 'alamat email',
            'foto_profil' => 'foto profil',
            'hapus_foto' => 'hapus foto',
            'kata_sandi' => 'kata sandi baru',
            'kata_sandi_sekarang' => 'kata sandi saat ini',
            'kata_sandi_confirmation' => 'konfirmasi kata sandi',
            'nomor_sip' => 'nomor SIP',
            'nomor_telepon_profesional' => 'telepon profesional',
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw (new ValidationException($validator))
            ->errorBag($this->errorBag)
            ->redirectTo(route('profil.index', ['tab' => $this->bagian()]));
    }
}
