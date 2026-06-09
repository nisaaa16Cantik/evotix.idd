<?php
/**
 * api/lock_seat.php
 * Evotix — Lock Seat Endpoint
 *
 * POST body (JSON): { "schedule_id": X, "seat_ids": [1, 2, 3] }
 *
 * Rules:
 *  - Rejects if any seat is already 'occupied'
 *  - Rejects if any seat is 'locked' AND lock is still valid (< 10 min)
 *  - Auto-expires stale locks before checking
 *  - On success: sets status='locked', locked_at=NOW(), user_token=SESSION token
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

session_start();

// ── Only accept POST ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

// ── Parse JSON body ───────────────────────────────────────────
$body = json_decode(file_get_contents('php://input'), true);
$schedule_id = isset($body['schedule_id']) ? (int)$body['schedule_id'] : 0;
$seat_ids    = isset($body['seat_ids'])    ? array_map('intval', (array)$body['seat_ids']) : [];

if ($schedule_id <= 0 || empty($seat_ids)) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter tidak lengkap.']);
    exit;
}

// Max 6 seats per booking
if (count($seat_ids) > 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Maksimal 6 kursi per pemesanan.']);
    exit;
}

// ── DB ────────────────────────────────────────────────────────
$dsn = 'mysql:host=localhost;dbname=cinemabook;charset=utf8mb4';
try {
    $pdo = new PDO($dsn, 'root', '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed.']);
    exit;
}

// ── Generate / reuse user token (ties this session to the lock) ──
if (empty($_SESSION['user_token'])) {
    $_SESSION['user_token'] = bin2hex(random_bytes(16));
}
$userToken = $_SESSION['user_token'];

// ── Placeholder helper ────────────────────────────────────────
// Builds (?,?,?) style placeholders
function placeholders(array $arr): string {
    return implode(',', array_fill(0, count($arr), '?'));
}

try {
    $pdo->beginTransaction();

    // Step 1: Auto-expire stale locks for this schedule
    $pdo->prepare("
        UPDATE booking_seats
        SET status     = 'vacant',
            locked_at  = NULL,
            user_token = NULL
        WHERE schedule_id = ?
          AND status    = 'locked'
          AND locked_at IS NOT NULL
          AND locked_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)
    ")->execute([$schedule_id]);

    // Step 2: Ensure rows exist for requested seats (INSERT IGNORE)
    $insStmt = $pdo->prepare("
        INSERT IGNORE INTO booking_seats (seat_id, schedule_id, status, locked_at, user_token)
        VALUES (?, ?, 'vacant', NULL, NULL)
    ");
    foreach ($seat_ids as $sid) {
        $insStmt->execute([$sid, $schedule_id]);
    }

    // Step 3: Check current status of requested seats (FOR UPDATE — row lock)
    $ph = placeholders($seat_ids);
    $params = array_merge([$schedule_id], $seat_ids);
    $checkStmt = $pdo->prepare("
        SELECT seat_id, status, locked_at, user_token
        FROM booking_seats
        WHERE schedule_id = ?
          AND seat_id IN ($ph)
        FOR UPDATE
    ");
    $checkStmt->execute($params);
    $rows = $checkStmt->fetchAll();

    $blockedSeats = [];
    foreach ($rows as $row) {
        if ($row['status'] === 'occupied') {
            $blockedSeats[] = $row['seat_id'];
            continue;
        }
        if (
            $row['status'] === 'locked' &&
            $row['user_token'] !== $userToken  // locked by someone else
        ) {
            $blockedSeats[] = $row['seat_id'];
        }
    }

    if (!empty($blockedSeats)) {
        $pdo->rollBack();
        http_response_code(409); // Conflict
        echo json_encode([
            'error'          => 'Beberapa kursi sudah tidak tersedia.',
            'blocked_seats'  => $blockedSeats,
        ]);
        exit;
    }

    // Step 4: Lock the seats
    $lockStmt = $pdo->prepare("
        UPDATE booking_seats
        SET status     = 'locked',
            locked_at  = NOW(),
            user_token = ?
        WHERE schedule_id = ?
          AND seat_id     = ?
          AND status     != 'occupied'
    ");
    foreach ($seat_ids as $sid) {
        $lockStmt->execute([$userToken, $schedule_id, $sid]);
    }

    $pdo->commit();

    // Return lock expiry time (10 minutes from now)
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    echo json_encode([
        'success'     => true,
        'locked_seats'=> $seat_ids,
        'expires_at'  => $expiresAt,
        'expires_in'  => 600, // seconds
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengunci kursi: ' . $e->getMessage()]);
}