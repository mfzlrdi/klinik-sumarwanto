<?php

namespace App\Console\Commands;

use App\Services\WebPushService;
use Base64Url\Base64Url;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;
use RuntimeException;
use Throwable;

class BuatKunciVapidCommand extends Command
{
    protected $signature = 'webpush:vapid {--force : Timpa kunci VAPID yang sudah ada di berkas .env}';

    protected $description = 'Hasilkan pasangan kunci VAPID (EC P-256) untuk Web Push dan simpan ke berkas .env';

    public function handle(): int
    {
        $pathEnv = base_path('.env');

        if (! file_exists($pathEnv)) {
            $this->components->error('Berkas .env tidak ditemukan.');

            return self::FAILURE;
        }

        $isiEnv = (string) file_get_contents($pathEnv);
        $sudahAdaPublic = preg_match('/^VAPID_PUBLIC_KEY=(.+)$/m', $isiEnv, $mPub) === 1 && trim($mPub[1]) !== '';
        $sudahAdaPrivate = preg_match('/^VAPID_PRIVATE_KEY=(.+)$/m', $isiEnv, $mPriv) === 1 && trim($mPriv[1]) !== '';

        if (($sudahAdaPublic || $sudahAdaPrivate) && ! $this->option('force')) {
            $this->components->warn('Kunci VAPID sudah terisi di .env. Gunakan opsi --force untuk mengganti.');

            return self::SUCCESS;
        }

        $pathOpenSsl = WebPushService::pastikanOpenSslTerkonfigurasi();

        try {
            $kunci = $this->hasilkanPasanganKunci($pathOpenSsl);
        } catch (Throwable $kesalahan) {
            $this->components->error('Gagal membuat kunci VAPID: '.$kesalahan->getMessage());

            return self::FAILURE;
        }

        $isiBaru = $this->setelBarisEnv($isiEnv, 'VAPID_SUBJECT', config('webpush.vapid.subject', 'mailto:admin@klinik-sumarwanto.test'), false);
        $isiBaru = $this->setelBarisEnv($isiBaru, 'VAPID_PUBLIC_KEY', $kunci['publicKey'], true);
        $isiBaru = $this->setelBarisEnv($isiBaru, 'VAPID_PRIVATE_KEY', $kunci['privateKey'], true);

        file_put_contents($pathEnv, $isiBaru);

        $this->components->info('Kunci VAPID berhasil dibuat dan disimpan ke .env.');
        $this->line('  <fg=gray>Public Key:</> '.$kunci['publicKey']);

        return self::SUCCESS;
    }

    /**
     * @return array{publicKey: string, privateKey: string}
     */
    private function hasilkanPasanganKunci(?string $pathOpenSsl): array
    {
        try {
            return VAPID::createVapidKeys();
        } catch (Throwable) {
            // Fallback Windows OpenSSL: kirim path config eksplisit untuk EC prime256v1.
            $opsi = [
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
            ];
            if ($pathOpenSsl !== null && is_file($pathOpenSsl)) {
                $opsi['config'] = $pathOpenSsl;
            }

            $sumber = openssl_pkey_new($opsi);
            if ($sumber === false) {
                throw new RuntimeException('OpenSSL gagal membuat kunci EC P-256.');
            }

            $detail = openssl_pkey_get_details($sumber);
            if (! is_array($detail) || ! isset($detail['ec']['x'], $detail['ec']['y'], $detail['ec']['d'])) {
                throw new RuntimeException('Detail kunci EC P-256 tidak lengkap.');
            }

            $x = str_pad($detail['ec']['x'], 32, "\x00", STR_PAD_LEFT);
            $y = str_pad($detail['ec']['y'], 32, "\x00", STR_PAD_LEFT);
            $d = str_pad($detail['ec']['d'], 32, "\x00", STR_PAD_LEFT);

            $pasangan = [
                'publicKey' => Base64Url::encode("\x04".$x.$y),
                'privateKey' => Base64Url::encode($d),
            ];

            VAPID::validate([
                'subject' => (string) config('webpush.vapid.subject', 'mailto:admin@klinik-sumarwanto.test'),
                'publicKey' => $pasangan['publicKey'],
                'privateKey' => $pasangan['privateKey'],
            ]);

            return $pasangan;
        }
    }

    private function setelBarisEnv(string $isi, string $kunci, string $nilai, bool $timpaJikaAda): string
    {
        $pola = '/^'.preg_quote($kunci, '/').'=(.*)$/m';

        if (preg_match($pola, $isi, $cocok) === 1) {
            if (! $timpaJikaAda && trim($cocok[1]) !== '') {
                return $isi;
            }

            return (string) preg_replace($pola, "{$kunci}={$nilai}", $isi, 1);
        }

        $pemisah = str_ends_with($isi, "\n") ? '' : PHP_EOL;

        return $isi.$pemisah."{$kunci}={$nilai}".PHP_EOL;
    }
}
