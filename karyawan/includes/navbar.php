<?php
// Navbar karyawan. Set $activePage ('dashboard' | 'pesan_baru' | 'riwayat') sebelum include.
$navKaryawan = [
    'dashboard'  => ['dashboard.php', 'Pesanan Masuk'],
    'pesan_baru' => ['pesan_baru.php', 'Pesanan Kasir'],
    'riwayat'    => ['riwayat.php', 'Riwayat'],
    'laporan'    => ['laporan_download.php', 'Laporan'],
];
?>
<nav class="topbar kasir-nav">
    <span class="brand">Cerita Coffee</span>
    <div class="kasir-nav-links">
        <?php foreach ($navKaryawan as $kunci => [$href, $label]): ?>
        <a href="<?= $href ?>" class="<?= ($activePage ?? '') === $kunci ? 'active' : '' ?>"<?= ($activePage ?? '') === $kunci ? ' aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <div class="kasir-nav-user">
        <span class="topbar-user"><?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="/cerita-coffee/logout.php" class="kasir-nav-keluar">Keluar</a>
    </div>
</nav>
