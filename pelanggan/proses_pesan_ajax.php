<?php
// Matikan tampilan error HTML bawaan PHP - biar gak merusak format JSON
error_reporting(E_ALL);
ini_set('display_errors', '0');

session_start();
header('Content-Type: application/json');

// Tangkap fatal error apa pun dan tetap balas JSON, bukan halaman error HTML
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'error' => 'Server error: ' . $error['message'] . ' (baris ' . $error['line'] . ')'
        ]);
    }
});

try {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/pesanan.php';

    if (!isset($_SESSION['pelanggan_id']) || !isset($_SESSION['id_meja'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Sesi tidak ditemukan, silakan scan ulang QR.']);
        exit;
    }

    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Data yang dikirim tidak valid.']);
        exit;
    }

    try {
        $itemDipesan = saringQty($input['qty'] ?? null);
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }

    $db = new Database();
    $conn = $db->getConnection();

    [$idPesan, $grandTotal] = buatPesanan($conn, $_SESSION['id_meja'], $_SESSION['pelanggan_id'], $itemDipesan);
    echo json_encode(['ok' => true, 'id_pesan' => $idPesan, 'grand_total' => $grandTotal]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Gagal membuat pesanan: ' . $e->getMessage()]);
}