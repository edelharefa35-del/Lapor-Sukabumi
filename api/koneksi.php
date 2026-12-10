<<<<<<< HEAD

### 2. `koneksi.php`

```php
<?php
// koneksi.php
require_once __DIR__ . '/api/config.php';

$conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, (int)$dbPort);
if (!$conn) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koneksi MySQLi gagal.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
mysqli_set_charset($conn, 'utf8mb4');
=======

### 2. `koneksi.php`

```php
<?php
// koneksi.php
require_once __DIR__ . '/api/config.php';

$conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, (int)$dbPort);
if (!$conn) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koneksi MySQLi gagal.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
mysqli_set_charset($conn, 'utf8mb4');
>>>>>>> 5f2c646f262362f1564497a026174028fbae260c
```[cite: 65, 81]