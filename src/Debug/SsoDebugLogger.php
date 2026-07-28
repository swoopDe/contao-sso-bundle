<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Logging;

use Contao\Model\Collection;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use RuntimeException;
use Stringable;
use SwoopDe\ContaoSsoBundle\Model\SsoConfigurationModel;
use Throwable;

final class SsoDebugLogger {
    /**
     * Diese Werte werden maskiert, solange
     * "Credentials protokollieren" deaktiviert ist.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'access_token',
        'refresh_token',
        'id_token',
        'client_secret',
        'clientSecret',
        'authorization_code',
        'authorizationCode',
        'code',
        'code_verifier',
        'codeVerifier',
        'password',
        'secret',
        'assertion',
        'authorization',
        'cookie',
        'set-cookie',
        'session',
        'session_id',
        'sessionId',
        'php_session',
    ];

    private ?Logger $logger = null;

    private ?string $activeLogFile = null;

    public function __construct(
        private readonly string $projectDir,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function debug(
        string $message,
        array $context = [],
    ): void {
        $this->log(
            Level::Debug,
            $message,
            $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    private function log(
        Level $level,
        string $message,
        array $context,
    ): void {
        try {
            $configuration = $this->loadConfiguration();

            if (
                null === $configuration
                || !$configuration->isDebugEnabled()
            ) {
                return;
            }

            $context = $this->sanitizeContext(
                $context,
                $configuration->mayLogCredentials(),
            );

            $this->getLogger($configuration)->log(
                $level,
                $message,
                $context,
            );
        } catch (Throwable) {
            /*
             * Ein Fehler beim Debug-Logging darf niemals den eigentlichen
             * SSO-Login oder den Contao-Request unterbrechen.
             */
        }
    }

    private function loadConfiguration(): ?SsoConfigurationModel {
        $collection = SsoConfigurationModel::findAll([
            'limit' => 1,
            'order' => 'id ASC',
        ]);

        if (!$collection instanceof Collection) {
            return null;
        }

        $configuration = $collection->current();

        return $configuration instanceof SsoConfigurationModel
            ? $configuration
            : null;
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    private function sanitizeContext(
        array $context,
        bool $includeCredentials,
    ): array {
        $sanitized = [];

        foreach($context as $key => $value) {
            $key = (string)$key;

            if (
                !$includeCredentials
                && $this->isSensitiveKey($key)
            ) {
                $sanitized[$key] = $this->maskValue($value);

                continue;
            }

            $sanitized[$key] = $this->sanitizeValue(
                $value,
                $includeCredentials,
            );
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool {
        $normalizedKey = $this->normalizeKey($key);

        foreach(self::SENSITIVE_KEYS as $sensitiveKey) {
            $normalizedSensitiveKey = $this->normalizeKey(
                $sensitiveKey,
            );

            if (
                $normalizedKey === $normalizedSensitiveKey
                || str_contains(
                    $normalizedKey,
                    $normalizedSensitiveKey,
                )
            ) {
                return true;
            }
        }

        return false;
    }

    private function normalizeKey(string $key): string {
        return strtolower(
            str_replace(
                ['-', '_', '.', ' '],
                '',
                $key,
            ),
        );
    }

    private function maskValue(mixed $value): string {
        if (!is_string($value) || '' === $value) {
            return '[REDACTED]';
        }

        $length = strlen($value);

        if ($length <= 12) {
            return sprintf(
                '[REDACTED, length=%d]',
                $length,
            );
        }

        return sprintf(
            '%s…%s [REDACTED, length=%d]',
            substr($value, 0, 4),
            substr($value, -4),
            $length,
        );
    }

    private function sanitizeValue(
        mixed $value,
        bool $includeCredentials,
    ): mixed {
        if (is_array($value)) {
            return $this->sanitizeContext(
                $value,
                $includeCredentials,
            );
        }

        if ($value instanceof Stringable) {
            return (string)$value;
        }

        if (is_object($value)) {
            return sprintf(
                '[object %s]',
                $value::class,
            );
        }

        if (is_resource($value)) {
            return sprintf(
                '[resource %s]',
                get_resource_type($value),
            );
        }

        return $value;
    }

    private function getLogger(
        SsoConfigurationModel $configuration,
    ): Logger {
        $logFile = $this->resolveLogFile(
            $configuration->getDebugLogFile(),
        );

        /*
         * Falls der Pfad im Backend geändert wurde, wird ein neuer
         * Logger mit einem neuen StreamHandler aufgebaut.
         */
        if (
            null !== $this->logger
            && $this->activeLogFile === $logFile
        ) {
            return $this->logger;
        }

        $this->ensureLogDirectoryExists($logFile);

        $handler = new StreamHandler(
            stream: $logFile,
            level: Level::Debug,
            bubble: true,
            filePermission: 0640,
            useLocking: true,
        );

        $handler->setFormatter(
            new LineFormatter(
                format: "[%datetime%] %channel%.%level_name%: %message% %context%\n",
                dateFormat: 'Y-m-d H:i:s',
                allowInlineLineBreaks: true,
                ignoreEmptyContextAndExtra: true,
            ),
        );

        $logger = new Logger('swoopde_contao_sso');
        $logger->pushHandler($handler);

        $this->logger = $logger;
        $this->activeLogFile = $logFile;

        return $logger;
    }

    private function resolveLogFile(string $configuredPath): string {
        $configuredPath = trim($configuredPath);

        if ('' === $configuredPath) {
            $configuredPath = 'var/logs/oidc.log';
        }

        if ($this->isAbsolutePath($configuredPath)) {
            return $configuredPath;
        }

        return sprintf(
            '%s/%s',
            rtrim($this->projectDir, '/\\'),
            ltrim($configuredPath, '/\\'),
        );
    }

    private function isAbsolutePath(string $path): bool {
        if ('' === $path) {
            return false;
        }

        if ('/' === $path[0]) {
            return true;
        }

        return 1 === preg_match(
                '/^[A-Za-z]:[\\\\\/]/',
                $path,
            );
    }

    private function ensureLogDirectoryExists(string $logFile): void {
        $directory = dirname($logFile);

        if (is_dir($directory)) {
            if (!is_writable($directory)) {
                throw new RuntimeException(sprintf(
                    'Das Debug-Log-Verzeichnis "%s" ist nicht beschreibbar.',
                    $directory,
                ));
            }

            return;
        }

        if (
            !@mkdir($directory, 0750, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException(sprintf(
                'Das Debug-Log-Verzeichnis "%s" konnte nicht erstellt werden.',
                $directory,
            ));
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    public function info(
        string $message,
        array $context = [],
    ): void {
        $this->log(
            Level::Info,
            $message,
            $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function warning(
        string $message,
        array $context = [],
    ): void {
        $this->log(
            Level::Warning,
            $message,
            $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function error(
        string $message,
        array $context = [],
    ): void {
        $this->log(
            Level::Error,
            $message,
            $context,
        );
    }
}