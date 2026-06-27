<?php
// koneksi.php
// Konfigurasi koneksi database MySQL menggunakan mysqli
// Sesuaikan konstanta DB_* sesuai pengaturan Laragon Anda
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'e-vikore');

function db_connect()
{
    static $conn = null;

    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_errno) {
            error_log('Database connection error: ' . $conn->connect_error);
            die('Koneksi database gagal. Periksa konfigurasi.');
        }
        // Pastikan charset UTF-8 untuk dukungan karakter
        $conn->set_charset('utf8mb4');
    }

    return $conn;
}

// Convenience: close connection if needed
function db_close()
{
    $conn = db_connect();
    if ($conn) {
        $conn->close();
    }
}

function clear_vikor_results(mysqli $conn): void
{
    $conn->query('DELETE FROM hasil_perankingan');
    $conn->query('DELETE FROM hasil_vikor');
}
