<?php
// ============================================================
//  api/promo.php
//  Validasi kode promo
//  Method: POST  { "code": "EVOTIX20" }
// ============================================================

header('Content-Type: application/json');
include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$code = strtoupper($conn->real_escape_string($data['code'] ?? ''));

if (!$code) {
    echo json_encode(["status" => "error", "message" => "Kode promo kosong"]);
    exit;
}

// Jika punya tabel promos di database, pakai query ini:
// $res = $conn->query("SELECT * FROM promos WHERE code='$code' AND is_active=1 AND expired_at > NOW() LIMIT 1");

// Untuk sementara pakai hardcode (ganti dengan query database nanti)
$promos = [
    'EVOTIX20' => ['discount' => 15000, 'desc' => 'Diskon Rp 15.000'],
    'DISKON10' => ['discount' => 10000, 'desc' => 'Diskon Rp 10.000'],
    'NEWUSER'  => ['discount' => 20000, 'desc' => 'Diskon pengguna baru Rp 20.000'],
];

if (isset($promos[$code])) {
    echo json_encode([
        "status"   => "success",
        "discount" => $promos[$code]['discount'],
        "desc"     => $promos[$code]['desc']
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Kode promo tidak valid atau sudah kadaluarsa"]);
}

$conn->close();
