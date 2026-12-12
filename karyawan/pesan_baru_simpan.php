<?php
require_once __DIR__ . '/../auth_check.php';
cekLogin('KARYAWAN');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/pesanan.php';

$idMeja = $_POST['id_meja'] ?? '';
$nama = trim($_POST['nama'] ?? '');
$noTelp = trim($_POST['no_telp'] ?? '');

$error = match (true) {
    $idMeja === '' || $nama === '' || $noTelp === '' => 'Data belum lengkap.',
    mb_strlen($nama) > 50 => 'Nama maksimal 50 karakter.',
    !preg_match('/^0\d{8,14}$/', $noTelp) => 'Nomor telepon harus angka, diawali 0, 9-15 digit.',
    default => '',
};

$db = new Database();
$conn = $db->getConnection();

try {
    if ($error !== '') {
        throw new InvalidArgumentException($error);
    }
    $itemDipesan = saringQty($_POST['qty'] ?? null);

    $cekMeja = $conn->prepare("SELECT nomor FROM meja WHERE id = :id");
    $cekMeja->execute(['id' => $idMeja]);
    $meja = $cekMeja->fetch();
    if (!$meja) {
        throw new InvalidArgumentException('Meja tidak ditemukan.');
    }

    [$idPelanggan, $namaPelanggan] = cariAtauBuatPelanggan($conn, $noTelp, $nama);
    buatPesanan($conn, $idMeja, $idPelanggan, $itemDipesan);
    header('Location: dashboard.php?msg=' . urlencode("Pesanan Meja {$meja['nomor']} ({$namaPelanggan}) dibuat, catat pembayarannya."));
} catch (Throwable $e) {
    header('Location: pesan_baru.php?msg=' . urlencode('Gagal: ' . $e->getMessage()));
}
exit;
