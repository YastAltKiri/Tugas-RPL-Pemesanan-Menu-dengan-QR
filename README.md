# ☕ Cerita Coffee — Pemesanan Menu dengan QR Meja

Sistem pemesanan kafe berbasis **QR code di setiap meja**. Pelanggan cukup memindai QR, memilih menu dari HP, lalu membayar di kasir. Kasir melihat pesanan masuk secara langsung, dan pemilik kafe memantau penjualan harian dari panel admin.

> Tugas mata kuliah **Rekayasa Perangkat Lunak (RPL)**.

Tujuannya: mempercepat proses pemesanan (tanpa antre ke kasir untuk memesan) dan mencatat seluruh transaksi harian kafe secara rapi.

---

## 🌐 Demo

| Halaman | Link |
|---|---|
| Pelanggan (contoh QR Meja 1) | https://ceritacoffetebet.infinityfree.me/pelanggan/index.php?meja=1 |
| Login Karyawan & Admin | https://ceritacoffetebet.infinityfree.me/login.php |

| Peran | Username | Password |
|---|---|---|
| Admin (Owner) | `admin` | `admin123` |
| Karyawan (Kasir) | `karyawan1` | `karyawan123` |

---

## ✨ Fitur

### 👤 Pelanggan (tanpa login)
- Scan QR meja → isi nama & nomor HP (pelanggan dikenali dari nomor HP).
- Lihat menu bergambar, atur jumlah, keranjang melayang di bawah layar.
- Kirim pesanan langsung dari HP, lalu pantau status pesanan (diperbarui otomatis).

### 🧾 Karyawan / Kasir
- Dashboard pesanan hari ini, **refresh otomatis** tiap 30 detik.
- Catat pembayaran **Cash / QRIS**, atau tandai **Gagal** (pesanan otomatis batal).
- **Tandai Selesai** (hanya bisa setelah pembayaran berhasil).
- **Pesanan Kasir** — buat pesanan untuk pelanggan yang memesan langsung di kasir.
- Riwayat transaksi, cetak struk, dan unduh laporan harian.

### 🏪 Owner / Admin
- Dashboard ringkasan penjualan & pendapatan.
- Kelola **menu** (dengan foto), **meja**, **karyawan**, **pelanggan**, dan **pesanan**.
- **Generator QR meja otomatis** — QR berisi link pemesanan tiap meja, bisa diunduh sebagai PNG dan berjalan tanpa internet.
- Laporan harian dengan pemilih tanggal.

---

## 🔄 Alur Pemesanan

```
Pelanggan scan QR meja
        │
        ▼
Isi nama & no. HP ──► Pilih menu ──► Kirim pesanan
                                          │
                                          ▼
                          Kasir: "Pesanan Baru" muncul di dashboard
                                          │
                     ┌────────────────────┴───────────────────┐
                     ▼                                        ▼
            Bayar BERHASIL (Cash/QRIS)               Bayar GAGAL
                     │                                        │
                     ▼                                        ▼
              Tandai SELESAI                        Pesanan otomatis BATAL
```

---

## 🛠️ Teknologi

- **PHP 8** native (tanpa framework) + **PDO**
- **MySQL / MariaDB**
- HTML, CSS, JavaScript murni
- [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) (disimpan lokal) untuk membuat QR
- PHP **GD** untuk mengolah foto menu

---

## 🚀 Menjalankan di Lokal (XAMPP)

1. **Salin proyek** ke `htdocs`, beri nama folder `cerita-coffee`
   (aplikasi memakai path `/cerita-coffee/...`, jadi nama ini wajib):
   ```
   C:\xampp\htdocs\cerita-coffee
   ```
2. **Jalankan** Apache dan MySQL dari XAMPP Control Panel.
3. **Buat database** `db_cerita_coffe` di phpMyAdmin, lalu impor `database/schema.sql`.
4. **Buat akun admin pertama.** Buat hash password:
   ```bash
   php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
   ```
   lalu jalankan SQL ini di phpMyAdmin (ganti `<hash>` dengan hasil di atas):
   ```sql
   INSERT INTO user (id, username, password, role)
   VALUES ('U000000001', 'admin', '<hash>', 'ADMIN');
   ```
5. **Buka** `http://localhost/cerita-coffee/` dan login sebagai admin.
   Tambahkan menu, meja, dan karyawan dari panel admin.
6. **Uji dari HP:** sambungkan HP ke Wi-Fi yang sama, lalu cetak/scan QR dari menu **Meja & QR**
   (QR otomatis memakai alamat IP LAN komputer).

Pengaturan koneksi database ada di `config/database.php` (default XAMPP: `root` tanpa password).

> ⚠️ Hapus `test.php` (jalan pintas login untuk pengujian lokal) sebelum aplikasi di-deploy.

---

## 📁 Struktur Folder

```
├── config/          Koneksi database
├── owner/           Panel admin (menu, meja & QR, karyawan, pesanan, laporan)
├── karyawan/        Dashboard kasir, pesanan kasir, riwayat, struk
├── pelanggan/       Halaman pemesanan pelanggan (dari QR)
├── includes/        Logika bersama (simpan pesanan, laporan)
├── assets/          CSS, JS (QR generator), foto menu
├── database/        schema.sql
└── login.php        Login admin & karyawan
```

## 🗄️ Basis Data

`user` · `karyawan` · `pelanggan` · `meja` · `menu` · `pesan` · `detail_pesan` · `bayar`

Satu pesanan (`pesan`) punya banyak item (`detail_pesan`) dan tepat satu catatan pembayaran (`bayar`). Pendapatan dihitung dari pembayaran berstatus **BERHASIL**.
