<?php
session_start();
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
if ($error !== '') {
    header('Location: index.php?meja=' . urlencode($idMeja) . '&error=' . urlencode($error));
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// id_meja datang dari form, pastikan memang ada (kalau tidak, pesanan nanti gagal di FK)
$cekMeja = $conn->prepare("SELECT id FROM meja WHERE id = :id");
$cekMeja->execute(['id' => $idMeja]);
if (!$cekMeja->fetch()) {
    header('Location: index.php?meja=' . urlencode($idMeja));
    exit;
}

// Nomor telepon dipakai sebagai penanda pembeda tiap pelanggan (tanpa login)
[$idPelanggan, $namaPelanggan] = cariAtauBuatPelanggan($conn, $noTelp, $nama);

// Simpan identitas & meja ke session, dipakai di halaman menu & konfirmasi
$_SESSION['pelanggan_id'] = $idPelanggan;
$_SESSION['pelanggan_nama'] = $namaPelanggan;
$_SESSION['id_meja'] = $idMeja;

header('Location: menu.php');
exit;