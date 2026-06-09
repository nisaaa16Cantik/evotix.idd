<?php
// pages/proses_bayar.php — Konfirmasi bayar & e-ticket
require_once '../includes/config.php';

if (!isLogin()) redirect(SITE_URL . '/pages/login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL);

$booking_id  = (int)($_POST['booking_id'] ?? 0);
$metode      = clean($_POST['metode_bayar'] ?? '');
$seat_ids_raw = $_POST['seat_ids'] ?? '';

if (!$booking_id || empty($metode)) redirect(SITE_URL);

// Validasi booking milik user ini
$stmt = $conn->prepare("SELECT b.*, s.jam, s.studio, s.tanggal, f.judul FROM bookings b JOIN schedules s ON b.schedule_id = s.id JOIN films f ON s.film_id = f.id WHERE b.id = ? AND b.user_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) redirect(SITE_URL);

// Update: bayar sukses
$conn->begin_transaction();
try {
    // Update booking status
    $upd = $conn->prepare("UPDATE bookings SET status='paid' WHERE id=?");
    $upd->bind_param("i", $booking_id);
    $upd->execute();

    // Insert transaksi
    $tr = $conn->prepare("INSERT INTO transactions (booking_id, metode_bayar, status, paid_at) VALUES (?, ?, 'paid', NOW())");
    $tr->bind_param("is", $booking_id, $metode);
    $tr->execute();

    // Update kursi jadi booked
    $seat_ids = array_filter(explode(',', $seat_ids_raw), 'is_numeric');
    foreach ($seat_ids as $sid) {
        $sid = (int)$sid;
        $us = $conn->prepare("UPDATE seats SET status='booked', locked_until=NULL WHERE id=?");
        $us->bind_param("i", $sid);
        $us->execute();
    }

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    redirect(SITE_URL . '/pages/booking.php?error=1');
}

// Ambil detail kursi
$det_sql = "SELECT s.nomor_kursi FROM booking_details bd JOIN seats s ON bd.seat_id = s.id WHERE bd.booking_id = ?";
$dstmt = $conn->prepare($det_sql);
$dstmt->bind_param("i", $booking_id);
$dstmt->execute();
$details = $dstmt->get_result()->fetch_all(MYSQLI_ASSOC);
$kursi_list = implode(', ', array_column($details, 'nomor_kursi'));

$pageTitle = 'E-Ticket — ' . $booking['kode_booking'];
?>
<?php include '../includes/header.php'; ?>

<div style="text-align:center;padding:40px 24px 20px;">
    <div style="font-size:64px;margin-bottom:12px;">🎉</div>
    <h1 style="font-family:var(--font-display);font-size:48px;letter-spacing:3px;color:var(--fire-yellow);">BERHASIL!</h1>
    <p style="color:var(--text-muted);margin-top:8px;">Pembayaran dikonfirmasi. Tunjukkan e-ticket ini di pintu masuk.</p>
</div>

<div class="ticket-wrap">
    <div class="ticket">
        <div class="ticket-top">
            <div style="font-size:32px;margin-bottom:8px;">🎟</div>
            <h2>E-TICKET</h2>
            <div class="ticket-kode"><?= htmlspecialchars($booking['kode_booking']) ?></div>
        </div>

        <div class="ticket-divider"></div>

        <div class="ticket-body">
            <div class="ticket-row">
                <span class="ticket-label">Film</span>
                <span class="ticket-value"><?= htmlspecialchars($booking['judul']) ?></span>
            </div>
            <div class="ticket-row">
                <span class="ticket-label">Studio</span>
                <span class="ticket-value"><?= htmlspecialchars($booking['studio']) ?></span>
            </div>
            <div class="ticket-row">
                <span class="ticket-label">Tanggal</span>
                <span class="ticket-value"><?= date('d M Y', strtotime($booking['tanggal'])) ?></span>
            </div>
            <div class="ticket-row">
                <span class="ticket-label">Jam</span>
                <span class="ticket-value"><?= substr($booking['jam'], 0, 5) ?> WIB</span>
            </div>
            <div class="ticket-row">
                <span class="ticket-label">Kursi</span>
                <span class="ticket-value"><?= $kursi_list ?></span>
            </div>
            <div class="ticket-row">
                <span class="ticket-label">Total</span>
                <span class="ticket-value" style="color:var(--fire-orange)"><?= rupiah($booking['total_harga']) ?></span>
            </div>
            <div class="ticket-row">
                <span class="ticket-label">Nama</span>
                <span class="ticket-value"><?= htmlspecialchars($_SESSION['user_nama']) ?></span>
            </div>
        </div>

        <div class="ticket-qr">
            <div style="font-size:48px;margin-bottom:8px;">▓▓▓▓▓▓</div>
            <div style="font-size:10px;letter-spacing:2px;color:#666;">QR CODE</div>
            <div style="font-size:11px;margin-top:4px;color:#444;"><?= $booking['kode_booking'] ?></div>
        </div>

        <div style="padding:16px;text-align:center;">
            <p style="font-size:12px;color:var(--text-muted);">Tunjukkan tiket ini kepada petugas bioskop</p>
            <p style="font-size:11px;color:var(--text-muted);margin-top:4px;">Hadir 15 menit sebelum film dimulai</p>
        </div>
    </div>

    <div style="display:flex;gap:12px;margin-top:20px;justify-content:center;">
        <a href="riwayat.php" style="flex:1;display:block;text-align:center;padding:12px;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);font-size:14px;font-weight:600;">
            📋 Riwayat Tiket
        </a>
        <a href="<?= SITE_URL ?>" style="flex:1;display:block;text-align:center;padding:12px;background:linear-gradient(135deg,var(--fire-red),var(--fire-orange));color:white;border-radius:var(--radius);font-size:14px;font-weight:700;">
            🎬 Pesan Lagi
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
