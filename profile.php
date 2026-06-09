<?php
session_start();

// ─── Auth Guard ───────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// ─── DB Connection ────────────────────────────────────────────────────────────
require_once __DIR__ . '/../config/database.php'; // adjust path as needed
// Expected: $pdo = new PDO(...) with PDO::ERRMODE_EXCEPTION

$userId = (int) $_SESSION['user_id'];

// ─── Fetch User Profile ───────────────────────────────────────────────────────
$stmtUser = $pdo->prepare("
    SELECT id, full_name, email, role, created_at
    FROM users
    WHERE id = :user_id
    LIMIT 1
");
$stmtUser->execute([':user_id' => $userId]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: ../login.php');
    exit;
}

// ─── Fetch Purchase History ───────────────────────────────────────────────────
// Each transaction may have multiple bookings (seats), we aggregate them.
$stmtTx = $pdo->prepare("
    SELECT
        t.id            AS transaction_id,
        t.total_price,
        t.status,
        t.created_at    AS booked_at,
        f.title         AS film_title,
        f.poster_url,
        s.show_time,
        st.name         AS studio_name,
        GROUP_CONCAT(se.seat_code ORDER BY se.seat_code SEPARATOR ', ') AS seats
    FROM transactions t
    JOIN bookings      b  ON b.transaction_id = t.id
    JOIN schedules     s  ON b.schedule_id    = s.id
    JOIN films         f  ON s.film_id        = f.id
    JOIN studios       st ON s.studio_id      = st.id
    JOIN seats         se ON b.seat_id        = se.id
    WHERE t.user_id = :user_id
    GROUP BY
        t.id, t.total_price, t.status, t.created_at,
        f.title, f.poster_url, s.show_time, st.name
    ORDER BY t.created_at DESC
");
$stmtTx->execute([':user_id' => $userId]);
$transactions = $stmtTx->fetchAll(PDO::FETCH_ASSOC);

// ─── Summary Stats ────────────────────────────────────────────────────────────
$totalTickets = 0;
$totalSpent   = 0;
foreach ($transactions as $tx) {
    if ($tx['status'] === 'success') {
        $seatCount     = $tx['seats'] ? substr_count($tx['seats'], ',') + 1 : 0;
        $totalTickets += $seatCount;
        $totalSpent   += $tx['total_price'];
    }
}
$successCount = count(array_filter($transactions, fn($t) => $t['status'] === 'success'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya — CineBlaze</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../public/css/profile.css">
</head>
<body>

<!-- ░░░ EMBER PARTICLES CANVAS ░░░ -->
<canvas id="emberCanvas"></canvas>

<!-- ░░░ NAVBAR MINIMAL ░░░ -->
<nav class="topbar">
    <a href="../index.php" class="topbar__logo">CINE<span>BLAZE</span></a>
    <div class="topbar__right">
        <span class="topbar__greeting">Halo, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></span>
        <a href="../logout.php" class="topbar__logout">Keluar</a>
    </div>
</nav>

<!-- ░░░ MAIN LAYOUT ░░░ -->
<main class="profile-layout">

    <!-- ═══ LEFT COLUMN: PROFILE CARD ═══ -->
    <aside class="profile-aside">

        <!-- Avatar -->
        <div class="avatar-wrap">
            <div class="avatar-ring">
                <div class="avatar-inner">
                    <span class="avatar-initials">
                        <?= strtoupper(mb_substr($user['full_name'], 0, 1)) ?>
                    </span>
                </div>
            </div>
            <div class="avatar-glow"></div>
        </div>

        <!-- Identity -->
        <h1 class="profile__name"><?= htmlspecialchars($user['full_name']) ?></h1>
        <p class="profile__email"><?= htmlspecialchars($user['email']) ?></p>

        <span class="profile__badge profile__badge--<?= htmlspecialchars(strtolower($user['role'])) ?>">
            <?= htmlspecialchars(ucfirst($user['role'])) ?>
        </span>

        <div class="divider"></div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-card__value"><?= count($transactions) ?></span>
                <span class="stat-card__label">Total Transaksi</span>
            </div>
            <div class="stat-card">
                <span class="stat-card__value"><?= $successCount ?></span>
                <span class="stat-card__label">Berhasil</span>
            </div>
            <div class="stat-card stat-card--wide">
                <span class="stat-card__value"><?= $totalTickets ?></span>
                <span class="stat-card__label">Tiket Dibeli</span>
            </div>
            <div class="stat-card stat-card--wide">
                <span class="stat-card__value stat-card__value--small">
                    Rp <?= number_format($totalSpent, 0, ',', '.') ?>
                </span>
                <span class="stat-card__label">Total Pengeluaran</span>
            </div>
        </div>

        <div class="divider"></div>

        <p class="profile__since">
            Bergabung sejak <strong><?= date('d M Y', strtotime($user['created_at'])) ?></strong>
        </p>

    </aside>

    <!-- ═══ RIGHT COLUMN: PURCHASE HISTORY ═══ -->
    <section class="history-section">

        <div class="history-header">
            <h2 class="history-header__title">Riwayat <span>Pembelian</span></h2>
            <p class="history-header__sub"><?= count($transactions) ?> transaksi ditemukan</p>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="empty-state">
                <div class="empty-state__icon">🎬</div>
                <p>Belum ada riwayat pembelian.</p>
                <a href="../index.php" class="btn btn--primary">Jelajahi Film</a>
            </div>
        <?php else: ?>

        <div class="tx-list">
            <?php foreach ($transactions as $tx):
                $statusClass = match($tx['status']) {
                    'success'           => 'success',
                    'pending'           => 'pending',
                    default             => 'failed',
                };
                $statusLabel = match($tx['status']) {
                    'success'           => 'Berhasil',
                    'pending'           => 'Menunggu Pembayaran',
                    'failed'            => 'Gagal',
                    'expired'           => 'Kedaluwarsa',
                    default             => ucfirst($tx['status']),
                };
                $showTime = new DateTime($tx['show_time']);
            ?>
            <article class="tx-card tx-card--<?= $statusClass ?>">

                <!-- Stripe accent -->
                <div class="tx-card__stripe"></div>

                <!-- Film Info -->
                <div class="tx-card__main">
                    <div class="tx-card__film">
                        <?php if (!empty($tx['poster_url'])): ?>
                            <img
                                src="<?= htmlspecialchars($tx['poster_url']) ?>"
                                alt="<?= htmlspecialchars($tx['film_title']) ?>"
                                class="tx-card__poster"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="tx-card__poster tx-card__poster--placeholder">🎥</div>
                        <?php endif; ?>

                        <div class="tx-card__film-info">
                            <h3 class="tx-card__film-title"><?= htmlspecialchars($tx['film_title']) ?></h3>
                            <p class="tx-card__meta">
                                <span class="meta-icon">🕐</span>
                                <?= $showTime->format('d M Y, H:i') ?> WIB
                            </p>
                            <p class="tx-card__meta">
                                <span class="meta-icon">🎭</span>
                                Studio <?= htmlspecialchars($tx['studio_name']) ?>
                            </p>
                            <p class="tx-card__meta">
                                <span class="meta-icon">💺</span>
                                Kursi: <strong><?= htmlspecialchars($tx['seats'] ?? '-') ?></strong>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Right Panel -->
                <div class="tx-card__aside">
                    <div class="tx-card__status-wrap">
                        <span class="status-badge status-badge--<?= $statusClass ?>">
                            <?= $statusLabel ?>
                        </span>
                    </div>

                    <div class="tx-card__price">
                        Rp <?= number_format($tx['total_price'], 0, ',', '.') ?>
                    </div>

                    <div class="tx-card__date">
                        #<?= str_pad($tx['transaction_id'], 6, '0', STR_PAD_LEFT) ?>
                        &nbsp;·&nbsp;
                        <?= (new DateTime($tx['booked_at']))->format('d/m/Y') ?>
                    </div>

                    <?php if ($tx['status'] === 'success'): ?>
                        <a
                            href="../eticket.php?tid=<?= (int)$tx['transaction_id'] ?>"
                            class="btn btn--ticket"
                            target="_blank"
                        >
                            🎟 Lihat E-Ticket
                        </a>
                    <?php else: ?>
                        <button class="btn btn--ticket btn--disabled" disabled>
                            🎟 Lihat E-Ticket
                        </button>
                    <?php endif; ?>
                </div>

            </article>
            <?php endforeach; ?>
        </div>

        <?php endif; ?>
    </section>

</main>

<!-- ░░░ EMBER PARTICLE SCRIPT ░░░ -->
<script>
(function () {
    const canvas = document.getElementById('emberCanvas');
    const ctx    = canvas.getContext('2d');
    let W, H, embers = [];

    function resize() {
        W = canvas.width  = window.innerWidth;
        H = canvas.height = window.innerHeight;
    }
    resize();
    window.addEventListener('resize', resize);

    function rnd(a, b) { return a + Math.random() * (b - a); }

    class Ember {
        constructor() { this.reset(); }
        reset() {
            this.x  = rnd(0, W);
            this.y  = H + rnd(0, 40);
            this.r  = rnd(1, 3.5);
            this.vx = rnd(-0.4, 0.4);
            this.vy = rnd(-0.6, -1.6);
            this.life = 1;
            this.decay = rnd(0.003, 0.007);
            this.hue = rnd(15, 45);
        }
        update() {
            this.x    += this.vx;
            this.y    += this.vy;
            this.life -= this.decay;
            if (this.life <= 0 || this.y < -10) this.reset();
        }
        draw() {
            ctx.save();
            ctx.globalAlpha = this.life * 0.55;
            ctx.shadowBlur  = 8;
            ctx.shadowColor = `hsl(${this.hue},100%,60%)`;
            ctx.fillStyle   = `hsl(${this.hue},100%,65%)`;
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.r, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }
    }

    for (let i = 0; i < 80; i++) {
        const e = new Ember();
        e.y = rnd(0, H); // distribute on load
        embers.push(e);
    }

    function loop() {
        ctx.clearRect(0, 0, W, H);
        embers.forEach(e => { e.update(); e.draw(); });
        requestAnimationFrame(loop);
    }
    loop();
})();
</script>

</body>
</html>