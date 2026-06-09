<?php
// layout.php — sidebar + topbar shared
// Panggil: renderLayout($pageTitle, $activeMenu)
function renderLayout($pageTitle, $activeMenu) {
    $menu = [
        ['href' => 'tiket.php',  'icon' => '🎟️', 'label' => 'Manajemen Tiket', 'key' => 'tiket'],
        ['href' => 'film.php',   'icon' => '🎬', 'label' => 'Film',             'key' => 'film'],
        ['href' => 'studio.php', 'icon' => '🏛️', 'label' => 'Studio',           'key' => 'studio'],
    ];
    $laporan = [
        ['href' => '#', 'icon' => '📊', 'label' => 'Pendapatan',     'key' => 'pendapatan'],
        ['href' => '#', 'icon' => '📅', 'label' => 'Jadwal Tayang',  'key' => 'jadwal'],
    ];
    $sistem = [
        ['href' => '#', 'icon' => '👥', 'label' => 'Pengguna',    'key' => 'pengguna'],
        ['href' => '#', 'icon' => '⚙️', 'label' => 'Pengaturan',  'key' => 'pengaturan'],
    ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — EVOTIX.ID</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #0a0a0f; --surface: #111118; --surface2: #1a1a24;
            --border: #2a2a3a; --accent: #e8b74a; --accent2: #c8451a;
            --text: #e8e8f0; --muted: #666680;
            --terjual: #2ecc71; --dipesan: #e8b74a; --tersedia: #5599ff;
        }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; }

        /* SIDEBAR */
        .sidebar { width: 240px; min-height: 100vh; background: var(--surface); border-right: 1px solid var(--border); display: flex; flex-direction: column; position: fixed; top: 0; left: 0; bottom: 0; z-index: 100; }
        .sidebar-logo { padding: 28px 24px 20px; border-bottom: 1px solid var(--border); }
        .sidebar-logo h1 { font-family: 'Bebas Neue', sans-serif; font-size: 2rem; letter-spacing: 3px; color: var(--accent); line-height: 1; }
        .sidebar-logo span { font-size: 0.7rem; color: var(--muted); letter-spacing: 2px; text-transform: uppercase; }
        .sidebar-nav { padding: 20px 12px; flex: 1; overflow-y: auto; }
        .nav-label { font-size: 0.65rem; letter-spacing: 2px; text-transform: uppercase; color: var(--muted); padding: 0 12px; margin: 16px 0 6px; }
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; cursor: pointer; color: var(--muted); font-size: 0.88rem; font-weight: 500; text-decoration: none; transition: all 0.2s; }
        .nav-item:hover { background: var(--surface2); color: var(--text); }
        .nav-item.active { background: rgba(232,183,74,0.12); color: var(--accent); }
        .nav-item .icon { font-size: 1.1rem; width: 20px; text-align: center; }
        .sidebar-footer { padding: 16px 24px; border-top: 1px solid var(--border); font-size: 0.78rem; color: var(--muted); }

        /* MAIN */
        .main { margin-left: 240px; flex: 1; display: flex; flex-direction: column; }

        /* TOPBAR */
        .topbar { background: var(--surface); border-bottom: 1px solid var(--border); padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
        .topbar-title { font-family: 'Bebas Neue', sans-serif; font-size: 1.3rem; letter-spacing: 2px; color: var(--text); }
        .admin-chip { display: flex; align-items: center; gap: 8px; background: var(--surface2); border: 1px solid var(--border); border-radius: 20px; padding: 5px 14px 5px 8px; font-size: 0.82rem; font-weight: 500; }
        .admin-avatar { width: 26px; height: 26px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; color: #000; }

        /* CONTENT */
        .content { padding: 32px; flex: 1; }

        /* STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 32px; }
        .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 20px 22px; position: relative; overflow: hidden; transition: transform 0.2s, border-color 0.2s; }
        .stat-card:hover { transform: translateY(-2px); border-color: var(--accent); }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; }
        .stat-card.gold::before { background: var(--accent); }
        .stat-card.green::before { background: var(--terjual); }
        .stat-card.orange::before { background: var(--dipesan); }
        .stat-card.blue::before { background: var(--tersedia); }
        .stat-icon { font-size: 1.6rem; margin-bottom: 12px; }
        .stat-value { font-family: 'Bebas Neue', sans-serif; font-size: 2rem; letter-spacing: 1px; line-height: 1; }
        .stat-label { font-size: 0.78rem; color: var(--muted); margin-top: 4px; letter-spacing: 0.5px; }

        /* TOOLBAR */
        .toolbar { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; }
        .search-box { display: flex; align-items: center; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 0 14px; gap: 8px; flex: 1; min-width: 200px; max-width: 320px; transition: border-color 0.2s; }
        .search-box:focus-within { border-color: var(--accent); }
        .search-box span { color: var(--muted); }
        .search-box input { background: none; border: none; outline: none; color: var(--text); font-family: 'DM Sans', sans-serif; font-size: 0.88rem; padding: 10px 0; width: 100%; }
        select { background: var(--surface); border: 1px solid var(--border); color: var(--text); font-family: 'DM Sans', sans-serif; font-size: 0.85rem; padding: 9px 14px; border-radius: 8px; outline: none; cursor: pointer; transition: border-color 0.2s; }
        select:focus { border-color: var(--accent); }

        /* BUTTONS */
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px; border-radius: 8px; font-family: 'DM Sans', sans-serif; font-size: 0.85rem; font-weight: 600; cursor: pointer; border: none; transition: all 0.2s; text-decoration: none; }
        .btn-primary { background: var(--accent); color: #000; }
        .btn-primary:hover { background: #f5ca60; transform: translateY(-1px); }
        .btn-danger { background: rgba(200,69,26,0.15); color: var(--accent2); border: 1px solid rgba(200,69,26,0.3); padding: 6px 12px; font-size: 0.78rem; }
        .btn-danger:hover { background: rgba(200,69,26,0.3); }
        .btn-edit { background: rgba(85,153,255,0.12); color: var(--tersedia); border: 1px solid rgba(85,153,255,0.25); padding: 6px 12px; font-size: 0.78rem; }
        .btn-edit:hover { background: rgba(85,153,255,0.25); }
        .btn-cancel { background: var(--surface2); border: 1px solid var(--border); color: var(--muted); padding: 9px 18px; border-radius: 8px; font-family: 'DM Sans', sans-serif; font-size: 0.85rem; cursor: pointer; transition: color 0.2s; }
        .btn-cancel:hover { color: var(--text); }

        /* TABLE */
        .table-wrap { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
        .table-header { display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid var(--border); }
        .table-header h2 { font-family: 'Bebas Neue', sans-serif; font-size: 1.1rem; letter-spacing: 2px; }
        .table-count { font-size: 0.78rem; color: var(--muted); background: var(--surface2); border: 1px solid var(--border); border-radius: 20px; padding: 3px 12px; }
        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 0.7rem; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); padding: 12px 20px; text-align: left; background: var(--surface2); border-bottom: 1px solid var(--border); font-weight: 500; }
        tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: var(--surface2); }
        td { padding: 14px 20px; font-size: 0.86rem; vertical-align: middle; }
        .td-id { color: var(--muted); font-size: 0.78rem; font-family: monospace; }
        .td-accent { font-family: 'Bebas Neue', sans-serif; font-size: 1rem; letter-spacing: 1px; color: var(--accent); }
        .td-bold { font-weight: 600; }
        .td-green { font-weight: 600; color: var(--terjual); }
        .actions { display: flex; gap: 6px; }

        /* BADGE */
        .badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; }
        .badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; display: inline-block; }
        .badge-terjual { background: rgba(46,204,113,0.12); color: var(--terjual); }
        .badge-terjual::before { background: var(--terjual); }
        .badge-dipesan { background: rgba(232,183,74,0.12); color: var(--dipesan); }
        .badge-dipesan::before { background: var(--dipesan); }
        .badge-tersedia { background: rgba(85,153,255,0.12); color: var(--tersedia); }
        .badge-tersedia::before { background: var(--tersedia); }

        /* MODAL */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); backdrop-filter: blur(4px); z-index: 200; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 32px; width: 520px; max-width: 95vw; max-height: 90vh; overflow-y: auto; animation: slideUp 0.25s ease; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .modal h3 { font-family: 'Bebas Neue', sans-serif; font-size: 1.4rem; letter-spacing: 2px; margin-bottom: 24px; color: var(--accent); }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.78rem; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); margin-bottom: 6px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 14px; background: var(--surface2); border: 1px solid var(--border); border-radius: 8px; color: var(--text); font-family: 'DM Sans', sans-serif; font-size: 0.88rem; outline: none; transition: border-color 0.2s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--accent); }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .modal-footer { display: flex; gap: 10px; justify-content: flex-end; margin-top: 24px; }

        /* NOTIF */
        .notif { background: rgba(46,204,113,0.1); border: 1px solid rgba(46,204,113,0.3); border-radius: 8px; padding: 12px 18px; margin-bottom: 20px; font-size: 0.86rem; color: var(--terjual); display: flex; align-items: center; gap: 8px; }
        .notif-err { background: rgba(200,69,26,0.1); border-color: rgba(200,69,26,0.3); color: var(--accent2); }

        /* CARD GRID (for film/studio) */
        .card-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; margin-bottom: 32px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; transition: transform 0.2s, border-color 0.2s; }
        .card:hover { transform: translateY(-3px); border-color: var(--accent); }
        .card-poster { background: var(--surface2); height: 110px; display: flex; align-items: center; justify-content: center; font-size: 3.5rem; border-bottom: 1px solid var(--border); }
        .card-body { padding: 18px; }
        .card-title { font-weight: 600; font-size: 0.95rem; margin-bottom: 6px; }
        .card-meta { font-size: 0.78rem; color: var(--muted); margin-bottom: 12px; line-height: 1.6; }
        .card-footer { display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border); }
        .empty-row td { text-align: center; padding: 40px; color: var(--muted); font-size: 0.88rem; }

        @media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo">
        <h1>EVOTIX.ID</h1>
        <span>Admin Panel</span>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Utama</div>
        <?php foreach ($menu as $m): ?>
        <a href="<?= $m['href'] ?>" class="nav-item <?= $activeMenu === $m['key'] ? 'active' : '' ?>">
            <span class="icon"><?= $m['icon'] ?></span> <?= $m['label'] ?>
        </a>
        <?php endforeach; ?>
        <div class="nav-label">Laporan</div>
        <?php foreach ($laporan as $m): ?>
        <a href="<?= $m['href'] ?>" class="nav-item <?= $activeMenu === $m['key'] ? 'active' : '' ?>">
            <span class="icon"><?= $m['icon'] ?></span> <?= $m['label'] ?>
        </a>
        <?php endforeach; ?>
        <div class="nav-label">Sistem</div>
        <?php foreach ($sistem as $m): ?>
        <a href="<?= $m['href'] ?>" class="nav-item <?= $activeMenu === $m['key'] ? 'active' : '' ?>">
            <span class="icon"><?= $m['icon'] ?></span> <?= $m['label'] ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">v1.0.0 &nbsp;·&nbsp; EVOTIX.ID &copy; 2026</div>
</aside>
<div class="main">
    <div class="topbar">
        <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
        <div class="admin-chip">
            <div class="admin-avatar">A</div>
            Admin
        </div>
    </div>
    <div class="content">
<?php
}

function renderLayoutEnd() {
?>
    </div><!-- end content -->
</div><!-- end main -->
<script>
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}
document.querySelectorAll('.modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('active');
    });
});
</script>
</body>
</html>
<?php
}
