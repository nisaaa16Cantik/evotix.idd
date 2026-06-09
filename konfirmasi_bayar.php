<?php
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL);

$booking_id   = (int)($_POST['booking_id'] ?? 0);
$seat_ids_raw = $_POST['seat_ids'] ?? '';
$metode       = clean($_POST['metode'] ?? 'qris');
$kode         = clean($_POST['kode'] ?? '');
$user_email   = clean($_POST['user_email'] ?? '');
$user_nama    = clean($_POST['user_nama'] ?? '');

if (!$booking_id) redirect(SITE_URL);

// Ambil data booking
$stmt = $conn->prepare("SELECT b.*, f.judul, s.tanggal, s.jam, s.studio FROM bookings b JOIN schedules s ON b.schedule_id=s.id JOIN films f ON s.film_id=f.id WHERE b.id=? AND b.user_id=?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
if (!$booking) redirect(SITE_URL);

// Update booking jadi paid
$conn->begin_transaction();
try {
    $upd = $conn->prepare("UPDATE bookings SET status='paid' WHERE id=?");
    $upd->bind_param("i", $booking_id);
    $upd->execute();

    $tr_metode = in_array($metode,['qris','transfer','ewallet']) ? $metode : 'transfer';
    $tr = $conn->prepare("INSERT INTO transactions (booking_id, metode_bayar, status, paid_at) VALUES (?,?,'paid',NOW())");
    $tr->bind_param("is", $booking_id, $tr_metode);
    $tr->execute();

    // Update kursi jadi booked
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

// Ambil kursi
$det = $conn->prepare("SELECT s.nomor_kursi FROM booking_details bd JOIN seats s ON bd.seat_id=s.id WHERE bd.booking_id=?");
$det->bind_param("i", $booking_id);
$det->execute();
$kursi_list = implode(', ', array_column($det->get_result()->fetch_all(MYSQLI_ASSOC), 'nomor_kursi'));

$metode_label = ['qris'=>'QRIS','transfer'=>'Transfer Bank','ewallet'=>'E-Wallet','tunai'=>'Bayar di Loket'];

// =============================================
// KIRIM EMAIL (menggunakan PHP mail() bawaan)
// =============================================
function kirimEmailEticket($to, $nama, $booking, $kursi, $metode_label) {
    $subject = "✅ E-Ticket EVOTIX.ID — " . $booking['kode_booking'];

    $html = '
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8">
    <style>
    body{font-family:Arial,sans-serif;background:#1a0c0d;margin:0;padding:20px;}
    .wrap{max-width:520px;margin:0 auto;background:#3d1f1f;border-radius:16px;overflow:hidden;}
    .header{background:linear-gradient(135deg,#B32C1A,#FE7F42);padding:28px;text-align:center;}
    .header h1{color:white;font-size:32px;letter-spacing:4px;margin:0;}
    .header p{color:rgba(255,255,255,0.8);margin:6px 0 0;font-size:13px;}
    .kode{font-family:monospace;font-size:22px;letter-spacing:4px;color:#FFFB97;margin-top:10px;}
    .body{padding:24px;}
    .row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(254,127,66,0.15);}
    .label{color:#a08070;font-size:14px;}
    .val{font-weight:700;color:#f5e8d8;font-size:14px;text-align:right;}
    .total-row{background:rgba(254,127,66,0.1);border-radius:8px;padding:14px;margin:16px 0;display:flex;justify-content:space-between;align-items:center;}
    .total-label{color:#a08070;}
    .total-val{font-size:24px;font-weight:900;color:#FE7F42;}
    .qr-section{background:white;border-radius:12px;padding:20px;text-align:center;margin:16px 0;}
    .qr-title{font-size:12px;color:#999;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;}
    .qr-kode{font-family:monospace;font-size:20px;letter-spacing:4px;color:#B32C1A;font-weight:bold;}
    .footer-note{font-size:12px;color:#a08070;text-align:center;padding:16px;line-height:1.8;}
    .badge{display:inline-block;background:#B32C1A;color:white;padding:3px 12px;border-radius:100px;font-size:11px;font-weight:bold;letter-spacing:1px;}
    </style></head>
    <body>
    <div class="wrap">
        <div class="header">
            <h1>🎟 E-TICKET</h1>
            <div class="badge">LUNAS ✓</div>
            <div class="kode">' . $booking['kode_booking'] . '</div>
        </div>
        <div class="body">
            <div class="row"><span class="label">Nama</span><span class="val">' . htmlspecialchars($nama) . '</span></div>
            <div class="row"><span class="label">Film</span><span class="val">' . htmlspecialchars($booking['judul']) . '</span></div>
            <div class="row"><span class="label">Studio</span><span class="val">' . htmlspecialchars($booking['studio']) . '</span></div>
            <div class="row"><span class="label">Tanggal</span><span class="val">' . date('d M Y', strtotime($booking['tanggal'])) . '</span></div>
            <div class="row"><span class="label">Jam Tayang</span><span class="val">' . substr($booking['jam'],0,5) . ' WIB</span></div>
            <div class="row"><span class="label">Kursi</span><span class="val">' . $kursi . '</span></div>
            <div class="row"><span class="label">Metode Bayar</span><span class="val">' . $metode_label . '</span></div>
            <div class="total-row">
                <span class="total-label">Total Dibayar</span>
                <span class="total-val">Rp ' . number_format($booking['total_harga'],0,',','.') . '</span>
            </div>
            <div class="qr-section">
                <div class="qr-title">Tunjukkan Kode Ini di Pintu Masuk</div>
                <div style="font-size:48px;margin:10px 0;">▓▓▓▓▓▓</div>
                <div class="qr-kode">' . $booking['kode_booking'] . '</div>
            </div>
        </div>
        <div class="footer-note">
            Hadir 15 menit sebelum film dimulai.<br>
            Tiket ini hanya berlaku untuk 1 orang.<br>
            <strong>EVOTIX.ID</strong> — Tiket Bioskop Online Surabaya
        </div>
    </div>
    </body></html>';

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: EVOTIX.ID <noreply@evotix.id>\r\n";
    $headers .= "Reply-To: noreply@evotix.id\r\n";

    return mail($to, $subject, $html, $headers);
}

$email_terkirim = kirimEmailEticket($user_email, $user_nama, $booking, $kursi_list, $metode_label[$metode] ?? 'QRIS');

$pageTitle = 'Pembayaran Berhasil!';
?>
<?php include '../includes/header.php'; ?>

<style>
@media print {
    .navbar, .mobile-menu, .footer, .no-print { display: none !important; }
    body { background: white !important; }
    .ticket-print { box-shadow: none !important; border: 2px solid #B32C1A !important; }
}
.ticket-print {
    max-width: 480px;
    margin: 0 auto;
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 0 60px rgba(179,44,26,0.4);
    color: #333;
}
.tp-header {
    background: linear-gradient(135deg, #B32C1A, #FE7F42);
    padding: 24px;
    text-align: center;
    color: white;
}
.tp-title { font-size: 28px; font-weight: 900; letter-spacing: 4px; }
.tp-kode { font-family: monospace; font-size: 18px; letter-spacing: 4px; color: #FFFB97; margin-top: 8px; }
.tp-badge { display: inline-block; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.4); padding: 4px 14px; border-radius: 100px; font-size: 11px; font-weight: 700; letter-spacing: 1px; margin-bottom: 8px; }
.tp-divider { height: 2px; background: repeating-linear-gradient(90deg, #B32C1A 0, #B32C1A 8px, transparent 8px, transparent 16px); }
.tp-body { padding: 20px 24px; }
.tp-row { display: flex; justify-content: space-between; padding: 9px 0; border-bottom: 1px dashed #eee; font-size: 14px; }
.tp-row:last-child { border: none; }
.tp-label { color: #888; }
.tp-val { font-weight: 700; text-align: right; }
.tp-total { background: #fff5f5; border-radius: 8px; padding: 12px 16px; margin: 12px 0; display: flex; justify-content: space-between; align-items: center; }
.tp-total-label { font-size: 13px; color: #888; }
.tp-total-val { font-size: 22px; font-weight: 900; color: #B32C1A; }
.tp-qr { background: #fafafa; border: 2px dashed #eee; border-radius: 12px; padding: 20px; text-align: center; margin: 12px 0; }
.tp-footer { text-align: center; padding: 16px; font-size: 11px; color: #aaa; line-height: 1.8; border-top: 1px solid #eee; }
</style>

<!-- Sukses banner -->
<div style="text-align:center;padding:40px 24px 20px;">
    <div style="font-size:64px;margin-bottom:12px;">🎉</div>
    <h1 style="font-family:var(--font-display);font-size:48px;letter-spacing:4px;color:var(--fire-yellow);">PEMBAYARAN<br>BERHASIL!</h1>
    <p style="color:var(--text-muted);margin-top:10px;">
        Metode: <strong style="color:var(--fire-orange)"><?= $metode_label[$metode] ?? 'QRIS' ?></strong>
    </p>
    <?php if($email_terkirim): ?>
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(34,197,94,0.12);border:1px solid rgba(34,197,94,0.3);color:#6ee7a0;padding:8px 20px;border-radius:100px;font-size:13px;font-weight:600;margin-top:12px;">
        ✉️ E-ticket dikirim ke <?= htmlspecialchars($user_email) ?>
    </div>
    <?php else: ?>
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(255,251,151,0.1);border:1px solid rgba(255,251,151,0.3);color:var(--fire-yellow);padding:8px 20px;border-radius:100px;font-size:13px;margin-top:12px;">
        ⚠️ Email gagal terkirim — simpan tiket di bawah
    </div>
    <?php endif; ?>
</div>

<!-- E-Ticket yang bisa dicetak -->
<div style="padding:0 24px 24px;" id="ticketArea">
    <div class="ticket-print">
        <div class="tp-header">
            <div class="tp-badge">✓ LUNAS</div>
            <div class="tp-title">🎟 E-TICKET</div>
            <div class="tp-kode"><?= $booking['kode_booking'] ?></div>
        </div>
        <div class="tp-divider"></div>
        <div class="tp-body">
            <div class="tp-row"><span class="tp-label">Nama</span><span class="tp-val"><?= htmlspecialchars($user_nama) ?></span></div>
            <div class="tp-row"><span class="tp-label">Film</span><span class="tp-val"><?= htmlspecialchars($booking['judul']) ?></span></div>
            <div class="tp-row"><span class="tp-label">Studio</span><span class="tp-val"><?= htmlspecialchars($booking['studio']) ?></span></div>
            <div class="tp-row"><span class="tp-label">Tanggal</span><span class="tp-val"><?= date('d M Y', strtotime($booking['tanggal'])) ?></span></div>
            <div class="tp-row"><span class="tp-label">Jam Tayang</span><span class="tp-val"><?= substr($booking['jam'],0,5) ?> WIB</span></div>
            <div class="tp-row"><span class="tp-label">Kursi</span><span class="tp-val" style="color:#B32C1A;"><?= $kursi_list ?></span></div>
            <div class="tp-row"><span class="tp-label">Metode Bayar</span><span class="tp-val"><?= $metode_label[$metode] ?? 'QRIS' ?></span></div>
            <div class="tp-total">
                <span class="tp-total-label">Total Dibayar</span>
                <span class="tp-total-val"><?= rupiah($booking['total_harga']) ?></span>
            </div>
            <div class="tp-qr">
                <div style="font-size:11px;color:#aaa;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">Scan di Pintu Masuk</div>
                <!-- QR visual -->
                <svg viewBox="0 0 130 130" xmlns="http://www.w3.org/2000/svg" style="width:120px;height:120px;">
                    <rect x="5" y="5" width="40" height="40" fill="none" stroke="#B32C1A" stroke-width="4"/>
                    <rect x="13" y="13" width="24" height="24" fill="#B32C1A"/>
                    <rect x="85" y="5" width="40" height="40" fill="none" stroke="#B32C1A" stroke-width="4"/>
                    <rect x="93" y="13" width="24" height="24" fill="#B32C1A"/>
                    <rect x="5" y="85" width="40" height="40" fill="none" stroke="#B32C1A" stroke-width="4"/>
                    <rect x="13" y="93" width="24" height="24" fill="#B32C1A"/>
                    <?php
                    mt_srand(crc32($booking['kode_booking']));
                    for($i=0;$i<60;$i++){
                        $x = mt_rand(50,120); $y = mt_rand(50,120);
                        if(!($x<50&&$y<50) && !($x>80&&$y<50) && !($x<50&&$y>80)){
                            echo "<rect x='$x' y='$y' width='6' height='6' fill='#B32C1A'/>";
                        }
                    }
                    ?>
                </svg>
                <div style="font-family:monospace;font-size:14px;letter-spacing:3px;color:#B32C1A;font-weight:bold;margin-top:8px;"><?= $booking['kode_booking'] ?></div>
            </div>
        </div>
        <div class="tp-footer">
            Hadir 15 menit sebelum film dimulai · Tiket berlaku 1 orang<br>
            <strong>EVOTIX.ID</strong> — Bioskop Online Surabaya
        </div>
    </div>
</div>

<!-- Tombol aksi -->
<div class="no-print" style="max-width:480px;margin:0 auto;padding:0 24px 48px;display:flex;flex-direction:column;gap:10px;">
    <button onclick="window.print()" class="btn-booking" style="margin:0;background:linear-gradient(135deg,#1a6b4a,#1D9E75);">
        🖨️ CETAK E-TICKET
    </button>
    <a href="makanan.php?booking_id=<?= $booking_id ?>"
       style="display:block;text-align:center;padding:14px;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);font-size:15px;font-weight:600;color:var(--text-primary);">
        🍿 Pesan Makanan Sekalian
    </a>
    <a href="<?= SITE_URL ?>"
       style="display:block;text-align:center;padding:14px;background:linear-gradient(135deg,var(--fire-red),var(--fire-orange));color:white;border-radius:var(--radius);font-size:15px;font-weight:700;">
        🎬 Kembali ke Beranda
    </a>
</div>

<?php include '../includes/footer.php'; ?>
