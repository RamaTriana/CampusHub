<?php

declare(strict_types=1);

/**
 * Minimal .env support without Composer.
 *
 * Values already present in the real environment (Docker, CI, server
 * config) always win over the .env file, so the file is only a local
 * development convenience.
 */

if (!function_exists('campushub_parse_env')) {
    /**
     * Parse KEY=VALUE lines. Supports comments (#), blank lines,
     * an optional "export " prefix, and single or double quotes.
     *
     * @return array<string, string>
     */
    function campushub_parse_env(string $contents): array
    {
        $values = [];

        foreach (preg_split('/\R/', $contents) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = ltrim(substr($line, 7));
            }

            $separator = strpos($line, '=');
            if ($separator === false) {
                continue;
            }

            $key = trim(substr($line, 0, $separator));
            if (preg_match('/\A[A-Z_][A-Z0-9_]*\z/', $key) !== 1) {
                continue;
            }

            $value = trim(substr($line, $separator + 1));
            $quote = $value[0] ?? '';
            if (($quote === '"' || $quote === "'") && strlen($value) >= 2 && str_ends_with($value, $quote)) {
                $value = substr($value, 1, -1);
            } else {
                // Strip an inline comment from unquoted values: KEY=value # note
                $value = trim((string) preg_replace('/\s+#.*\z/', '', $value));
            }

            $values[$key] = $value;
        }

        return $values;
    }
}

if (!function_exists('campushub_load_env')) {
    function campushub_load_env(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        foreach (campushub_parse_env((string) file_get_contents($path)) as $key => $value) {
            if (getenv($key) !== false) {
                continue;
            }

            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

if (!function_exists('env')) {
    function env(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);

        return $value === false ? $default : $value;
    }
}

campushub_load_env(dirname(__DIR__) . '/.env');
