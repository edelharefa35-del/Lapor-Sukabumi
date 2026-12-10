<<<<<<< HEAD
<?php
// api/config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

$dbHost = 'sql105.infinityfree.com';
$dbPort = '3306';
$dbName = 'if0_43655477_lpm_sukabumi';
$dbUser = 'if0_43655477';
$dbPass = 'ISI_PASSWORD_MYSQL_INFINITYFREE_ANDA';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koneksi database InfinityFree gagal. Periksa host, nama database, username, dan password.'
    ]);
    exit;
}

function jsonResponse(string $status, string $message, $data = null): void {
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
=======
<?php
// api/config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

$dbHost = 'sql105.infinityfree.com';
$dbPort = '3306';
$dbName = 'if0_43655477_lpm_sukabumi';
$dbUser = 'if0_43655477';
$dbPass = 'ISI_PASSWORD_MYSQL_INFINITYFREE_ANDA';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koneksi database InfinityFree gagal. Periksa host, nama database, username, dan password.'
    ]);
    exit;
}

function jsonResponse(string $status, string $message, $data = null): void {
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
>>>>>>> 5f2c646f262362f1564497a026174028fbae260c
}