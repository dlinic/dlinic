<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

/**
 * The QR on a booking ticket: the booking's details plus the server's signature.
 *
 * Format: "DLQ1.<base64url JSON>.<base64url signature>"
 * Signature: ECDSA P-256 / SHA-256, raw r||s (64 bytes), so the clinic team's phone
 * can check it with WebCrypto and the public key, with no internet. A changed name,
 * number or date, or a QR made by anyone else, fails the check.
 */
class BookingQr
{
    public const PREFIX = 'DLQ1';

    private static ?\OpenSSLAsymmetricKey $privateKey = null;

    /** Data URI of the ticket's QR image, or null when it cannot be made. */
    public static function svgDataUri(Model $appointment): ?string
    {
        try {
            $svg = QrCodeSvgGenerator::generate(self::forAppointment($appointment), 250);

            return 'data:image/svg+xml;base64,'.base64_encode((string) $svg);
        } catch (\Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /** The signed text the QR holds. */
    public static function forAppointment(Model $appointment): string
    {
        return self::sign(self::payload($appointment));
    }

    /** @return array<string, mixed> */
    public static function payload(Model $appointment): array
    {
        $date = $appointment->appointment_date;
        $dateYmd = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : substr((string) $date, 0, 10);

        return [
            'v' => 1,
            'i' => (int) $appointment->id,
            'c' => (string) ($appointment->booking_code ?: $appointment->id),
            'k' => (int) $appointment->clinic_id,
            'b' => $appointment->branch_id ? (int) $appointment->branch_id : null,
            'd' => $dateYmd,
            't' => $appointment->start_time ? substr((string) $appointment->start_time, 0, 5) : null,
            'q' => $appointment->queue_number ? (int) $appointment->queue_number : null,
            'n' => (string) ($appointment->patient?->name ?? ''),
        ];
    }

    /** @param array<string, mixed> $payload */
    public static function sign(array $payload): string
    {
        $body = self::b64(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $signed = self::PREFIX.'.'.$body;
        openssl_sign($signed, $der, self::privateKey(), OPENSSL_ALGO_SHA256);

        return $signed.'.'.self::b64(self::derToRaw($der));
    }

    /**
     * The booking details from a signed QR, or null when the text is not one or was changed.
     *
     * @return array<string, mixed>|null
     */
    public static function verify(string $text): ?array
    {
        $parts = explode('.', trim($text));
        if (count($parts) !== 3 || $parts[0] !== self::PREFIX) {
            return null;
        }
        $raw = self::unb64($parts[2]);
        $json = self::unb64($parts[1]);
        if ($raw === null || strlen($raw) !== 64 || $json === null) {
            return null;
        }
        $publicKey = openssl_pkey_get_public(self::publicKeyPem());
        if (openssl_verify($parts[0].'.'.$parts[1], self::rawToDer($raw), $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }
        $payload = json_decode($json, true);

        return is_array($payload) && isset($payload['i']) ? $payload : null;
    }

    public static function looksSigned(string $text): bool
    {
        return str_starts_with(trim($text), self::PREFIX.'.');
    }

    /** Public key (SPKI, base64) the clinic team's phone uses to check a QR offline. */
    public static function publicKeySpki(): string
    {
        $pem = self::publicKeyPem();

        return preg_replace('/-----[^-]+-----|\s+/', '', $pem);
    }

    private static function publicKeyPem(): string
    {
        return (string) openssl_pkey_get_details(self::privateKey())['key'];
    }

    /**
     * The signing key: BOOKING_QR_PRIVATE_KEY (PEM, or base64 of the PEM) when set, otherwise a
     * key made once and kept in storage/app/private.
     */
    private static function privateKey(): \OpenSSLAsymmetricKey
    {
        if (self::$privateKey) {
            return self::$privateKey;
        }

        $configured = (string) config('services.booking_qr.private_key', '');
        if ($configured !== '') {
            $pem = str_contains($configured, 'BEGIN') ? $configured : (string) base64_decode($configured, true);

            return self::$privateKey = openssl_pkey_get_private($pem)
                ?: throw new \RuntimeException('BOOKING_QR_PRIVATE_KEY is not a valid private key.');
        }

        $path = storage_path('app/private/booking-qr-key.pem');
        if (! is_file($path)) {
            File::ensureDirectoryExists(dirname($path), 0700);
            $handle = fopen($path.'.lock', 'c');
            flock($handle, LOCK_EX);
            try {
                if (! is_file($path)) {
                    $options = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
                    // Windows PHP builds (local XAMPP) ship openssl.cnf outside the default search path.
                    $windowsConfig = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
                    foreach ([getenv('OPENSSL_CONF') ?: null, $windowsConfig, dirname(PHP_BINARY).'/extras/openssl/openssl.cnf'] as $config) {
                        if ($config && is_file($config)) {
                            $options['config'] = $config;
                            break;
                        }
                    }
                    $key = openssl_pkey_new($options);
                    openssl_pkey_export($key, $pem, null, isset($options['config']) ? ['config' => $options['config']] : []);
                    file_put_contents($path.'.tmp', $pem);
                    @chmod($path.'.tmp', 0600);
                    rename($path.'.tmp', $path);
                }
            } finally {
                flock($handle, LOCK_UN);
                fclose($handle);
            }
        }

        return self::$privateKey = openssl_pkey_get_private((string) file_get_contents($path))
            ?: throw new \RuntimeException('The booking QR key file is not valid.');
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function unb64(string $text): ?string
    {
        if ($text === '' || preg_match('/[^A-Za-z0-9\-_]/', $text)) {
            return null;
        }
        $decoded = base64_decode(strtr($text, '-_', '+/').str_repeat('=', (4 - strlen($text) % 4) % 4), true);

        return $decoded === false ? null : $decoded;
    }

    /** DER ECDSA signature → 64-byte r||s (what WebCrypto expects). */
    private static function derToRaw(string $der): string
    {
        $offset = 2;
        if ((ord($der[1]) & 0x80) !== 0) {
            $offset += ord($der[1]) & 0x7F;
        }
        $parts = [];
        for ($n = 0; $n < 2; $n++) {
            $length = ord($der[$offset + 1]);
            $int = substr($der, $offset + 2, $length);
            $parts[] = str_pad(ltrim($int, "\x00"), 32, "\x00", STR_PAD_LEFT);
            $offset += 2 + $length;
        }

        return $parts[0].$parts[1];
    }

    /** 64-byte r||s → DER, for openssl_verify. */
    private static function rawToDer(string $raw): string
    {
        $encode = function (string $int): string {
            $int = ltrim($int, "\x00");
            if ($int === '' || (ord($int[0]) & 0x80) !== 0) {
                $int = "\x00".$int;
            }

            return "\x02".chr(strlen($int)).$int;
        };
        $body = $encode(substr($raw, 0, 32)).$encode(substr($raw, 32, 32));

        return "\x30".chr(strlen($body)).$body;
    }
}
