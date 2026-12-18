<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Support;


/**
 * Encrypts alert-channel URLs (Discord/webhook URLs are secrets: whoever has one can post).
 * Sodium secretbox with the key in config.php lookout.channel_key (base64, 32 bytes); the
 * checker holds the same key to send. Without a key (tests) a per-process test key is used.
 */
final class SecretBox
{
    private static ?string $testKey = null;

    public static function seal(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce.sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    public static function open(string $sealed): ?string
    {
        $raw = base64_decode($sealed, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $out = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key());

        return $out === false ? null : $out;
    }

    private static function key(): string
    {
        $key = \ErnestDefoe\Lookout\LookoutConfig::channelKey();
        $k = $key !== null ? base64_decode($key, true) : false;
        if (is_string($k) && strlen($k) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            return $k;
        }
        if (\ErnestDefoe\Lookout\LookoutConfig::separate()) {
            throw new \RuntimeException('Lookout: lookout.channel_key is missing from config.php');
        }

        return self::$testKey ??= random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }
}
