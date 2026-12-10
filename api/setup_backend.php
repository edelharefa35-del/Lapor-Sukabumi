<<<<<<< HEAD
<?php
// Jalankan sekali di browser: http://localhost/lpm_sukabumi/setup_backend.php
$dirs = ['api', 'data', 'uploads'];
foreach ($dirs as $d) {
    if (!is_dir(__DIR__ . '/' . $d)) {
        mkdir(__DIR__ . '/' . $d, 0777, true);
    }
}

// 1. data/sukabumiData.json
$jsonMaster = [
    "kategori" => [
        "Infrastruktur",
        "Lingkungan",
        "Kebersihan",
        "Fasilitas umum",
        "Pelayanan Administrasi",
        "Kesehatan",
        "Pendidikan",
        "Keamanan & Ketertiban",
        "Sosial"
    ],
    "instansi" => [
        "Teruskan otomatis",
        "Dinas Pekerjaan Umum dan Tata Ruang (DPUTR)",
        "Dinas Lingkungan Hidup (DLH)",
        "Dinas Perhubungan (Dishub)",
        "Dinas Kependudukan dan Pencatatan Sipil (Disdukcapil)",
        "Dinas Kesehatan (Dinkes)",
        "Dinas Pendidikan dan Kebudayaan (Disdikbud)",
        "Satuan Polisi Pamong Praja (Satpol PP)",
        "Dinas Sosial (Dinsos)"
    ],
    "wilayah" => [
        "Baros" => ["Baros", "Jayamekar", "Jayaraksa", "Sudajaya Hilir"],
        "Cibeureum" => ["Babakan", "Cibeureumhilir", "Limusnunggal", "Sindangpalay"],
        "Cikole" => ["Cikole", "Cisarua", "Gunungparang", "Kebonjati", "Selabatu", "Subangjaya"],
        "Citamiang" => ["Cikondang", "Citamiang", "Gedongpanjang", "Nanggeleng", "Tipar"],
        "Gunungpuyuh" => ["Gunungpuyuh", "Karamat", "Karangtengah", "Sriwidari"],
        "Lembursitu" => ["Cikundul", "Cipanengah", "Lembursitu", "Sindangsari", "Situmekar"],
        "Warudoyong" => ["Benteng", "Dayeuhluhur", "Nyomplong", "Sukakarya", "Warudoyong"]
    ]
];
file_put_contents(__DIR__ . '/data/sukabumiData.json', json_encode($jsonMaster, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// 2. api/config.php
$configPhp = <<<'PHP'
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

$dbHost = '127.0.0.1';
$dbName = 'lpm_sukabumi';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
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
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal: ' . $e->getMessage()]);
    exit;
}

function jsonResponse(string $status, string $message, $data = null): void {
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data]);
    exit;
}
?>
PHP;
file_put_contents(__DIR__ . '/api/config.php', $configPhp);

// 3. api/auth.php
$authPhp = <<<'PHP'
<?php
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
if (!is_array($input)) {
    $input = $_POST;
}

if ($action === 'register') {
    $nama = trim($input['nama_lengkap'] ?? '');
    $telepon = trim($input['nomor_telepon'] ?? '');
    $email = trim($input['email'] ?? '');
    $pass = $input['password'] ?? '';
    $konfirmasi = $input['konfirmasi_password'] ?? '';

    if ($nama === '' || $telepon === '' || $email === '' || $pass === '') {
        jsonResponse('error', 'Semua kolom wajib diisi.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse('error', 'Format alamat email tidak valid.');
    }
    if (strlen($pass) < 8 || !preg_match('/[A-Z]/', $pass) || !preg_match('/[a-z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
        jsonResponse('error', 'Kata sandi minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka.');
    }
    if ($pass !== $konfirmasi) {
        jsonResponse('error', 'Konfirmasi kata sandi tidak cocok.');
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse('error', 'Alamat email sudah terdaftar. Silakan masuk.');
    }

    $hashed = password_hash($pass, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO users (nama_lengkap, nomor_telepon, email, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$nama, $telepon, $email, $hashed]);

    jsonResponse('success', 'Akun Anda berhasil dibuat. Silakan masuk untuk mulai membuat pengaduan dan memantau laporan Anda.');
}

if ($action === 'login') {
    $email = trim($input['email'] ?? '');
    $pass = $input['password'] ?? '';

    if ($email === '' || $pass === '') {
        jsonResponse('error', 'Email dan kata sandi wajib diisi.');
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password'])) {
        jsonResponse('error', 'Alamat email atau kata sandi salah.');
    }

    unset($user['password']);
    $_SESSION['user'] = $user;
    jsonResponse('success', 'Selamat datang! Anda berhasil masuk. Silakan lanjutkan untuk membuat pengaduan dan memantau laporan Anda.', $user);
}

if ($action === 'session') {
    if (isset($_SESSION['user']['id'])) {
        $stmt = $pdo->prepare("SELECT id, nama_lengkap, nomor_telepon, email, alamat, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user']['id']]);
        $fresh = $stmt->fetch();
        if ($fresh) {
            $_SESSION['user'] = $fresh;
            jsonResponse('success', 'Aktif', $fresh);
        }
    }
    jsonResponse('guest', 'Belum login', null);
}

if ($action === 'update_profile') {
    if (!isset($_SESSION['user']['id'])) {
        jsonResponse('error', 'Sesi berakhir, silakan login kembali.');
    }
    $nama = trim($input['nama_lengkap'] ?? '');
    $telepon = trim($input['nomor_telepon'] ?? '');
    $alamat = trim($input['alamat'] ?? '');

    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, nomor_telepon = ?, alamat = ? WHERE id = ?");
    $stmt->execute([$nama, $telepon, $alamat, $_SESSION['user']['id']]);

    $_SESSION['user']['nama_lengkap'] = $nama;
    $_SESSION['user']['nomor_telepon'] = $telepon;
    $_SESSION['user']['alamat'] = $alamat;

    jsonResponse('success', 'Profil berhasil diperbarui.', $_SESSION['user']);
}

if ($action === 'logout') {
    session_destroy();
    jsonResponse('success', 'Logout berhasil.');
}

jsonResponse('error', 'Aksi auth tidak dikenali.');
?>
PHP;
file_put_contents(__DIR__ . '/api/auth.php', $authPhp);

// 4. api/complaints.php
$complaintsPhp = <<<'PHP'
<?php
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';

if ($action === 'submit') {
    if (!isset($_SESSION['user']['id'])) {
        jsonResponse('error', 'Anda harus masuk terlebih dahulu untuk membuat laporan.');
    }

    $userId = $_SESSION['user']['id'];
    $mode = $_POST['mode'] ?? 'submit';
    $status = ($mode === 'draft') ? 'Draf' : 'Verifikasi';

    $jenis = $_POST['jenis_laporan'] ?? 'Pengaduan';
    $judul = trim($_POST['judul_laporan'] ?? '');
    $isi = trim($_POST['isi_laporan'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $instansi = trim($_POST['instansi_tujuan'] ?? 'Teruskan otomatis');
    $tanggal = $_POST['tanggal_kejadian'] ?? date('Y-m-d');
    $kecamatan = trim($_POST['kecamatan'] ?? '');
    $kelurahan = trim($_POST['kelurahan'] ?? '');
    $alamat = trim($_POST['alamat_lokasi'] ?? '');
    $isAnonim = isset($_POST['is_anonim']) ? 1 : 0;
    $isRahasia = isset($_POST['is_rahasia']) ? 1 : 0;

    if ($mode === 'submit' && ($judul === '' || $isi === '' || $kategori === '' || $tanggal === '' || $kecamatan === '' || $kelurahan === '' || $alamat === '')) {
        jsonResponse('error', 'Mohon lengkapi seluruh kolom wajib bertanda (*).');
    }

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM complaints");
    $nextNum = (int)$stmt->fetch()['total'] + 1;
    $kodeLaporan = 'LPM-' . date('Y') . '-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare("INSERT INTO complaints 
        (kode_laporan, user_id, jenis_laporan, judul_laporan, isi_laporan, kategori, instansi_tujuan, tanggal_kejadian, kecamatan, kelurahan, alamat_lokasi, is_anonim, is_rahasia, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $kodeLaporan,
        $userId,
        $jenis,
        $judul !== '' ? $judul : 'Draf Laporan',
        $isi,
        $kategori !== '' ? $kategori : 'Umum',
        $instansi !== '' ? $instansi : 'Teruskan otomatis',
        $tanggal !== '' ? $tanggal : date('Y-m-d'),
        $kecamatan,
        $kelurahan,
        $alamat,
        $isAnonim,
        $isRahasia,
        $status
    ]);
    $complaintId = $pdo->lastInsertId();

    if (!empty($_FILES['bukti']['name'][0])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
        $totalFiles = min(count($_FILES['bukti']['name']), 5);

        for ($i = 0; $i < $totalFiles; $i++) {
            if ($_FILES['bukti']['error'][$i] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['bukti']['tmp_name'][$i];
                $origName = basename($_FILES['bukti']['name'][$i]);
                $fileSize = $_FILES['bukti']['size'][$i];
                $fileType = mime_content_type($tmpName);

                if (in_array($fileType, $allowed, true) && $fileSize <= 10 * 1024 * 1024) {
                    $newName = $kodeLaporan . '_' . time() . '_' . $i . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $origName);
                    if (move_uploaded_file($tmpName, $uploadDir . $newName)) {
                        $stmtFile = $pdo->prepare("INSERT INTO complaint_attachments (complaint_id, file_name, file_path, file_type) VALUES (?, ?, ?, ?)");
                        $stmtFile->execute([$complaintId, $origName, 'uploads/' . $newName, $fileType]);
                    }
                }
            }
        }
    }

    $msg = ($mode === 'draft')
        ? "Laporan berhasil disimpan sebagai draf ($kodeLaporan)."
        : "Pengaduan berhasil dikirim! Kode pelacakan Anda: $kodeLaporan";

    jsonResponse('success', $msg, ['kode_laporan' => $kodeLaporan, 'status' => $status]);
}

if ($action === 'my_reports') {
    if (!isset($_SESSION['user']['id'])) {
        jsonResponse('error', 'Harap login terlebih dahulu.');
    }
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user']['id']]);
    jsonResponse('success', 'Data riwayat laporan dimuat', $stmt->fetchAll());
}

if ($action === 'track') {
    $kode = trim($_GET['kode'] ?? '');
    if ($kode === '') {
        jsonResponse('error', 'Masukkan kode laporan terlebih dahulu.');
    }
    $stmt = $pdo->prepare("SELECT c.*, u.nama_lengkap FROM complaints c JOIN users u ON c.user_id = u.id WHERE c.kode_laporan = ?");
    $stmt->execute([$kode]);
    $report = $stmt->fetch();
    if (!$report) {
        jsonResponse('error', 'Kode laporan tidak ditemukan.');
    }
    if ((int)$report['is_anonim'] === 1) {
        $report['nama_lengkap'] = 'Anonim (Dirahasiakan)';
    }
    jsonResponse('success', 'Laporan ditemukan', $report);
}

jsonResponse('error', 'Aksi complaints tidak dikenali.');
?>
PHP;
file_put_contents(__DIR__ . '/api/complaints.php', $complaintsPhp);

// 5. api/stats.php
$statsPhp = <<<'PHP'
<?php
require_once __DIR__ . '/config.php';

$total = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status != 'Draf'")->fetchColumn();
$selesai = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Selesai'")->fetchColumn();
$diproses = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Diproses'")->fetchColumn();
$verifikasi = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Verifikasi'")->fetchColumn();

$baseTotal = 1248 + $total;
$baseSelesai = 986 + $selesai;
$baseDiproses = 184 + $diproses;
$baseVerifikasi = 78 + $verifikasi;
$persen = $baseTotal > 0 ? number_format(($baseSelesai / $baseTotal) * 100, 1, ',', '.') : '0,0';

jsonResponse('success', 'Statistik dimuat', [
    'total' => number_format($baseTotal, 0, ',', '.'),
    'selesai' => number_format($baseSelesai, 0, ',', '.'),
    'diproses' => number_format($baseDiproses, 0, ',', '.'),
    'verifikasi' => number_format($baseVerifikasi, 0, ',', '.'),
    'persen_selesai' => $persen
]);
?>
PHP;
file_put_contents(__DIR__ . '/api/stats.php', $statsPhp);

// 6. api/admin.php
$adminPhp = <<<'PHP'
<?php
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
?>
PHP;
file_put_contents(__DIR__ . '/api/admin.php', $adminPhp);

// 7. Buat akun default di database lpm_sukabumi dengan hash asli
require_once __DIR__ . '/api/config.php';
$passHash = password_hash('Password123', PASSWORD_BCRYPT);

$stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmtCheck->execute(['jamesbond@gmail.com']);
if (!$stmtCheck->fetch()) {
    $pdo->prepare("INSERT INTO users (nama_lengkap, nomor_telepon, email, password, alamat, role) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['James Bond', '08387387724', 'jamesbond@gmail.com', $passHash, 'Kp. Nyalindung', 'user']);
} else {
    $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")
        ->execute([$passHash, 'jamesbond@gmail.com']);
}

$stmtCheck->execute(['admin@sukabumikota.go.id']);
if (!$stmtCheck->fetch()) {
    $pdo->prepare("INSERT INTO users (nama_lengkap, nomor_telepon, email, password, alamat, role) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['Admin Balai Kota', '081200000001', 'admin@sukabumikota.go.id', $passHash, 'Balai Kota Sukabumi', 'admin']);
}

echo json_encode([
    'status' => 'OK',
    'pesan' => 'Seluruh file backend (api/, data/sukabumiData.json, uploads/) & akun database berhasil dibuat!',
    'akun_test' => [
        'email' => 'jamesbond@gmail.com',
        'password' => 'Password123'
    ]
=======
<?php
// Jalankan sekali di browser: http://localhost/lpm_sukabumi/setup_backend.php
$dirs = ['api', 'data', 'uploads'];
foreach ($dirs as $d) {
    if (!is_dir(__DIR__ . '/' . $d)) {
        mkdir(__DIR__ . '/' . $d, 0777, true);
    }
}

// 1. data/sukabumiData.json
$jsonMaster = [
    "kategori" => [
        "Infrastruktur",
        "Lingkungan",
        "Kebersihan",
        "Fasilitas umum",
        "Pelayanan Administrasi",
        "Kesehatan",
        "Pendidikan",
        "Keamanan & Ketertiban",
        "Sosial"
    ],
    "instansi" => [
        "Teruskan otomatis",
        "Dinas Pekerjaan Umum dan Tata Ruang (DPUTR)",
        "Dinas Lingkungan Hidup (DLH)",
        "Dinas Perhubungan (Dishub)",
        "Dinas Kependudukan dan Pencatatan Sipil (Disdukcapil)",
        "Dinas Kesehatan (Dinkes)",
        "Dinas Pendidikan dan Kebudayaan (Disdikbud)",
        "Satuan Polisi Pamong Praja (Satpol PP)",
        "Dinas Sosial (Dinsos)"
    ],
    "wilayah" => [
        "Baros" => ["Baros", "Jayamekar", "Jayaraksa", "Sudajaya Hilir"],
        "Cibeureum" => ["Babakan", "Cibeureumhilir", "Limusnunggal", "Sindangpalay"],
        "Cikole" => ["Cikole", "Cisarua", "Gunungparang", "Kebonjati", "Selabatu", "Subangjaya"],
        "Citamiang" => ["Cikondang", "Citamiang", "Gedongpanjang", "Nanggeleng", "Tipar"],
        "Gunungpuyuh" => ["Gunungpuyuh", "Karamat", "Karangtengah", "Sriwidari"],
        "Lembursitu" => ["Cikundul", "Cipanengah", "Lembursitu", "Sindangsari", "Situmekar"],
        "Warudoyong" => ["Benteng", "Dayeuhluhur", "Nyomplong", "Sukakarya", "Warudoyong"]
    ]
];
file_put_contents(__DIR__ . '/data/sukabumiData.json', json_encode($jsonMaster, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// 2. api/config.php
$configPhp = <<<'PHP'
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

$dbHost = '127.0.0.1';
$dbName = 'lpm_sukabumi';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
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
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal: ' . $e->getMessage()]);
    exit;
}

function jsonResponse(string $status, string $message, $data = null): void {
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data]);
    exit;
}
?>
PHP;
file_put_contents(__DIR__ . '/api/config.php', $configPhp);

// 3. api/auth.php
$authPhp = <<<'PHP'
<?php
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
if (!is_array($input)) {
    $input = $_POST;
}

if ($action === 'register') {
    $nama = trim($input['nama_lengkap'] ?? '');
    $telepon = trim($input['nomor_telepon'] ?? '');
    $email = trim($input['email'] ?? '');
    $pass = $input['password'] ?? '';
    $konfirmasi = $input['konfirmasi_password'] ?? '';

    if ($nama === '' || $telepon === '' || $email === '' || $pass === '') {
        jsonResponse('error', 'Semua kolom wajib diisi.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse('error', 'Format alamat email tidak valid.');
    }
    if (strlen($pass) < 8 || !preg_match('/[A-Z]/', $pass) || !preg_match('/[a-z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
        jsonResponse('error', 'Kata sandi minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka.');
    }
    if ($pass !== $konfirmasi) {
        jsonResponse('error', 'Konfirmasi kata sandi tidak cocok.');
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse('error', 'Alamat email sudah terdaftar. Silakan masuk.');
    }

    $hashed = password_hash($pass, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO users (nama_lengkap, nomor_telepon, email, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$nama, $telepon, $email, $hashed]);

    jsonResponse('success', 'Akun Anda berhasil dibuat. Silakan masuk untuk mulai membuat pengaduan dan memantau laporan Anda.');
}

if ($action === 'login') {
    $email = trim($input['email'] ?? '');
    $pass = $input['password'] ?? '';

    if ($email === '' || $pass === '') {
        jsonResponse('error', 'Email dan kata sandi wajib diisi.');
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password'])) {
        jsonResponse('error', 'Alamat email atau kata sandi salah.');
    }

    unset($user['password']);
    $_SESSION['user'] = $user;
    jsonResponse('success', 'Selamat datang! Anda berhasil masuk. Silakan lanjutkan untuk membuat pengaduan dan memantau laporan Anda.', $user);
}

if ($action === 'session') {
    if (isset($_SESSION['user']['id'])) {
        $stmt = $pdo->prepare("SELECT id, nama_lengkap, nomor_telepon, email, alamat, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user']['id']]);
        $fresh = $stmt->fetch();
        if ($fresh) {
            $_SESSION['user'] = $fresh;
            jsonResponse('success', 'Aktif', $fresh);
        }
    }
    jsonResponse('guest', 'Belum login', null);
}

if ($action === 'update_profile') {
    if (!isset($_SESSION['user']['id'])) {
        jsonResponse('error', 'Sesi berakhir, silakan login kembali.');
    }
    $nama = trim($input['nama_lengkap'] ?? '');
    $telepon = trim($input['nomor_telepon'] ?? '');
    $alamat = trim($input['alamat'] ?? '');

    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, nomor_telepon = ?, alamat = ? WHERE id = ?");
    $stmt->execute([$nama, $telepon, $alamat, $_SESSION['user']['id']]);

    $_SESSION['user']['nama_lengkap'] = $nama;
    $_SESSION['user']['nomor_telepon'] = $telepon;
    $_SESSION['user']['alamat'] = $alamat;

    jsonResponse('success', 'Profil berhasil diperbarui.', $_SESSION['user']);
}

if ($action === 'logout') {
    session_destroy();
    jsonResponse('success', 'Logout berhasil.');
}

jsonResponse('error', 'Aksi auth tidak dikenali.');
?>
PHP;
file_put_contents(__DIR__ . '/api/auth.php', $authPhp);

// 4. api/complaints.php
$complaintsPhp = <<<'PHP'
<?php
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';

if ($action === 'submit') {
    if (!isset($_SESSION['user']['id'])) {
        jsonResponse('error', 'Anda harus masuk terlebih dahulu untuk membuat laporan.');
    }

    $userId = $_SESSION['user']['id'];
    $mode = $_POST['mode'] ?? 'submit';
    $status = ($mode === 'draft') ? 'Draf' : 'Verifikasi';

    $jenis = $_POST['jenis_laporan'] ?? 'Pengaduan';
    $judul = trim($_POST['judul_laporan'] ?? '');
    $isi = trim($_POST['isi_laporan'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $instansi = trim($_POST['instansi_tujuan'] ?? 'Teruskan otomatis');
    $tanggal = $_POST['tanggal_kejadian'] ?? date('Y-m-d');
    $kecamatan = trim($_POST['kecamatan'] ?? '');
    $kelurahan = trim($_POST['kelurahan'] ?? '');
    $alamat = trim($_POST['alamat_lokasi'] ?? '');
    $isAnonim = isset($_POST['is_anonim']) ? 1 : 0;
    $isRahasia = isset($_POST['is_rahasia']) ? 1 : 0;

    if ($mode === 'submit' && ($judul === '' || $isi === '' || $kategori === '' || $tanggal === '' || $kecamatan === '' || $kelurahan === '' || $alamat === '')) {
        jsonResponse('error', 'Mohon lengkapi seluruh kolom wajib bertanda (*).');
    }

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM complaints");
    $nextNum = (int)$stmt->fetch()['total'] + 1;
    $kodeLaporan = 'LPM-' . date('Y') . '-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare("INSERT INTO complaints 
        (kode_laporan, user_id, jenis_laporan, judul_laporan, isi_laporan, kategori, instansi_tujuan, tanggal_kejadian, kecamatan, kelurahan, alamat_lokasi, is_anonim, is_rahasia, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $kodeLaporan,
        $userId,
        $jenis,
        $judul !== '' ? $judul : 'Draf Laporan',
        $isi,
        $kategori !== '' ? $kategori : 'Umum',
        $instansi !== '' ? $instansi : 'Teruskan otomatis',
        $tanggal !== '' ? $tanggal : date('Y-m-d'),
        $kecamatan,
        $kelurahan,
        $alamat,
        $isAnonim,
        $isRahasia,
        $status
    ]);
    $complaintId = $pdo->lastInsertId();

    if (!empty($_FILES['bukti']['name'][0])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
        $totalFiles = min(count($_FILES['bukti']['name']), 5);

        for ($i = 0; $i < $totalFiles; $i++) {
            if ($_FILES['bukti']['error'][$i] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['bukti']['tmp_name'][$i];
                $origName = basename($_FILES['bukti']['name'][$i]);
                $fileSize = $_FILES['bukti']['size'][$i];
                $fileType = mime_content_type($tmpName);

                if (in_array($fileType, $allowed, true) && $fileSize <= 10 * 1024 * 1024) {
                    $newName = $kodeLaporan . '_' . time() . '_' . $i . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $origName);
                    if (move_uploaded_file($tmpName, $uploadDir . $newName)) {
                        $stmtFile = $pdo->prepare("INSERT INTO complaint_attachments (complaint_id, file_name, file_path, file_type) VALUES (?, ?, ?, ?)");
                        $stmtFile->execute([$complaintId, $origName, 'uploads/' . $newName, $fileType]);
                    }
                }
            }
        }
    }

    $msg = ($mode === 'draft')
        ? "Laporan berhasil disimpan sebagai draf ($kodeLaporan)."
        : "Pengaduan berhasil dikirim! Kode pelacakan Anda: $kodeLaporan";

    jsonResponse('success', $msg, ['kode_laporan' => $kodeLaporan, 'status' => $status]);
}

if ($action === 'my_reports') {
    if (!isset($_SESSION['user']['id'])) {
        jsonResponse('error', 'Harap login terlebih dahulu.');
    }
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user']['id']]);
    jsonResponse('success', 'Data riwayat laporan dimuat', $stmt->fetchAll());
}

if ($action === 'track') {
    $kode = trim($_GET['kode'] ?? '');
    if ($kode === '') {
        jsonResponse('error', 'Masukkan kode laporan terlebih dahulu.');
    }
    $stmt = $pdo->prepare("SELECT c.*, u.nama_lengkap FROM complaints c JOIN users u ON c.user_id = u.id WHERE c.kode_laporan = ?");
    $stmt->execute([$kode]);
    $report = $stmt->fetch();
    if (!$report) {
        jsonResponse('error', 'Kode laporan tidak ditemukan.');
    }
    if ((int)$report['is_anonim'] === 1) {
        $report['nama_lengkap'] = 'Anonim (Dirahasiakan)';
    }
    jsonResponse('success', 'Laporan ditemukan', $report);
}

jsonResponse('error', 'Aksi complaints tidak dikenali.');
?>
PHP;
file_put_contents(__DIR__ . '/api/complaints.php', $complaintsPhp);

// 5. api/stats.php
$statsPhp = <<<'PHP'
<?php
require_once __DIR__ . '/config.php';

$total = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status != 'Draf'")->fetchColumn();
$selesai = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Selesai'")->fetchColumn();
$diproses = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Diproses'")->fetchColumn();
$verifikasi = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Verifikasi'")->fetchColumn();

$baseTotal = 1248 + $total;
$baseSelesai = 986 + $selesai;
$baseDiproses = 184 + $diproses;
$baseVerifikasi = 78 + $verifikasi;
$persen = $baseTotal > 0 ? number_format(($baseSelesai / $baseTotal) * 100, 1, ',', '.') : '0,0';

jsonResponse('success', 'Statistik dimuat', [
    'total' => number_format($baseTotal, 0, ',', '.'),
    'selesai' => number_format($baseSelesai, 0, ',', '.'),
    'diproses' => number_format($baseDiproses, 0, ',', '.'),
    'verifikasi' => number_format($baseVerifikasi, 0, ',', '.'),
    'persen_selesai' => $persen
]);
?>
PHP;
file_put_contents(__DIR__ . '/api/stats.php', $statsPhp);

// 6. api/admin.php
$adminPhp = <<<'PHP'
<?php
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
?>
PHP;
file_put_contents(__DIR__ . '/api/admin.php', $adminPhp);

// 7. Buat akun default di database lpm_sukabumi dengan hash asli
require_once __DIR__ . '/api/config.php';
$passHash = password_hash('Password123', PASSWORD_BCRYPT);

$stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmtCheck->execute(['jamesbond@gmail.com']);
if (!$stmtCheck->fetch()) {
    $pdo->prepare("INSERT INTO users (nama_lengkap, nomor_telepon, email, password, alamat, role) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['James Bond', '08387387724', 'jamesbond@gmail.com', $passHash, 'Kp. Nyalindung', 'user']);
} else {
    $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")
        ->execute([$passHash, 'jamesbond@gmail.com']);
}

$stmtCheck->execute(['admin@sukabumikota.go.id']);
if (!$stmtCheck->fetch()) {
    $pdo->prepare("INSERT INTO users (nama_lengkap, nomor_telepon, email, password, alamat, role) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['Admin Balai Kota', '081200000001', 'admin@sukabumikota.go.id', $passHash, 'Balai Kota Sukabumi', 'admin']);
}

echo json_encode([
    'status' => 'OK',
    'pesan' => 'Seluruh file backend (api/, data/sukabumiData.json, uploads/) & akun database berhasil dibuat!',
    'akun_test' => [
        'email' => 'jamesbond@gmail.com',
        'password' => 'Password123'
    ]
>>>>>>> 5f2c646f262362f1564497a026174028fbae260c
], JSON_PRETTY_PRINT);