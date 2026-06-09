<?php
// views/index.php
// Database connection (PDO)
$dsn  = 'mysql:host=localhost;dbname=cinemabook;charset=utf8mb4';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die(json_encode(['error' => $e->getMessage()]));
}

// Fetch all currently playing films
$stmt = $pdo->query("SELECT * FROM films ORDER BY id DESC");
$films = $stmt->fetchAll();

// ── Auto-detect nama kolom yang benar ──────────────────────
// Cek kolom pertama untuk tahu nama kolom di DB ini
$colMap = [];
if (!empty($films)) {
    $cols = array_keys($films[0]);
    // Judul
    $colMap['title']    = in_array('title', $cols)    ? 'title'
                        : (in_array('judul', $cols)   ? 'judul'   : $cols[1] ?? 'title');
    // Poster
    $colMap['poster']   = in_array('poster_url', $cols)  ? 'poster_url'
                        : (in_array('poster', $cols)     ? 'poster'   : null);
    // Durasi
    $colMap['duration'] = in_array('duration_minutes', $cols) ? 'duration_minutes'
                        : (in_array('duration', $cols)        ? 'duration' : null);
    // Deskripsi/sinopsis
    $colMap['desc']     = in_array('synopsis', $cols)    ? 'synopsis'
                        : (in_array('description', $cols) ? 'description'
                        : (in_array('sinopsis', $cols)    ? 'sinopsis' : null));
}

// Genre badge colors mapping
$genreColors = [
    'Action'   => '#FE7F42',
    'Horror'   => '#c0392b',
    'Comedy'   => '#f1c40f',
    'Drama'    => '#9b59b6',
    'Romance'  => '#e91e8c',
    'Sci-Fi'   => '#00bcd4',
    'Thriller' => '#ff5722',
    'Animation'=> '#4caf50',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evotix.id &mdash; Bioskop Online</title>

    <!-- Google Fonts: Bebas Neue (display) + DM Sans (body) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,700;1,400&display=swap" rel="stylesheet">

    <!-- Phosphor Icons (lightweight icon set) -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js" defer></script>

    <link rel="stylesheet" href="../public/css/style.css">
</head>
<body>

<!-- ═══════════════════ HEADER / NAVBAR ═══════════════════ -->
<header class="navbar" id="mainNav">
    <div class="nav-inner">

        <!-- LOGO -->
        <a href="index.php" class="logo" aria-label="Evotix.id Home">
            <span class="logo-icon">
                <i class="ph-fill ph-film-slate"></i>
            </span>
            <span class="logo-text"><em>Evotix.id</em></span>
        </a>

        <!-- NAV LINKS (desktop) -->
        <nav class="nav-links" role="navigation" aria-label="Main Navigation">
            <a href="index.php" class="nav-link active">Beranda</a>
            <a href="schedule.php" class="nav-link">Jadwal</a>
            <a href="promo.php" class="nav-link">Promo</a>
            <a href="about.php" class="nav-link">Tentang</a>
        </nav>

        <!-- RIGHT ACTIONS -->
        <div class="nav-actions">

            <!-- SEARCH -->
            <div class="search-wrapper" id="searchWrapper">
                <button class="icon-btn" id="searchToggle" aria-label="Cari Film" aria-expanded="false" aria-controls="searchDropdown">
                    <i class="ph ph-magnifying-glass"></i>
                </button>

                <!-- Search Dropdown -->
                <div class="search-dropdown" id="searchDropdown" role="dialog" aria-label="Pencarian Film">
                    <div class="search-input-row">
                        <i class="ph ph-magnifying-glass search-input-icon"></i>
                        <input
                            type="text"
                            id="searchInput"
                            class="search-input"
                            placeholder="Cari judul film..."
                            autocomplete="off"
                            aria-label="Input pencarian film"
                        >
                        <button class="search-close-btn" id="searchClose" aria-label="Tutup pencarian">
                            <i class="ph ph-x"></i>
                        </button>
                    </div>

                    <div class="search-section-label">
                        <i class="ph ph-sparkle"></i>
                        5 Film Terbaru
                    </div>

                    <ul class="search-results" id="searchResults" role="listbox" aria-label="Hasil pencarian">
                        <!-- Populated by search.js -->
                        <li class="search-loading">
                            <span class="loading-dot"></span>
                            <span class="loading-dot"></span>
                            <span class="loading-dot"></span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- PROFILE -->
            <a href="profile.php" class="icon-btn profile-btn" aria-label="Profil Saya">
                <i class="ph ph-user-circle"></i>
            </a>

            <!-- MOBILE HAMBURGER -->
            <button class="icon-btn hamburger" id="hamburger" aria-label="Menu" aria-expanded="false">
                <i class="ph ph-list" id="hamburgerIcon"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Nav Drawer -->
    <div class="mobile-nav" id="mobileNav" role="navigation" aria-label="Mobile Navigation">
        <a href="index.php" class="mobile-link active">Beranda</a>
        <a href="schedule.php" class="mobile-link">Jadwal</a>
        <a href="promo.php" class="mobile-link">Promo</a>
        <a href="about.php" class="mobile-link">Tentang</a>
    </div>
</header>

<!-- ═══════════════════ HERO BANNER ═══════════════════ -->
<section class="hero" aria-label="Banner Utama">
    <div class="hero-bg-glow"></div>
    <div class="hero-content">
        <p class="hero-eyebrow"><i class="ph ph-fire-simple"></i> Sedang Tayang Sekarang</p>
        <h1 class="hero-title">Pengalaman Sinema<br><em>Tak Terlupakan</em></h1>
        <p class="hero-sub">Pesan tiket bioskop favorit kamu dengan mudah &amp; cepat. Kursi terbaik menantimu!</p>
        <a href="#nowPlaying" class="hero-cta">
            <i class="ph ph-popcorn"></i>
            Lihat Semua Film
        </a>
    </div>
    <div class="hero-film-strip" aria-hidden="true">
        <?php for ($i = 0; $i < 8; $i++): ?>
            <div class="strip-cell"></div>
        <?php endfor; ?>
    </div>
</section>

<!-- ═══════════════════ NOW PLAYING ═══════════════════ -->
<main class="main-content" id="nowPlaying">

    <div class="section-header">
        <div class="section-title-wrap">
            <span class="section-badge">Now Playing</span>
            <h2 class="section-title">Sedang Tayang</h2>
        </div>
        <div class="section-divider" aria-hidden="true"></div>
    </div>

    <?php if (empty($films)): ?>
        <div class="empty-state">
            <i class="ph ph-film-strip"></i>
            <p>Belum ada film yang tersedia saat ini.</p>
        </div>
    <?php else: ?>
    <div class="films-grid" role="list" aria-label="Daftar Film Sedang Tayang">

        <?php foreach ($films as $index => $film):
            // Genre badge color
            $genre      = htmlspecialchars($film['genre'] ?? 'Film');
            $badgeColor = $genreColors[$genre] ?? '#FE7F42';

            // Poster: use film's poster_url if available, else placeholder
            $posterCol = $colMap['poster'] ?? null;
            $poster = ($posterCol && !empty($film[$posterCol]))
                ? htmlspecialchars($film[$posterCol])
                : null;

            // Rating
            $rating    = isset($film['rating']) ? floatval($film['rating']) : null;
            $stars     = $rating ? round($rating / 2) : null;
            // Durasi
            $durCol    = $colMap['duration'] ?? null;
            $duration  = ($durCol && !empty($film[$durCol])) ? $film[$durCol] . ' mnt' : null;
            // Judul & desc
            $titleCol  = $colMap['title'] ?? 'title';
            $descCol   = $colMap['desc']  ?? null;
            $filmTitle = htmlspecialchars($film[$titleCol] ?? '—');
            $filmDesc  = ($descCol && !empty($film[$descCol])) ? $film[$descCol] : null;
        ?>

        <article
            class="film-card"
            role="listitem"
            style="--card-delay: <?= $index * 60 ?>ms; cursor: pointer;"
            data-film-id="<?= (int)$film['id'] ?>"
            onclick="window.location.href='detail_film.php?id=<?= (int)$film['id'] ?>'"
        >
            <!-- POSTER -->
            <div class="card-poster-wrap">
                <?php if ($poster): ?>
                    <img
                        src="<?= $poster ?>"
                        alt="Poster <?= $filmTitle ?>"
                        class="card-poster"
                        loading="lazy"
                        onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"
                    >
                    <div class="card-poster-placeholder" aria-hidden="true" style="display:none">
                        <i class="ph ph-film-slate"></i>
                        <span>No Poster</span>
                    </div>
                <?php else: ?>
                    <div class="card-poster-placeholder" aria-hidden="true">
                        <i class="ph ph-film-slate"></i>
                        <span>No Poster</span>
                    </div>
                <?php endif; ?>

                <!-- Genre Badge -->
                <span class="card-genre-badge" style="--badge-color: <?= $badgeColor ?>">
                    <?= $genre ?>
                </span>

                <!-- Hover Overlay -->
                <div class="card-overlay" aria-hidden="true">
                    <i class="ph ph-play-circle card-play-icon"></i>
                </div>
            </div>

            <!-- CARD BODY -->
            <div class="card-body">
                <h3 class="card-title"><?= $filmTitle ?></h3>

                <div class="card-meta">
                    <?php if ($duration): ?>
                    <span class="card-meta-item">
                        <i class="ph ph-clock"></i>
                        <?= htmlspecialchars($duration) ?>
                    </span>
                    <?php endif; ?>

                    <?php if ($stars): ?>
                    <span class="card-meta-item card-rating">
                        <i class="ph-fill ph-star"></i>
                        <?= number_format($rating, 1) ?>
                    </span>
                    <?php endif; ?>
                </div>

                <?php if ($filmDesc): ?>
                <p class="card-desc"><?= htmlspecialchars(mb_substr($filmDesc, 0, 80)) ?>…</p>
                <?php endif; ?>

                <a
                    href="detail_film.php?id=<?= (int)$film['id'] ?>"
                    class="card-btn"
                    aria-label="Lihat detail <?= $filmTitle ?>"
                    onclick="event.stopPropagation()"
                >
                    <i class="ph ph-ticket"></i>
                    Lihat Detail
                </a>
            </div>
        </article>

        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</main>

<!-- ═══════════════════ FOOTER ═══════════════════ -->
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <i class="ph-fill ph-film-slate"></i>
            <span>Evotix.ID</span>
        </div>
        <p class="footer-copy">&copy; <?= date('Y') ?> Evotix.id. Semua hak dilindungi.</p>
    </div>
</footer>

<!-- Overlay backdrop (for search dropdown on mobile) -->
<div class="backdrop" id="backdrop" aria-hidden="true"></div>

<script src="../public/js/search.js"></script>
<script>
// ── Hamburger menu toggle ──
const hamburger   = document.getElementById('hamburger');
const hamburgerIcon = document.getElementById('hamburgerIcon');
const mobileNav   = document.getElementById('mobileNav');

hamburger.addEventListener('click', () => {
    const isOpen = mobileNav.classList.toggle('open');
    hamburger.setAttribute('aria-expanded', isOpen);
    hamburgerIcon.className = isOpen ? 'ph ph-x' : 'ph ph-list';
});

// ── Navbar scroll shrink ──
const navbar = document.getElementById('mainNav');
window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 40);
}, { passive: true });

// ── Film card entrance animation ──
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });

document.querySelectorAll('.film-card').forEach(card => observer.observe(card));
</script>

</body>
</html>