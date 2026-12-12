<?php
// Logika pesanan bersama: alur pelanggan (QR meja) dan pesanan dari kasir.

/** Cari pelanggan dari no. telp, buat baru kalau belum ada. Return [id, nama tersimpan]. */
function cariAtauBuatPelanggan(PDO $conn, string $noTelp, string $nama): array
{
    $cek = $conn->prepare("SELECT id, nama FROM pelanggan WHERE no_telp_pelanggan = :telp");
    $cek->execute(['telp' => $noTelp]);
    if ($pl = $cek->fetch()) {
        return [$pl['id'], $pl['nama']]; // pakai nama yang tersimpan sebelumnya
    }
    $id = 'PL' . str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    $conn->prepare("INSERT INTO pelanggan (id, no_telp_pelanggan, nama) VALUES (:id, :telp, :nama)")
         ->execute(['id' => $id, 'telp' => $noTelp, 'nama' => $nama]);
    return [$id, $nama];
}

/**
 * Ubah daftar [id_menu => qty] jadi item yang dipesan (qty > 0).
 * Lempar InvalidArgumentException kalau qty > 99 atau kosong.
 */
function saringQty($qtyList): array
{
    $item = [];
    foreach (is_array($qtyList) ? $qtyList : [] as $idMenu => $qty) {
        $qty = (int)$qty;
        if ($qty > 99) {
            throw new InvalidArgumentException('Maksimal 99 porsi per menu.');
        }
        if ($qty > 0) {
            $item[$idMenu] = $qty;
        }
    }
    if (!$item) {
        throw new InvalidArgumentException('Keranjang masih kosong.');
    }
    return $item;
}

/** Simpan pesan + detail (status DIPROSES, belum bayar) dalam satu transaksi. Return [id_pesan, grand_total]. */
function buatPesanan(PDO $conn, $idMeja, string $idPelanggan, array $itemDipesan): array
{
    $conn->beginTransaction();
    try {
        $placeholders = implode(',', array_fill(0, count($itemDipesan), '?'));
        $stmtMenu = $conn->prepare("SELECT id, harga FROM menu WHERE id IN ($placeholders)");
        $stmtMenu->execute(array_keys($itemDipesan));
        $hargaMenu = array_column($stmtMenu->fetchAll(), 'harga', 'id');
        if (!$hargaMenu) {
            throw new Exception('Menu yang dipilih tidak ditemukan di database.');
        }

        $grandTotal = 0;
        foreach ($itemDipesan as $idMenu => $qty) {
            $grandTotal += isset($hargaMenu[$idMenu]) ? $hargaMenu[$idMenu] * $qty : 0;
        }

        $idPesan = 'PS' . str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $conn->prepare("
            INSERT INTO pesan (id, id_meja, id_pelanggan, status_pesan, tgl_pesan, grand_total)
            VALUES (:id, :id_meja, :id_pelanggan, 'DIPROSES', NOW(), :grand_total)
        ")->execute(['id' => $idPesan, 'id_meja' => $idMeja, 'id_pelanggan' => $idPelanggan, 'grand_total' => $grandTotal]);

        $stmtDetail = $conn->prepare("
            INSERT INTO detail_pesan (id, id_pesan, id_menu, quantity, subtotal)
            VALUES (:id, :id_pesan, :id_menu, :quantity, :subtotal)
        ");
        foreach ($itemDipesan as $idMenu => $qty) {
            if (!isset($hargaMenu[$idMenu])) {
                continue; // menu sudah dihapus, lewati
            }
            $stmtDetail->execute([
                'id' => 'DP' . str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
                'id_pesan' => $idPesan,
                'id_menu' => $idMenu,
                'quantity' => $qty,
                'subtotal' => $hargaMenu[$idMenu] * $qty,
            ]);
        }

        $conn->commit();
        return [$idPesan, $grandTotal];
    } catch (Throwable $e) {
        $conn->rollBack();
        throw $e;
    }
}
