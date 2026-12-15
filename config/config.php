<?php
require_once __DIR__ . '/db_secret.php'; // fm_db_pass()
$fm_pass = fm_db_pass(); // memuat db_env.php sebelum getenv di bawah
$connection = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'fitmotor_LOGIN', $fm_pass, getenv('DB_NAME') ?: 'fitmotor_dbbengkel');
if (! $connection){
    die("Error in connection".$connection->connect_error);
}