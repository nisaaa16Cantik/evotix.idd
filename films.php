<?php
require_once '../includes/config.php';
$pageTitle = 'Semua Film';

$genre_filter = clean($_GET['genre'] ?? '');
$status_filter = clean($_GET['status'] ?? 'tayang');

$sql = "SELECT * FROM films WHERE 1=1";
if ($status_filter) $sql .= " AND status='" . $conn->real_escape_string($status_filter) . "'";
if ($genre_filter) $sql .= " AND genre LIKE '%" . $conn->real_escape_string($genre_filter) . "%'";
$sql .= " ORDER BY id DESC";
$films = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

function getPosterEmoji($genre) {
    if (str_contains($genre,'Horror'))   return '👻';
    if (str_contains($genre,'Action'))   return '⚔️';
    if (str_contains($genre,'Romance'))  return '💫';
    if (str_contains($genre,'Animasi'))  return '🦊';
    if (str_contains($genre,'Comedy'))   return '😂';
    if (str_contains($genre,'Thriller')) return '🔍';
    if (str_contains($genre,'Sci-Fi'))   return '🚀';
    if (str_contains($genre,'Drama'))    return '🎭';
    if (str_contains($genre,'Adventure'))return '🗺️';
    if (str_contains($genre,'Fantasy'))  return '✨';
    return '🎬';
}
?>
<?php include '../includes/header.php'; ?>

<div class="section">
    <div class="section-header">
        <h2 class="section-title">Semua <span>Film</span></h2>
    </div>

    <!-- Filter status -->
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:28px;">
        <?php foreach (['tayang'=>'Sedang Tayang','akan_datang'=>'Akan Datang','selesai'=>'Selesai'] as $val=>$label): ?>
        <a href="?status=<?= $val ?>"
           style="padding:8px 18px;border-radius:100px;font-size:13px;font-weight:700;border:1.5px solid <?= $status_filter===$val?'var(--fire-orange)':'var(--border)' ?>;background:<?= $status_filter===$val?'rgba(254,127,66,0.15)':'transparent' ?>;color:<?= $status_filter===$val?'var(--fire-orange)':'var(--text-muted)' ?>;">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($films)): ?>
        <div class="empty-state"><div class="icon">🎬</div><h3>Tidak Ada Film</h3></div>
    <?php else: ?>
    <div class="films-grid">
        <?php foreach ($films as $film): ?>
        <div class="film-card" onclick="window.location='detail.php?id=<?= $film['id'] ?>'">
            <div class="film-poster">
                <div class="film-poster-placeholder">
                    <?= getPosterEmoji($film['genre']) ?>
                    <span><?= htmlspecialchars($film['judul']) ?></span>
                </div>
                <span class="film-badge <?= $film['status']==='akan_datang'?'coming':'' ?>">
                    <?= $film['status']==='tayang'?'TAYANG':($film['status']==='akan_datang'?'SEGERA':'SELESAI') ?>
                </span>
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
                <?php if ($film['status']==='tayang'): ?>
                    <a href="detail.php?id=<?= $film['id'] ?>" class="btn-pesan">Pilih Jadwal →</a>
                <?php else: ?>
                    <span class="btn-pesan disabled">Segera Hadir</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
