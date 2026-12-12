<?php
/**
 * ALAT PENGEMBANGAN: masuk tanpa password untuk memeriksa fitur.
 * Hanya bisa dibuka dari komputer ini (localhost). HAPUS file ini sebelum aplikasi dipakai sungguhan.
 * Memakai akun yang sudah ada di tabel user (tidak membuat/mengubah data).
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('test.php hanya bisa dibuka dari komputer server lewat http://localhost/');
}

session_start();
require_once __DIR__ . '/config/database.php';
$conn = (new Database())->getConnection();

// Akun ADMIN pertama, dan akun KARYAWAN pertama yang punya data karyawan (perlu untuk catat pembayaran)
$akun = [
    'ADMIN' => $conn->query("SELECT id, username FROM user WHERE role = 'ADMIN' ORDER BY id LIMIT 1")->fetch(),
    'KARYAWAN' => $conn->query("
        SELECT u.id, u.username FROM user u JOIN karyawan k ON k.id_user = u.id
        WHERE u.role = 'KARYAWAN' ORDER BY u.id LIMIT 1
    ")->fetch(),
];
$mejaPertama = $conn->query("SELECT id, nomor FROM meja ORDER BY nomor LIMIT 1")->fetch();

$role = $_GET['masuk'] ?? '';
if (isset($akun[$role]) && $akun[$role]) {
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => $akun[$role]['id'],
        'username' => $akun[$role]['username'],
        'role' => $role,
    ];
    header('Location: ' . ($role === 'ADMIN' ? 'owner' : 'karyawan') . '/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Mode Tes - Cerita Coffee</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/assets/css/style.css") ?>">
</head>
<body>
    <div class="page" style="max-width: 440px; padding-top: 60px;">
        <div style="text-align:center; margin-bottom: 20px;">
            <h1>Mode Tes</h1>
            <p style="color: var(--espresso-light); margin: 0;">Masuk tanpa password untuk memeriksa fitur</p>
        </div>

        <p class="msg-error">Hanya untuk pengembangan. Hapus <code>test.php</code> sebelum aplikasi dipakai pelanggan.</p>

        <div class="card" style="display:grid; gap:10px;">
            <?php foreach (['ADMIN' => 'Masuk sebagai Owner/Admin', 'KARYAWAN' => 'Masuk sebagai Karyawan/Kasir'] as $r => $teks): ?>
                <?php if ($akun[$r]): ?>
                    <a class="btn btn-primary" href="?masuk=<?= $r ?>"><?= $teks ?>
                        <span style="font-weight:400;">(<?= htmlspecialchars($akun[$r]['username']) ?>)</span></a>
                <?php else: ?>
                    <p class="msg-error" style="margin:0;">Belum ada akun <?= $r ?> di database.</p>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if ($mejaPertama): ?>
                <a class="btn btn-ghost" href="pelanggan/index.php?meja=<?= (int)$mejaPertama['id'] ?>">
                    Buka sebagai Pelanggan (Meja <?= (int)$mejaPertama['nomor'] ?>)</a>
            <?php endif; ?>

            <?php if (isset($_SESSION['role'])): ?>
                <a class="btn btn-ghost" href="logout.php">Keluar dari akun <?= htmlspecialchars($_SESSION['username']) ?></a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
