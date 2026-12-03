<?php

namespace App\Services;

use App\Models\LanggananPush;
use GuzzleHttp\Client;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use Throwable;

class WebPushService
{
    public function __construct(private ?ClientInterface $httpClient = null) {}

    public function kunciPublik(): ?string
    {
        $kunci = config('webpush.vapid.public_key');

        return is_string($kunci) && trim($kunci) !== '' ? trim($kunci) : null;
    }

    public function siapDigunakan(): bool
    {
        $publik = $this->kunciPublik();
        $privat = config('webpush.vapid.private_key');
        $subjek = config('webpush.vapid.subject');

        return $publik !== null
            && is_string($privat) && trim($privat) !== ''
            && is_string($subjek) && trim($subjek) !== '';
    }

    /**
     * Kirim payload Web Push ke seluruh perangkat berlangganan milik pengguna
     * (atau hanya endpoint tertentu bila $endpointHash diberikan).
     *
     * @param  array<string, mixed>  $payload
     * @return array{terkirim: int, gagal: int, kedaluwarsa: int, dikonfigurasi: bool, pesan: string|null}
     */
    public function kirimKePengguna(int $idPengguna, array $payload, ?string $endpointHash = null): array
    {
        if (! $this->siapDigunakan()) {
            return [
                'terkirim' => 0,
                'gagal' => 0,
                'kedaluwarsa' => 0,
                'dikonfigurasi' => false,
                'pesan' => 'Kunci VAPID server belum dikonfigurasi.',
            ];
        }

        /** @var Collection<int, LanggananPush> $daftar */
        $daftar = LanggananPush::query()
            ->where('id_pengguna', $idPengguna)
            ->when($endpointHash !== null && $endpointHash !== '', fn ($q) => $q->where('endpoint_hash', $endpointHash))
            ->get();

        if ($daftar->isEmpty()) {
            return [
                'terkirim' => 0,
                'gagal' => 0,
                'kedaluwarsa' => 0,
                'dikonfigurasi' => true,
                'pesan' => 'Belum ada perangkat aktif yang berlangganan Web Push.',
            ];
        }

        $terkirim = 0;
        $gagal = 0;
        $kedaluwarsa = 0;
        $alasanGagalTerakhir = null;

        try {
            $webPush = $this->buatKlienWebPush();
            $jsonPayload = json_encode($this->normalisasiPayload($payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($jsonPayload === false) {
                return [
                    'terkirim' => 0,
                    'gagal' => $daftar->count(),
                    'kedaluwarsa' => 0,
                    'dikonfigurasi' => true,
                    'pesan' => 'Gagal menyusun payload JSON notifikasi.',
                ];
            }

            /** @var array<string, LanggananPush> $petaEndpoint */
            $petaEndpoint = [];

            foreach ($daftar as $langganan) {
                $encoding = in_array($langganan->content_encoding, ['aes128gcm', 'aesgcm'], true)
                    ? $langganan->content_encoding
                    : 'aes128gcm';

                $subscription = Subscription::create([
                    'endpoint' => $langganan->endpoint,
                    'publicKey' => $langganan->public_key,
                    'authToken' => $langganan->auth_token,
                    'contentEncoding' => $encoding,
                ]);

                $petaEndpoint[$langganan->endpoint] = $langganan;
                $webPush->queueNotification($subscription, $jsonPayload);
            }

            foreach ($webPush->flush() as $laporan) {
                $endpoint = $laporan->getEndpoint();

                if ($laporan->isSuccess()) {
                    $terkirim++;

                    continue;
                }

                $gagal++;
                $alasanGagalTerakhir = $laporan->getReason();

                $kodeStatus = $laporan->getResponse()?->getStatusCode();
                if ($laporan->isSubscriptionExpired() || in_array($kodeStatus, [404, 410], true)) {
                    $kedaluwarsa++;
                    $model = $petaEndpoint[$endpoint] ?? null;
                    if ($model !== null) {
                        $model->delete();
                    }
                } else {
                    Log::warning('Pengiriman Web Push gagal.', [
                        'id_pengguna' => $idPengguna,
                        'status' => $kodeStatus,
                        'alasan' => $alasanGagalTerakhir,
                    ]);
                }
            }
        } catch (Throwable $kesalahan) {
            Log::warning('Kesalahan layanan Web Push.', [
                'id_pengguna' => $idPengguna,
                'pesan' => $kesalahan->getMessage(),
            ]);

            return [
                'terkirim' => $terkirim,
                'gagal' => max(1, $gagal),
                'kedaluwarsa' => $kedaluwarsa,
                'dikonfigurasi' => true,
                'pesan' => $kesalahan->getMessage(),
            ];
        }

        return [
            'terkirim' => $terkirim,
            'gagal' => $gagal,
            'kedaluwarsa' => $kedaluwarsa,
            'dikonfigurasi' => true,
            'pesan' => $alasanGagalTerakhir,
        ];
    }

    protected function buatKlienWebPush(): WebPush
    {
        self::pastikanOpenSslTerkonfigurasi();

        $timeout = max(2, (int) config('webpush.timeout', 5));

        $httpClient = $this->httpClient ?? new Client([
            'timeout' => $timeout,
            'connect_timeout' => min($timeout, 3),
        ]);

        return new WebPush(
            [
                'VAPID' => [
                    'subject' => (string) config('webpush.vapid.subject'),
                    'publicKey' => (string) config('webpush.vapid.public_key'),
                    'privateKey' => (string) config('webpush.vapid.private_key'),
                ],
            ],
            [
                'TTL' => max(60, (int) config('webpush.ttl', 3600)),
                'urgency' => (string) config('webpush.urgency', 'high'),
            ],
            $httpClient,
        );
    }

    /**
     * Pastikan OPENSSL_CONF menunjuk ke berkas konfigurasi OpenSSL yang valid di Windows/Laragon
     * agar pemanggilan openssl_pkey_new() saat generate VAPID maupun enkripsi ECDH tidak gagal.
     */
    public static function pastikanOpenSslTerkonfigurasi(): ?string
    {
        $konfigSaatIni = getenv('OPENSSL_CONF');
        if (is_string($konfigSaatIni) && $konfigSaatIni !== '' && is_file($konfigSaatIni)) {
            return $konfigSaatIni;
        }

        $dirPhp = dirname(PHP_BINARY);
        $kandidat = array_merge([
            $dirPhp.DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            $dirPhp.DIRECTORY_SEPARATOR.'openssl.cnf',
            'C:\\laragon\\etc\\ssl\\openssl.cnf',
            'C:\\xampp\\apache\\conf\\openssl.cnf',
            'C:\\xampp\\php\\extras\\ssl\\openssl.cnf',
        ], glob('C:\\laragon\\bin\\php\\php-*\\extras\\ssl\\openssl.cnf') ?: []);

        foreach ($kandidat as $path) {
            if (is_file($path)) {
                putenv('OPENSSL_CONF='.$path);
                $_ENV['OPENSSL_CONF'] = $path;
                $_SERVER['OPENSSL_CONF'] = $path;

                return $path;
            }
        }

        // Cadangan aman di dalam storage/ bila path sistem tidak tersedia (mis. PHP portabel Windows).
        $pathCadangan = storage_path('framework/cache/openssl-webpush.cnf');
        if (! is_file($pathCadangan)) {
            $dir = dirname($pathCadangan);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents($pathCadangan, "openssl_conf = openssl_init\n\n[openssl_init]\n\n[req]\ndistinguished_name = req_distinguished_name\n\n[req_distinguished_name]\n");
        }

        if (is_file($pathCadangan)) {
            putenv('OPENSSL_CONF='.$pathCadangan);
            $_ENV['OPENSSL_CONF'] = $pathCadangan;
            $_SERVER['OPENSSL_CONF'] = $pathCadangan;

            return $pathCadangan;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function normalisasiPayload(array $payload): array
    {
        $idNotifikasi = isset($payload['id_notifikasi']) ? (string) $payload['id_notifikasi'] : null;

        return [
            'id_notifikasi' => $idNotifikasi,
            'judul' => (string) ($payload['judul'] ?? 'Praktik Dokter dr. Sumarwanto'),
            'pesan' => (string) ($payload['pesan'] ?? 'Ada pembaruan baru di sistem klinik.'),
            'url' => (string) ($payload['url'] ?? '/dashboard'),
            'jenis' => (string) ($payload['jenis'] ?? 'umum'),
            'tag' => (string) ($payload['tag'] ?? ($idNotifikasi ? 'klinik-notif-'.$idNotifikasi : 'klinik-notif-'.now()->valueOf())),
            'ikon' => (string) ($payload['ikon'] ?? '/images/ikon-notifikasi.png'),
            'badge' => (string) ($payload['badge'] ?? '/images/ikon-notifikasi.png'),
            'dikirim_pada' => (string) ($payload['dikirim_pada'] ?? now()->toIso8601String()),
        ];
    }
}
