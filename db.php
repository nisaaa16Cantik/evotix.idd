<?php
// ============================================================
//  FILE INI DIBUAT OLEH ANGGOTA 1
//  Kamu (Anggota 3) tinggal include file ini saja
//  Pastikan nama database, user, password sesuai XAMPP kalian
// ============================================================

$host   = "localhost";
$db     = "evotix_db";
$user   = "root";
$pass   = "";         // kosong = default XAMPP

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode([
        "status"  => "error",
        "message" => "Koneksi gagal: " . $conn->connect_error
    ]));
}

$conn->set_charset("utf8mb4");
