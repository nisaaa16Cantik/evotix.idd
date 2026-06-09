<?php
// pages/konfirmasi_midtrans.php — Konfirmasi sukses dari Midtrans
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');

$booking_id = (int)($_POST['booking_id'] ?? $_GET['booking_id'] ?? 0);
$seat_ids_raw = $_POST['seat_ids'] ?? '';
$metode = clean($_POST['metode'] ?? 'qris');
$order_id = clean($_POST['order_id'] ?? '');
$status = clean($_POST['status'] ?? 'settlement');

if (!$booking_id) redirect(SITE_URL);

// Ambil booking
$stmt = $conn->prepare("SELECT b.*, f.judul, s.tanggal, s.jam, s.studio FROM bookings b JOIN schedules s ON b.schedule_id=s.id JOIN films f ON s.film_id=f.id WHERE b.id=? AND b.user_id=?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
if (!$booking) redirect(SITE_URL);

// Update jika belum paid
if ($booking['status'] !== 'paid') {
    $conn->begin_transaction();
    try {
        $upd = $conn->prepare("UPDATE bookings SET status='paid' WHERE id=?");
        $upd->bind_param("i", $booking_id);
        $upd->execute();

        $tr = $conn->prepare("INSERT INTO transactions (booking_id, metode_bayar, status, paid_at) VALUES (?,?,'paid',NOW())");
        $tr_metode = in_array($metode,['qris','transfer','ewallet']) ? $metode : 'qris';
        $tr->bind_param("is", $booking_id, $tr_metode);
        $tr->execute();

        if ($seat_ids_raw) {
            $seat_ids = array_filter(explode(',', $seat_ids_raw), 'is_numeric');
            foreach ($seat_ids as $sid) {
                $sid = (int)$sid;
                $us = $conn->prepare("UPDATE seats SET status='booked', locked_until=NULL WHERE id=?");
                $us->bind_param("i", $sid);
                $us->execute();
            }
        }
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
    }
}

// Ambil kursi
$det = $conn->prepare("SELECT s.nomor_kursi FROM booking_details bd JOIN seats s ON bd.seat_id=s.id WHERE bd.booking_id=?");
$det->bind_param("i", $booking_id);
$det->execute();
$kursi_list = implode(', ', array_column($det->get_result()->fetch_all(MYSQLI_ASSOC), 'nomor_kursi'));

$metode_label = ['qris'=>'QRIS','transfer'=>'Transfer Bank','ewallet'=>'E-Wallet'];
$pageTitle = 'Pembayaran Berhasil!';
?>
<?php include '../includes/header.php'; ?>

<div style="text-align:center;padding:48px 24px 20px;">
    <div style="font-size:72px;margin-bottom:16px;animation:bounce 0.6s ease;">🎉</div>
    <h1 style="font-family:var(--font-display);font-size:52px;letter-spacing:4px;color:var(--fire-yellow);">BERHASIL!</h1>
    <p style="color:var(--text-muted);margin-top:8px;font-size:15px;">Pembayaran via <strong style="color:var(--fire-orange)"><?= $metode_label[$metode] ?? 'Midtrans' ?></strong> dikonfirmasi. Tunjukkan e-ticket di pintu masuk.</p>
    <?php if($order_id): ?>
    <div style="margin-top:8px;font-family:var(--font-mono);font-size:12px;color:var(--text-muted);">Order ID: <?= htmlspecialchars($order_id) ?></div>
    <?php endif; ?>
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
            <div class="ticket-row"><span class="ticket-label">Film</span><span class="ticket-value"><?= htmlspecialchars($booking['judul']) ?></span></div>
            <div class="ticket-row"><span class="ticket-label">Studio</span><span class="ticket-value"><?= htmlspecialchars($booking['studio']) ?></span></div>
            <div class="ticket-row"><span class="ticket-label">Tanggal</span><span class="ticket-value"><?= date('d M Y', strtotime($booking['tanggal'])) ?></span></div>
            <div class="ticket-row"><span class="ticket-label">Jam</span><span class="ticket-value"><?= substr($booking['jam'],0,5) ?> WIB</span></div>
            <div class="ticket-row"><span class="ticket-label">Kursi</span><span class="ticket-value"><?= $kursi_list ?></span></div>
            <div class="ticket-row"><span class="ticket-label">Metode Bayar</span><span class="ticket-value"><?= $metode_label[$metode] ?? 'Midtrans' ?></span></div>
            <div class="ticket-row"><span class="ticket-label">Total</span><span class="ticket-value" style="color:var(--fire-orange)"><?= rupiah($booking['total_harga']) ?></span></div>
            <div class="ticket-row"><span class="ticket-label">Nama</span><span class="ticket-value"><?= htmlspecialchars($_SESSION['user_nama']) ?></span></div>
        </div>
        <div class="ticket-qr">
            <div style="font-size:48px;margin-bottom:8px;">▓▓▓▓▓▓</div>
            <div style="font-size:10px;letter-spacing:2px;color:#666;">QR CODE</div>
            <div style="font-size:11px;margin-top:4px;color:#444;"><?= $booking['kode_booking'] ?></div>
        </div>
        <div style="padding:16px;text-align:center;">
            <p style="font-size:12px;color:var(--text-muted);">Hadir 15 menit sebelum film dimulai</p>
        </div>
    </div>

    <div style="display:flex;gap:12px;margin-top:20px;">
        <a href="makanan.php?booking_id=<?= $booking_id ?>" style="flex:1;display:block;text-align:center;padding:13px;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);font-size:14px;font-weight:600;transition:all 0.2s;"
           onmouseover="this.style.borderColor='var(--fire-orange)'" onmouseout="this.style.borderColor='var(--border)'">
            🍿 Pesan Makanan
        </a>
        <a href="<?= SITE_URL ?>" style="flex:1;display:block;text-align:center;padding:13px;background:linear-gradient(135deg,var(--fire-red),var(--fire-orange));color:white;border-radius:var(--radius);font-size:14px;font-weight:700;">
            🎬 Pesan Lagi
        </a>
    </div>
</div>

<style>
@keyframes bounce { 0%,100%{transform:scale(1)} 50%{transform:scale(1.2)} }
</style>

<?php include '../includes/footer.php'; ?>
