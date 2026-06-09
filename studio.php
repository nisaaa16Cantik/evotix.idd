<?php
require_once 'data.php';
require_once 'layout.php';

$pesan = '';

// TAMBAH
if (isset($_POST['tambah'])) {
    $new = [
        'id'         => nextId($_SESSION['studios']),
        'nama'       => trim($_POST['nama']),
        'kapasitas'  => (int)$_POST['kapasitas'],
        'tipe'       => trim($_POST['tipe']),
        'fasilitas'  => trim($_POST['fasilitas']),
        'status'     => $_POST['status'],
    ];
    $_SESSION['studios'][] = $new;
    $pesan = "Studio \"{$new['nama']}\" berhasil ditambahkan!";
}

// HAPUS
if (isset($_POST['hapus_id'])) {
    $hid = (int)$_POST['hapus_id'];
    $_SESSION['studios'] = array_values(array_filter($_SESSION['studios'], fn($s) => $s['id'] !== $hid));
    $pesan = "Studio berhasil dihapus.";
}

// EDIT
if (isset($_POST['edit_id'])) {
    $eid = (int)$_POST['edit_id'];
    foreach ($_SESSION['studios'] as &$s) {
        if ($s['id'] === $eid) {
            $s['nama']      = trim($_POST['e_nama']);
            $s['kapasitas'] = (int)$_POST['e_kapasitas'];
            $s['tipe']      = trim($_POST['e_tipe']);
            $s['fasilitas'] = trim($_POST['e_fasilitas']);
            $s['status']    = $_POST['e_status'];
            break;
        }
    }
    $pesan = "Studio berhasil diperbarui!";
}

$search = $_GET['q'] ?? '';
$filter_status = $_GET['status'] ?? 'semua';

$list = $_SESSION['studios'];
if ($filter_status !== 'semua') $list = array_filter($list, fn($s) => $s['status'] === $filter_status);
if ($search) $list = array_filter($list, fn($s) =>
    stripos($s['nama'], $search) !== false ||
    stripos($s['tipe'], $search) !== false
);

$total       = count($_SESSION['studios']);
$aktif       = count(array_filter($_SESSION['studios'], fn($s) => $s['status'] === 'Aktif'));
$maintenance = count(array_filter($_SESSION['studios'], fn($s) => $s['status'] === 'Maintenance'));
$total_kursi = array_sum(array_map(fn($s) => $s['status'] === 'Aktif' ? $s['kapasitas'] : 0, $_SESSION['studios']));

renderLayout('Manajemen Studio', 'studio');
?>

<?php if ($pesan): ?>
<div class="notif">✅ <?= htmlspecialchars($pesan) ?></div>
<?php endif; ?>

<div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
    <div class="stat-card gold"><div class="stat-icon">🏛️</div><div class="stat-value"><?= $total ?></div><div class="stat-label">Total Studio</div></div>
    <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value"><?= $aktif ?></div><div class="stat-label">Studio Aktif</div></div>
    <div class="stat-card orange"><div class="stat-icon">🔧</div><div class="stat-value"><?= $maintenance ?></div><div class="stat-label">Maintenance</div></div>
    <div class="stat-card blue"><div class="stat-icon">💺</div><div class="stat-value"><?= $total_kursi ?></div><div class="stat-label">Total Kapasitas Aktif</div></div>
</div>

<form method="GET">
<div class="toolbar">
    <div class="search-box"><span>🔍</span><input type="text" name="q" placeholder="Cari nama studio, tipe..." value="<?= htmlspecialchars($search) ?>"></div>
    <select name="status" onchange="this.form.submit()">
        <option value="semua" <?= $filter_status==='semua'?'selected':'' ?>>Semua Status</option>
        <option value="Aktif" <?= $filter_status==='Aktif'?'selected':'' ?>>Aktif</option>
        <option value="Maintenance" <?= $filter_status==='Maintenance'?'selected':'' ?>>Maintenance</option>
        <option value="Tidak Aktif" <?= $filter_status==='Tidak Aktif'?'selected':'' ?>>Tidak Aktif</option>
    </select>
    <button type="button" class="btn btn-primary" style="margin-left:auto" onclick="document.getElementById('modalTambah').classList.add('active')">＋ Tambah Studio</button>
</div>
</form>

<div class="table-wrap">
    <div class="table-header">
        <h2>Daftar Studio</h2>
        <span class="table-count"><?= count($list) ?> studio</span>
    </div>
    <table>
        <thead><tr>
            <th>ID</th><th>Nama Studio</th><th>Tipe</th><th>Kapasitas</th><th>Fasilitas</th><th>Status</th><th>Aksi</th>
        </tr></thead>
        <tbody>
        <?php if (empty($list)): ?>
        <tr class="empty-row"><td colspan="7">🏛️ Tidak ada studio ditemukan.</td></tr>
        <?php else: foreach ($list as $s): ?>
        <tr>
            <td class="td-id">#<?= str_pad($s['id'],4,'0',STR_PAD_LEFT) ?></td>
            <td class="td-bold"><?= htmlspecialchars($s['nama']) ?></td>
            <td><span style="background:var(--surface2);border:1px solid var(--border);padding:3px 10px;border-radius:6px;font-size:0.8rem"><?= htmlspecialchars($s['tipe']) ?></span></td>
            <td><span class="td-accent"><?= $s['kapasitas'] ?></span> <span style="color:var(--muted);font-size:0.8rem">kursi</span></td>
            <td style="color:var(--muted);font-size:0.83rem"><?= htmlspecialchars($s['fasilitas']) ?></td>
            <td><?= badgeStatus($s['status']) ?></td>
            <td>
                <div class="actions">
                    <button class="btn btn-edit" onclick="openEdit(<?= htmlspecialchars(json_encode($s)) ?>)">✏️ Edit</button>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Hapus studio ini?')">
                        <input type="hidden" name="hapus_id" value="<?= $s['id'] ?>">
                        <button type="submit" class="btn btn-danger">🗑️ Hapus</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modalTambah">
<div class="modal">
    <h3>➕ Tambah Studio Baru</h3>
    <form method="POST">
        <input type="hidden" name="tambah" value="1">
        <div class="form-row">
            <div class="form-group"><label>Nama Studio</label><input type="text" name="nama" placeholder="Studio A" required></div>
            <div class="form-group"><label>Kapasitas Kursi</label><input type="number" name="kapasitas" placeholder="100" min="1" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Tipe Studio</label>
                <select name="tipe"><option>Regular</option><option>Premium</option><option>IMAX</option><option>4DX</option><option>VIP</option></select>
            </div>
            <div class="form-group"><label>Status</label>
                <select name="status"><option>Aktif</option><option>Maintenance</option><option>Tidak Aktif</option></select>
            </div>
        </div>
        <div class="form-group"><label>Fasilitas</label><input type="text" name="fasilitas" placeholder="AC, Dolby Sound, ..."></div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeModal('modalTambah')">Batal</button>
            <button type="submit" class="btn btn-primary">💾 Simpan</button>
        </div>
    </form>
</div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modalEdit">
<div class="modal">
    <h3>✏️ Edit Studio</h3>
    <form method="POST">
        <input type="hidden" name="edit_id" id="e_id">
        <div class="form-row">
            <div class="form-group"><label>Nama Studio</label><input type="text" name="e_nama" id="e_nama" required></div>
            <div class="form-group"><label>Kapasitas Kursi</label><input type="number" name="e_kapasitas" id="e_kapasitas" min="1"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Tipe Studio</label>
                <select name="e_tipe" id="e_tipe"><option>Regular</option><option>Premium</option><option>IMAX</option><option>4DX</option><option>VIP</option></select>
            </div>
            <div class="form-group"><label>Status</label>
                <select name="e_status" id="e_status"><option>Aktif</option><option>Maintenance</option><option>Tidak Aktif</option></select>
            </div>
        </div>
        <div class="form-group"><label>Fasilitas</label><input type="text" name="e_fasilitas" id="e_fasilitas"></div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeModal('modalEdit')">Batal</button>
            <button type="submit" class="btn btn-primary">💾 Perbarui</button>
        </div>
    </form>
</div>
</div>

<script>
function openEdit(s) {
    document.getElementById('e_id').value         = s.id;
    document.getElementById('e_nama').value       = s.nama;
    document.getElementById('e_kapasitas').value  = s.kapasitas;
    document.getElementById('e_tipe').value       = s.tipe;
    document.getElementById('e_status').value     = s.status;
    document.getElementById('e_fasilitas').value  = s.fasilitas;
    document.getElementById('modalEdit').classList.add('active');
}
</script>

<?php renderLayoutEnd(); ?>
