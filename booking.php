<?php
// ============================================================
//  api/booking.php
//  Dipanggil dari pemesanan.php (Anggota 3)
//  Method: POST
// ============================================================

session_start();
header('Content-Type: application/json');
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Method tidak valid"]);
    exit;
}

// Ambil data dari request
$data        = json_decode(file_get_contents("php://input"), true);
$user_id     = $_SESSION['user_id'] ?? 1; // dari session login Anggota 1
$schedule_id = intval($data['schedule_id'] ?? 1);
$seats       = $conn->real_escape_string($data['seats'] ?? '');   // "F5,F6"
$qty         = intval($data['qty'] ?? 1);
$subtotal    = intval($data['subtotal'] ?? 0);

if (!$seats || $qty < 1) {
    echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
    exit;
}

// Cek kursi sudah dipesan atau belum
$seat_arr = explode(',', $seats);
$taken    = [];
foreach ($seat_arr as $s) {
    $s   = $conn->real_escape_string(trim($s));
    $cek = $conn->query("SELECT id FROM bookings
                         WHERE schedule_id = $schedule_id
                           AND FIND_IN_SET('$s', seats)
                           AND status != 'cancelled'");
    if ($cek && $cek->num_rows > 0) $taken[] = $s;
}
if (!empty($taken)) {
    echo json_encode(["status" => "error", "message" => "Kursi " . implode(', ', $taken) . " sudah dipesan"]);
    exit;
}

// Generate booking ID unik
$booking_id = 'EVT-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -6));

// Simpan ke tabel bookings
$stmt = $conn->prepare(
    "INSERT INTO bookings (booking_id, user_id, schedule_id, seats, qty, subtotal, status, created_at)
     VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())"
);
$stmt->bind_param("siisii", $booking_id, $user_id, $schedule_id, $seats, $qty, $subtotal);

if ($stmt->execute()) {
    // Simpan ke session supaya bisa dipakai halaman berikutnya
    $_SESSION['booking_id'] = $booking_id;
    $_SESSION['seats']      = $seats;
    $_SESSION['qty']        = $qty;
    $_SESSION['subtotal']   = $subtotal;
    $_SESSION['schedule_id']= $schedule_id;

    echo json_encode([
        "status"     => "success",
        "booking_id" => $booking_id,
        "message"    => "Booking berhasil disimpan"
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menyimpan booking: " . $stmt->error]);
}

$stmt->close();
$conn->close();
