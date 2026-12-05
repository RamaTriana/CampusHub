<?php

declare(strict_types=1);

/**
 * CampusHub security test suite (no database needed).
 *
 * Run: php tests/security.php
 *
 * Covers OWASP-style checks that can be proven from code and from the router
 * itself: SQL injection surface, CSRF on every state-changing route, access
 * control on every private route, output escaping, CSP-safe templates,
 * security headers, upload hardening, path traversal and brute-force limits.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '0');

$root = dirname(__DIR__);
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
session_save_path(sys_get_temp_dir());

require $root . '/app/bootstrap.php';

use CampusHub\Core\LoginThrottle;
use CampusHub\Core\Request;
use CampusHub\Core\Response;
use CampusHub\Core\SecurityHeaders;

$passed = 0;
$failed = 0;
$check = static function (bool $ok, string $name, string $detail = '') use (&$passed, &$failed): void {
    if ($ok) {
        $passed++;
        echo "PASS {$name}\n";
        return;
    }
    $failed++;
    echo "FAIL {$name}" . ($detail !== '' ? "\n     {$detail}" : '') . "\n";
};

$phpFiles = static function (string $dir): array {
    $files = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
    sort($files);
    return $files;
};

$relative = static fn (string $path): string => ltrim(substr($path, strlen($root)), '/');

// ---------------------------------------------------------------------------
// 1. SQL injection surface
// ---------------------------------------------------------------------------

// 1a. mysqli::query() is only ever called with a constant string.
$unsafeQueries = [];
foreach ($phpFiles($root . '/app') as $file) {
    $tokens = token_get_all((string) file_get_contents($file));
    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_STRING
            || !in_array(strtolower($tokens[$i][1]), ['query', 'multi_query', 'real_query'], true)) {
            continue;
        }
        $prev = $tokens[$i - 1] ?? null;
        if (!is_array($prev) || $prev[0] !== T_OBJECT_OPERATOR) {
            continue;
        }
        // $request->query('page') reads the query string; it is not SQL.
        $receiver = $tokens[$i - 2] ?? null;
        if (is_array($receiver) && $receiver[0] === T_VARIABLE && $receiver[1] === '$request') {
            continue;
        }
        if (str_ends_with($file, '/Core/Request.php')) {
            continue;
        }
        // Collect argument tokens until the matching ')'.
        $depth = 0;
        $args = [];
        for ($j = $i + 1; $j < $count; $j++) {
            $t = $tokens[$j];
            if ($t === '(') { $depth++; if ($depth === 1) { continue; } }
            if ($t === ')') { $depth--; if ($depth === 0) { break; } }
            if ($depth >= 1 && !(is_array($t) && $t[0] === T_WHITESPACE)) {
                $args[] = $t;
            }
        }
        $isLiteral = count($args) === 1 && is_array($args[0]) && $args[0][0] === T_CONSTANT_ENCAPSED_STRING;
        if (!$isLiteral) {
            $unsafeQueries[] = $relative($file) . ':' . $tokens[$i][2];
        }
    }
}
$check($unsafeQueries === [], 'SQL: mysqli->query() only receives constant SQL (user data goes through prepared statements)', implode(', ', $unsafeQueries));

// 1b. No SQL text built with "$var" interpolation anywhere in the app.
$interpolatedSql = [];
foreach ($phpFiles($root . '/app') as $file) {
    $tokens = token_get_all((string) file_get_contents($file));
    $inString = false;
    $buffer = '';
    $hasVar = false;
    $line = 0;
    foreach ($tokens as $t) {
        if ($t === '"') {
            if ($inString && $hasVar && preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|WHERE|ORDER BY)\b/i', $buffer)) {
                $interpolatedSql[] = $relative($file) . ':' . $line;
            }
            $inString = !$inString;
            $buffer = '';
            $hasVar = false;
            continue;
        }
        if ($inString) {
            if (is_array($t)) {
                $line = $t[2];
                if ($t[0] === T_VARIABLE) { $hasVar = true; }
                $buffer .= $t[1];
            } else {
                $buffer .= $t;
            }
        }
    }
}
$check($interpolatedSql === [], 'SQL: no query text uses "$variable" interpolation', implode(', ', $interpolatedSql));

// 1c. Models never read request superglobals directly.
$superglobalsInModels = [];
foreach ($phpFiles($root . '/app/Models') as $file) {
    if (preg_match('/\$_(GET|POST|REQUEST|COOKIE|FILES)\b/', (string) file_get_contents($file)) === 1) {
        $superglobalsInModels[] = $relative($file);
    }
}
$check($superglobalsInModels === [], 'SQL: models never read $_GET/$_POST/$_REQUEST/$_COOKIE/$_FILES', implode(', ', $superglobalsInModels));

// 1d. Dynamic ORDER BY / column pieces come from whitelists, not input.
$sortFromInput = [];
foreach ($phpFiles($root . '/app') as $file) {
    $src = (string) file_get_contents($file);
    if (preg_match('/ORDER BY\s*[\'"]\s*\.\s*\$(request|_GET|_POST|filters\[)/i', $src) === 1) {
        $sortFromInput[] = $relative($file);
    }
}
$check($sortFromInput === [], 'SQL: ORDER BY is never concatenated straight from request input', implode(', ', $sortFromInput));

// ---------------------------------------------------------------------------
// 2. Access control and CSRF, proven from the live route table
// ---------------------------------------------------------------------------

$routes = $router->routes();
$publicGet = ['/', '/login', '/login.php', '/register', '/register.php', '/verify'];

$postWithoutCsrf = [];
$privateWithoutAuth = [];
foreach ($routes as $route) {
    if ($route['method'] === 'POST' && !in_array('csrf', $route['middleware'], true)) {
        $postWithoutCsrf[] = $route['path'];
    }
    if (!in_array($route['path'], $publicGet, true)
        && !in_array('auth', $route['middleware'], true)
        && !in_array('guest', $route['middleware'], true)) {
        $privateWithoutAuth[] = $route['method'] . ' ' . $route['path'];
    }
}
$check(count($routes) > 50, 'routes: route table is loaded (' . count($routes) . ' routes)');
$check($postWithoutCsrf === [], 'CSRF: every POST route has the csrf middleware', implode(', ', $postWithoutCsrf));
$check($privateWithoutAuth === [], 'auth: every non-public route requires login (or is guest-only)', implode(', ', $privateWithoutAuth));

$roleScoped = true;
$roleProblems = [];
foreach ($routes as $route) {
    foreach (['/admin/' => 'role', '/committee/' => 'role', '/student/' => 'role'] as $prefix => $needed) {
        if (str_starts_with($route['path'] . '/', $prefix) && !in_array($needed, $route['middleware'], true)) {
            $roleScoped = false;
            $roleProblems[] = $route['path'];
        }
    }
}
$check($roleScoped, 'auth: every /admin, /committee and /student route checks the role', implode(', ', $roleProblems));

// Dynamic: a guest is redirected to /login from every private GET route.
$_SESSION = [];
$leaks = [];
foreach ($routes as $route) {
    if ($route['method'] !== 'GET' || !in_array('auth', $route['middleware'], true)) {
        continue;
    }
    $response = $router->dispatch(new Request('GET', $route['path']));
    if ($response->status() !== 302 || ($response->headers()['Location'] ?? '') !== '/login') {
        $leaks[] = $route['path'] . ' (' . $response->status() . ')';
    }
}
$check($leaks === [], 'auth: guests are redirected to /login from every private page', implode(', ', $leaks));

// Dynamic: a signed-in student is refused on every admin and committee page.
$_SESSION = ['is_login' => true, 'user_id' => 99, 'nama' => 'Mhs', 'role' => ROLE_STUDENT, 'foto' => 'default.png'];
$escalations = [];
foreach ($routes as $route) {
    if ($route['method'] !== 'GET') {
        continue;
    }
    if (!str_starts_with($route['path'], '/admin') && !str_starts_with($route['path'], '/committee')) {
        continue;
    }
    $response = $router->dispatch(new Request('GET', $route['path'], [], [], $_SESSION));
    if ($response->status() === 200) {
        $escalations[] = $route['path'];
    }
}
$check($escalations === [], 'auth: a student cannot open any admin or committee page', implode(', ', $escalations));

// Dynamic: POST without a token is rejected before any controller runs.
$_SESSION = ['is_login' => true, 'user_id' => 1, 'nama' => 'Admin', 'role' => ROLE_ADMIN, 'foto' => 'default.png', '_mvc_csrf_token' => str_repeat('a', 64)];
$accepted = [];
foreach ($routes as $route) {
    if ($route['method'] !== 'POST' || in_array('guest', $route['middleware'], true)) {
        continue;
    }
    $response = $router->dispatch(new Request('POST', $route['path'], [], ['_token' => 'wrong'], $_SESSION));
    if ($response->status() < 300) {
        $accepted[] = $route['path'];
    }
}
$check($accepted === [], 'CSRF: signed-in POSTs with a wrong token are rejected on every route', implode(', ', $accepted));

// ---------------------------------------------------------------------------
// 3. Output escaping (XSS) and CSP-safe templates
// ---------------------------------------------------------------------------

$unescaped = [];
// $icon = static SVG markup from the sidebar's own literal menu array; *Id = (int) casts.
$knownSafeVars = '~^\s*(?:\$index \+ 1|\$page [-+] 1|\$page|\$pages|\$categoryId|\$eventId|\$organizationId|\$icon|\$icon\(.[a-z-]+.\)|ch_icon\(.[a-z-]+.\)|ch_poster_placeholder\(\$event\)|\$status|\$code|date\([^)]*\))\s*;?\s*$~';
foreach ($phpFiles($root . '/app/Views') as $file) {
    $src = (string) file_get_contents($file);
    if (preg_match_all('~<\?=(.*?)\?>~s', $src, $matches, PREG_OFFSET_CAPTURE) === 0) {
        continue;
    }
    foreach ($matches[1] as [$expr, $offset]) {
        $expr = trim($expr);
        $safe = preg_match('~View::(?:escape|csrfField|nonce)|\((?:int|float)\)|rawurlencode\(|number_format\(|\bcount\(~', $expr) === 1
            // condition ? 'literal' : 'literal'
            || preg_match('~\?\s*(\'[^\']*\'|"[^"$]*")\s*:\s*(\'[^\']*\'|"[^"$]*")\s*;?$~s', $expr) === 1
            || preg_match($knownSafeVars, $expr) === 1
            // $e(...) where the template defines $e as View::escape
            || (str_starts_with($expr, '$e(') && preg_match('~\$e = [^;]*View::escape~', $src) === 1);
        if (!$safe) {
            $line = substr_count(substr($src, 0, $offset), "\n") + 1;
            $unescaped[] = $relative($file) . ':' . $line . ' ' . substr(preg_replace('/\s+/', ' ', $expr), 0, 70);
        }
    }
}
$check($unescaped === [], 'XSS: every <?= in views is escaped or a known-safe value', implode("\n     ", array_slice($unescaped, 0, 15)));

$escaped = \CampusHub\Core\View::escape('<script>alert(1)</script>"\'');
$check(!str_contains($escaped, '<script>') && str_contains($escaped, '&quot;') && str_contains($escaped, '&#039;'), 'XSS: View::escape encodes tags and both quote types');

$inline = [];
foreach ($phpFiles($root . '/app/Views') as $file) {
    $src = (string) file_get_contents($file);
    if (preg_match('/\son(?:click|submit|change|load|input|error|mouseover)\s*=/i', $src) === 1) {
        $inline[] = $relative($file) . ' (inline handler)';
    }
    if (preg_match_all('/<script(?![^>]*\bsrc=)([^>]*)>/i', $src, $m) > 0) {
        foreach ($m[1] as $attrs) {
            if (!str_contains($attrs, 'nonce=')) {
                $inline[] = $relative($file) . ' (inline <script> without nonce)';
            }
        }
    }
}
$check($inline === [], 'CSP: no inline event handlers or nonce-less inline scripts in views', implode(', ', $inline));

// ---------------------------------------------------------------------------
// 4. Security headers and session
// ---------------------------------------------------------------------------

$headers = Response::html('ok')->headersWithSecurityDefaults();
$csp = $headers['Content-Security-Policy'] ?? '';
$check(
    str_contains($csp, "default-src 'self'")
        && str_contains($csp, "object-src 'none'")
        && str_contains($csp, "frame-ancestors 'none'")
        && !str_contains($csp, "script-src 'self' 'unsafe-inline'")
        && str_contains($csp, "'nonce-" . SecurityHeaders::nonce() . "'"),
    'headers: CSP blocks plugins, framing and inline scripts without the nonce'
);
$check(
    ($headers['X-Content-Type-Options'] ?? '') === 'nosniff'
        && ($headers['X-Frame-Options'] ?? '') === 'DENY'
        && isset($headers['Referrer-Policy'], $headers['Permissions-Policy']),
    'headers: nosniff, DENY framing, referrer and permissions policies are sent'
);
$custom = (new Response('x', 200, ['Cache-Control' => 'no-store']))->headersWithSecurityDefaults();
$check(($custom['Cache-Control'] ?? '') === 'no-store' && isset($custom['Content-Security-Policy']), 'headers: controller headers are kept and security defaults added');

$sessionSource = (string) file_get_contents($root . '/app/Core/Session.php');
$check(
    str_contains($sessionSource, "'httponly' => true")
        && str_contains($sessionSource, "'samesite' => 'Lax'")
        && str_contains($sessionSource, "session.use_strict_mode")
        && str_contains($sessionSource, 'session_regenerate_id(true)')
        && str_contains($sessionSource, 'IDLE_TIMEOUT_SECONDS'),
    'session: HttpOnly + SameSite cookie, strict mode, ID rotated on login, idle timeout'
);

// ---------------------------------------------------------------------------
// 5. Brute force, path traversal, uploads, server config
// ---------------------------------------------------------------------------

$throttleDir = sys_get_temp_dir() . '/campushub-throttle-test-' . bin2hex(random_bytes(4));
$throttle = new LoginThrottle($throttleDir);
for ($i = 0; $i < LoginThrottle::MAX_PER_ACCOUNT - 1; $i++) {
    $throttle->recordFailure('Admin', '198.51.100.1');
}
$beforeLimit = $throttle->retryAfter('admin', '198.51.100.1');
$throttle->recordFailure('admin ', '198.51.100.1');
$afterLimit = $throttle->retryAfter('ADMIN', '198.51.100.1');
$otherIp = $throttle->retryAfter('admin', '198.51.100.2');
$throttle->clear('admin', '198.51.100.1');
$afterClear = $throttle->retryAfter('admin', '198.51.100.1');
$check($beforeLimit === 0 && $afterLimit > 0 && $afterLimit <= LoginThrottle::WINDOW_SECONDS && $otherIp === 0 && $afterClear === 0,
    'brute force: account locks after ' . LoginThrottle::MAX_PER_ACCOUNT . ' failures (case-insensitive), other IPs unaffected, success clears it');
array_map('unlink', glob($throttleDir . '/*') ?: []);
@rmdir($throttleDir);

$authSource = (string) file_get_contents($root . '/app/Controllers/AuthController.php');
$check(str_contains($authSource, 'retryAfter(') && str_contains($authSource, 'recordFailure(') && preg_match('/\$2y\$1\d\$[.\/A-Za-z0-9]{53}/', $authSource) === 1,
    'brute force: login uses the throttle and a dummy bcrypt check against username enumeration');

$traversal = [];
foreach (['/../config/database.php', '/%2e%2e/.env', '/assets/%2f..%2fapp', "/a%00b", '/a\\b'] as $path) {
    try {
        $req = new Request('GET', $path);
        if (str_contains($req->path(), '..')) {
            $traversal[] = $path;
        }
    } catch (InvalidArgumentException) {
        // rejected: good
    }
}
$check($traversal === [], 'path traversal: ../, encoded slashes, NUL and backslashes never reach a route', implode(', ', $traversal));

$uploadProblems = [];
foreach (['profile', 'organisasi', 'poster', 'dokumentasi', 'sertifikat'] as $folder) {
    $htaccess = $root . '/assets/uploads/' . $folder . '/.htaccess';
    $rules = is_file($htaccess) ? (string) file_get_contents($htaccess) : '';
    if (!preg_match('/php|Deny|Require all denied|RemoveHandler|SetHandler/i', $rules)) {
        $uploadProblems[] = $folder;
    }
}
$check($uploadProblems === [], 'uploads: every upload folder blocks script execution', implode(', ', $uploadProblems));

$htaccess = (string) file_get_contents($root . '/.htaccess');
$check(
    str_contains($htaccess, 'app|config')
        && str_contains($htaccess, '\.env')
        && str_contains($htaccess, 'database\.sql')
        && str_contains($htaccess, 'Options -Indexes')
        && str_contains($htaccess, 'assets/uploads/sertifikat'),
    'server: .htaccess hides app code, config, .env, schema, directory listings and raw certificates'
);

$gitignore = (string) file_get_contents($root . '/.gitignore');
$check(str_contains($gitignore, "\n.env\n") || str_starts_with($gitignore, ".env\n") || preg_match('/^\.env$/m', $gitignore) === 1, 'secrets: .env is git-ignored');

$hardcoded = [];
foreach (array_merge($phpFiles($root . '/app'), $phpFiles($root . '/config')) as $file) {
    if (preg_match('/(password|passwd|secret)\s*=\s*[\'"][^\'"]{4,}[\'"]/i', (string) file_get_contents($file)) === 1) {
        $hardcoded[] = $relative($file);
    }
}
$check($hardcoded === [], 'secrets: no hard-coded passwords in app/ or config/', implode(', ', $hardcoded));

$dbConfig = (string) file_get_contents($root . '/config/database.php');
$check(str_contains($dbConfig, "set_charset('utf8mb4')") || str_contains($dbConfig, 'utf8mb4'), 'SQL: connection uses utf8mb4 (no charset-based injection tricks)');

echo "\n{$passed}/" . ($passed + $failed) . " security tests passed.\n";
exit($failed === 0 ? 0 : 1);
