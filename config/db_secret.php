<?php
/**
 * Password DB tidak boleh tertulis di kode. Sumber: env DB_PASS, atau config/db_env.php / app/db_env.php
 * (berkas ini di-.gitignore; isinya putenv('DB_PASS=...')). Lihat docs/keamanan/KREDENSIAL_DB.md.
 */
if (!function_exists('fm_db_pass')) {
    function fm_db_pass() {
        $p = getenv('DB_PASS');
        if ($p !== false && $p !== '') { return $p; }
        foreach ([__DIR__ . '/db_env.php', __DIR__ . '/../app/db_env.php'] as $f) {
            if (is_file($f)) {
                include $f;
                $p = getenv('DB_PASS');
                if ($p !== false && $p !== '') { return $p; }
            }
        }
        error_log('[DB] DB_PASS belum diatur. Buat config/db_env.php (lihat docs/keamanan/KREDENSIAL_DB.md).');
        return '';
    }
}
