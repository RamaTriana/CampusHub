<?php

declare(strict_types=1);

namespace CampusHub\Core;

/**
 * Security headers sent with every response.
 *
 * Inline <script> blocks are only allowed with the per-request nonce
 * (used by the landing page import map). Everything else must be an
 * external file from this origin or the pinned CDN below.
 */
final class SecurityHeaders
{
    public const SCRIPT_CDN = 'https://cdn.jsdelivr.net';

    private static ?string $nonce = null;

    public static function nonce(): string
    {
        if (self::$nonce === null) {
            self::$nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        }

        return self::$nonce;
    }

    /** @return array<string, string> */
    public static function defaults(): array
    {
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-" . self::nonce() . "' " . self::SCRIPT_CDN,
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com",
            "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com",
            "img-src 'self' data: blob:",
            "connect-src 'self' " . self::SCRIPT_CDN,
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        return [
            'Content-Security-Policy' => $csp,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];
    }
}
