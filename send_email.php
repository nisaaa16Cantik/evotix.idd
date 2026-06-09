<?php
// ============================================================
//  api/send_email.php — Kirim E-Tiket via PHPMailer
//  Method: POST  { email, booking_id, nama }
// ============================================================
session_start();
header('Content-Type: application/json');

// Load PHPMailer dari Composer
require_once '../vendor/autoload.php';
include 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$data       = json_decode(file_get_contents("php://input"), true);
$to_email   = filter_var($data['email']      ?? '', FILTER_VALIDATE_EMAIL);
$booking_id = $data['booking_id'] ?? ($_SESSION['booking_id'] ?? '');
$nama       = $data['nama']       ?? 'Pengguna';

if (!$to_email) {
    echo json_encode(["status" => "error", "message" => "Email tidak valid"]);
    exit;
}

// ── AMBIL DATA TIKET DARI DATABASE ────────────────────────────────────────
$tiket = null;
if ($booking_id) {
    $stmt = $conn->prepare("
        SELECT b.*, t.method, t.total, t.paid_at,
               s.show_date, s.show_time, s.studio,
               f.title
        FROM bookings b
        LEFT JOIN transactions t ON t.booking_id = b.booking_id
        LEFT JOIN schedules    s ON s.id = b.schedule_id
        LEFT JOIN films        f ON f.id = s.film_id
        WHERE b.booking_id = ? LIMIT 1
    ");
    $stmt->bind_param("s", $booking_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) $tiket = $res->fetch_assoc();
    $stmt->close();
}

// Data fallback kalau database belum ada
$film_title = $tiket['title']     ?? 'Mission: Impossible – The Final Reckoning';
$studio     = $tiket['studio']    ?? 'Studio 4 — 4DX';
$seats      = $tiket['seats']     ?? $_SESSION['seats'] ?? 'F1,F2';
$total      = $tiket['total']     ?? $_SESSION['total_paid'] ?? 157000;
$show_date  = isset($tiket['show_date']) ? date('l, d F Y', strtotime($tiket['show_date'])) : 'Sabtu, 7 Juni 2026';
$show_time  = isset($tiket['show_time']) ? substr($tiket['show_time'],0,5) : '19:30';
$method     = strtoupper($tiket['method'] ?? $_SESSION['method'] ?? '—');

// ── BUAT HTML EMAIL ──────────────────────────────────────────────────────
$html_email = "
<!DOCTYPE html>
<html lang='id'>
<head><meta charset='UTF-8'/></head>
<body style='margin:0;padding:0;background:#f5f5f5;font-family:Arial,sans-serif;'>
<table width='100%' cellpadding='0' cellspacing='0' style='background:#f5f5f5;padding:30px 0;'>
<tr><td align='center'>
<table width='560' cellpadding='0' cellspacing='0' style='background:white;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.1);'>

  <!-- HEADER -->
  <tr>
    <td style='background:linear-gradient(135deg,#2A1617,#7A4B47,#B32C1A,#FE7F42);padding:28px 32px;text-align:center;'>
      <h1 style='color:#FFFB97;font-size:26px;margin:0 0 4px;letter-spacing:-0.5px;'>
        Evo<span style='color:#FE7F42;'>TIX</span>.id
      </h1>
      <p style='color:rgba(255,251,151,0.7);font-size:13px;margin:0;'>E-Tiket Bioskop Digital</p>
    </td>
  </tr>

  <!-- SUCCESS BADGE -->
  <tr>
    <td style='padding:24px 32px 0;text-align:center;'>
      <div style='background:#e8f8e8;border:1px solid #4caf50;border-radius:50px;display:inline-block;padding:8px 20px;'>
        <span style='color:#2e7d32;font-weight:700;font-size:14px;'>✅ Pembayaran Berhasil</span>
      </div>
      <h2 style='color:#1a1a1a;font-size:18px;margin:16px 0 4px;'>Halo, ".htmlspecialchars($nama)."!</h2>
      <p style='color:#666;font-size:14px;margin:0;'>Tiket kamu sudah siap. Selamat menikmati filmnya!</p>
    </td>
  </tr>

  <!-- TIKET -->
  <tr>
    <td style='padding:20px 32px;'>
      <table width='100%' cellpadding='0' cellspacing='0'
             style='background:linear-gradient(135deg,#2A1617,#7A4B47,#B32C1A);border-radius:12px;overflow:hidden;'>
        <tr>
          <td style='padding:20px 24px;'>
            <p style='color:rgba(255,251,151,0.6);font-size:10px;text-transform:uppercase;letter-spacing:1px;margin:0 0 6px;'>Film</p>
            <h3 style='color:#FFFB97;font-size:16px;margin:0 0 14px;line-height:1.3;'>".htmlspecialchars($film_title)."</h3>
            <table width='100%' cellpadding='0' cellspacing='0'>
              <tr>
                <td style='width:50%;padding-bottom:10px;'>
                  <p style='color:rgba(255,251,151,0.5);font-size:9px;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;'>Tanggal</p>
                  <p style='color:white;font-size:13px;font-weight:600;margin:0;'>".$show_date."</p>
                </td>
                <td style='width:50%;padding-bottom:10px;'>
                  <p style='color:rgba(255,251,151,0.5);font-size:9px;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;'>Jam</p>
                  <p style='color:white;font-size:13px;font-weight:600;margin:0;'>".$show_time." WIB</p>
                </td>
              </tr>
              <tr>
                <td>
                  <p style='color:rgba(255,251,151,0.5);font-size:9px;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;'>Studio</p>
                  <p style='color:white;font-size:13px;font-weight:600;margin:0;'>".htmlspecialchars($studio)."</p>
                </td>
                <td>
                  <p style='color:rgba(255,251,151,0.5);font-size:9px;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;'>Kursi</p>
                  <p style='color:#FFFB97;font-size:13px;font-weight:700;margin:0;'>".htmlspecialchars($seats)."</p>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <!-- TEAR OFF -->
        <tr><td style='padding:0 24px;border-top:2px dashed rgba(255,255,255,0.2);'></td></tr>
        <tr>
          <td style='padding:14px 24px;background:rgba(0,0,0,0.2);'>
            <table width='100%' cellpadding='0' cellspacing='0'>
              <tr>
                <td>
                  <p style='color:rgba(255,255,255,0.5);font-size:10px;margin:0 0 2px;'>Booking ID</p>
                  <p style='color:#FFFB97;font-size:12px;font-weight:700;margin:0;letter-spacing:0.5px;'>".htmlspecialchars($booking_id)."</p>
                </td>
                <td style='text-align:right;'>
                  <p style='color:rgba(255,255,255,0.5);font-size:10px;margin:0 0 2px;'>Total Bayar</p>
                  <p style='color:#FFFB97;font-size:15px;font-weight:800;margin:0;'>Rp ".number_format($total,0,',','.')."</p>
                </td>
              </tr>
            </table>
          </td>
        </tr>
      </table>
    </td>
  </tr>

  <!-- INSTRUKSI -->
  <tr>
    <td style='padding:0 32px 24px;'>
      <table width='100%' cellpadding='0' cellspacing='0' style='background:#fff8f0;border:1px solid #ffe0b2;border-radius:10px;'>
        <tr>
          <td style='padding:16px 20px;'>
            <p style='color:#e65100;font-weight:700;font-size:13px;margin:0 0 8px;'>📋 Cara Penggunaan Tiket</p>
            <p style='color:#555;font-size:12px;margin:0 0 4px;'>1. Tunjukkan email ini atau buka <strong>EvoTIX.id</strong> di HP kamu</p>
            <p style='color:#555;font-size:12px;margin:0 0 4px;'>2. Scan QR Code di halaman e-tiket saat masuk bioskop</p>
            <p style='color:#555;font-size:12px;margin:0;'>3. Tiba minimal <strong>15 menit</strong> sebelum jam tayang</p>
          </td>
        </tr>
      </table>
    </td>
  </tr>

  <!-- FOOTER -->
  <tr>
    <td style='background:#f9f9f9;padding:16px 32px;text-align:center;border-top:1px solid #eee;'>
      <p style='color:#999;font-size:11px;margin:0;'>© 2026 EvoTIX.id — Jika ada pertanyaan, hubungi support@evotix.id</p>
    </td>
  </tr>

</table>
</td></tr>
</table>
</body>
</html>
";

// ── KIRIM EMAIL PAKAI PHPMAILER ──────────────────────────────────────────
$mail = new PHPMailer(true);

try {
    // ⚠️ GANTI DENGAN KONFIGURASI EMAIL KAMU
    // Contoh pakai Gmail:
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'rizaislamayyyy@gmail.com';   // ← ganti email Gmail kamu
    $mail->Password   = 'dyxyuldienjyeelk';   // ← App Password Gmail (bukan password biasa!)
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    // Pengirim & Penerima
    $mail->setFrom('rizaislamayyyy@gmail.com', 'EvoTIX.id');
    $mail->addAddress($to_email, $nama);
    $mail->addReplyTo('support@evotix.id', 'EvoTIX Support');

    // Konten email
    $mail->isHTML(true);
    $mail->Subject = '🎬 E-Tiket EvoTIX.id — ' . $film_title;
    $mail->Body    = $html_email;
    $mail->AltBody = "E-Tiket EvoTIX.id\n\nFilm: $film_title\nTanggal: $show_date $show_time WIB\nStudio: $studio\nKursi: $seats\nBooking ID: $booking_id\nTotal: Rp " . number_format($total,0,',','.');

    $mail->send();

    echo json_encode([
        "status"  => "success",
        "message" => "E-tiket berhasil dikirim ke $to_email"
    ]);

} catch (Exception $e) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal kirim email: " . $mail->ErrorInfo
    ]);
}

$conn->close();