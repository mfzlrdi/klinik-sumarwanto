<?php

namespace App\Http\Controllers\Auth;

use App\Enums\JenisAktivitas;
use App\Http\Controllers\Controller;
use App\Models\CatatanAktivitas;
use App\Models\LanggananPush;
use App\Services\LayananPresence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private LayananPresence $presence) {}

    public function create(): View
    {
        $jamWib = now('Asia/Jakarta')->hour;

        $sapaanWaktu = match (true) {
            $jamWib < 11 => 'Selamat pagi',
            $jamWib < 15 => 'Selamat siang',
            $jamWib < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('auth.login', [
            'sapaanWaktu' => $sapaanWaktu,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'alamat_email' => ['required', 'email', 'max:255'],
            'kata_sandi' => ['required', 'string', 'max:255'],
        ], [
            'alamat_email.required' => 'Alamat email wajib diisi.',
            'alamat_email.email' => 'Masukkan alamat email yang valid.',
            'kata_sandi.required' => 'Kata sandi wajib diisi.',
        ]);

        $key = Str::transliterate(Str::lower($credentials['alamat_email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'alamat_email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        $credentials['alamat_email'] = Str::lower($credentials['alamat_email']);

        if (! Auth::attempt([
            'alamat_email' => $credentials['alamat_email'],
            'password' => $credentials['kata_sandi'],
            'status_aktif' => true,
        ], $request->boolean('ingat_saya'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'alamat_email' => 'Email atau kata sandi tidak sesuai, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->user()->forceFill(['terakhir_masuk_pada' => now()])->save();

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Masuk, 'autentikasi', $request->user()->id_pengguna, [
            'subjek' => $request->user()->nama_lengkap,
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        if ($pengguna !== null) {
            // Lepaskan langganan Web Push perangkat ini secara deterministik sebelum sesi berakhir.
            $endpointPush = $request->string('push_endpoint')->trim()->toString();
            if ($endpointPush !== '') {
                LanggananPush::query()
                    ->where('endpoint_hash', LanggananPush::hashEndpoint($endpointPush))
                    ->where('id_pengguna', $pengguna->id_pengguna)
                    ->delete();
            }

            // Tandai offline seketika agar widget tim praktik tidak menunggu jendela online habis.
            $this->presence->tandaiKeluar($pengguna);

            CatatanAktivitas::catat($pengguna, JenisAktivitas::Keluar, 'autentikasi', $pengguna->id_pengguna, [
                'subjek' => $pengguna->nama_lengkap,
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari aplikasi.');
    }
}
