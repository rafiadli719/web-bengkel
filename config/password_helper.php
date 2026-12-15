<?php
/**
 * Helper password: hash bertahap.
 * Password lama (teks biasa) tetap bisa dipakai login; saat berhasil, langsung diganti hash (lihat cek_login.php).
 * Kolom tbuser.password harus muat minimal 60 karakter (VARCHAR(255) disarankan).
 */
if (!function_exists('fm_password_hash')) {
    function fm_password_is_hash($stored) {
        return is_string($stored) && preg_match('/^\$(2y|argon2id|argon2i)\$/', $stored) === 1;
    }
    function fm_password_hash($plain) {
        return password_hash((string) $plain, PASSWORD_DEFAULT);
    }
    function fm_password_verify($plain, $stored) {
        $stored = (string) $stored;
        if ($stored === '') {
            return false;
        }
        if (fm_password_is_hash($stored)) {
            return password_verify((string) $plain, $stored);
        }
        return hash_equals($stored, (string) $plain);
    }
}
