<?php
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');
$pageTitle = 'Profil Saya';

$uid = $_SESSION['user_id'];
$msg = ''; $err = '';

// Update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = clean($_POST['nama'] ?? '');
    $no_hp = clean($_POST['no_hp'] ?? '');
    $pw_baru = $_POST['pw_baru'] ?? '';
    $pw_lama = $_POST['pw_lama'] ?? '';

    if (empty($nama)) { $err = 'Nama tidak boleh kosong.'; }
    else {
        if ($pw_baru) {
            $usr = $conn->prepare("SELECT password FROM users WHERE id=?");
            $usr->bind_param("i",$uid); $usr->execute();
            $row = $usr->get_result()->fetch_assoc();
            if (!password_verify($pw_lama, $row['password'])) {
                $err = 'Kata sandi lama salah.';
            } elseif (strlen($pw_baru) < 6) {
                $err = 'Kata sandi baru minimal 6 karakter.';
            } else {
                $hash = password_hash($pw_baru, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE users SET nama=?, no_hp=?, password=? WHERE id=?");
                $upd->bind_param("sssi",$nama,$no_hp,$hash,$uid);
                $upd->execute();
                $_SESSION['user_nama'] = $nama;
                $msg = 'Profil dan kata sandi berhasil diperbarui!';
            }
        } else {
            $upd = $conn->prepare("UPDATE users SET nama=?, no_hp=? WHERE id=?");
            $upd->bind_param("ssi",$nama,$no_hp,$uid);
            $upd->execute();
            $_SESSION['user_nama'] = $nama;
            $msg = 'Profil berhasil diperbarui!';
        }
    }
}

// Ambil data user
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$uid); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Statistik
$total_booking = $conn->query("SELECT COUNT(*) as n FROM bookings WHERE user_id=$uid AND status='paid'")->fetch_assoc()['n'];
$total_spend   = $conn->query("SELECT COALESCE(SUM(total_harga),0) as n FROM bookings WHERE user_id=$uid AND status='paid'")->fetch_assoc()['n'];

// Riwayat terbaru
$riwayat = $conn->query("SELECT b.*, f.judul, s.tanggal, s.jam FROM bookings b JOIN schedules s ON b.schedule_id=s.id JOIN films f ON s.film_id=f.id WHERE b.user_id=$uid ORDER BY b.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../includes/header.php'; ?>

<div class="section" style="max-width:800px;">
    <h1 style="font-family:var(--font-display);font-size:44px;letter-spacing:3px;margin-bottom:28px;">
        PROFIL <span style="color:var(--fire-orange)">SAYA</span>
    </h1>

    <?php if($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

    <!-- Stat cards -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:28px;">
        <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;text-align:center;">
            <div style="font-family:var(--font-display);font-size:40px;color:var(--fire-orange);"><?= $total_booking ?></div>
            <div style="font-size:13px;color:var(--text-muted);margin-top:4px;">🎟 Tiket Dibeli</div>
        </div>
        <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;text-align:center;">
            <div style="font-family:var(--font-display);font-size:28px;color:var(--fire-orange);"><?= rupiah($total_spend) ?></div>
            <div style="font-size:13px;color:var(--text-muted);margin-top:4px;">💰 Total Pengeluaran</div>
        </div>
    </div>

    <!-- Form profil -->
    <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;margin-bottom:24px;">
        <h2 style="font-family:var(--font-display);font-size:22px;letter-spacing:1px;margin-bottom:20px;">✏️ Edit Profil</h2>
        <form method="POST">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
                </div>
                <div class="form-group">
                    <label>No. HP</label>
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled style="opacity:0.5;cursor:not-allowed;">
            </div>
            <hr style="border-color:var(--border);margin:20px 0;">
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px;">Isi hanya jika ingin ganti kata sandi:</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label>Kata Sandi Lama</label>
                    <input type="password" name="pw_lama" placeholder="••••••••">
                </div>
                <div class="form-group">
                    <label>Kata Sandi Baru</label>
                    <input type="password" name="pw_baru" placeholder="Min. 6 karakter">
                </div>
            </div>
            <button type="submit" class="btn-submit" style="max-width:200px;padding:12px;margin-top:8px;">SIMPAN</button>
        </form>
    </div>

    <!-- Riwayat terbaru -->
    <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h2 style="font-family:var(--font-display);font-size:22px;letter-spacing:1px;">🎟 Riwayat Tiket</h2>
            <a href="riwayat.php" style="font-size:13px;color:var(--fire-orange);">Lihat Semua →</a>
        </div>
        <?php if(empty($riwayat)): ?>
            <p style="color:var(--text-muted);text-align:center;padding:20px;">Belum ada riwayat pembelian.</p>
        <?php else: ?>
        <?php foreach($riwayat as $b): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid rgba(254,127,66,0.08);">
            <div>
                <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($b['judul']) ?></div>
                <div style="font-size:12px;color:var(--text-muted);margin-top:2px;"><?= date('d M Y',strtotime($b['tanggal'])) ?> · <?= substr($b['jam'],0,5) ?></div>
                <div style="font-family:var(--font-mono);font-size:11px;color:var(--fire-yellow);margin-top:2px;"><?= $b['kode_booking'] ?></div>
            </div>
            <div style="text-align:right;">
                <span class="status status-<?= $b['status'] ?>"><?= strtoupper($b['status']) ?></span>
                <div style="font-size:13px;color:var(--fire-orange);font-weight:700;margin-top:4px;"><?= rupiah($b['total_harga']) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
