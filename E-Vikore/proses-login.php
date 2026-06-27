<?php
// proses-login.php
// Menangani proses login: validasi CSRF, verifikasi username/password,
// serta inisialisasi session aman.
require_once __DIR__ . '/auth.php';

// Pastikan request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Validasi CSRF
$csrf = $_POST['csrf_token'] ?? '';
if (!validate_csrf_token($csrf)) {
    header('Location: login.php?error=csrf');
    exit;
}

require_once __DIR__ . '/koneksi.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: login.php?error=invalid');
    exit;
}

$conn = db_connect();

$stmt = $conn->prepare('SELECT id, username, password FROM users WHERE username = ? LIMIT 1');
if (!$stmt) {
    error_log('Prepare failed: ' . $conn->error);
    header('Location: login.php?error=invalid');
    exit;
}

$stmt->bind_param('s', $username);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows !== 1) {
    $stmt->close();
    header('Location: login.php?error=invalid');
    exit;
}

$stmt->bind_result($id, $db_user, $db_hash);
$stmt->fetch();
$stmt->close();

// Verifikasi password
$login_success = false;
if (password_verify($password, $db_hash)) {
    $login_success = true;
} elseif ($db_hash === $password) {
    // Fallback untuk data lama yang tersimpan sebagai plain text.
    // Ini hanya dipakai sementara untuk migrasi ke hash password.
    $login_success = true;
    $new_hash = password_hash($password, PASSWORD_DEFAULT);
    $update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
    if ($update) {
        $update->bind_param('si', $new_hash, $id);
        $update->execute();
        $update->close();
    }
}

if (! $login_success) {
    header('Location: login.php?error=invalid');
    exit;
}

// Login sukses: regenerasi session id dan simpan identitas user
session_regenerate_id(true);
$_SESSION['user_id'] = $id;
$_SESSION['username'] = $db_user;
$_SESSION['login_time'] = time();
$_SESSION['last_activity'] = time();
$_SESSION['ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
$_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
$_SESSION['logged_in'] = true;

// (Optional) Hapus CSRF token lama
unset($_SESSION['csrf_token']);

// Arahkan ke dashboard utama aplikasi
header('Location: dashboard.php');
exit;
