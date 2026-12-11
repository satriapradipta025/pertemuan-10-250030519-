<?php
header("Content-Type: application/json; charset=UTF-8");

// Konfigurasi Database & API Key
define('DB_HOST', 'localhost');
define('DB_NAME', 'perpustakaan_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('API_KEY', 'abc123');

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

// Autentikasi API Key untuk GET
function authApiKey(): void {
    $key = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if (!hash_equals(API_KEY, $key)) {
        sendResponse(401, ['error' => 'API key tidak valid atau tidak disertakan']);
    }
}

// Autentikasi Token Bearer untuk POST, PUT, DELETE
function authToken(PDO $pdo): void {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(\w+)$/', $authHeader, $matches)) {
        sendResponse(401, ['error' => 'Token Bearer tidak ada']);
    }

    try {
        $st = $pdo->prepare("SELECT 1 FROM api_tokens WHERE token = ? AND expired_at > NOW()");
        $st->execute([$matches[1]]);
        if (!$st->fetch()) {
            sendResponse(401, ['error' => 'Token tidak valid atau sudah kedaluwarsa']);
        }
    } catch (PDOException $e) {
        sendResponse(500, ['error' => 'Kesalahan server saat verifikasi token']);
    }
}

// Validasi Input Buku
function validasiBuku(array $b): ?array {
    if (empty(trim($b['judul'] ?? ''))) {
        return [400, ['error' => 'judul wajib diisi']];
    }
    if (empty(trim($b['penulis'] ?? ''))) {
        return [400, ['error' => 'penulis wajib diisi']];
    }
    $tahun = filter_var($b['tahun'] ?? null, FILTER_VALIDATE_INT);
    if ($tahun === false || !preg_match('/^\d{4}$/', (string) $tahun)) {
        return [422, ['error' => 'tahun harus berupa 4 digit angka']];
    }
    if (isset($b['stok']) && filter_var($b['stok'], FILTER_VALIDATE_INT) === false) {
        return [422, ['error' => 'stok harus berupa angka']];
    }
    return null;
}

// Handler GET
function handleGet(PDO $pdo, ?int $id): void {
    try {
        if ($id === null) {
            $rows = $pdo->query("SELECT * FROM buku")->fetchAll();
            sendResponse(200, $rows);
        }

        $st = $pdo->prepare("SELECT * FROM buku WHERE id = ?");
        $st->execute([$id]);
        $row = $st->fetch();

        if ($row) {
            sendResponse(200, $row);
        }
        sendResponse(404, ['error' => 'Buku tidak ditemukan']);
    } catch (PDOException $e) {
        sendResponse(500, ['error' => 'Kesalahan basis data']);
    }
}

// Handler POST
function handlePost(PDO $pdo, array $b): void {
    if ($err = validasiBuku($b)) {
        sendResponse($err[0], $err[1]);
    }

    $stok = isset($b['stok']) ? (int) $b['stok'] : 0;

    try {
        $st = $pdo->prepare("INSERT INTO buku (judul, penulis, tahun, stok) VALUES (?, ?, ?, ?)");
        $st->execute([
            trim($b['judul']),
            trim($b['penulis']),
            (int) $b['tahun'],
            $stok
        ]);
        sendResponse(201, [
            'id' => (int) $pdo->lastInsertId(),
            'pesan' => 'Buku berhasil ditambahkan'
        ]);
    } catch (PDOException $e) {
        sendResponse(500, ['error' => 'Kesalahan basis data saat menyimpan buku']);
    }
}

// Handler PUT
function handlePut(PDO $pdo, ?int $id, array $b): void {
    if (!$id) {
        sendResponse(400, ['error' => 'Parameter id wajib disertakan']);
    }

    try {
        $cek = $pdo->prepare("SELECT id FROM buku WHERE id = ?");
        $cek->execute([$id]);
        if (!$cek->fetch()) {
            sendResponse(404, ['error' => 'Buku tidak ditemukan']);
        }

        if ($err = validasiBuku($b)) {
            sendResponse($err[0], $err[1]);
        }

        $stok = isset($b['stok']) ? (int) $b['stok'] : 0;
        $st = $pdo->prepare("UPDATE buku SET judul = ?, penulis = ?, tahun = ?, stok = ? WHERE id = ?");
        $st->execute([
            trim($b['judul']),
            trim($b['penulis']),
            (int) $b['tahun'],
            $stok,
            $id
        ]);
        sendResponse(200, ['pesan' => 'Buku berhasil diperbarui']);
    } catch (PDOException $e) {
        sendResponse(500, ['error' => 'Kesalahan basis data saat memperbarui buku']);
    }
}

// Handler DELETE
function handleDelete(PDO $pdo, ?int $id): void {
    if (!$id) {
        sendResponse(400, ['error' => 'Parameter id wajib disertakan']);
    }

    try {
        $st = $pdo->prepare("DELETE FROM buku WHERE id = ?");
        $st->execute([$id]);
        if ($st->rowCount() === 0) {
            sendResponse(404, ['error' => 'Buku tidak ditemukan']);
        }
        sendResponse(200, ['pesan' => 'Buku berhasil dihapus']);
    } catch (PDOException $e) {
        sendResponse(500, ['error' => 'Kesalahan basis data saat menghapus buku (pastikan tidak sedang direferensikan di peminjaman)']);
    }
}

// Router Utama
$pdo = getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$body = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($method) {
    case 'GET':
        authApiKey();
        handleGet($pdo, $id);
        break;
    case 'POST':
        authToken($pdo);
        handlePost($pdo, $body);
        break;
    case 'PUT':
        authToken($pdo);
        handlePut($pdo, $id, $body);
        break;
    case 'DELETE':
        authToken($pdo);
        handleDelete($pdo, $id);
        break;
    default:
        sendResponse(405, ['error' => 'Method tidak diizinkan']);
}