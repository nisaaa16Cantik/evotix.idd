<?php
require_once '../includes/config.php';
$pageTitle = 'Cari Film';

$genre_filter = clean($_GET['genre'] ?? '');
$judul_filter = clean($_GET['q'] ?? '');

$sql = "SELECT * FROM films WHERE status='tayang'";
if ($genre_filter) $sql .= " AND genre LIKE '%" . $conn->real_escape_string($genre_filter) . "%'";
if ($judul_filter) $sql .= " AND judul LIKE '%" . $conn->real_escape_string($judul_filter) . "%'";
$sql .= " ORDER BY judul";
$films = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$genres = ['Action','Drama','Horror','Romance','Sci-Fi','Thriller','Comedy','Animasi','Adventure','Fantasy'];

function getPosterEmoji($genre) {
    if (str_contains($genre,'Horror'))    return '👻';
    if (str_contains($genre,'Action'))    return '⚔️';
    if (str_contains($genre,'Romance'))   return '💫';
    if (str_contains($genre,'Animasi'))   return '🦊';
    if (str_contains($genre,'Comedy'))    return '😂';
    if (str_contains($genre,'Thriller'))  return '🔍';
    if (str_contains($genre,'Sci-Fi'))    return '🚀';
    if (str_contains($genre,'Drama'))     return '🎭';
    if (str_contains($genre,'Adventure')) return '🗺️';
    if (str_contains($genre,'Fantasy'))   return '✨';
    return '🎬';
}
?>
<?php include '../includes/header.php'; ?>

<div class="section">
    <h1 style="font-family:var(--font-display);font-size:48px;letter-spacing:3px;margin-bottom:24px;">
        CARI <span style="color:var(--fire-orange)">FILM</span>
    </h1>

    <!-- Search bar -->
    <form method="GET" style="margin-bottom:24px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;position:relative;">
                <input type="text" name="q" value="<?= htmlspecialchars($judul_filter) ?>"
                    placeholder="Cari judul film..."
                    style="width:100%;padding:13px 16px 13px 44px;background:var(--fire-mid);border:1.5px solid var(--border);border-radius:var(--radius);color:var(--text-primary);font-family:var(--font-body);font-size:15px;">
                <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:18px;">🔍</span>
                <input type="hidden" name="genre" value="<?= htmlspecialchars($genre_filter) ?>">
            </div>
            <button type="submit" class="btn-pesan" style="padding:13px 28px;border:none;cursor:pointer;font-size:15px;">Cari</button>
            <?php if($genre_filter||$judul_filter): ?>
            <a href="cari.php" style="padding:13px 20px;border:1px solid var(--border);border-radius:var(--radius);font-size:14px;color:var(--text-muted);display:flex;align-items:center;">✕ Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Filter Genre -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:32px;">
        <a href="?q=<?= urlencode($judul_filter) ?>"
           style="padding:7px 16px;border-radius:100px;font-size:13px;font-weight:700;border:1.5px solid <?= !$genre_filter?'var(--fire-orange)':'var(--border)' ?>;background:<?= !$genre_filter?'rgba(254,127,66,0.15)':'transparent' ?>;color:<?= !$genre_filter?'var(--fire-orange)':'var(--text-muted)' ?>;">
            Semua Genre
        </a>
        <?php foreach($genres as $g): ?>
        <a href="?genre=<?= urlencode($g) ?>&q=<?= urlencode($judul_filter) ?>"
           style="padding:7px 16px;border-radius:100px;font-size:13px;font-weight:700;border:1.5px solid <?= $genre_filter===$g?'var(--fire-orange)':'var(--border)' ?>;background:<?= $genre_filter===$g?'rgba(254,127,66,0.15)':'transparent' ?>;color:<?= $genre_filter===$g?'var(--fire-orange)':'var(--text-muted)' ?>;">
            <?= $g ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Hasil -->
    <?php if(empty($films)): ?>
        <div class="empty-state">
            <div class="icon">🎬</div>
            <h3>Film Tidak Ditemukan</h3>
            <p>Coba kata kunci lain atau pilih genre berbeda.</p>
        </div>
    <?php else: ?>
    <p style="color:var(--text-muted);font-size:14px;margin-bottom:20px;">Ditemukan <strong style="color:var(--fire-orange)"><?= count($films) ?></strong> film</p>
    <div class="films-grid">
        <?php foreach($films as $film): ?>
        <div class="film-card" onclick="window.location='detail.php?id=<?= $film['id'] ?>'">
            <div class="film-poster">
                <div class="film-poster-placeholder">
                    <?= getPosterEmoji($film['genre']) ?>
                    <span><?= htmlspecialchars($film['judul']) ?></span>
                </div>
                <span class="film-badge">TAYANG</span>
            </div>
            <div class="film-info">
                <div class="film-title"><?= htmlspecialchars($film['judul']) ?></div>
                <div class="film-genre"><?= htmlspecialchars($film['genre']) ?></div>
                <div class="film-meta">
                    <span class="film-duration">⏱ <?= $film['durasi'] ?> menit</span>
                    <span class="film-rating"><?= $film['rating'] ?></span>
                </div>
            </div>
            <div class="film-card-footer">
                <a href="detail.php?id=<?= $film['id'] ?>" class="btn-pesan">Pilih Jadwal →</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
