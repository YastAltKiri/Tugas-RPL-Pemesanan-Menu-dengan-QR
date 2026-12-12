<?php
/**
 * File koneksi database - Cerita Coffee
 * Menggunakan PDO (PHP Data Objects) + MySQL
 */

// php.ini XAMPP default Europe/Berlin → samakan dengan MySQL (WIB) supaya "hari ini" di PHP & SQL sama
date_default_timezone_set('Asia/Jakarta');

class Database
{
    private string $host = "localhost";
    private string $dbName = "db_cerita_coffe";
    private string $username = "root";
    private string $password = ""; // default XAMPP kosong
    private ?PDO $conn = null;

    public function getConnection(): PDO
    {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbName};charset=utf8mb4";

            $this->conn = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'",
            ]);

            return $this->conn;
        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }
}