<?php
require_once 'data.php';
require_once 'layout.php';

$pesan = '';
$pesan_type = 'ok';

// TAMBAH
if (isset($_POST['tambah'])) {
    $new = [
        'id'      => nextId($_SESSION['tikets']),
        'film'    => trim($_POST['film']),
        'studio'  => trim($_POST['studio']),
        'tanggal' => $_POST['tanggal'],
        'jam'     => $_POST['jam'],
        'kursi'   => strtoupper(trim($_POST['kursi'])),
        'harga'   => (int)$_POST['harga'],
        'status'  => $_POST['status'],
        'pembeli' => trim($_POST['pembeli']),
    ];
    $_SESSION['tikets'][] = $new;
    $pesan = "Tiket #{$new['id']} berhasil ditambahkan!";
}

// HAPUS
if (isset($_POST['hapus_id'])) {
    $hid = (int)$_POST['hapus_id'];
    $_SESSION['tikets'] = array_values(array_filter($_SESSION['tikets'], fn($t) => $t['id'] !== $hid));
    $pesan = "Tiket berhasil dihapus.";
}

// EDIT
if (isset($_POST['edit_id'])) {
    $eid = (int)$_POST['edit_id'];
    foreach ($_SESSION['tikets'] as &$t) {
        if ($t['id'] === $eid) {
            $t['film']    = trim($_POST['e_film']);
            $t['studio']  = trim($_POST['e_studio']);
            $t['tanggal'] = $_POST['e_tanggal'];
            $t['jam']     = $_POST['e_jam'];
            $t['kursi']   = strtoupper(trim($_POST['e_kursi']));
            $t['harga']   = (int)$_POST['e_harga'];
            $t['status']  = $_POST['e_status'];
            $t['pembeli'] = trim($_POST['e_pembeli']);
            break;
        }
    }
    $pesan = "Tiket #$eid berhasil diperbarui!";
}

// FILTER
$filter_status = $_GET['status'] ?? 'semua';
$filter_film   = $_GET['film'] ?? 'semua';
$search        = $_GET['q'] ?? '';

$list = $_SESSION['tikets'];
if ($filter_status !== 'semua') $list = array_filter($list, fn($t) => $t['status'] === $filter_status);
if ($filter_film !== 'semua')   $list = array_filter($list, fn($t) => $t['film'] === $filter_film);
if ($search) $list = array_filter($list, fn($t) =>
    stripos($t['pembeli'], $search) !== false ||
    stripos($t['film'], $search) !== false ||
    stripos($t['kursi'], $search) !== false
);

$all     = $_SESSION['tikets'];
$terjual = count(array_filter($all, fn($t) => $t['status'] === 'terjual'));
$dipesan = count(array_filter($all, fn($t) => $t['status'] === 'dipesan'));
$tersedia= count(array_filter($all, fn($t) => $t['status'] === 'tersedia'));
$pendapatan = array_sum(array_map(fn($t) => $t['status'] === 'terjual' ? $t['harga'] : 0, $all));

$films   = getFilmNames();
$studios = getStudioNames();

renderLayout('Manajemen Tiket', 'tiket');
?>

<?php if ($pesan): ?>
<div class="notif">✅ <?= htmlspecialchars($pesan) ?></div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card gold"><div class="stat-icon">💰</div><div class="stat-value"><?= formatRupiah($pendapatan) ?></div><div class="stat-label">Total Pendapatan</div></div>
    <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value"><?= $terjual ?></div><div class="stat-label">Tiket Terjual</div></div>
    <div class="stat-card orange"><div class="stat-icon">⏳</div><div class="stat-value"><?= $dipesan ?></div><div class="stat-label">Tiket Dipesan</div></div>
    <div class="stat-card blue"><div class="stat-icon">🎫</div><div class="stat-value"><?= $tersedia ?></div><div class="stat-label">Kursi Tersedia</div></div>
</div>

<form method="GET">
<div class="toolbar">
    <div class="search-box"><span>🔍</span><input type="text" name="q" placeholder="Cari film, pembeli, kursi..." value="<?= htmlspecialchars($search) ?>"></div>
    <select name="status" onchange="this.form.submit()">
        <option value="semua" <?= $filter_status==='semua'?'selected':'' ?>>Semua Status</option>
        <option value="terjual"  <?= $filter_status==='terjual' ?'selected':'' ?>>Terjual</option>
        <option value="dipesan"  <?= $filter_status==='dipesan' ?'selected':'' ?>>Dipesan</option>
        <option value="tersedia" <?= $filter_status==='tersedia'?'selected':'' ?>>Tersedia</option>
    </select>
    <select name="film" onchange="this.form.submit()">
        <option value="semua" <?= $filter_film==='semua'?'selected':'' ?>>Semua Film</option>
        <?php foreach ($films as $f): ?>
        <option value="<?= htmlspecialchars($f) ?>" <?= $filter_film===$f?'selected':'' ?>><?= htmlspecialchars($f) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary" style="margin-left:auto" onclick="event.preventDefault();document.getElementById('modalTambah').classList.add('active')">＋ Tambah Tiket</button>
</div>
</form>

<div class="table-wrap">
    <div class="table-header">
        <h2>Daftar Tiket</h2>
        <span class="table-count"><?= count($list) ?> tiket</span>
    </div>
    <table>
        <thead><tr>
            <th>ID</th><th>Film</th><th>Tanggal &amp; Jam</th><th>Studio</th><th>Kursi</th><th>Harga</th><th>Pembeli</th><th>Status</th><th>Aksi</th>
        </tr></thead>
        <tbody>
        <?php if (empty($list)): ?>
        <tr class="empty-row"><td colspan="9">🎭 Tidak ada tiket ditemukan.</td></tr>
        <?php else: foreach ($list as $t): ?>
        <tr>
            <td class="td-id">#<?= str_pad($t['id'],4,'0',STR_PAD_LEFT) ?></td>
            <td class="td-bold"><?= htmlspecialchars($t['film']) ?></td>
            <td><div style="font-weight:500"><?= date('d M Y', strtotime($t['tanggal'])) ?></div><div style="color:var(--muted);font-size:0.8rem"><?= $t['jam'] ?> WIB</div></td>
            <td style="color:var(--muted)"><?= htmlspecialchars($t['studio']) ?></td>
            <td class="td-accent"><?= htmlspecialchars($t['kursi']) ?></td>
            <td class="td-green"><?= formatRupiah($t['harga']) ?></td>
            <td><?= $t['pembeli'] ? htmlspecialchars($t['pembeli']) : '<span style="color:var(--muted)">—</span>' ?></td>
            <td><?= badgeStatus($t['status']) ?></td>
            <td>
                <div class="actions">
                    <button class="btn btn-edit" onclick="openEdit(<?= htmlspecialchars(json_encode($t)) ?>)">✏️ Edit</button>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus tiket ini?')">
                        <input type="hidden" name="hapus_id" value="<?= $t['id'] ?>">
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
    <h3>➕ Tambah Tiket Baru</h3>
    <form method="POST">
        <input type="hidden" name="tambah" value="1">
        <div class="form-group"><label>Film</label>
            <select name="film"><?php foreach ($films as $f): ?><option><?= htmlspecialchars($f) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Tanggal Tayang</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group"><label>Jam Tayang</label><input type="time" name="jam" value="13:00"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Studio</label>
                <select name="studio"><?php foreach ($studios as $s): ?><option><?= htmlspecialchars($s) ?></option><?php endforeach; ?></select>
            </div>
            <div class="form-group"><label>Nomor Kursi</label><input type="text" name="kursi" placeholder="Contoh: A1" maxlength="4" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Harga (Rp)</label><input type="number" name="harga" placeholder="50000" min="0" step="5000" required></div>
            <div class="form-group"><label>Status</label>
                <select name="status"><option value="tersedia">Tersedia</option><option value="dipesan">Dipesan</option><option value="terjual">Terjual</option></select>
            </div>
        </div>
        <div class="form-group"><label>Nama Pembeli (opsional)</label><input type="text" name="pembeli" placeholder="Nama lengkap pembeli"></div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeModal('modalTambah')">Batal</button>
            <button type="submit" class="btn btn-primary">💾 Simpan Tiket</button>
        </div>
    </form>
</div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modalEdit">
<div class="modal">
    <h3>✏️ Edit Tiket</h3>
    <form method="POST">
        <input type="hidden" name="edit_id" id="e_id">
        <div class="form-group"><label>Film</label>
            <select name="e_film" id="e_film"><?php foreach ($films as $f): ?><option><?= htmlspecialchars($f) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Tanggal</label><input type="date" name="e_tanggal" id="e_tanggal"></div>
            <div class="form-group"><label>Jam</label><input type="time" name="e_jam" id="e_jam"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Studio</label>
                <select name="e_studio" id="e_studio"><?php foreach ($studios as $s): ?><option><?= htmlspecialchars($s) ?></option><?php endforeach; ?></select>
            </div>
            <div class="form-group"><label>Nomor Kursi</label><input type="text" name="e_kursi" id="e_kursi" maxlength="4"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Harga (Rp)</label><input type="number" name="e_harga" id="e_harga" min="0" step="5000"></div>
            <div class="form-group"><label>Status</label>
                <select name="e_status" id="e_status"><option value="tersedia">Tersedia</option><option value="dipesan">Dipesan</option><option value="terjual">Terjual</option></select>
            </div>
        </div>
        <div class="form-group"><label>Nama Pembeli</label><input type="text" name="e_pembeli" id="e_pembeli" placeholder="Nama lengkap pembeli"></div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeModal('modalEdit')">Batal</button>
            <button type="submit" class="btn btn-primary">💾 Perbarui Tiket</button>
        </div>
    </form>
</div>
</div>

<script>
function openEdit(t) {
    document.getElementById('e_id').value      = t.id;
    document.getElementById('e_film').value    = t.film;
    document.getElementById('e_studio').value  = t.studio;
    document.getElementById('e_tanggal').value = t.tanggal;
    document.getElementById('e_jam').value     = t.jam;
    document.getElementById('e_kursi').value   = t.kursi;
    document.getElementById('e_harga').value   = t.harga;
    document.getElementById('e_status').value  = t.status;
    document.getElementById('e_pembeli').value = t.pembeli;
    document.getElementById('modalEdit').classList.add('active');
}
</script>

<?php renderLayoutEnd(); ?>
