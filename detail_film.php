<?php

session_start();

// ── Koneksi ─────────────────────────────────────────────────
$dsn  = 'mysql:host=localhost;dbname=cinemabook;charset=utf8mb4';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:2rem;background:#2A1617;color:#FFFB97;"><h2>❌ Koneksi DB Gagal</h2><p>' . htmlspecialchars($e->getMessage()) . '</p></div>');
}

// ── Validasi ID ──────────────────────────────────────────────
$film_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$error   = null;
$film    = null;

// $schedules = struktur:
// [
//   'YYYY-MM-DD' => [
//       'label'   => 'Sen 9 Jun',
//       'is_today'=> true/false,
//       'studios' => [
//           studio_id => [
//               'studio_name' => '...',
//               'capacity'    => 120,
//               'times'       => [ [...], ... ]
//           ]
//       ]
//   ]
// ]
$schedules  = [];
$date_list  = [];   // urutan tanggal untuk tab

if (!$film_id || $film_id <= 0) {
    $error = "ID film tidak valid atau tidak ditemukan.";
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT id, title, genre, duration_minutes, age_rating,
                   synopsis, poster_url, trailer_url
            FROM films
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $film_id]);
        $film = $stmt->fetch();

        if (!$film) {
            $error = "Film tidak ditemukan.";
        } else {
            try {
                // Ambil semua jadwal film ini (dari hari ini ke depan)
                // Diurutkan: tanggal ASC, studio ASC, jam ASC
                $stmt2 = $pdo->prepare("
                    SELECT
                        s.id         AS schedule_id,
                        s.show_date,
                        s.show_time,
                        s.price,
                        st.id        AS studio_id,
                        st.name      AS studio_name,
                        st.capacity
                    FROM schedules s
                    JOIN studios st ON s.studio_id = st.id
                    WHERE s.film_id  = :id
                      AND s.show_date >= CURDATE()
                    ORDER BY s.show_date ASC, st.name ASC, s.show_time ASC
                ");
                $stmt2->execute([':id' => $film_id]);

                $today = date('Y-m-d');

                foreach ($stmt2->fetchAll() as $row) {
                    $d   = $row['show_date'];   // 'YYYY-MM-DD'
                    $sid = $row['studio_id'];

                    // Inisialisasi tanggal baru
                    if (!isset($schedules[$d])) {
                        $schedules[$d] = [
                            'label'    => fmt_date_tab($d),
                            'is_today' => ($d === $today),
                            'studios'  => [],
                        ];
                        $date_list[] = $d;
                    }

                    // Inisialisasi studio baru di tanggal ini
                    if (!isset($schedules[$d]['studios'][$sid])) {
                        $schedules[$d]['studios'][$sid] = [
                            'studio_name' => $row['studio_name'],
                            'capacity'    => $row['capacity'],
                            'times'       => [],
                        ];
                    }

                    // Tambahkan jam tayang
                    $schedules[$d]['studios'][$sid]['times'][] = [
                        'schedule_id' => $row['schedule_id'],
                        'show_time'   => $row['show_time'],
                        'show_date'   => $row['show_date'],
                        'price'       => $row['price'],
                    ];
                }
            } catch (PDOException $e2) {
                $schedules = [];
            }
        }
    } catch (PDOException $e) {
        $error = "Error DB: " . $e->getMessage();
    }
}

// ── Helpers ──────────────────────────────────────────────────
function fmt_dur(int $m): string {
    $h = intdiv($m, 60); $mn = $m % 60;
    return ($h ? "{$h} jam " : '') . ($mn ? "{$mn} menit" : '');
}
function fmt_price(float $p): string {
    return 'Rp ' . number_format($p, 0, ',', '.');
}
function fmt_time(string $t): string { return substr($t, 0, 5); }

/** Format tanggal untuk TAB (contoh: "8\nJun" dan "TODAY") */
function fmt_date_tab(string $d): array {
    $ts      = strtotime($d);
    $days_id = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
    $mon_id  = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return [
        'day_name' => $days_id[date('w', $ts)],   // "Sen"
        'day_num'  => date('j', $ts),              // "8"
        'month'    => $mon_id[(int)date('n', $ts)],// "Jun"
    ];
}

/** Format tanggal panjang untuk label pilihan */
function fmt_date_long(string $d): string {
    $ts      = strtotime($d);
    $days_id = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $mon_id  = ['','Januari','Februari','Maret','April','Mei','Juni',
                'Juli','Agustus','September','Oktober','November','Desember'];
    return $days_id[date('w',$ts)].', '.date('j',$ts).' '.$mon_id[(int)date('n',$ts)].' '.date('Y',$ts);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?= $film ? htmlspecialchars($film['title']).' — Evotix.id' : 'Film Tidak Ditemukan' ?></title>

<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet"/>
<script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js" defer></script>

<style>
/* ── Reset ── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#2A1617;--card:#7A4B47;--card2:#5C3534;
  --yellow:#FFFB97;--orange:#FE7F42;--orange-dk:#D95E1E;
  --white:#fff;--gray-lt:#D9C8C8;--gray:#9C7E7E;
  --r-sm:8px;--r-md:14px;--r-lg:20px;
  --shadow:0 8px 32px rgba(0,0,0,.45);
  --tr:.22s ease;
}
html{scroll-behavior:smooth}
body{background:var(--bg);color:var(--white);font-family:'DM Sans',sans-serif;min-height:100vh;line-height:1.6}
a{color:inherit;text-decoration:none}
img{display:block;max-width:100%}

/* ── Navbar ── */
.navbar{
  position:sticky;top:0;z-index:100;
  display:flex;align-items:center;justify-content:space-between;
  padding:0 clamp(1rem,5vw,3rem);height:64px;
  background:rgba(42,22,23,.9);backdrop-filter:blur(12px);
  border-bottom:1px solid rgba(254,127,66,.25);
}
.nav-logo{font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:.06em;color:var(--yellow)}
.nav-links{display:flex;align-items:center;gap:1.5rem}
.nav-links a{font-size:.9rem;font-weight:500;color:var(--gray-lt);transition:color var(--tr)}
.nav-links a:hover{color:var(--yellow)}
.btn-nav-login,.btn-nav-logout{
  padding:.4rem 1.1rem;border-radius:50px;font-weight:700!important;
  background:var(--orange);color:var(--bg)!important;
  transition:background var(--tr)
}
.btn-nav-login:hover,.btn-nav-logout:hover{background:var(--orange-dk)}

/* ── Back link ── */
.back-link{
  display:inline-flex;align-items:center;gap:.4rem;
  margin:1.5rem clamp(1rem,4vw,2.5rem) 0;
  color:var(--gray-lt);font-size:.9rem;font-weight:500;
  transition:color var(--tr);width:fit-content
}
.back-link:hover{color:var(--yellow)}

/* ── Page wrapper ── */
.page-wrapper{max-width:1200px;margin:0 auto;padding:1.5rem clamp(1rem,4vw,2.5rem) 7rem}

/* ── Error state ── */
.error-state{
  display:flex;flex-direction:column;align-items:center;
  justify-content:center;gap:1rem;min-height:60vh;text-align:center
}
.error-icon{font-size:4rem}
.error-state h2{font-family:'Bebas Neue',sans-serif;font-size:2.5rem;color:var(--yellow);letter-spacing:.06em}
.error-state p{color:var(--gray-lt);font-size:1.05rem}

/* ── Btn primary ── */
.btn-primary{
  display:inline-flex;align-items:center;gap:.45rem;
  padding:.7rem 1.8rem;border-radius:50px;
  font-family:'DM Sans',sans-serif;font-weight:700;font-size:.95rem;
  background:var(--orange);color:var(--bg);border:none;cursor:pointer;
  transition:background var(--tr),transform var(--tr),box-shadow var(--tr);
  box-shadow:0 4px 16px rgba(254,127,66,.35);white-space:nowrap
}
.btn-primary:hover{background:var(--orange-dk);transform:translateY(-2px);box-shadow:0 8px 24px rgba(254,127,66,.5)}
.btn-primary[aria-disabled="true"]{
  background:var(--card2);color:var(--gray);
  box-shadow:none;cursor:not-allowed;pointer-events:none;transform:none
}

/* ── Detail card ── */
.detail-card{
  display:grid;grid-template-columns:280px 1fr;gap:2.5rem;
  background:var(--card);border-radius:var(--r-lg);
  padding:2rem;box-shadow:var(--shadow);
  position:relative;overflow:hidden;margin-bottom:2.5rem
}
.detail-card::before{
  content:'';position:absolute;top:-60px;right:-60px;
  width:260px;height:260px;
  background:radial-gradient(circle,rgba(254,127,66,.2) 0%,transparent 70%);
  pointer-events:none
}
.poster-wrapper{position:relative;align-self:flex-start}
.poster-img{
  width:100%;border-radius:var(--r-md);
  box-shadow:0 12px 40px rgba(0,0,0,.6);
  aspect-ratio:2/3;object-fit:cover
}
.poster-placeholder{
  width:100%;aspect-ratio:2/3;background:var(--card2);
  border-radius:var(--r-md);display:flex;flex-direction:column;
  align-items:center;justify-content:center;gap:.5rem;
  color:var(--gray);font-size:.9rem
}
.poster-placeholder i{font-size:3rem}
.age-badge{
  position:absolute;bottom:10px;left:10px;
  background:var(--orange);color:var(--bg);
  font-weight:700;font-size:.78rem;
  padding:.25rem .65rem;border-radius:6px;letter-spacing:.05em
}
.film-info{display:flex;flex-direction:column;gap:1.2rem;min-width:0}
.genre-tag{
  display:inline-flex;align-items:center;
  background:rgba(255,251,151,.12);border:1px solid rgba(255,251,151,.25);
  color:var(--yellow);font-size:.75rem;font-weight:700;
  padding:.3rem .85rem;border-radius:50px;
  letter-spacing:.06em;text-transform:uppercase;width:fit-content
}
.film-title{
  font-family:'Bebas Neue',sans-serif;
  font-size:clamp(1.8rem,4vw,2.8rem);
  color:var(--yellow);line-height:1.05;letter-spacing:.04em
}
.meta-grid{display:flex;flex-wrap:wrap;gap:.75rem}
.meta-item{
  display:flex;align-items:center;gap:.6rem;
  background:rgba(42,22,23,.5);border-radius:var(--r-sm);padding:.6rem 1rem
}
.meta-icon{font-size:1.1rem}
.meta-item div{display:flex;flex-direction:column;line-height:1.3}
.meta-label{font-size:.68rem;font-weight:700;color:var(--gray);text-transform:uppercase;letter-spacing:.06em}
.meta-value{font-size:.9rem;font-weight:700;color:var(--white)}
.rating-val{color:var(--orange)!important}
.synopsis-label,.trailer-label{
  font-size:.75rem;font-weight:700;text-transform:uppercase;
  letter-spacing:.08em;color:var(--yellow);margin-bottom:.5rem
}
.synopsis-text{color:var(--gray-lt);font-size:.92rem;line-height:1.75}
.trailer-frame-wrapper{
  position:relative;padding-bottom:56.25%;height:0;
  border-radius:var(--r-md);overflow:hidden;box-shadow:var(--shadow)
}
.trailer-frame-wrapper iframe{
  position:absolute;inset:0;width:100%;height:100%;border-radius:var(--r-md)
}
.trailer-placeholder{
  display:flex;flex-direction:column;align-items:center;
  justify-content:center;gap:.75rem;height:160px;
  background:var(--card2);border-radius:var(--r-md);
  color:var(--gray);border:2px dashed var(--gray)
}
.play-icon{
  width:48px;height:48px;border-radius:50%;
  background:rgba(254,127,66,.15);border:2px solid var(--orange);
  color:var(--orange);display:flex;align-items:center;justify-content:center;font-size:1.2rem
}

/* ── Schedule section ── */
.section-title{
  font-family:'Bebas Neue',sans-serif;font-size:1.8rem;
  letter-spacing:.05em;color:var(--yellow)
}
.section-sub{color:var(--gray-lt);font-size:.88rem;margin-top:.2rem;margin-bottom:1.25rem}
.no-schedule{
  text-align:center;padding:3rem;background:var(--card);
  border-radius:var(--r-lg);color:var(--gray-lt)
}
.no-schedule span{font-size:2.5rem;display:block;margin-bottom:.5rem}

/* ── DATE TAB BAR ── */
.date-tabs-wrapper{
  margin-bottom:1.5rem;
}
.date-tabs-label{
  font-size:.72rem;font-weight:700;text-transform:uppercase;
  letter-spacing:.08em;color:var(--gray);margin-bottom:.75rem
}
.date-tabs{
  display:flex;gap:.6rem;
  overflow-x:auto;
  padding-bottom:.5rem;
  /* Sembunyikan scrollbar tapi tetap bisa scroll */
  scrollbar-width:none;
}
.date-tabs::-webkit-scrollbar{display:none}

.date-tab{
  flex-shrink:0;
  display:flex;flex-direction:column;align-items:center;
  min-width:64px;padding:.6rem .9rem;
  border-radius:var(--r-md);
  background:var(--card2);
  border:2px solid transparent;
  cursor:pointer;
  transition:background var(--tr),border-color var(--tr),transform var(--tr);
  color:var(--gray-lt);
  user-select:none;
}
.date-tab:hover{
  background:rgba(254,127,66,.15);
  border-color:rgba(254,127,66,.4);
  color:var(--white);
}
.date-tab.active{
  background:var(--orange);
  border-color:var(--orange);
  color:var(--bg);
  transform:translateY(-2px);
  box-shadow:0 6px 20px rgba(254,127,66,.45);
}
.date-tab .tab-day-name{
  font-size:.62rem;font-weight:700;
  text-transform:uppercase;letter-spacing:.06em;
  line-height:1;margin-bottom:.2rem;opacity:.8;
}
.date-tab.active .tab-day-name{opacity:1}
.date-tab .tab-day-num{
  font-family:'Bebas Neue',sans-serif;
  font-size:1.5rem;line-height:1;letter-spacing:.03em;
}
.date-tab .tab-month{
  font-size:.62rem;font-weight:700;
  text-transform:uppercase;letter-spacing:.06em;
  line-height:1;margin-top:.15rem;
}
.date-tab .tab-today-badge{
  margin-top:.3rem;
  font-size:.55rem;font-weight:800;
  text-transform:uppercase;letter-spacing:.08em;
  background:rgba(42,22,23,.35);
  padding:.1rem .4rem;border-radius:4px;
}
.date-tab.active .tab-today-badge{
  background:rgba(42,22,23,.4);
}

/* ── Panel tanggal (konten jadwal per tanggal) ── */
.date-panel{display:none}
.date-panel.active{display:block}

/* ── Selection bar ── */
.selection-bar{
  display:flex;align-items:center;justify-content:space-between;gap:1rem;
  background:linear-gradient(135deg,rgba(254,127,66,.15),rgba(255,251,151,.08));
  border:1px solid rgba(254,127,66,.4);border-radius:var(--r-md);
  padding:1rem 1.5rem;margin-bottom:1.5rem;
  opacity:0;transform:translateY(-8px);
  transition:opacity .3s,transform .3s;pointer-events:none
}
.selection-bar.visible{opacity:1;transform:translateY(0);pointer-events:all}
.selection-info{display:flex;align-items:center;gap:.85rem}
.sel-icon{font-size:1.4rem}
.sel-label{display:block;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--gray)}
.sel-detail{display:block;font-weight:700;color:var(--yellow);font-size:.95rem}

/* ── Studios ── */
.studios-grid{display:flex;flex-direction:column;gap:1.25rem}
.studio-card{
  background:var(--card);border-radius:var(--r-lg);padding:1.5rem;
  box-shadow:var(--shadow);border:1px solid rgba(255,255,255,.06);
  transition:border-color var(--tr)
}
.studio-card:hover{border-color:rgba(254,127,66,.3)}
.studio-header{
  display:flex;align-items:center;justify-content:space-between;
  flex-wrap:wrap;gap:.5rem;margin-bottom:1.25rem;
  padding-bottom:1rem;border-bottom:1px solid rgba(255,255,255,.08)
}
.studio-name-wrap{display:flex;align-items:center;gap:.5rem}
.studio-icon{font-size:1.1rem}
.studio-name{font-family:'Bebas Neue',sans-serif;font-size:1.25rem;letter-spacing:.05em;color:var(--yellow)}
.studio-capacity{font-size:.75rem;color:var(--gray);font-weight:600}

/* ── Time buttons ── */
.times-grid{display:flex;flex-wrap:wrap;gap:.75rem}
.time-btn{
  display:flex;flex-direction:column;align-items:center;gap:.15rem;
  padding:.7rem 1.1rem;border-radius:var(--r-md);min-width:88px;
  background:var(--card2);border:2px solid transparent;
  color:var(--white);cursor:pointer;text-align:center;
  transition:background var(--tr),border-color var(--tr),transform var(--tr),box-shadow var(--tr)
}
.time-btn:hover{background:rgba(254,127,66,.18);border-color:var(--orange);transform:translateY(-2px)}
.time-btn.active{
  background:var(--orange);border-color:var(--orange);color:var(--bg);
  box-shadow:0 6px 20px rgba(254,127,66,.5);transform:translateY(-2px)
}
.time-label{font-family:'Bebas Neue',sans-serif;font-size:1.25rem;letter-spacing:.05em;line-height:1}
.time-price{font-size:.7rem;font-weight:700;margin-top:.1rem}

/* ── Sticky footer ── */
.booking-footer{
  position:fixed;bottom:0;left:0;right:0;z-index:50;
  background:rgba(42,22,23,.94);backdrop-filter:blur(14px);
  border-top:1px solid rgba(254,127,66,.3);
  padding:1rem clamp(1rem,5vw,2.5rem);
  transform:translateY(100%);transition:transform .35s cubic-bezier(.25,.46,.45,.94)
}
.booking-footer.visible{transform:translateY(0)}
.booking-footer-inner{
  max-width:1200px;margin:0 auto;
  display:flex;align-items:center;justify-content:space-between;gap:1rem
}
.footer-hint{color:var(--gray-lt);font-size:.88rem}
.footer-selected-text{color:var(--yellow);font-weight:700;font-size:.92rem}
.footer-price{color:var(--orange);font-weight:800;font-size:1.05rem}
.btn-book-main{font-size:1rem;padding:.85rem 2.2rem;flex-shrink:0}

/* ── Site footer ── */
.site-footer{
  text-align:center;padding:1.5rem;color:var(--gray);
  font-size:.82rem;border-top:1px solid rgba(255,255,255,.06);margin-top:4rem
}

/* ── Responsive ── */
@media(max-width:768px){
  .detail-card{grid-template-columns:1fr;gap:1.5rem;padding:1.25rem}
  .poster-wrapper{max-width:200px;margin:0 auto}
  .selection-bar{flex-direction:column;align-items:flex-start}
  .booking-footer-inner{flex-direction:column;align-items:stretch;gap:.75rem}
  .btn-book-main{width:100%;justify-content:center}
  .date-tab{min-width:56px;padding:.5rem .7rem}
  .date-tab .tab-day-num{font-size:1.3rem}
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <a href="index.php" class="nav-logo">🎬 Evotix.id</a>
  <div class="nav-links">
    <a href="index.php">Beranda</a>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="riwayat.php">Riwayat</a>
      <a href="logout.php" class="btn-nav-logout">Logout</a>
    <?php else: ?>
      <a href="login.php" class="btn-nav-login">Login</a>
    <?php endif; ?>
  </div>
</nav>

<a href="index.php" class="back-link">← Kembali ke Beranda</a>

<main class="page-wrapper">

<?php if ($error): ?>
<section class="error-state">
  <div class="error-icon">🎞️</div>
  <h2>Oops!</h2>
  <p><?= htmlspecialchars($error) ?></p>
  <a href="index.php" class="btn-primary" style="margin-top:1rem">← Kembali ke Beranda</a>
</section>

<?php else: ?>

<!-- ── DETAIL FILM ── -->
<section class="detail-card">
  <div class="poster-wrapper">
    <?php if (!empty($film['poster_url'])): ?>
      <img
        src="<?= htmlspecialchars($film['poster_url']) ?>"
        alt="Poster <?= htmlspecialchars($film['title']) ?>"
        class="poster-img"
        onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"
      />
      <div class="poster-placeholder" style="display:none">
        <i class="ph ph-film-slate"></i><span>No Poster</span>
      </div>
    <?php else: ?>
      <div class="poster-placeholder">
        <i class="ph ph-film-slate"></i><span>No Poster</span>
      </div>
    <?php endif; ?>
    <div class="age-badge"><?= htmlspecialchars($film['age_rating'] ?? 'SU') ?></div>
  </div>

  <div class="film-info">
    <div class="genre-tag"><?= htmlspecialchars($film['genre'] ?? 'Film') ?></div>
    <h1 class="film-title"><?= htmlspecialchars($film['title']) ?></h1>

    <div class="meta-grid">
      <div class="meta-item">
        <span class="meta-icon">⏱️</span>
        <div>
          <span class="meta-label">Durasi</span>
          <span class="meta-value"><?= fmt_dur((int)($film['duration_minutes'] ?? 0)) ?></span>
        </div>
      </div>
      <div class="meta-item">
        <span class="meta-icon">🎭</span>
        <div>
          <span class="meta-label">Genre</span>
          <span class="meta-value"><?= htmlspecialchars($film['genre'] ?? '-') ?></span>
        </div>
      </div>
      <div class="meta-item">
        <span class="meta-icon">🔞</span>
        <div>
          <span class="meta-label">Rating Umur</span>
          <span class="meta-value rating-val"><?= htmlspecialchars($film['age_rating'] ?? 'SU') ?></span>
        </div>
      </div>
    </div>

    <div>
      <p class="synopsis-label">Sinopsis</p>
      <p class="synopsis-text"><?= nl2br(htmlspecialchars($film['synopsis'] ?? 'Sinopsis tidak tersedia.')) ?></p>
    </div>

    <div>
      <p class="trailer-label">🎥 Trailer Film</p>
      <?php if (!empty($film['trailer_url'])): ?>
        <?php
          $trailer = $film['trailer_url'];
          if (strpos($trailer,'youtube.com/watch?v=') !== false)
            $trailer = str_replace('watch?v=','embed/',$trailer);
          elseif (strpos($trailer,'youtu.be/') !== false)
            $trailer = 'https://www.youtube.com/embed/'.basename(parse_url($trailer,PHP_URL_PATH));
        ?>
        <div class="trailer-frame-wrapper">
          <iframe src="<?= htmlspecialchars($trailer) ?>"
            frameborder="0"
            allow="accelerometer;autoplay;clipboard-write;encrypted-media;gyroscope;picture-in-picture"
            allowfullscreen></iframe>
        </div>
      <?php else: ?>
        <div class="trailer-placeholder">
          <div class="play-icon">▶</div>
          <p>Trailer belum tersedia</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ── JADWAL TAYANG ── -->
<section id="scheduleSection">
  <p class="section-title">🕐 Jadwal Tayang</p>
  <p class="section-sub">Pilih tanggal, studio &amp; jam tayang yang kamu inginkan</p>

  <?php if (empty($schedules)): ?>
    <div class="no-schedule">
      <span>😢</span>
      <p>Belum ada jadwal tayang untuk film ini.</p>
    </div>
  <?php else: ?>

    <!-- ── Selection bar (muncul setelah pilih jam) ── -->
    <div class="selection-bar" id="selectionBar">
      <div class="selection-info">
        <span class="sel-icon">🎟️</span>
        <div>
          <span class="sel-label">Jadwal Dipilih</span>
          <span class="sel-detail" id="selectionDetail">—</span>
        </div>
      </div>
      <a href="#" class="btn-primary" id="btnBook" aria-disabled="true">
        Lanjutkan ke Pilih Kursi →
      </a>
    </div>

    <!-- ══════════════════════════════════════════════
         DATE TAB BAR
         Satu tab = satu tanggal.
         Data jadwal tiap tanggal di-render sebagai
         .date-panel (hidden/show via JS).
    ══════════════════════════════════════════════ -->
    <div class="date-tabs-wrapper">
      <p class="date-tabs-label">📅 Pilih Tanggal Tayang</p>
      <div class="date-tabs" id="dateTabs" role="tablist">
        <?php foreach ($date_list as $i => $d):
          $lbl = $schedules[$d]['label'];
        ?>
        <button
          class="date-tab<?= $i === 0 ? ' active' : '' ?>"
          role="tab"
          aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
          aria-controls="panel-<?= htmlspecialchars($d) ?>"
          data-date="<?= htmlspecialchars($d) ?>"
          type="button"
        >
          <span class="tab-day-name"><?= htmlspecialchars($lbl['day_name']) ?></span>
          <span class="tab-day-num"><?= htmlspecialchars($lbl['day_num']) ?></span>
          <span class="tab-month"><?= htmlspecialchars($lbl['month']) ?></span>
          <?php if ($schedules[$d]['is_today']): ?>
            <span class="tab-today-badge">HARI INI</span>
          <?php endif; ?>
        </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════
         DATE PANELS — satu panel per tanggal.
         Masing-masing berisi studios-grid.
    ══════════════════════════════════════════════ -->
    <?php foreach ($date_list as $i => $d): ?>
    <div
      class="date-panel<?= $i === 0 ? ' active' : '' ?>"
      id="panel-<?= htmlspecialchars($d) ?>"
      role="tabpanel"
      data-date="<?= htmlspecialchars($d) ?>"
    >
      <div class="studios-grid">
        <?php foreach ($schedules[$d]['studios'] as $sid => $studio): ?>
        <div class="studio-card">
          <div class="studio-header">
            <div class="studio-name-wrap">
              <span class="studio-icon">🏟️</span>
              <h3 class="studio-name"><?= htmlspecialchars($studio['studio_name']) ?></h3>
            </div>
            <span class="studio-capacity">Kapasitas: <?= (int)$studio['capacity'] ?> kursi</span>
          </div>
          <div class="times-grid">
            <?php foreach ($studio['times'] as $show): ?>
            <button
              class="time-btn"
              data-schedule-id="<?= (int)$show['schedule_id'] ?>"
              data-time="<?= htmlspecialchars(fmt_time($show['show_time'])) ?>"
              data-date-long="<?= htmlspecialchars(fmt_date_long($show['show_date'])) ?>"
              data-studio="<?= htmlspecialchars($studio['studio_name']) ?>"
              data-price="<?= htmlspecialchars(fmt_price((float)$show['price'])) ?>"
              type="button"
              aria-pressed="false"
            >
              <span class="time-label"><?= htmlspecialchars(fmt_time($show['show_time'])) ?></span>
              <span class="time-price"><?= htmlspecialchars(fmt_price((float)$show['price'])) ?></span>
            </button>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- ── Sticky booking footer ── -->
    <div class="booking-footer" id="bookingFooter">
      <div class="booking-footer-inner">
        <div id="footerInfo">
          <p class="footer-hint">Pilih jam tayang untuk melanjutkan pemesanan</p>
        </div>
        <a href="#" class="btn-primary btn-book-main" id="btnBookMain" aria-disabled="true">
          🎟️ Beli Tiket
        </a>
      </div>
    </div>

  <?php endif; ?>
</section>

<?php endif; ?>
</main>

<footer class="site-footer">
  <p>© <?= date('Y') ?> Evotix.id. All rights reserved.</p>
</footer>

<script>
(function(){
  'use strict';

  /* ── DATE TABS ── */
  const dateTabs   = document.querySelectorAll('.date-tab');
  const datePanels = document.querySelectorAll('.date-panel');

  dateTabs.forEach(function(tab){
    tab.addEventListener('click', function(){
      const targetDate = this.dataset.date;

      // Deselect semua tab & sembunyikan semua panel
      dateTabs.forEach(function(t){
        t.classList.remove('active');
        t.setAttribute('aria-selected','false');
      });
      datePanels.forEach(function(p){
        p.classList.remove('active');
      });

      // Aktifkan tab & panel yang dipilih
      this.classList.add('active');
      this.setAttribute('aria-selected','true');
      const panel = document.getElementById('panel-' + targetDate);
      if(panel) panel.classList.add('active');

      // Reset pilihan jam jika user ganti tanggal
      resetSelection();
    });
  });

  /* ── TIME BUTTONS ── */
  const bar        = document.getElementById('selectionBar');
  const barDetail  = document.getElementById('selectionDetail');
  const btnBook    = document.getElementById('btnBook');
  const footer     = document.getElementById('bookingFooter');
  const btnMain    = document.getElementById('btnBookMain');
  const footerInfo = document.getElementById('footerInfo');
  let   selected   = null;

  function esc(s){
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
  }

  function setUrl(id){
    const u = 'pilih_kursi.php?schedule_id=' + encodeURIComponent(id);
    if(btnBook) btnBook.href = u;
    if(btnMain) btnMain.href = u;
  }

  function enableBooking(){
    [btnBook, btnMain].forEach(function(b){
      if(b){ b.removeAttribute('aria-disabled'); b.style.pointerEvents = ''; }
    });
  }

  function disableBooking(){
    [btnBook, btnMain].forEach(function(b){
      if(b){ b.setAttribute('aria-disabled','true'); b.href = '#'; b.style.pointerEvents = 'none'; }
    });
  }

  function resetSelection(){
    // Hapus class active dari SEMUA time-btn
    document.querySelectorAll('.time-btn').forEach(function(b){
      b.classList.remove('active');
      b.setAttribute('aria-pressed','false');
    });
    selected = null;
    if(bar)    bar.classList.remove('visible');
    if(footer) footer.classList.remove('visible');
    disableBooking();
  }

  // Delegasi event ke seluruh .time-btn
  document.addEventListener('click', function(e){
    const btn = e.target.closest('.time-btn');
    if(!btn) return;

    const { scheduleId, time, dateLong, studio, price } = btn.dataset;

    // Toggle: klik lagi = deselect
    if(btn.classList.contains('active')){
      resetSelection();
      return;
    }

    // Deselect semua, select yang diklik
    document.querySelectorAll('.time-btn').forEach(function(b){
      b.classList.remove('active');
      b.setAttribute('aria-pressed','false');
    });
    btn.classList.add('active');
    btn.setAttribute('aria-pressed','true');
    selected = scheduleId;

    // Update selection bar
    if(barDetail)
      barDetail.textContent = studio + ' · ' + time + ' · ' + dateLong + ' · ' + price;
    if(bar) bar.classList.add('visible');

    // Update sticky footer
    if(footerInfo)
      footerInfo.innerHTML =
        '<p class="footer-selected-text">🏟️ ' + esc(studio) + ' | ⏰ ' + esc(time) + ' (' + esc(dateLong) + ')</p>' +
        '<p class="footer-price">' + esc(price) + '</p>';
    if(footer) footer.classList.add('visible');

    setUrl(scheduleId);
    enableBooking();

    if(bar) bar.scrollIntoView({ behavior:'smooth', block:'nearest' });
  });

  // Cegah klik tombol booking jika belum pilih
  [btnBook, btnMain].forEach(function(b){
    if(b) b.addEventListener('click', function(e){
      if(this.getAttribute('aria-disabled') === 'true' || !selected) e.preventDefault();
    });
  });

  // Inisialisasi
  disableBooking();
  if(footer) footer.classList.remove('visible');
})();
</script>
</body>
</html>