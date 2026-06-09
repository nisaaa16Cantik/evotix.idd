<?php
session_start();
header('Content-Type: application/json');

$data       = json_decode(file_get_contents("php://input"), true);
$booking_id = $data['booking_id'] ?? ('EVT-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -6)));
$method     = $data['method']     ?? 'unknown';
$total      = $data['total']      ?? 0;

$_SESSION['booking_id'] = $booking_id;
$_SESSION['method']     = $method;
$_SESSION['total_paid'] = $total;
$_SESSION['trx_id']     = 'TRX-' . date('YmdHis');

echo json_encode([
    "status"  => "success",
    "trx_id"  => $_SESSION['trx_id'],
    "message" => "Pembayaran berhasil"
]);
?>