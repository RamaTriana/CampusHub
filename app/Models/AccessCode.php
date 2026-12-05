<?php

declare(strict_types=1);

namespace CampusHub\Models;

/**
 * Random codes that people read and type: check-in codes and certificate
 * verification codes. The alphabet has no 0/O or 1/I, so codes survive
 * being read aloud or copied from a projector.
 */
final class AccessCode
{
    public const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    public const CHECKIN_LENGTH = 6;
    public const VERIFICATION_LENGTH = 12;

    public static function generate(int $length): string
    {
        $code = '';
        $last = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $last)];
        }

        return $code;
    }

    /** Uppercase and drop spaces, dashes and anything outside A-Z / 0-9. */
    public static function normalize(mixed $input): string
    {
        if (!is_string($input)) {
            return '';
        }

        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($input));
    }

    public static function isWellFormed(string $code, int $length): bool
    {
        return preg_match('/\A[' . self::ALPHABET . ']{' . $length . '}\z/', $code) === 1;
    }

    /** Twelve characters shown as XXXX-XXXX-XXXX. */
    public static function verificationCode(): string
    {
        return self::formatVerification(self::generate(self::VERIFICATION_LENGTH));
    }

    public static function formatVerification(string $normalized): string
    {
        return implode('-', str_split($normalized, 4));
    }

    /** Accepts "abcd efgh-ijkl" and returns "ABCD-EFGH-IJKL", or null when malformed. */
    public static function parseVerification(mixed $input): ?string
    {
        $normalized = self::normalize($input);

        return self::isWellFormed($normalized, self::VERIFICATION_LENGTH)
            ? self::formatVerification($normalized)
            : null;
    }
}
