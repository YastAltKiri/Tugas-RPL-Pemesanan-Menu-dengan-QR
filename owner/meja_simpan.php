<?php
require_once __DIR__ . '/../auth_check.php';
cekLogin('ADMIN');
require_once __DIR__ . '/../config/database.php';

$nomor = trim($_POST['nomor'] ?? '');
if ($nomor === '' || !ctype_digit($nomor) || (int)$nomor < 1) {
    header('Location: meja.php?msg=' . urlencode('Gagal: nomor meja harus angka 1 ke atas.'));
    exit;
}

$db = new Database();
$conn = $db->getConnection();

try {
    if (isset($_POST['id']) && $_POST['id'] !== '') {
        $stmt = $conn->prepare("UPDATE meja SET nomor = :nomor WHERE id = :id");
        $stmt->execute(['nomor' => $nomor, 'id' => $_POST['id']]);
        $msg = "Meja berhasil diupdate.";
    } else {
        $stmt = $conn->prepare("INSERT INTO meja (nomor) VALUES (:nomor)");
        $stmt->execute(['nomor' => $nomor]);
        $msg = "Meja berhasil ditambahkan. QR-nya sudah bisa diunduh.";
    }
} catch (Exception $e) {
    // 23000 = melanggar UNIQUE (nomor meja sudah dipakai)
    $msg = $e->getCode() == 23000 ? "Gagal: nomor meja $nomor sudah ada." : "Gagal: " . $e->getMessage();
}

header('Location: meja.php?msg=' . urlencode($msg));
exit;
