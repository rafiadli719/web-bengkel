<?php
/**
 * Cek login untuk endpoint yang dipanggil langsung (simpan, hapus, AJAX, cetak).
 * Tanpa sesi: 401 lalu berhenti. CLI dibiarkan lewat.
 * Sesi ditutup lagi supaya file lama yang memanggil session_start() sendiri tidak memunculkan notice.
 */
if (!function_exists('fm_require_login')) {
    function fm_require_login() {
        if (PHP_SAPI === 'cli') { return; }
        $buka_sendiri = session_status() !== PHP_SESSION_ACTIVE;
        if ($buka_sendiri) { session_start(); }
        $ok = !empty($_SESSION['_iduser']);
        if ($buka_sendiri) { session_write_close(); }
        if (!$ok) {
            http_response_code(401);
            exit('Silakan login terlebih dahulu.');
        }
    }

    /** Untuk file yang juga di-include halaman lain: hanya dijaga bila diminta langsung. */
    function fm_require_login_if_direct($file) {
        if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath($file)) {
            fm_require_login();
        }
    }
}
