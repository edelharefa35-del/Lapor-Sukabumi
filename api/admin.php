<<<<<<< HEAD
<?php
// api/admin.php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    jsonResponse('error', 'Akses ditolak. Khusus petugas/admin.');
}

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $pdo->query("SELECT c.*, u.nama_lengkap, u.email FROM complaints c JOIN users u ON c.user_id = u.id WHERE c.status != 'Draf' ORDER BY c.created_at DESC");
    jsonResponse('success', 'Daftar pengaduan masuk', $stmt->fetchAll());
}

if ($action === 'update_status') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = (int)($input['id'] ?? 0);
    $status = $input['status'] ?? '';
    $catatan = trim($input['catatan_admin'] ?? '');

    if (!in_array($status, ['Verifikasi', 'Diproses', 'Selesai', 'Ditolak'], true)) {
        jsonResponse('error', 'Status tidak valid.');
    }

    $stmt = $pdo->prepare("UPDATE complaints SET status = ?, catatan_admin = ? WHERE id = ?");
    $stmt->execute([$status, $catatan, $id]);
    jsonResponse('success', "Status laporan berhasil diubah menjadi $status.");
}

jsonResponse('error', 'Aksi admin tidak dikenali.');
```[cite: 70]

=======
<?php
// api/admin.php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    jsonResponse('error', 'Akses ditolak. Khusus petugas/admin.');
}

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $pdo->query("SELECT c.*, u.nama_lengkap, u.email FROM complaints c JOIN users u ON c.user_id = u.id WHERE c.status != 'Draf' ORDER BY c.created_at DESC");
    jsonResponse('success', 'Daftar pengaduan masuk', $stmt->fetchAll());
}

if ($action === 'update_status') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = (int)($input['id'] ?? 0);
    $status = $input['status'] ?? '';
    $catatan = trim($input['catatan_admin'] ?? '');

    if (!in_array($status, ['Verifikasi', 'Diproses', 'Selesai', 'Ditolak'], true)) {
        jsonResponse('error', 'Status tidak valid.');
    }

    $stmt = $pdo->prepare("UPDATE complaints SET status = ?, catatan_admin = ? WHERE id = ?");
    $stmt->execute([$status, $catatan, $id]);
    jsonResponse('success', "Status laporan berhasil diubah menjadi $status.");
}

jsonResponse('error', 'Aksi admin tidak dikenali.');
```[cite: 70]

>>>>>>> 5f2c646f262362f1564497a026174028fbae260c
---