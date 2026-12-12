<?php
require_once __DIR__ . '/../auth_check.php';
cekLogin('ADMIN');
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();
$mejaList = $conn->query("SELECT * FROM meja ORDER BY nomor ASC")->fetchAll();

// Alamat dasar untuk link QR. HP pelanggan tidak bisa membuka "localhost", jadi ganti dengan IP komputer ini di jaringan.
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host, $cocok)) {
    $host = gethostbyname(gethostname()) . ($cocok[2] ?? '');
}
$skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$alamatDasar = $skema . '://' . $host . dirname(dirname($_SERVER['SCRIPT_NAME']));

$activePage = 'meja';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Meja - Cerita Coffee</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . "/../assets/css/style.css") ?>">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar_header.php'; ?>

    <div class="admin-topbar">
        <h1>Kelola Meja</h1>
        <div class="admin-topbar-right">
            <button class="btn btn-primary btn-sm" onclick="bukaModalTambah()">+ Add Table</button>
        </div>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <p class="<?= str_starts_with($_GET['msg'], 'Gagal') ? 'msg-error' : 'msg-success' ?>"><?= htmlspecialchars($_GET['msg']) ?></p>
    <?php endif; ?>

    <div class="card">
        <label for="alamat-dasar">Alamat aplikasi untuk QR meja</label>
        <input type="text" id="alamat-dasar" value="<?= htmlspecialchars($alamatDasar) ?>" oninput="gambarSemuaQR()" spellcheck="false">
        <p class="qr-hint">QR tiap meja berisi alamat ini + <code>/pelanggan/index.php?meja=ID</code>. Pastikan alamat bisa dibuka dari HP pelanggan
            (pakai IP komputer di Wi-Fi kafe atau domain, <strong>bukan</strong> <code>localhost</code>). Alamat yang diubah diingat di browser ini.</p>
        <p class="msg-error" id="peringatan-localhost" hidden>Alamat memakai localhost, jadi HP pelanggan tidak akan bisa membukanya.</p>
    </div>

    <?php if (empty($mejaList)): ?>
        <div class="card"><div class="empty-state">Belum ada meja.</div></div>
    <?php else: ?>
    <div class="item-grid">
        <?php foreach ($mejaList as $m): ?>
        <div class="item-card">
            <canvas class="qr-canvas" data-meja-id="<?= (int)$m['id'] ?>" data-meja-nomor="<?= (int)$m['nomor'] ?>"
                    role="img" aria-label="QR Meja <?= (int)$m['nomor'] ?>"></canvas>
            <div class="item-card-body">
                <div class="item-card-title">Meja <?= htmlspecialchars($m['nomor']) ?></div>
                <div class="item-card-sub qr-link" id="link-meja-<?= (int)$m['id'] ?>"></div>
                <div class="item-card-actions">
                    <button type="button" class="btn btn-primary btn-sm" style="flex-basis:100%;"
                        onclick="unduhQR(document.querySelector('[data-meja-id=&quot;<?= (int)$m['id'] ?>&quot;]'), 'qr-meja-<?= (int)$m['nomor'] ?>.png')">Unduh QR</button>
                    <button type="button" class="btn btn-ghost btn-sm"
                        onclick="bukaModalEdit('<?= $m['id'] ?>', '<?= htmlspecialchars($m['nomor']) ?>')">Edit</button>
                    <a href="meja_hapus.php?id=<?= $m['id'] ?>" class="btn btn-danger btn-sm"
                       onclick="return confirm('Yakin hapus meja ini?')">Hapus</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- UBAH LINK APA SAJA JADI QR -->
    <div class="card" style="margin-top:24px;">
        <h3 style="margin-top:0;">Buat QR dari Link</h3>
        <p class="qr-hint">Tempel link apa saja (Instagram, Google Maps, menu online, dll.), QR langsung jadi tanpa iklan dan tanpa internet.</p>
        <div class="qr-bebas">
            <div style="flex:1; min-width:220px;">
                <label for="link-bebas">Link atau teks</label>
                <input type="text" id="link-bebas" placeholder="https://..." oninput="gambarQRBebas()" spellcheck="false">
                <label for="judul-bebas">Tulisan di bawah QR <span style="font-weight:400;">(opsional)</span></label>
                <input type="text" id="judul-bebas" maxlength="30" placeholder="mis. Follow Instagram kami" oninput="gambarQRBebas()">
                <p class="msg-error" id="error-bebas" hidden></p>
                <button type="button" class="btn btn-primary" id="btn-unduh-bebas" disabled
                        onclick="unduhQR(document.getElementById('qr-bebas'), 'qr-code.png')">Unduh QR (PNG)</button>
            </div>
            <canvas id="qr-bebas" class="qr-canvas qr-canvas-bebas" hidden role="img" aria-label="QR dari link"></canvas>
        </div>
    </div>

    <!-- MODAL TAMBAH/EDIT MEJA -->
    <div class="modal-overlay" id="modal-meja">
        <div class="modal-box">
            <h3 class="modal-form-title" id="modal-meja-title">Tambah Meja</h3>
            <form action="meja_simpan.php" method="POST">
                <input type="hidden" name="id" id="meja-id" value="">
                <label>Nomor Meja</label>
                <input type="number" name="nomor" id="meja-nomor" min="1" required>
                <p class="qr-hint">QR dibuat otomatis setelah meja disimpan.</p>

                <div style="display:flex; gap:10px; margin-top:6px;">
                    <button type="button" class="btn btn-ghost" style="flex:1;" onclick="tutupModal()">Batal</button>
                    <button type="submit" class="btn btn-primary" style="flex:1;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/qrcode.js"></script>
    <script>
        qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];

        // Gambar QR ke canvas (PNG tajam untuk dicetak), dengan tulisan opsional di bawahnya
        function gambarQR(canvas, teks, judul) {
            const qr = qrcode(0, 'M');
            qr.addData(teks);
            qr.make(); // lempar error kalau teks terlalu panjang
            const n = qr.getModuleCount(), sel = 10, tepi = 4 * sel, bawah = judul ? 56 : 0;
            const sisi = n * sel + tepi * 2;
            canvas.width = sisi;
            canvas.height = sisi + bawah;
            const c = canvas.getContext('2d');
            c.fillStyle = '#fff';
            c.fillRect(0, 0, canvas.width, canvas.height);
            c.fillStyle = '#000';
            for (let r = 0; r < n; r++)
                for (let k = 0; k < n; k++)
                    if (qr.isDark(r, k)) c.fillRect(tepi + k * sel, tepi + r * sel, sel, sel);
            if (judul) {
                c.font = 'bold 30px Inter, sans-serif';
                c.textAlign = 'center';
                c.fillText(judul, sisi / 2, sisi + 18, sisi - 20);
            }
        }

        function unduhQR(canvas, namaFile) {
            const a = document.createElement('a');
            a.href = canvas.toDataURL('image/png');
            a.download = namaFile;
            a.click();
        }

        const inputAlamat = document.getElementById('alamat-dasar');
        const KUNCI_ALAMAT = 'ceritaCoffee.alamatQR';
        if (localStorage.getItem(KUNCI_ALAMAT)) inputAlamat.value = localStorage.getItem(KUNCI_ALAMAT);

        function gambarSemuaQR() {
            const dasar = inputAlamat.value.trim().replace(/\/+$/, '');
            localStorage.setItem(KUNCI_ALAMAT, dasar);
            document.getElementById('peringatan-localhost').hidden = !/\/\/(localhost|127\.0\.0\.1)([:/]|$)/i.test(dasar);
            document.querySelectorAll('canvas[data-meja-id]').forEach(cv => {
                const link = `${dasar}/pelanggan/index.php?meja=${cv.dataset.mejaId}`;
                gambarQR(cv, link, 'Meja ' + cv.dataset.mejaNomor);
                document.getElementById('link-meja-' + cv.dataset.mejaId).textContent = link;
            });
        }

        function gambarQRBebas() {
            const teks = document.getElementById('link-bebas').value.trim();
            const cv = document.getElementById('qr-bebas');
            const err = document.getElementById('error-bebas');
            const btn = document.getElementById('btn-unduh-bebas');
            err.hidden = true;
            if (teks === '') { cv.hidden = true; btn.disabled = true; return; }
            try {
                gambarQR(cv, teks, document.getElementById('judul-bebas').value.trim());
                cv.hidden = false; btn.disabled = false;
            } catch (e) {
                cv.hidden = true; btn.disabled = true;
                err.textContent = 'Teks terlalu panjang untuk dijadikan QR.';
                err.hidden = false;
            }
        }

        gambarSemuaQR();

        function bukaModalTambah() {
            document.getElementById('modal-meja-title').textContent = 'Tambah Meja';
            document.getElementById('meja-id').value = '';
            document.getElementById('meja-nomor').value = '';
            document.getElementById('modal-meja').classList.add('show');
        }
        function bukaModalEdit(id, nomor) {
            document.getElementById('modal-meja-title').textContent = 'Edit Meja';
            document.getElementById('meja-id').value = id;
            document.getElementById('meja-nomor').value = nomor;
            document.getElementById('modal-meja').classList.add('show');
        }
        function tutupModal() {
            document.getElementById('modal-meja').classList.remove('show');
        }
    </script>

    </main>
</div>
</body>
</html>