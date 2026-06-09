<?php
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL);

$schedule_id  = (int)($_POST['schedule_id'] ?? 0);
$seat_ids_raw = $_POST['seat_ids'] ?? '';

if (!$schedule_id || empty($seat_ids_raw)) redirect(SITE_URL);

$seat_ids = array_filter(explode(',', $seat_ids_raw), fn($s) => is_numeric(trim($s)));
$seat_ids = array_map('intval', $seat_ids);
if (empty($seat_ids)) redirect(SITE_URL);

// Ambil jadwal
$stmt = $conn->prepare("SELECT s.*, f.judul FROM schedules s JOIN films f ON s.film_id=f.id WHERE s.id=?");
$stmt->bind_param("i", $schedule_id);
$stmt->execute();
$jadwal = $stmt->get_result()->fetch_assoc();
if (!$jadwal) redirect(SITE_URL);

// Cek kursi masih available
$placeholders = implode(',', array_fill(0, count($seat_ids), '?'));
$types = str_repeat('i', count($seat_ids)) . 'i';
$check = $conn->prepare("SELECT * FROM seats WHERE id IN ($placeholders) AND schedule_id=? AND status='available'");
$params = array_merge($seat_ids, [$schedule_id]);
$check->bind_param($types, ...$params);
$check->execute();
$available_seats = $check->get_result()->fetch_all(MYSQLI_ASSOC);

if (count($available_seats) !== count($seat_ids)) {
    redirect(SITE_URL . '/pages/kursi.php?schedule_id=' . $schedule_id . '&error=1');
}

// Buat booking
$conn->begin_transaction();
try {
    $locked_until = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $lsql = "UPDATE seats SET status='locked', locked_until=? WHERE id IN ($placeholders)";
    $lparams = array_merge([$locked_until], $seat_ids);
    $ltypes  = 's' . str_repeat('i', count($seat_ids));
    $lstmt   = $conn->prepare($lsql);
    $lstmt->bind_param($ltypes, ...$lparams);
    $lstmt->execute();

    $total = $jadwal['harga'] * count($seat_ids);
    $kode  = generateKodeBooking();
    $uid   = $_SESSION['user_id'];
    $book  = $conn->prepare("INSERT INTO bookings (user_id, schedule_id, kode_booking, total_harga) VALUES (?,?,?,?)");
    $book->bind_param("iisd", $uid, $schedule_id, $kode, $total);
    $book->execute();
    $booking_id = $conn->insert_id;

    foreach ($seat_ids as $sid) {
        $d = $conn->prepare("INSERT INTO booking_details (booking_id, seat_id) VALUES (?,?)");
        $d->bind_param("ii", $booking_id, $sid);
        $d->execute();
    }
    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    redirect(SITE_URL . '/pages/kursi.php?schedule_id=' . $schedule_id);
}

$nomor_kursi = implode(', ', array_column($available_seats, 'nomor_kursi'));

// Ambil email & nama user
$udata = $conn->prepare("SELECT nama, email FROM users WHERE id=?");
$udata->bind_param("i", $uid);
$udata->execute();
$user = $udata->get_result()->fetch_assoc();

$pageTitle = 'Pembayaran';
?>
<?php include '../includes/header.php'; ?>

<style>
.pay-page { max-width: 520px; margin: 0 auto; padding: 40px 24px; }

/* QRIS Box */
.qris-box {
    background: white;
    border-radius: var(--radius-lg);
    padding: 28px;
    text-align: center;
    margin-bottom: 20px;
    position: relative;
    overflow: hidden;
}
.qris-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 2px solid #f0f0f0;
}
.qris-logo { font-weight: 900; font-size: 22px; color: #e31e24; letter-spacing: -1px; }
.qris-national { font-size: 11px; color: #666; font-weight: 600; letter-spacing: 1px; }

/* QR Code SVG simulasi */
.qr-wrap {
    width: 200px;
    height: 200px;
    margin: 0 auto 14px;
    position: relative;
}
.qr-inner {
    width: 100%;
    height: 100%;
    display: grid;
    grid-template-columns: repeat(21, 1fr);
    grid-template-rows: repeat(21, 1fr);
    gap: 1px;
}
.qr-merchant {
    font-size: 13px;
    font-weight: 700;
    color: #333;
    margin-bottom: 4px;
}
.qr-amount {
    font-size: 22px;
    font-weight: 900;
    color: #e31e24;
    margin-bottom: 4px;
}
.qr-note { font-size: 11px; color: #999; }
.qris-footer {
    margin-top: 14px;
    padding-top: 12px;
    border-top: 2px solid #f0f0f0;
    font-size: 11px;
    color: #aaa;
    display: flex;
    justify-content: center;
    gap: 16px;
}

/* Order summary */
.order-card {
    background: var(--fire-mid);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    overflow: hidden;
    margin-bottom: 16px;
}
.order-header {
    background: linear-gradient(135deg, var(--fire-red), #c0392b);
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.order-header-title { font-family: var(--font-display); font-size: 18px; letter-spacing: 1px; color: white; }
.order-header-kode { font-family: var(--font-mono); font-size: 12px; color: rgba(255,255,255,0.7); }
.order-body { padding: 16px 20px; }
.order-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(254,127,66,0.08); font-size: 14px; }
.order-row:last-child { border: none; padding-bottom: 0; }
.order-label { color: var(--text-muted); }
.order-val { font-weight: 600; }
.order-total { font-size: 20px; font-family: var(--font-display); color: var(--fire-orange); letter-spacing: 1px; }

/* Countdown */
.countdown-box {
    background: rgba(179,44,26,0.12);
    border: 1px solid rgba(179,44,26,0.3);
    border-radius: var(--radius);
    padding: 12px 20px;
    text-align: center;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}
.countdown-time {
    font-family: var(--font-display);
    font-size: 28px;
    color: var(--fire-orange);
    letter-spacing: 2px;
}

/* Tombol aksi */
.btn-konfirmasi {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, #1D9E75, #16a34a);
    color: white;
    border: none;
    border-radius: var(--radius);
    font-family: var(--font-display);
    font-size: 20px;
    letter-spacing: 2px;
    cursor: pointer;
    transition: all 0.3s;
    margin-bottom: 10px;
}
.btn-konfirmasi:hover { opacity: 0.9; transform: translateY(-1px); }

.metode-lain {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-top: 10px;
}
.btn-metode {
    padding: 12px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    background: transparent;
    color: var(--text-muted);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
}
.btn-metode:hover { border-color: var(--fire-orange); color: var(--fire-orange); background: rgba(254,127,66,0.08); }
.btn-metode.aktif { border-color: var(--fire-orange); color: var(--fire-orange); background: rgba(254,127,66,0.1); }
</style>

<div class="pay-page">
    <div style="margin-bottom:20px;">
        <a href="kursi.php?schedule_id=<?= $schedule_id ?>" style="color:var(--fire-orange);font-size:14px;">← Kembali</a>
        <h1 style="font-family:var(--font-display);font-size:36px;letter-spacing:2px;margin-top:8px;">
            SCAN & <span style="color:var(--fire-orange)">BAYAR</span>
        </h1>
        <p style="color:var(--text-muted);font-size:14px;">Scan QRIS di bawah atau pilih metode lain</p>
    </div>

    <!-- Countdown -->
    <div class="countdown-box">
        <span style="font-size:20px;">⏳</span>
        <div>
            <div style="font-size:11px;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;">Selesaikan dalam</div>
            <div class="countdown-time" id="countdown">10:00</div>
        </div>
        <span style="font-size:20px;">⚠️</span>
    </div>

    <!-- Ringkasan pesanan -->
    <div class="order-card">
        <div class="order-header">
            <div class="order-header-title">📋 Detail Pesanan</div>
            <div class="order-header-kode"><?= $kode ?></div>
        </div>
        <div class="order-body">
            <div class="order-row"><span class="order-label">Film</span><span class="order-val"><?= htmlspecialchars($jadwal['judul']) ?></span></div>
            <div class="order-row"><span class="order-label">Studio</span><span class="order-val"><?= htmlspecialchars($jadwal['studio']) ?></span></div>
            <div class="order-row"><span class="order-label">Tanggal</span><span class="order-val"><?= date('d M Y', strtotime($jadwal['tanggal'])) ?></span></div>
            <div class="order-row"><span class="order-label">Jam</span><span class="order-val"><?= substr($jadwal['jam'],0,5) ?> WIB</span></div>
            <div class="order-row"><span class="order-label">Kursi</span><span class="order-val" style="color:var(--fire-yellow);"><?= $nomor_kursi ?></span></div>
            <div class="order-row"><span class="order-label">Nama</span><span class="order-val"><?= htmlspecialchars($user['nama']) ?></span></div>
            <div class="order-row" style="margin-top:8px;padding-top:8px;border-top:1px solid var(--border);">
                <span class="order-label" style="font-weight:700;">Total Bayar</span>
                <span class="order-total"><?= rupiah($total) ?></span>
            </div>
        </div>
    </div>

    <!-- QRIS -->
    <div id="panel-qris">
        <div class="qris-box">
            <div class="qris-header">
                <div class="qris-logo">QRIS</div>
                <div class="qris-national">NASIONAL</div>
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/1e/QRIS_logo.svg/120px-QRIS_logo.svg.png"
                     onerror="this.style.display='none'"
                     style="height:28px;" alt="QRIS">
            </div>

            <!-- QR Code SVG generatif -->
            <div class="qr-wrap" style="width:220px;height:220px;margin:0 auto 14px;">
                <img src="<?= SITE_URL ?>/images/qris.png" 
                     alt="QRIS EVOTIX.ID"
                     style="width:100%;height:auto;border-radius:8px;">
            </div>
            <div class="qr-merchant" style="font-weight:900;font-size:15px;">KHOIRUNISA NUR AULINA</div><div style="font-size:12px;color:#666;margin-bottom:4px;">NMID: ID1025437183698</div>
            <div class="qr-amount"><?= rupiah($total) ?></div>
            <div class="qr-note">Kode: <?= $kode ?> · Berlaku 10 menit</div>

            <div class="qris-footer">
                <span>🏦 Semua Bank</span>
                <span>💚 GoPay / OVO</span>
                <span>🔵 Dana / ShopeePay</span>
            </div>
        </div>
    </div>

    <!-- Transfer bank (hidden default) -->
    <div id="panel-transfer" style="display:none;">
        <div class="order-card" style="margin-bottom:16px;">
            <div class="order-header"><div class="order-header-title">🏦 Transfer Bank</div></div>
            <div class="order-body">
                <?php
                $banks = [
                    ['BCA', '1234-5678-9012', 'EVOTIX ID'],
                    ['BNI', '0987-6543-2100', 'EVOTIX ID'],
                    ['Mandiri', '1550-0088-7766-9900', 'EVOTIX ID'],
                    ['BRI', '0125-0100-0123-456', 'EVOTIX ID'],
                ];
                foreach($banks as $b):
                ?>
                <div class="order-row" style="flex-direction:column;gap:4px;">
                    <div style="font-weight:700;color:var(--text-primary);"><?= $b[0] ?></div>
                    <div style="font-family:var(--font-mono);font-size:18px;color:var(--fire-orange);letter-spacing:2px;"><?= $b[1] ?></div>
                    <div style="font-size:12px;color:var(--text-muted);">a.n. <?= $b[2] ?></div>
                </div>
                <?php endforeach; ?>
                <div style="margin-top:12px;padding:10px;background:rgba(255,251,151,0.08);border-radius:8px;font-size:13px;color:var(--fire-yellow);">
                    ⚠️ Transfer tepat <strong><?= rupiah($total) ?></strong> agar sistem otomatis memverifikasi
                </div>
            </div>
        </div>
    </div>

    <!-- E-Wallet (hidden default) -->
    <div id="panel-ewallet" style="display:none;">
        <div class="order-card" style="margin-bottom:16px;">
            <div class="order-header"><div class="order-header-title">💚 E-Wallet</div></div>
            <div class="order-body">
                <div class="order-row"><span class="order-label">GoPay / OVO / Dana</span><span class="order-val" style="font-family:var(--font-mono);color:var(--fire-orange);">0812-3456-7890</span></div>
                <div class="order-row"><span class="order-label">ShopeePay</span><span class="order-val" style="font-family:var(--font-mono);color:var(--fire-orange);">0812-3456-7890</span></div>
                <div style="margin-top:12px;padding:10px;background:rgba(255,251,151,0.08);border-radius:8px;font-size:13px;color:var(--fire-yellow);">
                    ⚠️ Kirim tepat <strong><?= rupiah($total) ?></strong> lalu klik konfirmasi
                </div>
            </div>
        </div>
    </div>

    <!-- Pilih metode -->
    <div class="metode-lain">
        <button class="btn-metode aktif" id="btn-qris" onclick="gantiMetode('qris')">📱 QRIS</button>
        <button class="btn-metode" id="btn-transfer" onclick="gantiMetode('transfer')">🏦 Transfer Bank</button>
        <button class="btn-metode" id="btn-ewallet" onclick="gantiMetode('ewallet')">💚 E-Wallet</button>
        <button class="btn-metode" id="btn-tunai" onclick="gantiMetode('tunai')">💵 Bayar di Loket</button>
    </div>

    <!-- Tombol konfirmasi -->
    <form method="POST" action="konfirmasi_bayar.php" style="margin-top:16px;">
        <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
        <input type="hidden" name="seat_ids" value="<?= implode(',', $seat_ids) ?>">
        <input type="hidden" name="metode" id="inputMetode" value="qris">
        <input type="hidden" name="kode" value="<?= $kode ?>">
        <input type="hidden" name="user_email" value="<?= htmlspecialchars($user['email']) ?>">
        <input type="hidden" name="user_nama" value="<?= htmlspecialchars($user['nama']) ?>">
        <button type="submit" class="btn-konfirmasi">
            ✓ SUDAH BAYAR — KONFIRMASI
        </button>
    </form>

    <p style="text-align:center;color:var(--text-muted);font-size:12px;margin-top:8px;">
        Klik setelah kamu menyelesaikan pembayaran
    </p>
</div>

<script>
// Countdown 10 menit
let sisa = 600;
const cd = document.getElementById('countdown');
const interval = setInterval(() => {
    sisa--;
    const m = Math.floor(sisa/60).toString().padStart(2,'0');
    const s = (sisa%60).toString().padStart(2,'0');
    cd.textContent = m+':'+s;
    if(sisa <= 60) cd.style.color = '#ff4444';
    if(sisa <= 0) {
        clearInterval(interval);
        alert('Waktu habis! Kursi dilepas, silakan pilih ulang.');
        window.location.href = '<?= SITE_URL ?>/pages/kursi.php?schedule_id=<?= $schedule_id ?>';
    }
}, 1000);

// Ganti metode bayar
function gantiMetode(metode) {
    ['qris','transfer','ewallet','tunai'].forEach(m => {
        document.getElementById('panel-'+m) && (document.getElementById('panel-'+m).style.display='none');
        document.getElementById('btn-'+m).classList.remove('aktif');
    });

    if(metode === 'tunai') {
        // Tidak ada panel khusus, tampilkan info
        document.getElementById('inputMetode').value = 'tunai';
    } else {
        document.getElementById('panel-'+metode).style.display = 'block';
        document.getElementById('inputMetode').value = metode;
    }
    document.getElementById('btn-'+metode).classList.add('aktif');
}

// Init panel tunai (tidak ada panel, hanya tombol)
document.getElementById('panel-tunai') && null;
</script>

<?php include '../includes/footer.php'; ?>
