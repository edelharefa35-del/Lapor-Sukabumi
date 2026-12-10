<<<<<<< HEAD
<?php
// api/auth.php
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

    if ($nama === '' || $telepon === '') {
        jsonResponse('error', 'Nama lengkap dan nomor telepon wajib diisi.');
    }

    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, nomor_telepon = ?, alamat = ? WHERE id = ?");
    $stmt->execute([$nama, $telepon, $alamat, $_SESSION['user']['id']]);

    $_SESSION['user']['nama_lengkap'] = $nama;
    $_SESSION['user']['nomor_telepon'] = $telepon;
    $_SESSION['user']['alamat'] = $alamat;

    jsonResponse('success', 'Profil berhasil diperbarui.', $_SESSION['user']);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    jsonResponse('success', 'Berhasil keluar dari akun.');
}

jsonResponse('error', 'Aksi auth tidak dikenali.');
=======
<?php
// api/auth.php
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

    if ($nama === '' || $telepon === '') {
        jsonResponse('error', 'Nama lengkap dan nomor telepon wajib diisi.');
    }

    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, nomor_telepon = ?, alamat = ? WHERE id = ?");
    $stmt->execute([$nama, $telepon, $alamat, $_SESSION['user']['id']]);

    $_SESSION['user']['nama_lengkap'] = $nama;
    $_SESSION['user']['nomor_telepon'] = $telepon;
    $_SESSION['user']['alamat'] = $alamat;

    jsonResponse('success', 'Profil berhasil diperbarui.', $_SESSION['user']);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    jsonResponse('success', 'Berhasil keluar dari akun.');
}

jsonResponse('error', 'Aksi auth tidak dikenali.');
>>>>>>> 5f2c646f262362f1564497a026174028fbae260c
```[cite: 71]