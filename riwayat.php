<?php
// pages/riwayat.php — Riwayat Tiket User
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');
$pageTitle = 'Tiket Saya';

$uid = $_SESSION['user_id'];
$sql = "SELECT b.*, f.judul, s.tanggal, s.jam, s.studio
        FROM bookings b
        JOIN schedules s ON b.schedule_id = s.id
        JOIN films f ON s.film_id = f.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../includes/header.php'; ?>

<div class="admin-wrap">
    <h1 style="font-family:var(--font-display);font-size:40px;letter-spacing:2px;margin-bottom:8px;">
        TIKET <span style="color:var(--fire-orange)">SAYA</span>
    </h1>
    <p style="color:var(--text-muted);margin-bottom:32px;">Halo, <?= htmlspecialchars($_SESSION['user_nama']) ?>! Berikut riwayat pesananmu.</p>

    <?php if (empty($bookings)): ?>
        <div class="empty-state">
            <div class="icon">🎟</div>
            <h3>Belum Ada Tiket</h3>
            <p>Kamu belum pernah memesan tiket. Yuk pesan sekarang!</p>
            <a href="<?= SITE_URL ?>" class="cta-primary" style="display:inline-flex;margin-top:20px;">🎬 Lihat Film</a>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:16px;">
        <?php foreach ($bookings as $b): ?>
            <div style="background:var(--fire-mid);border:1px solid <?= $b['status'] === 'paid' ? 'rgba(254,127,66,0.4)' : 'var(--border)' ?>;border-radius:var(--radius-lg);padding:24px;display:grid;grid-template-columns:1fr auto;gap:16px;align-items:center;">
                <div>
                    <div style="font-family:var(--font-display);font-size:22px;letter-spacing:1px;margin-bottom:6px;"><?= htmlspecialchars($b['judul']) ?></div>
                    <div style="color:var(--text-muted);font-size:13px;margin-bottom:8px;">
                        <?= $b['studio'] ?> &nbsp;·&nbsp;
                        <?= date('d M Y', strtotime($b['tanggal'])) ?> &nbsp;·&nbsp;
                        <?= substr($b['jam'], 0, 5) ?> WIB
                    </div>
                    <div style="font-family:var(--font-mono);font-size:13px;color:var(--fire-yellow);"><?= $b['kode_booking'] ?></div>
                </div>
                <div style="text-align:right;">
                    <?php if ($b['status'] === 'paid'): ?>
                        <span class="status status-paid">✓ LUNAS</span>
                    <?php elseif ($b['status'] === 'pending'): ?>
                        <span class="status status-pending">⏳ PENDING</span>
                    <?php else: ?>
                        <span class="status status-cancelled">✗ BATAL</span>
                    <?php endif; ?>
                    <div style="margin-top:8px;font-weight:700;color:var(--fire-orange);"><?= rupiah($b['total_harga']) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
