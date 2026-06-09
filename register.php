<?php
// pages/register.php
require_once '../includes/config.php';
$pageTitle = 'Daftar Akun';

if (isLogin()) redirect(SITE_URL);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = clean($_POST['nama'] ?? '');
    $email    = clean($_POST['email'] ?? '');
    $no_hp    = clean($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirm'] ?? '';

    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cek email sudah terdaftar
        $cek = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $cek->bind_param("s", $email);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = 'Email sudah terdaftar. Gunakan email lain atau masuk.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare("INSERT INTO users (nama, email, password, no_hp) VALUES (?, ?, ?, ?)");
            $ins->bind_param("ssss", $nama, $email, $hash, $no_hp);

            if ($ins->execute()) {
                $success = 'Akun berhasil dibuat! Silakan masuk.';
            } else {
                $error = 'Terjadi kesalahan. Coba lagi.';
            }
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo">
            <span class="logo-evo">EVO</span><span class="logo-tix">TIX</span><span class="logo-dot">.ID</span>
        </div>
        <p class="auth-subtitle">Buat akun gratis dan mulai pesan tiket</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?> <a href="login.php" style="color:inherit;font-weight:700;text-decoration:underline;">Masuk →</a></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" placeholder="Nama kamu" required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="nama@email.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>No. HP (opsional)</label>
                <input type="text" name="no_hp" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min. 6 karakter" required>
            </div>
            <div class="form-group">
                <label>Konfirmasi Password</label>
                <input type="password" name="konfirm" placeholder="Ulangi password" required>
            </div>
            <button type="submit" class="btn-submit">DAFTAR</button>
        </form>

        <p class="auth-switch">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
