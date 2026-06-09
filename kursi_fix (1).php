<?php
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');

$schedule_id = (int)($_GET['schedule_id'] ?? 0);
if (!$schedule_id) redirect(SITE_URL);

$sql = "SELECT s.*, f.judul, f.genre FROM schedules s JOIN films f ON s.film_id = f.id WHERE s.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $schedule_id);
$stmt->execute();
$jadwal = $stmt->get_result()->fetch_assoc();
if (!$jadwal) redirect(SITE_URL);

$conn->query("UPDATE seats SET status='available', locked_until=NULL WHERE status='locked' AND locked_until < NOW()");

$sql2 = "SELECT * FROM seats WHERE schedule_id = ? ORDER BY nomor_kursi";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $schedule_id);
$stmt2->execute();
$seats = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

$rows = [];
foreach ($seats as $seat) {
    $baris = substr($seat['nomor_kursi'], 0, 1);
    $rows[$baris][] = $seat;
}

$pageTitle = 'Pilih Kursi — ' . $jadwal['judul'];
$harga = (int)$jadwal['harga'];
?>
<?php include '../includes/header.php'; ?>

<div class="seat-container">
    <div style="margin-bottom:24px;">
        <a href="detail.php?id=<?= $jadwal['film_id'] ?>" style="color:var(--fire-orange);font-size:14px;">← Kembali</a>
        <h1 style="font-family:var(--font-display);font-size:32px;letter-spacing:2px;margin-top:8px;"><?= htmlspecialchars($jadwal['judul']) ?></h1>
        <p style="color:var(--text-muted);font-size:14px;margin-top:4px;">
            <?= $jadwal['studio'] ?> &nbsp;·&nbsp;
            <?= date('d M Y', strtotime($jadwal['tanggal'])) ?> &nbsp;·&nbsp;
            <?= substr($jadwal['jam'], 0, 5) ?> &nbsp;·&nbsp;
            <strong style="color:var(--fire-orange)"><?= rupiah($jadwal['harga']) ?></strong>/kursi
        </p>
        <div style="margin-top:10px;display:inline-flex;align-items:center;gap:8px;background:rgba(255,251,151,0.08);border:1px solid rgba(255,251,151,0.2);padding:8px 14px;border-radius:8px;">
            <span style="color:var(--fire-yellow);font-size:13px;font-weight:600;">⚠️ Maksimal 1 kursi per transaksi</span>
        </div>
    </div>

    <div class="screen-bar">
        <div class="screen">L A Y A R</div>
    </div>

    <div class="seat-grid">
        <?php foreach ($rows as $baris => $baris_seats): ?>
        <div class="seat-row">
            <span class="seat-row-label"><?= $baris ?></span>
            <?php foreach ($baris_seats as $seat): ?>
            <?php
                $kelas = 'available';
                if ($seat['status'] === 'booked') $kelas = 'booked';
                elseif ($seat['status'] === 'locked') $kelas = 'locked';
                $angka = substr($seat['nomor_kursi'], 1);
            ?>
            <div
                class="seat <?= $kelas ?>"
                id="seat_<?= $seat['id'] ?>"
                data-id="<?= $seat['id'] ?>"
                data-nomor="<?= $seat['nomor_kursi'] ?>"
                data-status="<?= $seat['status'] ?>"
                onclick="pilihKursi(this)"
                title="Kursi <?= $seat['nomor_kursi'] ?>"
            ><?= $angka ?></div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="seat-legend">
        <div class="legend-item"><div class="legend-box leg-available"></div> Tersedia</div>
        <div class="legend-item"><div class="legend-box leg-selected"></div> Dipilih</div>
        <div class="legend-item"><div class="legend-box leg-booked"></div> Terisi</div>
    </div>

    <div class="seat-summary">
        <h3>Ringkasan Pesanan</h3>
        <div class="summary-row"><span>Film</span><span><?= htmlspecialchars($jadwal['judul']) ?></span></div>
        <div class="summary-row"><span>Jadwal</span><span><?= $jadwal['studio'] ?> — <?= substr($jadwal['jam'], 0, 5) ?></span></div>
        <div class="summary-row">
            <span>Kursi dipilih</span>
            <span id="txtNomor" style="color:var(--fire-yellow);font-weight:700;">—</span>
        </div>
        <div class="summary-row">
            <span>Total</span>
            <span class="summary-total" id="txtTotal">—</span>
        </div>

        <form method="POST" action="bayar.php" id="formBayar">
            <input type="hidden" name="schedule_id" value="<?= $schedule_id ?>">
            <input type="hidden" name="seat_ids" id="inputSeatIds" value="">
            <button type="submit" class="btn-booking" id="btnLanjut" disabled>
                LANJUT BAYAR →
            </button>
        </form>
    </div>

    <p style="text-align:center;color:var(--text-muted);font-size:12px;margin-top:12px;">
        ⚠️ Kursi dikunci selama 10 menit setelah klik "Lanjut Bayar"
    </p>
</div>

<script>
var HARGA = <?= $harga ?>;
var kursiDipilih = null; // { id, nomor, el }

function pilihKursi(el) {
    var status = el.getAttribute('data-status');
    if (status === 'booked' || status === 'locked') return;

    var id    = el.getAttribute('data-id');
    var nomor = el.getAttribute('data-nomor');

    // Kalau klik kursi yang sama → batalkan
    if (kursiDipilih && kursiDipilih.id === id) {
        el.classList.remove('selected');
        el.classList.add('available');
        kursiDipilih = null;
        updateRingkasan();
        return;
    }

    // Reset kursi sebelumnya
    if (kursiDipilih) {
        kursiDipilih.el.classList.remove('selected');
        kursiDipilih.el.classList.add('available');
    }

    // Pilih kursi baru
    el.classList.remove('available');
    el.classList.add('selected');
    kursiDipilih = { id: id, nomor: nomor, el: el };
    updateRingkasan();
}

function updateRingkasan() {
    var txtNomor  = document.getElementById('txtNomor');
    var txtTotal  = document.getElementById('txtTotal');
    var btnLanjut = document.getElementById('btnLanjut');
    var inputIds  = document.getElementById('inputSeatIds');

    if (kursiDipilih) {
        txtNomor.textContent  = kursiDipilih.nomor;
        txtTotal.textContent  = 'Rp ' + HARGA.toLocaleString('id-ID');
        btnLanjut.disabled    = false;
        inputIds.value        = kursiDipilih.id;
    } else {
        txtNomor.textContent  = '—';
        txtTotal.textContent  = '—';
        btnLanjut.disabled    = true;
        inputIds.value        = '';
    }
}
</script>

<?php include '../includes/footer.php'; ?>
