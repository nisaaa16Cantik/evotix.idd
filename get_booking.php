<?php
// ============================================================
//  api/get_booking.php
//  Dipanggil dari etiket.php (Anggota 3)
//  Method: GET  ?booking_id=EVT-xxxxxx
// ============================================================

session_start();
header('Content-Type: application/json');
include 'db.php';

$booking_id = $conn->real_escape_string($_GET['booking_id'] ?? ($_SESSION['booking_id'] ?? ''));

if (!$booking_id) {
    echo json_encode(["status" => "error", "message" => "booking_id diperlukan"]);
    exit;
}

// JOIN bookings + transactions + schedules + films
$sql = "
    SELECT
        b.booking_id,
        b.seats,
        b.qty,
        b.subtotal,
        b.status      AS booking_status,
        b.created_at,
        t.trx_id,
        t.method,
        t.total,
        t.paid_at,
        s.show_date,
        s.show_time,
        s.studio,
        f.title       AS film_title,
        f.poster      AS film_poster,
        u.name        AS user_name,
        u.email       AS user_email
    FROM bookings b
    LEFT JOIN transactions t  ON t.booking_id = b.booking_id
    LEFT JOIN schedules    s  ON s.id          = b.schedule_id
    LEFT JOIN films        f  ON f.id          = s.film_id
    LEFT JOIN users        u  ON u.id          = b.user_id
    WHERE b.booking_id = '$booking_id'
    LIMIT 1
";

$res = $conn->query($sql);

if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo json_encode(["status" => "success", "data" => $row]);
} else {
    echo json_encode(["status" => "error", "message" => "Data tiket tidak ditemukan"]);
}

$conn->close();
