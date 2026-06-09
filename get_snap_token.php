<?php
// pages/get_snap_token.php — Generate Midtrans Snap Token
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLogin()) { echo json_encode(['error'=>'Unauthorized']); exit; }

$input = json_decode(file_get_contents('php://input'), true);

$booking_id = (int)($input['booking_id'] ?? 0);
$order_id   = $input['order_id'] ?? '';
$amount     = (int)($input['amount'] ?? 0);
$nama       = $input['nama'] ?? '';

// =============================================
// KONFIGURASI MIDTRANS SANDBOX
// Daftar di: https://dashboard.sandbox.midtrans.com
// =============================================
$server_key = 'SB-Mid-server-GANTI_DENGAN_SERVER_KEY_KAMU';
$is_production = false;
$api_url = $is_production
    ? 'https://app.midtrans.com/snap/v1/transactions'
    : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

// Ambil email user dari database
$stmt = $conn->prepare("SELECT email FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$payload = [
    'transaction_details' => [
        'order_id'     => $order_id,
        'gross_amount' => $amount,
    ],
    'customer_details' => [
        'first_name' => $nama,
        'email'      => $user['email'] ?? 'test@evotix.id',
    ],
    'item_details' => [
        [
            'id'       => 'TIKET-' . $booking_id,
            'price'    => $amount,
            'quantity' => 1,
            'name'     => 'Tiket EVOTIX.ID',
        ]
    ],
    'callbacks' => [
        'finish' => SITE_URL . '/pages/konfirmasi_midtrans.php?booking_id=' . $booking_id,
    ]
];

// Panggil Midtrans API
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $api_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Basic ' . base64_encode($server_key . ':'),
    ],
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => false,
]);

$response = curl_exec($ch);
$error    = curl_error($ch);
curl_close($ch);

if ($error || !$response) {
    // Fallback jika cURL gagal atau key belum diisi
    echo json_encode(['snap_token' => null, 'note' => 'Fallback mode - simulasi aktif']);
    exit;
}

$data = json_decode($response, true);
if (isset($data['token'])) {
    echo json_encode(['snap_token' => $data['token']]);
} else {
    echo json_encode(['snap_token' => null, 'error' => $data['error_messages'] ?? 'Unknown error']);
}
