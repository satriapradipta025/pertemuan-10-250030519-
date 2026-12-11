<?php
header("Content-Type: application/json; charset=UTF-8");

// Konfigurasi Database (samakan dengan buku.php)
define('DB_HOST', 'localhost');
define('DB_NAME', 'perpustakaan_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function sendResponse(int $status, $data = null): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getConnection(): PDO {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        return new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    } catch (PDOException $e) {
        sendResponse(500, ['error' => 'Koneksi basis data gagal']);
    }
}

// Pastikan metode request adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(405, ['error' => 'Method tidak diizinkan. Gunakan POST']);
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$username = trim($body['username'] ?? '');
$password = $body['password'] ?? '';

// Validasi input kosong
if ($username === '' || $password === '') {
    sendResponse(400, ['error' => 'username dan password wajib diisi']);
}

$pdo = getConnection();

try {
    // Cari user berdasarkan username
    $st = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ?");
    $st->execute([$username]);
    $user = $st->fetch();

    // Verifikasi password yang di-hash menggunakan password_verify()
    if (!$user || !password_verify($password, $user['password'])) {
        sendResponse(401, ['error' => 'Login gagal: username atau password salah']);
    }

    // Buat token acak dan simpan ke tabel api_tokens dengan masa berlaku 1 jam
    $token = bin2hex(random_bytes(32));
    $ins = $pdo->prepare(
        "INSERT INTO api_tokens (token, user_id, expired_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))"
    );
    $ins->execute([$token, $user['id']]);

    sendResponse(200, [
        'pesan' => 'Login berhasil',
        'token' => $token,
        'token_type' => 'Bearer',
        'expires_in' => 3600
    ]);
} catch (PDOException $e) {
    sendResponse(500, ['error' => 'Kesalahan server saat proses login']);
}