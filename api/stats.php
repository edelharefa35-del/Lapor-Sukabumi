<<<<<<< HEAD
<?php
// api/stats.php
require_once __DIR__ . '/config.php';

$total = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status != 'Draf'")->fetchColumn();
$selesai = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Selesai'")->fetchColumn();
$diproses = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Diproses'")->fetchColumn();
$verifikasi = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Verifikasi'")->fetchColumn();

$baseTotal = 1242 + $total;
$baseSelesai = 984 + $selesai;
$baseDiproses = 182 + $diproses;
$baseVerifikasi = 76 + $verifikasi;
$persenSelesai = $baseTotal > 0 ? number_format(($baseSelesai / $baseTotal) * 100, 1, ',', '.') : '0,0';

jsonResponse('success', 'Statistik dimuat', [
    'total' => number_format($baseTotal, 0, ',', '.'),
    'selesai' => number_format($baseSelesai, 0, ',', '.'),
    'diproses' => number_format($baseDiproses, 0, ',', '.'),
    'verifikasi' => number_format($baseVerifikasi, 0, ',', '.'),
    'persen_selesai' => $persenSelesai
]);
=======
<?php
// api/stats.php
require_once __DIR__ . '/config.php';

$total = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status != 'Draf'")->fetchColumn();
$selesai = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Selesai'")->fetchColumn();
$diproses = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Diproses'")->fetchColumn();
$verifikasi = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Verifikasi'")->fetchColumn();

$baseTotal = 1242 + $total;
$baseSelesai = 984 + $selesai;
$baseDiproses = 182 + $diproses;
$baseVerifikasi = 76 + $verifikasi;
$persenSelesai = $baseTotal > 0 ? number_format(($baseSelesai / $baseTotal) * 100, 1, ',', '.') : '0,0';

jsonResponse('success', 'Statistik dimuat', [
    'total' => number_format($baseTotal, 0, ',', '.'),
    'selesai' => number_format($baseSelesai, 0, ',', '.'),
    'diproses' => number_format($baseDiproses, 0, ',', '.'),
    'verifikasi' => number_format($baseVerifikasi, 0, ',', '.'),
    'persen_selesai' => $persenSelesai
]);
>>>>>>> 5f2c646f262362f1564497a026174028fbae260c
```[cite: 76]