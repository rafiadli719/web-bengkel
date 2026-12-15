<?php
/**
 * Pengaman umum (dipanggil dari config/koneksi.php dan halaman login):
 * 1. Cookie sesi: HttpOnly, SameSite=Lax, Secure di HTTPS, mode strict (tolak ID sesi buatan penyerang).
 * 2. Header keamanan dasar, dan sembunyikan X-Powered-By.
 * 3. Tolak POST lintas-origin (Origin/Referer tidak sama dengan host). Tambahan origin sah: env FM_ALLOWED_ORIGINS
 *    (daftar host dipisah koma), mis. "fitmotor.web.id,100.86.177.112".
 * Aman dipanggil berulang.
 */
if (!defined('FM_SECURITY_BOOT') && PHP_SAPI !== 'cli') {
    define('FM_SECURITY_BOOT', true);

    $fm_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    if (session_status() === PHP_SESSION_NONE) {
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        @ini_set('session.use_strict_mode', '1');
        if ($fm_https) {
            @ini_set('session.cookie_secure', '1');
        }
    }

    if (!headers_sent()) {
        header_remove('X-Powered-By');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: frame-ancestors 'self'");
        if ($fm_https) {
            header('Strict-Transport-Security: max-age=15552000');
        }
    }

    $fm_method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (in_array($fm_method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $fm_src = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($fm_src === '' && !empty($_SERVER['HTTP_REFERER'])) {
            $fm_src = (string) $_SERVER['HTTP_REFERER'];
        }
        if ($fm_src !== '') {
            $fm_parts = parse_url($fm_src);
            $fm_host = strtolower((string) ($fm_parts['host'] ?? ''));
            $fm_hostport = $fm_host . (isset($fm_parts['port']) ? ':' . $fm_parts['port'] : '');
            $fm_ok = [];
            foreach ([$_SERVER['HTTP_HOST'] ?? '', $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''] as $fm_h) {
                $fm_h = strtolower(trim(explode(',', (string) $fm_h)[0]));
                if ($fm_h !== '') {
                    $fm_ok[] = $fm_h;
                    $fm_ok[] = preg_replace('/:\d+$/', '', $fm_h);
                }
            }
            foreach (explode(',', (string) getenv('FM_ALLOWED_ORIGINS')) as $fm_h) {
                $fm_h = strtolower(trim($fm_h));
                if ($fm_h !== '') {
                    $fm_ok[] = $fm_h;
                }
            }
            if ($fm_host === '' || !(in_array($fm_hostport, $fm_ok, true) || in_array($fm_host, $fm_ok, true))) {
                http_response_code(403);
                error_log('[CSRF-guard] ditolak: sumber=' . $fm_src . ' host=' . ($_SERVER['HTTP_HOST'] ?? '') . ' uri=' . ($_SERVER['REQUEST_URI'] ?? ''));
                exit('Permintaan ditolak: asal permintaan tidak sesuai.');
            }
        }
    }
}
