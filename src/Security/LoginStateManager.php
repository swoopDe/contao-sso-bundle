<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Security;

use SwoopDe\ContaoSsoBundle\Exception\SsoAuthenticationException;
use Symfony\Component\HttpFoundation\Request;

final class LoginStateManager {
    private const SESSION_KEY = '_swoop_de_contao_sso_login';

    /**
     * @return array{
     *     state: string,
     *     nonce: string,
     *     code_verifier: string,
     *     target_path: string|null,
     *     created_at: int
     * }
     */
    public function create(
        Request $request,
        ?string $targetPath = null,
    ): array {
        $targetPath = $this->sanitizeTargetPath($targetPath);

        $data = [
            'state' => $this->random(32),
            'nonce' => $this->random(32),
            'code_verifier' => $this->random(64),
            'target_path' => $targetPath,
            'created_at' => time(),
        ];

        $request
            ->getSession()
            ->set(self::SESSION_KEY, $data);

        return $data;
    }

    private function sanitizeTargetPath(?string $targetPath): ?string {
        if (null === $targetPath) {
            return null;
        }

        $targetPath = trim($targetPath);

        if ('' === $targetPath) {
            return null;
        }

        /*
         * Externe Weiterleitungen verhindern.
         */
        if (
            str_starts_with($targetPath, 'http://')
            || str_starts_with($targetPath, 'https://')
            || str_starts_with($targetPath, '//')
        ) {
            return null;
        }

        /*
         * Nur absolute lokale Pfade akzeptieren.
         */
        if (!str_starts_with($targetPath, '/')) {
            return null;
        }

        $path = parse_url($targetPath, PHP_URL_PATH);

        if (!is_string($path)) {
            return null;
        }

        /*
         * Eine SSO-Route darf niemals wieder selbst als Ziel gespeichert
         * werden. Das verhindert target=...target=... Endlosschleifen.
         */
        if (
            str_ends_with($path, '/sso/login')
            || str_ends_with($path, '/sso/callback')
            || str_ends_with($path, '/sso/logout')
            || str_contains($path, '/sso/login/')
            || str_contains($path, '/sso/callback/')
            || str_contains($path, '/sso/logout/')
        ) {
            return null;
        }

        return $targetPath;
    }

    /**
     * @param int<1, max> $bytes
     */
    private function random(int $bytes): string {
        return rtrim(
            strtr(
                base64_encode(random_bytes($bytes)),
                '+/',
                '-_',
            ),
            '=',
        );
    }

    /**
     * @return array{
     *     state: string,
     *     nonce: string,
     *     code_verifier: string,
     *     target_path: string|null,
     *     created_at: int
     * }
     */
    public function consume(
        Request $request,
        string $returnedState,
    ): array {
        $data = $request
            ->getSession()
            ->get(self::SESSION_KEY);

        /*
         * Der Login-State darf nur einmal verwendet werden.
         */
        $request
            ->getSession()
            ->remove(self::SESSION_KEY);

        if (
            !is_array($data)
            || !isset(
                $data['state'],
                $data['nonce'],
                $data['code_verifier'],
                $data['created_at'],
            )
        ) {
            throw new SsoAuthenticationException(
                'OIDC login state is missing.',
            );
        }

        if ((int)$data['created_at'] < time() - 600) {
            throw new SsoAuthenticationException(
                'OIDC login state has expired.',
            );
        }

        if (
            !hash_equals(
                (string)$data['state'],
                $returnedState,
            )
        ) {
            throw new SsoAuthenticationException(
                'OIDC state is invalid.',
            );
        }

        $targetPath = $data['target_path'] ?? null;

        return [
            'state' => (string)$data['state'],
            'nonce' => (string)$data['nonce'],
            'code_verifier' => (string)$data['code_verifier'],
            'target_path' => is_string($targetPath)
                ? $this->sanitizeTargetPath($targetPath)
                : null,
            'created_at' => (int)$data['created_at'],
        ];
    }
}