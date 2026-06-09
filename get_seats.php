<?php
/**
 * api/get_seats.php
 * Evotix — Get Seats Endpoint
 *
 * GET ?schedule_id=X
 * Returns all seats for that schedule's studio,
 * with current status (vacant / locked / occupied).
 * Auto-resets expired locks (> 10 min) before responding.
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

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

// ── Validate input ────────────────────────────────────────────
$schedule_id = filter_input(INPUT_GET, 'schedule_id', FILTER_VALIDATE_INT);
if (!$schedule_id || $schedule_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter schedule_id tidak valid.']);
    exit;
}

// ── Step 1: Auto-expire locks older than 10 minutes ──────────
$pdo->prepare("
    UPDATE booking_seats
    SET status    = 'vacant',
        locked_at = NULL,
        user_token = NULL
    WHERE schedule_id = :sid
      AND status    = 'locked'
      AND locked_at IS NOT NULL
      AND locked_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)
")->execute([':sid' => $schedule_id]);

// ── Step 2: Get studio_id for this schedule ───────────────────
$stmtSched = $pdo->prepare("
    SELECT s.studio_id, st.name AS studio_name, st.capacity,
           s.show_date, s.show_time, s.price,
           f.title AS film_title
    FROM schedules s
    JOIN studios st ON s.studio_id = st.id
    JOIN films   f  ON s.film_id   = f.id
    WHERE s.id = :sid
    LIMIT 1
");
$stmtSched->execute([':sid' => $schedule_id]);
$schedule = $stmtSched->fetch();

if (!$schedule) {
    http_response_code(404);
    echo json_encode(['error' => 'Jadwal tidak ditemukan.']);
    exit;
}

$studio_id = $schedule['studio_id'];

// ── Step 3: Ensure booking_seats rows exist for this schedule ─
// Insert vacant rows for any seat that doesn't have a record yet
$pdo->prepare("
    INSERT IGNORE INTO booking_seats (seat_id, schedule_id, status, locked_at, user_token)
    SELECT se.id, :sid, 'vacant', NULL, NULL
    FROM seats se
    WHERE se.studio_id = :studio_id
")->execute([':sid' => $schedule_id, ':studio_id' => $studio_id]);

// ── Step 4: Fetch all seats with their current status ─────────
$stmtSeats = $pdo->prepare("
    SELECT se.id AS seat_id,
           se.seat_row,
           se.seat_number,
           COALESCE(bs.status, 'vacant') AS status
    FROM seats se
    LEFT JOIN booking_seats bs
           ON bs.seat_id     = se.id
          AND bs.schedule_id = :sid
    WHERE se.studio_id = :studio_id
    ORDER BY se.seat_row ASC, se.seat_number ASC
");
$stmtSeats->execute([':sid' => $schedule_id, ':studio_id' => $studio_id]);
$seats = $stmtSeats->fetchAll();

// ── Step 5: Build response ────────────────────────────────────
// Format show_time nicely
$showTime = substr($schedule['show_time'], 0, 5);
$showDate = (function($d) {
    $ts = strtotime($d);
    $days   = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $months = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return $days[date('w',$ts)].', '.date('j',$ts).' '.$months[(int)date('n',$ts)];
})($schedule['show_date']);

http_response_code(200);
echo json_encode([
    'schedule_id'  => (int)$schedule_id,
    'film_title'   => $schedule['film_title'],
    'studio_name'  => $schedule['studio_name'],
    'show_date'    => $showDate,
    'show_time'    => $showTime,
    'price'        => (float)$schedule['price'],
    'seats'        => array_map(fn($s) => [
        'seat_id'     => (int)$s['seat_id'],
        'row'         => $s['seat_row'],
        'number'      => (int)$s['seat_number'],
        'label'       => $s['seat_row'] . $s['seat_number'],
        'status'      => $s['status'], // vacant | locked | occupied
    ], $seats),
], JSON_UNESCAPED_UNICODE);