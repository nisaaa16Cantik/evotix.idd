<?php
// ══════════════════════════════════════════════
//  CinemaBook — config/database.php
//  Koneksi database menggunakan PDO
// ══════════════════════════════════════════════

define('DB_HOST', 'localhost');
define('DB_NAME', 'cinemabook'); // Ganti dengan nama database Anda, misal 'evotix_db'
define('DB_USER', 'root');       // default XAMPP
define('DB_PASS', '');           // default XAMPP (kosong)
define('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // lempar exception jika error
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // fetch sebagai array asosiatif
    PDO::ATTR_EMULATE_PREPARES   => false,                    // gunakan prepared statement asli
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Tampilkan error rapi (jangan expose detail di production)
    http_response_code(500);
    die('<div style="font-family:sans-serif;padding:2rem;background:#2A1617;color:#FFFB97;">
            <h2>❌ Koneksi Database Gagal</h2>
            <p style="color:#D9C8C8;">Pastikan XAMPP MySQL sudah berjalan dan database <strong>cinemabook</strong> sudah dibuat.</p>
            <p style="color:#9C7E7E;font-size:.85rem;">Error: ' . htmlspecialchars($e->getMessage()) . '</p>
         </div>');
}