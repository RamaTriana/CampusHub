<?php

declare(strict_types=1);

namespace CampusHub\Core;

/**
 * Slows down password guessing.
 *
 * Failed logins are counted per (username + IP) and per IP, in small JSON
 * files outside the web root. After MAX_PER_ACCOUNT failures for one account
 * (or MAX_PER_IP failures from one address) inside WINDOW_SECONDS, further
 * attempts are refused until the window passes. A successful login clears the
 * account counter. Works without the database, so it also protects the login
 * form while the database is slow or down.
 */
final class LoginThrottle
{
    public const MAX_PER_ACCOUNT = 5;
    public const MAX_PER_IP = 20;
    public const WINDOW_SECONDS = 900;

    public function __construct(private ?string $directory = null)
    {
        $this->directory ??= (string) env('THROTTLE_DIR', sys_get_temp_dir() . '/campushub-throttle');
    }

    /** Seconds the caller must wait, or 0 when a login attempt is allowed. */
    public function retryAfter(string $username, string $ip): int
    {
        $now = time();
        $wait = 0;

        foreach ([[$this->accountKey($username, $ip), self::MAX_PER_ACCOUNT], [$this->ipKey($ip), self::MAX_PER_IP]] as [$key, $limit]) {
            $hits = $this->recent($this->read($key), $now);
            if (count($hits) >= $limit) {
                $wait = max($wait, $hits[0] + self::WINDOW_SECONDS - $now);
            }
        }

        return max(0, $wait);
    }

    public function recordFailure(string $username, string $ip): void
    {
        $now = time();
        foreach ([$this->accountKey($username, $ip), $this->ipKey($ip)] as $key) {
            $hits = $this->recent($this->read($key), $now);
            $hits[] = $now;
            $this->write($key, $hits);
        }
    }

    public function clear(string $username, string $ip): void
    {
        $file = $this->path($this->accountKey($username, $ip));
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function accountKey(string $username, string $ip): string
    {
        return hash('sha256', 'acct|' . mb_strtolower(trim($username)) . '|' . $ip);
    }

    private function ipKey(string $ip): string
    {
        return hash('sha256', 'ip|' . $ip);
    }

    /** @param list<int> $hits @return list<int> */
    private function recent(array $hits, int $now): array
    {
        $hits = array_values(array_filter($hits, static fn ($t): bool => is_int($t) && $t > $now - self::WINDOW_SECONDS));
        sort($hits);

        return $hits;
    }

    private function path(string $key): string
    {
        return rtrim((string) $this->directory, '/\\') . DIRECTORY_SEPARATOR . $key . '.json';
    }

    /** @return list<int> */
    private function read(string $key): array
    {
        $file = $this->path($key);
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($file), true);

        return is_array($data) ? $data : [];
    }

    /** @param list<int> $hits */
    private function write(string $key, array $hits): void
    {
        if (!is_dir((string) $this->directory) && !@mkdir((string) $this->directory, 0700, true) && !is_dir((string) $this->directory)) {
            error_log('CampusHub login throttle directory is not writable.');
            return;
        }
        @file_put_contents($this->path($key), json_encode($hits), LOCK_EX);
    }
}
