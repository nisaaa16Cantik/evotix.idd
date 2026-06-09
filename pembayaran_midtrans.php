<?php
// pages/pembayaran_midtrans.php — Simulasi Midtrans Sandbox
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL);

$booking_id = (int)($_POST['booking_id'] ?? 0);
$seat_ids_raw = $_POST['seat_ids'] ?? '';

if (!$booking_id || empty($seat_ids_raw)) redirect(SITE_URL);

// Ambil data booking
$stmt = $conn->prepare("SELECT b.*, f.judul, s.tanggal, s.jam, s.studio, s.harga
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN films f ON s.film_id = f.id
    WHERE b.id = ? AND b.user_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
if (!$booking) redirect(SITE_URL);

// Ambil kursi
$det = $conn->prepare("SELECT s.nomor_kursi FROM booking_details bd JOIN seats s ON bd.seat_id = s.id WHERE bd.booking_id = ?");
$det->bind_param("i", $booking_id);
$det->execute();
$kursi_list = implode(', ', array_column($det->get_result()->fetch_all(MYSQLI_ASSOC), 'nomor_kursi'));

$pageTitle = 'Pembayaran — Midtrans Sandbox';

// =============================================
// MIDTRANS SANDBOX CONFIG
// =============================================
// Untuk production, ganti dengan Server Key asli dari dashboard.midtrans.com
define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-SANDBOX_KEY_DEMO');
define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-SANDBOX_KEY_DEMO');
define('MIDTRANS_IS_PRODUCTION', false);
define('MIDTRANS_SNAP_URL', 'https://app.sandbox.midtrans.com/snap/snap.js');

$order_id = 'EVX-' . $booking_id . '-' . time();
$amount   = (int)$booking['total_harga'];
?>
<?php include '../includes/header.php'; ?>

<!-- Midtrans Snap.js SDK (Sandbox) -->
<script src="<?= MIDTRANS_SNAP_URL ?>" data-client-key="<?= MIDTRANS_CLIENT_KEY ?>"></script>

<style>
.pay-wrap { max-width: 600px; margin: 0 auto; padding: 40px 24px; }
.pay-card { background: var(--fire-mid); border: 1px solid var(--border); border-radius: var(--radius-lg); overflow: hidden; }
.pay-header {
    background: linear-gradient(135deg, var(--fire-red), var(--fire-orange));
    padding: 24px 28px;
    display: flex; align-items: center; gap: 16px;
}
.pay-header-icon { font-size: 36px; }
.pay-header-title { font-family: var(--font-display); font-size: 26px; letter-spacing: 2px; color: white; }
.pay-header-sub { font-size: 13px; color: rgba(255,255,255,0.7); margin-top: 2px; }
.pay-body { padding: 24px 28px; }
.pay-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(254,127,66,0.1); font-size: 14px; }
.pay-row:last-of-type { border: none; }
.pay-label { color: var(--text-muted); }
.pay-val { font-weight: 600; color: var(--text-primary); text-align: right; max-width: 60%; }
.pay-total-row { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; padding: 16px 20px; background: rgba(254,127,66,0.08); border-radius: var(--radius); border: 1px solid rgba(254,127,66,0.2); }
.pay-total-label { font-size: 13px; color: var(--text-muted); }
.pay-total-amount { font-family: var(--font-display); font-size: 32px; color: var(--fire-orange); letter-spacing: 1px; }

.metode-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; margin: 20px 0; }
.metode-btn {
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    padding: 14px 8px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    background: transparent;
    color: var(--text-muted);
    font-size: 13px;
    font-weight: 600;
}
.metode-btn:hover, .metode-btn.aktif {
    border-color: var(--fire-orange);
    background: rgba(254,127,66,0.1);
    color: var(--fire-orange);
}
.metode-icon { font-size: 24px; display: block; margin-bottom: 6px; }

.btn-bayar-midtrans {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, var(--fire-red), var(--fire-orange));
    color: white;
    border: none;
    border-radius: var(--radius);
    font-family: var(--font-display);
    font-size: 22px;
    letter-spacing: 2px;
    cursor: pointer;
    margin-top: 8px;
    transition: all 0.3s;
    display: flex; align-items: center; justify-content: center; gap: 10px;
}
.btn-bayar-midtrans:hover { opacity: 0.9; transform: translateY(-2px); }
.btn-bayar-midtrans:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

.sandbox-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: rgba(255,251,151,0.1); border: 1px solid rgba(255,251,151,0.3);
    color: var(--fire-yellow); padding: 6px 14px; border-radius: 100px;
    font-size: 12px; font-weight: 700; letter-spacing: 1px;
    margin-bottom: 20px;
}

.midtrans-info {
    background: rgba(34,197,94,0.08);
    border: 1px solid rgba(34,197,94,0.2);
    border-radius: var(--radius);
    padding: 14px 18px;
    margin-top: 16px;
    font-size: 13px;
    color: #6ee7a0;
    line-height: 1.7;
}
</style>

<div class="pay-wrap">
    <div class="sandbox-badge">🧪 MIDTRANS SANDBOX MODE</div>

    <div class="pay-card">
        <div class="pay-header">
            <div class="pay-header-icon">💳</div>
            <div>
                <div class="pay-header-title">PEMBAYARAN</div>
                <div class="pay-header-sub">Powered by Midtrans Sandbox</div>
            </div>
        </div>

        <div class="pay-body">
            <!-- Detail Pesanan -->
            <h3 style="font-family:var(--font-display);font-size:18px;letter-spacing:1px;margin-bottom:12px;color:var(--text-muted);">DETAIL PESANAN</h3>

            <div class="pay-row"><span class="pay-label">Film</span><span class="pay-val"><?= htmlspecialchars($booking['judul']) ?></span></div>
            <div class="pay-row"><span class="pay-label">Studio</span><span class="pay-val"><?= htmlspecialchars($booking['studio']) ?></span></div>
            <div class="pay-row"><span class="pay-label">Tanggal</span><span class="pay-val"><?= date('d M Y', strtotime($booking['tanggal'])) ?></span></div>
            <div class="pay-row"><span class="pay-label">Jam Tayang</span><span class="pay-val"><?= substr($booking['jam'],0,5) ?> WIB</span></div>
            <div class="pay-row"><span class="pay-label">Kursi</span><span class="pay-val"><?= $kursi_list ?></span></div>
            <div class="pay-row"><span class="pay-label">Kode Booking</span><span class="pay-val" style="font-family:var(--font-mono);color:var(--fire-yellow);font-size:13px;"><?= $booking['kode_booking'] ?></span></div>
            <div class="pay-row"><span class="pay-label">Pemesan</span><span class="pay-val"><?= htmlspecialchars($_SESSION['user_nama']) ?></span></div>

            <div class="pay-total-row">
                <div><div class="pay-total-label">Total Pembayaran</div></div>
                <div class="pay-total-amount"><?= rupiah($booking['total_harga']) ?></div>
            </div>

            <!-- Pilih Metode -->
            <h3 style="font-family:var(--font-display);font-size:18px;letter-spacing:1px;margin:20px 0 12px;color:var(--text-muted);">METODE PEMBAYARAN</h3>

            <div class="metode-grid">
                <div class="metode-btn aktif" onclick="pilihMetode(this,'qris')">
                    <span class="metode-icon">📱</span>QRIS
                </div>
                <div class="metode-btn" onclick="pilihMetode(this,'transfer')">
                    <span class="metode-icon">🏦</span>Transfer Bank
                </div>
                <div class="metode-btn" onclick="pilihMetode(this,'ewallet')">
                    <span class="metode-icon">💚</span>E-Wallet
                </div>
            </div>

            <!-- Tombol bayar Midtrans -->
            <button class="btn-bayar-midtrans" id="btnBayar" onclick="bayarMidtrans()">
                <span>💳</span> BAYAR SEKARANG
            </button>

            <div class="midtrans-info">
                🧪 <strong>Mode Sandbox:</strong> Ini adalah simulasi pembayaran Midtrans. Gunakan kartu test:<br>
                Nomor: <strong>4811 1111 1111 1114</strong> &nbsp;·&nbsp; CVV: <strong>123</strong> &nbsp;·&nbsp; Exp: <strong>01/25</strong> &nbsp;·&nbsp; OTP: <strong>112233</strong>
            </div>
        </div>
    </div>

    <!-- Langsung konfirmasi (fallback jika snap tidak load) -->
    <form method="POST" action="konfirmasi_midtrans.php" id="formKonfirmasi" style="display:none;">
        <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
        <input type="hidden" name="seat_ids" value="<?= htmlspecialchars($seat_ids_raw) ?>">
        <input type="hidden" name="metode" id="inputMetode" value="qris">
        <input type="hidden" name="order_id" value="<?= $order_id ?>">
        <input type="hidden" name="status" id="inputStatus" value="settlement">
    </form>
</div>

<script>
let metodeDipilih = 'qris';

function pilihMetode(el, metode) {
    document.querySelectorAll('.metode-btn').forEach(b => b.classList.remove('aktif'));
    el.classList.add('aktif');
    metodeDipilih = metode;
    document.getElementById('inputMetode').value = metode;
}

function bayarMidtrans() {
    const btn = document.getElementById('btnBayar');
    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span> Memproses...';

    // Simulasi: panggil server untuk dapat snap token
    fetch('get_snap_token.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            booking_id: <?= $booking_id ?>,
            order_id: '<?= $order_id ?>',
            amount: <?= $amount ?>,
            nama: '<?= addslashes($_SESSION['user_nama']) ?>',
            metode: metodeDipilih
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.snap_token && typeof snap !== 'undefined') {
            // Buka popup Midtrans Snap
            snap.pay(data.snap_token, {
                onSuccess: function(result) {
                    document.getElementById('inputStatus').value = 'settlement';
                    document.getElementById('inputMetode').value = result.payment_type || metodeDipilih;
                    document.getElementById('formKonfirmasi').submit();
                },
                onPending: function(result) {
                    alert('Pembayaran pending. Selesaikan sesuai instruksi.');
                },
                onError: function(result) {
                    alert('Pembayaran gagal: ' + result.status_message);
                    btn.disabled = false;
                    btn.innerHTML = '<span>💳</span> BAYAR SEKARANG';
                },
                onClose: function() {
                    btn.disabled = false;
                    btn.innerHTML = '<span>💳</span> BAYAR SEKARANG';
                }
            });
        } else {
            // Fallback: simulasi sukses langsung (sandbox demo)
            simulasiBayar();
        }
    })
    .catch(() => {
        // Jika server belum setting Midtrans, jalankan simulasi
        simulasiBayar();
    });
}

function simulasiBayar() {
    // Tampilkan loading simulasi 2 detik lalu redirect ke konfirmasi
    const btn = document.getElementById('btnBayar');
    btn.innerHTML = '<span>✓</span> PEMBAYARAN BERHASIL!';
    btn.style.background = 'linear-gradient(135deg,#1D9E75,#16a34a)';
    setTimeout(() => {
        document.getElementById('formKonfirmasi').submit();
    }, 1500);
}
</script>

<?php include '../includes/footer.php'; ?>
