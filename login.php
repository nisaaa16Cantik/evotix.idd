<?php
// pages/login.php
require_once '../includes/config.php';
$pageTitle = 'Masuk';

if (isLogin()) redirect(SITE_URL);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['role']      = $user['role'];
            redirect(SITE_URL);
        } else {
            $error = 'Email atau password salah.';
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
        <p class="auth-subtitle">Masuk untuk memesan tiket bioskop</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="nama@email.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Kata Sandi</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-submit">MASUK</button>
        </form>

        <p class="auth-switch">
            Belum punya akun? <a href="register.php">Daftar sekarang</a>
        </p>

        <div style="margin-top:20px;padding:14px;background:rgba(255,251,151,0.08);border:1px solid rgba(255,251,151,0.2);border-radius:8px;">
            <p style="font-size:12px;color:var(--fire-yellow);font-weight:600;margin-bottom:6px;">💡 AKUN DEMO</p>
            <p style="font-size:12px;color:var(--text-muted);">Admin: admin@evotix.id / password</p>
            <p style="font-size:12px;color:var(--text-muted);">User: budi@gmail.com / password</p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
