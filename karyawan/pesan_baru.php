<?php
require_once __DIR__ . '/../auth_check.php';
cekLogin('KARYAWAN');
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$daftarMeja = $conn->query("SELECT id, nomor FROM meja ORDER BY nomor")->fetchAll();
$menuList = $conn->query("SELECT id, nama_menu, harga FROM menu ORDER BY nama_menu")->fetchAll();
$menuJs = array_map(fn($m) => ['id' => $m['id'], 'nama' => $m['nama_menu'], 'harga' => (float)$m['harga']], $menuList);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Kasir - Cerita Coffee</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . "/../assets/css/style.css") ?>">
</head>
<body>
    <?php $activePage = 'pesan_baru'; require __DIR__ . '/includes/navbar.php'; ?>

    <div class="page">
        <div class="pos">
            <div>
                <h3 style="margin-top:0; margin-bottom:2px;">Pesanan di Kasir</h3>
                <p style="color: var(--espresso-light); font-size:0.85rem; margin-top:0;">Pilih menu untuk pelanggan yang memesan langsung di kasir</p>

                <div class="menu-grid">
                    <?php foreach ($menuList as $menu): ?>
                    <?php $gambarPath = "../assets/uploads/menu/{$menu['id']}.jpg"; ?>
                    <div class="menu-card">
                        <?php if (file_exists($gambarPath)): ?>
                            <img class="menu-card-img" loading="lazy" src="<?= $gambarPath ?>?v=<?= filemtime($gambarPath) ?>" alt="">
                        <?php else: ?>
                            <div class="menu-card-img-placeholder">Tanpa foto</div>
                        <?php endif; ?>
                        <div class="menu-card-body">
                            <div class="menu-card-name"><?= htmlspecialchars($menu['nama_menu']) ?></div>
                            <div class="menu-card-price">Rp <?= number_format($menu['harga'], 0, ',', '.') ?></div>
                            <div class="qty-stepper">
                                <button type="button" class="qty-btn" aria-label="Kurangi" onclick="ubahQty('<?= $menu['id'] ?>', -1)">−</button>
                                <span class="qty-value" id="qty-<?= $menu['id'] ?>">0</span>
                                <button type="button" class="qty-btn" aria-label="Tambah" onclick="ubahQty('<?= $menu['id'] ?>', 1)">+</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <form action="pesan_baru_simpan.php" method="POST" class="card pos-panel" id="form-pesan">
                <h3 style="margin-top:0;">Pesanan</h3>
                <?php if (isset($_GET['msg'])): ?>
                    <p id="notif" class="<?= str_starts_with($_GET['msg'], 'Gagal') ? 'msg-error' : 'msg-success' ?>"><?= htmlspecialchars($_GET['msg']) ?><?= str_starts_with($_GET['msg'], 'Gagal') ? ' Periksa lalu simpan lagi.' : '' ?></p>
                <?php endif; ?>

                <label>Meja</label>
                <select name="id_meja" required>
                    <option value="">Pilih meja</option>
                    <?php foreach ($daftarMeja as $m): ?>
                    <option value="<?= $m['id'] ?>">Meja <?= htmlspecialchars($m['nomor']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>No. Telepon Pelanggan</label>
                <input type="tel" name="no_telp" maxlength="15" placeholder="08xxxxxxxxxx" inputmode="numeric" pattern="0[0-9]{8,14}" title="Angka saja, diawali 0 (9-15 digit)" required>

                <label>Nama Pelanggan</label>
                <input type="text" name="nama" maxlength="50" required>

                <div id="cart-items"></div>
                <div class="total-row">
                    <span>Total</span>
                    <span>Rp <span id="cart-total-text">0</span></span>
                </div>
                <div id="qty-hidden"></div>
                <button type="submit" class="btn btn-primary" style="width:100%; margin-top:14px;" id="btn-simpan" disabled>Simpan Pesanan</button>
                <p style="color: var(--espresso-light); font-size:0.78rem; margin-bottom:0;">Setelah disimpan, catat pembayaran di dashboard.</p>
            </form>
        </div>
    </div>

    <script>
        const menuData = <?= json_encode($menuJs) ?>;
        const cart = {};
        const formatRupiah = angka => new Intl.NumberFormat('id-ID').format(angka);
        // Nama menu masuk ke innerHTML, jadi di-escape dulu
        function esc(teks) {
            const d = document.createElement('div');
            d.textContent = teks;
            return d.innerHTML;
        }

        function ubahQty(id, delta) {
            cart[id] = Math.min(99, Math.max(0, (cart[id] || 0) + delta));
            document.getElementById('qty-' + id).textContent = cart[id];
            renderKeranjang();
        }

        function renderKeranjang() {
            let total = 0, html = '', hidden = '';
            for (const m of menuData) {
                const qty = cart[m.id] || 0;
                if (!qty) continue;
                total += m.harga * qty;
                html += `<div class="cart-item">
                    <div><div class="name">${esc(m.nama)}</div><div class="price">${qty} x Rp ${formatRupiah(m.harga)}</div></div>
                    <div>Rp ${formatRupiah(m.harga * qty)}</div></div>`;
                hidden += `<input type="hidden" name="qty[${m.id}]" value="${qty}">`;
            }
            document.getElementById('cart-items').innerHTML = html || '<div class="empty-state">Belum ada menu dipilih.</div>';
            document.getElementById('qty-hidden').innerHTML = hidden;
            document.getElementById('cart-total-text').textContent = formatRupiah(total);
            document.getElementById('btn-simpan').disabled = total === 0;
        }

        const form = document.getElementById('form-pesan');
        const KUNCI = 'draft_pesan_kasir';
        form.addEventListener('submit', () => {
            // Simpan isian dulu; kalau server menolak (?msg=Gagal...), isian dipulihkan saat halaman kembali
            sessionStorage.setItem(KUNCI, JSON.stringify({
                id_meja: form.id_meja.value, no_telp: form.no_telp.value, nama: form.nama.value, cart
            }));
            // Cegah klik ganda membuat pesanan dobel
            const btn = document.getElementById('btn-simpan');
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        });

        const draft = JSON.parse(sessionStorage.getItem(KUNCI) || 'null');
        sessionStorage.removeItem(KUNCI);
        if (draft && (new URLSearchParams(location.search).get('msg') || '').startsWith('Gagal')) {
            form.id_meja.value = draft.id_meja;
            form.no_telp.value = draft.no_telp;
            form.nama.value = draft.nama;
            for (const m of menuData) {
                if (draft.cart[m.id]) ubahQty(m.id, draft.cart[m.id]);
            }
            document.getElementById('notif').scrollIntoView({ block: 'center' });
        }
        renderKeranjang();
    </script>
</body>
</html>
