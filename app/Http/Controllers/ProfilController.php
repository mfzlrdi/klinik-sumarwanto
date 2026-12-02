<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Http\Requests\UpdateProfilRequest;
use App\Models\CatatanAktivitas;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user()->loadMissing('peran', 'dokter');
        $punyaProfilDokter = $pengguna->memilikiPeran('dokter') && $pengguna->dokter !== null;

        $tab = (string) $request->query('tab', 'akun');

        if (! in_array($tab, ['akun', 'keamanan', 'profesi'], true)) {
            $tab = 'akun';
        }

        if ($tab === 'profesi' && ! $punyaProfilDokter) {
            $tab = 'akun';
        }

        return view('profil.index', [
            'pengguna' => $pengguna,
            'tab' => $tab,
            'punyaProfilDokter' => $punyaProfilDokter,
        ]);
    }

    public function update(UpdateProfilRequest $request): RedirectResponse
    {
        $pengguna = $request->user();
        $data = $request->validated();
        $bagian = $request->bagian();

        if ($bagian === 'keamanan') {
            $pengguna->forceFill(['kata_sandi' => Hash::make($data['kata_sandi'])])->save();

            $judul = 'Kata sandi diperbarui';
            $pesan = 'Kata sandi akun Anda berhasil diubah.';
        } elseif ($bagian === 'profesi') {
            if ($pengguna->dokter === null) {
                return redirect()->route('profil.index', ['tab' => 'profesi'])->with('toast', [
                    'jenis' => 'galat',
                    'judul' => 'Tidak dapat diubah',
                    'pesan' => 'Data profesi hanya tersedia untuk akun dokter.',
                ]);
            }

            $pengguna->dokter->update([
                'nomor_sip' => $data['nomor_sip'] ?? null,
                'nomor_telepon_profesional' => $data['nomor_telepon_profesional'] ?? null,
            ]);

            $judul = 'Data profesi diperbarui';
            $pesan = 'Nomor SIP dan telepon profesional berhasil disimpan.';
        } else {
            $fotoBerubah = false;

            $pengguna->forceFill([
                'nama_lengkap' => $data['nama_lengkap'],
                'alamat_email' => mb_strtolower($data['alamat_email']),
            ]);

            if ($request->hasFile('foto_profil')) {
                $lama = $pengguna->foto_profil;
                $pengguna->foto_profil = $request->file('foto_profil')->store('foto-profil', 'public');
                $fotoBerubah = true;
                $pengguna->save();

                if ($lama) {
                    Storage::disk('public')->delete($lama);
                }
            } elseif ($request->boolean('hapus_foto') && $pengguna->foto_profil) {
                Storage::disk('public')->delete($pengguna->foto_profil);
                $pengguna->foto_profil = null;
                $fotoBerubah = true;
                $pengguna->save();
            } else {
                $pengguna->save();
            }

            $judul = $fotoBerubah ? 'Profil diperbarui' : 'Data akun diperbarui';
            $pesan = $fotoBerubah
                ? 'Foto profil dan data akun berhasil diperbarui.'
                : 'Nama dan alamat email berhasil diperbarui.';
        }

        CatatanAktivitas::catat($pengguna, JenisAktivitas::Perbarui, 'pengguna', $pengguna->id_pengguna, [
            'konteks' => 'profil',
            'bagian' => $bagian,
        ]);

        return redirect()->route('profil.index', ['tab' => $bagian])->with('toast', [
            'jenis' => 'sukses',
            'judul' => $judul,
            'pesan' => $pesan,
        ]);
    }

    public function validasi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'alamat_email' => ['required', 'email', 'max:190'],
        ]);

        $email = mb_strtolower($data['alamat_email']);

        $terpakai = Pengguna::query()
            ->whereRaw('LOWER(alamat_email) = ?', [$email])
            ->where('id_pengguna', '!=', $request->user()->id_pengguna)
            ->exists();

        return response()->json([
            'tersedia' => ! $terpakai,
            'pesan' => $terpakai ? 'Email sudah digunakan akun lain.' : 'Email tersedia.',
        ]);
    }
}
