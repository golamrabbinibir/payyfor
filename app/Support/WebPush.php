<?php

namespace App\Support;

use RuntimeException;

/** The two pieces of the Web Push standards PayyFor needs: encrypting a message (RFC 8291) and signing as the sender (RFC 8292). */
class WebPush
{
    public static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function unb64(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }

    /** A new P-256 pair: [private key as PEM, public point as 65 raw bytes]. */
    public static function newKeys(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (! $key || ! openssl_pkey_export($key, $pem)) {
            throw new RuntimeException('OpenSSL could not make a key.');
        }
        $ec = openssl_pkey_get_details($key)['ec'];

        return [$pem, "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT)];
    }

    public static function publicPem(string $point): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $point;

        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    /** The request body for one subscriber. The sender pair and salt are fresh for every message. */
    public static function encrypt(string $plain, string $theirPoint, string $auth, ?array $keys = null, ?string $salt = null): string
    {
        [$private, $mine] = $keys ?? self::newKeys();
        $salt ??= random_bytes(16);
        $shared = openssl_pkey_derive(self::publicPem($theirPoint), $private, 32);
        if ($shared === false) {
            throw new RuntimeException('The subscription key is not valid.');
        }

        $ikm = hash_hkdf('sha256', str_pad($shared, 32, "\0", STR_PAD_LEFT), 32, "WebPush: info\0" . $theirPoint . $mine, $auth);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $sealed = openssl_encrypt($plain . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        return $salt . pack('N', 4096) . chr(strlen($mine)) . $mine . $sealed . $tag;
    }

    /** The Authorization header that tells the push service who is sending. */
    public static function authorization(string $endpoint, string $privatePem, string $publicPoint, string $contact): string
    {
        $parts = parse_url($endpoint);
        $unsigned = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.' . self::b64(json_encode(
            ['aud' => $parts['scheme'] . '://' . $parts['host'], 'exp' => time() + 43200, 'sub' => $contact], JSON_UNESCAPED_SLASHES));
        if (! openssl_sign($unsigned, $der, $privatePem, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('OpenSSL could not sign.');
        }

        return 'vapid t=' . $unsigned . '.' . self::b64(self::rawSignature($der)) . ', k=' . self::b64($publicPoint);
    }

    /** OpenSSL gives a DER signature; a token wants the two 32-byte numbers side by side. */
    public static function rawSignature(string $der): string
    {
        $at = ord($der[1]) & 0x80 ? 3 : 2;
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $length = ord($der[$at + 1]);
            $out .= str_pad(ltrim(substr($der, $at + 2, $length), "\0"), 32, "\0", STR_PAD_LEFT);
            $at += 2 + $length;
        }

        return $out;
    }
}
