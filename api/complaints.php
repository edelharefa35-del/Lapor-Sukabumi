<<<<<<< HEAD
<?php
// api/complaints.php
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';

if ($action === 'submit') {
    if (!isset($_SESSION['user']['id'])) {
        jsonResponse('error', 'Anda harus masuk terlebih dahulu untuk mengirim laporan.');
    }

    $userId = (int)$_SESSION['user']['id'];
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

    $stmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM complaints");
    $nextNum = (int)$stmt->fetch()['next_id'];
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
    $complaintId = (int)$pdo->lastInsertId();

    if (!empty($_FILES['bukti']['name'][0])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
        $totalFiles = min(count($_FILES['bukti']['name']), 5);

        for ($i = 0; $i < $totalFiles; $i++) {
            if ($_FILES['bukti']['error'][$i] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['bukti']['tmp_name'][$i];
                $origName = basename($_FILES['bukti']['name'][$i]);
                $fileSize = (int)$_FILES['bukti']['size'][$i];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $fileType = $finfo ? finfo_file($finfo, $tmpName) : '';
                if ($finfo) {
                    finfo_close($finfo);
                }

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
    $userId = (int)$_SESSION['user']['id'];
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $reports = $stmt->fetchAll();

    foreach ($reports as &$r) {
        $stmtAtt = $pdo->prepare("SELECT id, file_name, file_path, file_type FROM complaint_attachments WHERE complaint_id = ?");
        $stmtAtt->execute([$r['id']]);
        $r['attachments'] = $stmtAtt->fetchAll();
    }

    jsonResponse('success', 'Data riwayat laporan dimuat', $reports);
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
        jsonResponse('error', 'Kode laporan tidak ditemukan. Periksa kembali kode Anda.');
    }

    if ((int)$report['is_anonim'] === 1) {
        $report['nama_lengkap'] = 'Anonim (Dirahasiakan)';
    }
    if ((int)$report['is_rahasia'] === 1 && (!isset($_SESSION['user']) || ((int)$_SESSION['user']['id'] !== (int)$report['user_id'] && ($_SESSION['user']['role'] ?? '') !== 'admin'))) {
        $report['isi_laporan'] = '[Konten laporan bersifat rahasia dan hanya dapat diakses oleh pelapor serta petugas berwenang]';
    }

    jsonResponse('success', 'Laporan ditemukan', $report);
}

jsonResponse('error', 'Aksi complaints tidak dikenali.');
=======
<?php
// api/complaints.php
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';

if ($action === 'submit') {
    if (!isset($_SESSION['user']['id'])) {
        jsonResponse('error', 'Anda harus masuk terlebih dahulu untuk mengirim laporan.');
    }

    $userId = (int)$_SESSION['user']['id'];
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

    $stmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM complaints");
    $nextNum = (int)$stmt->fetch()['next_id'];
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
    $complaintId = (int)$pdo->lastInsertId();

    if (!empty($_FILES['bukti']['name'][0])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
        $totalFiles = min(count($_FILES['bukti']['name']), 5);

        for ($i = 0; $i < $totalFiles; $i++) {
            if ($_FILES['bukti']['error'][$i] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['bukti']['tmp_name'][$i];
                $origName = basename($_FILES['bukti']['name'][$i]);
                $fileSize = (int)$_FILES['bukti']['size'][$i];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $fileType = $finfo ? finfo_file($finfo, $tmpName) : '';
                if ($finfo) {
                    finfo_close($finfo);
                }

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
    $userId = (int)$_SESSION['user']['id'];
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $reports = $stmt->fetchAll();

    foreach ($reports as &$r) {
        $stmtAtt = $pdo->prepare("SELECT id, file_name, file_path, file_type FROM complaint_attachments WHERE complaint_id = ?");
        $stmtAtt->execute([$r['id']]);
        $r['attachments'] = $stmtAtt->fetchAll();
    }

    jsonResponse('success', 'Data riwayat laporan dimuat', $reports);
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
        jsonResponse('error', 'Kode laporan tidak ditemukan. Periksa kembali kode Anda.');
    }

    if ((int)$report['is_anonim'] === 1) {
        $report['nama_lengkap'] = 'Anonim (Dirahasiakan)';
    }
    if ((int)$report['is_rahasia'] === 1 && (!isset($_SESSION['user']) || ((int)$_SESSION['user']['id'] !== (int)$report['user_id'] && ($_SESSION['user']['role'] ?? '') !== 'admin'))) {
        $report['isi_laporan'] = '[Konten laporan bersifat rahasia dan hanya dapat diakses oleh pelapor serta petugas berwenang]';
    }

    jsonResponse('success', 'Laporan ditemukan', $report);
}

jsonResponse('error', 'Aksi complaints tidak dikenali.');
>>>>>>> 5f2c646f262362f1564497a026174028fbae260c
```[cite: 72]