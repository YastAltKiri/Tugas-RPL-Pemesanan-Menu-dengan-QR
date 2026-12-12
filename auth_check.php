<?php
/**
 * Panggil file ini di baris paling atas setiap halaman dashboard
 * Contoh: require_once __DIR__ . '/../auth_check.php';
 *
 * $requiredRole diisi 'ADMIN' atau 'KARYAWAN' sesuai folder
 */
session_start();

function cekLogin(string $requiredRole): void
{
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header('Location: /cerita-coffee/login.php');
        exit;
    }

    if ($_SESSION['role'] !== $requiredRole) {
        // Ketahuan nyasar ke dashboard yang bukan role-nya
        header('Location: /cerita-coffee/login.php?error=invalid');
        exit;
    }
}