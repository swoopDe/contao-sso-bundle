<?php


declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Security;

use InvalidArgumentException;
use Random\RandomException;
use RuntimeException;
use SodiumException;
use UnexpectedValueException;
use function function_exists;
use function strlen;
use const SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;

final class SecretCipher {
    private const PREFIX = 'sso:v1:';

    private readonly string $key;

    public function __construct(string $kernelSecret) {
        if ('' === trim($kernelSecret)) {
            throw new InvalidArgumentException(
                'The Symfony kernel secret must not be empty.',
            );
        }

        if (!function_exists('sodium_crypto_secretbox')) {
            throw new RuntimeException(
                'The Sodium PHP extension is required.',
            );
        }

        $this->key = hash(
            'sha256',
            'swoopde/contao-sso-bundle|' . $kernelSecret,
            true,
        );
    }

    /**
     * @throws RandomException
     * @throws SodiumException
     */
    public function encrypt(string $plainText): string {
        if ('' === $plainText) {
            return '';
        }

        $nonce = random_bytes(
            SODIUM_CRYPTO_SECRETBOX_NONCEBYTES,
        );

        $cipherText = sodium_crypto_secretbox(
            $plainText,
            $nonce,
            $this->key,
        );

        return self::PREFIX . base64_encode(
                $nonce . $cipherText,
            );
    }

    /**
     * @throws SodiumException
     */
    public function decrypt(?string $encryptedValue): string {
        if (
            null === $encryptedValue
            || '' === $encryptedValue
        ) {
            return '';
        }

        if (!str_starts_with($encryptedValue, self::PREFIX)) {
            throw new UnexpectedValueException(
                'The stored SSO client secret has an unknown format.',
            );
        }

        $decoded = base64_decode(
            substr($encryptedValue, strlen(self::PREFIX)),
            true,
        );

        if (
            false === $decoded
            || strlen($decoded)
            <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES
        ) {
            throw new UnexpectedValueException(
                'The stored SSO client secret is invalid.',
            );
        }

        $nonce = substr(
            $decoded,
            0,
            SODIUM_CRYPTO_SECRETBOX_NONCEBYTES,
        );

        $cipherText = substr(
            $decoded,
            SODIUM_CRYPTO_SECRETBOX_NONCEBYTES,
        );

        $plainText = sodium_crypto_secretbox_open(
            $cipherText,
            $nonce,
            $this->key,
        );

        if (false === $plainText) {
            throw new UnexpectedValueException(
                'The stored SSO client secret could not be decrypted.',
            );
        }

        return $plainText;
    }

    public function isEncrypted(string $value): bool {
        return str_starts_with($value, self::PREFIX);
    }
}