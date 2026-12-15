<?php
/**
 * Helper aman-SQL untuk kode lama yang menyambung nilai request ke string SQL.
 *   fm_sql_str($v) : escape untuk nilai di dalam tanda kutip ('...').
 *   fm_sql_num($v) : angka apa adanya bila numerik, selain itu 0 (untuk nilai tanpa kutip, mis. id=$x).
 *   fm_h($v)       : htmlspecialchars untuk keluaran HTML (dipakai di echo nilai dari request).
 * Nilai bukan-string (null, angka, array) dikembalikan apa adanya supaya perilaku kode lama tidak berubah.
 */
if (!function_exists('fm_sql_str')) {
    function fm_sql_str($v) {
        // Hanya string yang perlu di-escape; null/int/float/bool/array dikembalikan apa adanya
        // (kode lama membandingkan === NULL atau memakai angka).
        if (!is_string($v)) { return $v; }
        $k = $GLOBALS['koneksi'] ?? null;
        if ($k instanceof mysqli) { return mysqli_real_escape_string($k, $v); }
        return addslashes($v);
    }
    /** Escape untuk keluaran HTML/atribut/JS-string (XSS). Array menjadi string kosong. */
    function fm_h($v) {
        if (is_array($v) || is_object($v)) { return ''; }
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }
    function fm_sql_num($v) {
        if (is_array($v) || is_object($v)) { return $v; }
        return is_numeric($v) ? $v : 0;
    }
}
