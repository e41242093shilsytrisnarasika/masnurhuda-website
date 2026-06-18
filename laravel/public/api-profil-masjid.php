<?php
/**
 * Standalone endpoint untuk update profil masjid.
 * Upload file ini ke: public_html/public/api-profil-masjid.php
 * Akses dari Flutter: POST https://domain.com/api-profil-masjid.php
 *
 * HAPUS file ini setelah endpoint Laravel sudah aktif.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

// Validasi token Bearer
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Koneksi ke database — sesuaikan dengan kredensial Hostinger
$base = dirname(__DIR__);
$envPath = $base . '/.env';

// Baca .env untuk ambil kredensial DB
$dbHost = 'localhost';
$dbName = '';
$dbUser = '';
$dbPass = '';

if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (str_contains($line, '=')) {
            [$key, $val] = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val, " \t\n\r\0\x0B\"'");
            match ($key) {
                'DB_HOST'     => $dbHost = $val,
                'DB_DATABASE' => $dbName = $val,
                'DB_USERNAME' => $dbUser = $val,
                'DB_PASSWORD' => $dbPass = $val,
                default       => null,
            };
        }
    }
}

if (empty($dbName)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Konfigurasi database tidak ditemukan']);
    exit;
}

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal: ' . $e->getMessage()]);
    exit;
}

// Ambil data dari request (multipart/form-data atau JSON)
$namaMasjid = $_POST['nama_masjid'] ?? null;
$deskripsi  = $_POST['deskripsi']   ?? null;
$alamat     = $_POST['alamat']      ?? null;
$telepon    = $_POST['telepon']     ?? null;
$email      = $_POST['email']       ?? null;

// Fallback: baca JSON body
if ($namaMasjid === null) {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $namaMasjid = $body['nama_masjid'] ?? null;
    $deskripsi  = $body['deskripsi']   ?? null;
    $alamat     = $body['alamat']      ?? null;
    $telepon    = $body['telepon']     ?? null;
    $email      = $body['email']       ?? null;
}

// Cek apakah ada record
$existing = $pdo->query("SELECT id FROM profil_masjid LIMIT 1")->fetch(PDO::FETCH_ASSOC);

$sets  = [];
$binds = [];

if ($namaMasjid !== null) { $sets[] = 'nama_masjid = ?'; $binds[] = $namaMasjid; }
if ($deskripsi  !== null) { $sets[] = 'deskripsi = ?';   $binds[] = $deskripsi; }
if ($alamat     !== null) { $sets[] = 'alamat = ?';      $binds[] = $alamat; }
if ($telepon    !== null) { $sets[] = 'telepon = ?';     $binds[] = $telepon; }
if ($email      !== null) { $sets[] = 'email = ?';       $binds[] = $email; }

// Handle upload gambar sampul
$gambarSampul = null;
if (isset($_FILES['gambar_sampul']) && $_FILES['gambar_sampul']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = $base . '/storage/app/public/profil_masjid/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $ext      = pathinfo($_FILES['gambar_sampul']['name'], PATHINFO_EXTENSION);
    $filename = time() . '_sampul.' . $ext;
    if (move_uploaded_file($_FILES['gambar_sampul']['tmp_name'], $uploadDir . $filename)) {
        $gambarSampul = $filename;
        $sets[]  = 'gambar_sampul = ?';
        $binds[] = $filename;
    }
}

if (empty($sets)) {
    echo json_encode(['status' => 'error', 'message' => 'Tidak ada data yang diubah']);
    exit;
}

if ($existing) {
    $binds[] = $existing['id'];
    $sql = "UPDATE profil_masjid SET " . implode(', ', $sets) . ", updated_at = NOW() WHERE id = ?";
} else {
    $sets[]  = 'created_at = ?';
    $binds[] = date('Y-m-d H:i:s');
    $sets[]  = 'updated_at = ?';
    $binds[] = date('Y-m-d H:i:s');
    $sql = "INSERT INTO profil_masjid (" . implode(', ', array_map(fn($s) => explode(' =', $s)[0], $sets)) . ") VALUES (" . implode(', ', array_fill(0, count($binds), '?')) . ")";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($binds);

// Ambil data terbaru
$profil = $pdo->query("SELECT * FROM profil_masjid LIMIT 1")->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'status'  => 'success',
    'message' => 'Profil masjid berhasil diperbarui',
    'data'    => [
        'nama_masjid' => $profil['nama_masjid'] ?? '',
        'deskripsi'   => $profil['deskripsi']   ?? '',
        'alamat'      => $profil['alamat']       ?? '',
        'telepon'     => $profil['telepon']      ?? '',
        'email'       => $profil['email']        ?? '',
    ],
]);
