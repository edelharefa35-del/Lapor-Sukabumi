<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

// Ubah sesuai lingkungan aktif:
// - Lokal XAMPP: host '127.0.0.1', port '3306', db 'lpm_sukabumi', user 'root', pass ''
// - TiDB Cloud:  host 'gateway01.ap-northeast-1.prod.aws.tidbcloud.com', port '4000', db 'lapor_sukabumi', user '49Ypip1rCCJFSAd.root', pass 'FD4trCDMYpe6ORPL'
$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'lpm_sukabumi';
$dbUser = 'root';
$dbPass = '';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

// Aktifkan verifikasi TLS bila terhubung ke TiDB Cloud (port 4000)
if ((int)$dbPort === 4000 && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        $options
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koneksi database gagal: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonResponse(string $status, string $message, $data = null): void {
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
```[cite: 34, 36]