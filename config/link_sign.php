<?php
/**
 * Link bertanda tangan untuk dokumen yang dibuka tanpa login (PDF invoice via WhatsApp).
 * Secret dari env FM_LINK_SECRET (config/db_env.php, minimal 32 karakter). Tanpa default:
 * bila kosong, tidak ada link yang dibuat maupun diterima.
 */
if (!function_exists('fm_link_sign')) {
    function fm_link_sign($no_service, $kd_cabang, $exp) {
        $secret = (string)getenv('FM_LINK_SECRET');
        if (strlen($secret) < 32) { return ''; }
        return hash_hmac('sha256', json_encode(['pdf', (string)$no_service, (string)$kd_cabang, (int)$exp]), $secret);
    }

    function fm_link_valid($no_service, $kd_cabang, $exp, $sig) {
        $expected = fm_link_sign($no_service, $kd_cabang, $exp);
        return $expected !== '' && (int)$exp >= time() && is_string($sig) && hash_equals($expected, $sig);
    }
}
