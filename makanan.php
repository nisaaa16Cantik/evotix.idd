<?php
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');

$booking_id = (int)($_GET['booking_id'] ?? 0);
$pageTitle = 'Pesan Makanan';

$menus = $conn->query("SELECT * FROM menu_makanan WHERE tersedia=1 ORDER BY FIELD(kategori,'combo','snack','makanan','minuman'), harga DESC")->fetch_all(MYSQLI_ASSOC);

$per_kat = [];
foreach ($menus as $m) $per_kat[$m['kategori']][] = $m;

$kat_label = [
    'combo'    => '🔥 Paket Combo',
    'snack'    => '🍿 Snack',
    'makanan'  => '🍔 Makanan',
    'minuman'  => '🥤 Minuman'
];
$kat_order = ['combo','snack','makanan','minuman'];

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pesan'])) {
    $items   = $_POST['item'] ?? [];
    $jumlah  = $_POST['jumlah'] ?? [];
    $catatan = clean($_POST['catatan'] ?? '');
    $bid     = (int)($_POST['booking_id'] ?? 0);
    $ada     = false;
    foreach ($items as $mid => $val) {
        $mid = (int)$mid;
        $qty = max(1,(int)($jumlah[$mid] ?? 1));
        $ms  = $conn->prepare("SELECT harga FROM menu_makanan WHERE id=?");
        $ms->bind_param("i",$mid); $ms->execute();
        $row = $ms->get_result()->fetch_assoc();
        if (!$row) continue;
        $sub = $row['harga'] * $qty;
        $ins = $conn->prepare("INSERT INTO order_makanan (booking_id,menu_id,jumlah,subtotal,catatan) VALUES (?,?,?,?,?)");
        $ins->bind_param("iiids",$bid,$mid,$qty,$sub,$catatan);
        $ins->execute();
        $ada = true;
    }
    $msg = $ada ? 'success' : 'empty';
}
?>
<?php include '../includes/header.php'; ?>

<style>
.menu-card {
    background: var(--fire-mid);
    border: 1.5px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 20px;
    cursor: pointer !important;
    transition: all 0.2s;
    user-select: none;
    -webkit-user-select: none;
    position: relative;
}
.menu-card:hover {
    border-color: var(--fire-orange);
    background: rgba(61,31,31,0.9);
    transform: translateY(-2px);
}
.menu-card.terpilih {
    border-color: var(--fire-orange);
    background: rgba(254,127,66,0.1);
}
.lingkaran-cek {
    width: 28px; height: 28px;
    border-radius: 50%;
    border: 2px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    font-size: 14px; font-weight: 700;
    transition: all 0.2s;
    flex-shrink: 0;
    pointer-events: none;
}
.menu-card.terpilih .lingkaran-cek {
    background: var(--fire-orange);
    border-color: var(--fire-orange);
    color: white;
}
.baris-qty {
    display: none;
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid var(--border);
    align-items: center;
    gap: 10px;
}
.menu-card.terpilih .baris-qty { display: flex; }
.tombol-qty {
    width: 32px; height: 32px;
    border-radius: 6px;
    border: 1.5px solid var(--fire-orange);
    background: rgba(254,127,66,0.12);
    color: var(--fire-orange);
    font-size: 18px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    line-height: 1;
    flex-shrink: 0;
    transition: background 0.15s;
}
.tombol-qty:hover { background: rgba(254,127,66,0.3); }
</style>

<div class="section" style="max-width:900px;">
    <div style="margin-bottom:28px;">
        <a href="javascript:history.back()" style="color:var(--fire-orange);font-size:14px;">← Kembali</a>
        <h1 style="font-family:var(--font-display);font-size:44px;letter-spacing:3px;margin-top:8px;">
            PESAN <span style="color:var(--fire-orange)">MAKANAN</span>
        </h1>
        <p style="color:var(--text-muted);">Klik menu yang ingin kamu pesan. Makanan siap di kursimu sebelum film dimulai!</p>
    </div>

    <?php if($msg === 'success'): ?>
        <div class="alert alert-success">🎉 Pesanan berhasil! Makanan akan disiapkan sebelum film dimulai.</div>
    <?php elseif($msg === 'empty'): ?>
        <div class="alert alert-warning">Pilih minimal 1 menu terlebih dahulu!</div>
    <?php endif; ?>

    <form method="POST" id="formMakanan">
        <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
        <input type="hidden" name="pesan" value="1">

        <?php foreach($kat_order as $kat): ?>
        <?php if(empty($per_kat[$kat])) continue; ?>
        <h2 style="font-family:var(--font-display);font-size:26px;letter-spacing:2px;margin:28px 0 14px;color:var(--text-primary);">
            <?= $kat_label[$kat] ?>
        </h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;margin-bottom:4px;">
        <?php foreach($per_kat[$kat] as $m): ?>
            <div class="menu-card" id="card-<?= $m['id'] ?>" onclick="pilihanMenu(<?= $m['id'] ?>)">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                    <div style="flex:1;min-width:0;pointer-events:none;">
                        <div style="font-weight:700;font-size:15px;margin-bottom:5px;color:var(--text-primary);">
                            <?= htmlspecialchars($m['nama']) ?>
                        </div>
                        <div style="font-size:12px;color:var(--text-muted);line-height:1.5;margin-bottom:10px;">
                            <?= htmlspecialchars($m['deskripsi']) ?>
                        </div>
                        <div style="font-family:var(--font-display);font-size:20px;color:var(--fire-orange);letter-spacing:1px;">
                            <?= rupiah($m['harga']) ?>
                        </div>
                    </div>
                    <div class="lingkaran-cek" id="cek-<?= $m['id'] ?>"></div>
                </div>

                <div class="baris-qty" id="qty-wrap-<?= $m['id'] ?>">
                    <input type="checkbox" name="item[<?= $m['id'] ?>]" id="cb-<?= $m['id'] ?>" value="1" style="display:none;">
                    <span style="font-size:13px;color:var(--text-muted);flex-shrink:0;">Jumlah:</span>
                    <button type="button" class="tombol-qty" onclick="event.stopPropagation();ubahQty(<?= $m['id'] ?>,-1)">−</button>
                    <span id="qv-<?= $m['id'] ?>" style="font-family:var(--font-display);font-size:22px;min-width:28px;text-align:center;pointer-events:none;">1</span>
                    <input type="hidden" name="jumlah[<?= $m['id'] ?>]" id="qi-<?= $m['id'] ?>" value="1">
                    <button type="button" class="tombol-qty" onclick="event.stopPropagation();ubahQty(<?= $m['id'] ?>,1)">+</button>
                    <span id="sub-<?= $m['id'] ?>" style="margin-left:auto;font-size:13px;font-weight:700;color:var(--fire-yellow);pointer-events:none;"><?= rupiah($m['harga']) ?></span>
                </div>
            </div>
            <script>window['harga_<?= $m['id'] ?>'] = <?= (int)$m['harga'] ?>;</script>
        <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <div class="form-group" style="margin-top:28px;">
            <label>Catatan Pesanan (opsional)</label>
            <textarea name="catatan" placeholder="Contoh: popcorn tanpa garam, minuman tanpa es..." rows="2"></textarea>
        </div>

        <!-- TOTAL & TOMBOL PESAN -->
        <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;margin-top:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
                <div>
                    <div style="font-size:13px;color:var(--text-muted);margin-bottom:4px;">Total Pesanan</div>
                    <div id="grand-total" style="font-family:var(--font-display);font-size:36px;color:var(--fire-orange);letter-spacing:1px;">Rp 0</div>
                </div>
                <div id="jumlah-item" style="font-size:14px;color:var(--text-muted);"></div>
            </div>
            <button type="submit" class="btn-booking" id="btnPesan" style="margin:0;" disabled>
                🍿 PESAN SEKARANG
            </button>
        </div>
    </form>

    <div style="text-align:center;margin-top:20px;">
        <a href="<?= SITE_URL ?>" style="color:var(--text-muted);font-size:13px;">Lewati, tidak pesan makanan →</a>
    </div>
</div>

<script>
// Objek untuk menyimpan pilihan: {id: qty}
const pilihan = {};

function pilihanMenu(id) {
    const card = document.getElementById('card-' + id);
    const cek  = document.getElementById('cek-' + id);
    const cb   = document.getElementById('cb-' + id);

    if (pilihan[id] !== undefined) {
        // Batalkan pilihan
        delete pilihan[id];
        card.classList.remove('terpilih');
        cek.textContent = '';
        cb.checked = false;
        // Reset qty ke 1
        document.getElementById('qi-' + id).value = 1;
        document.getElementById('qv-' + id).textContent = 1;
        document.getElementById('sub-' + id).textContent = 'Rp ' + window['harga_' + id].toLocaleString('id-ID');
    } else {
        // Tambah pilihan
        pilihan[id] = 1;
        card.classList.add('terpilih');
        cek.textContent = '✓';
        cb.checked = true;
    }
    updateTotal();
}

function ubahQty(id, delta) {
    if (pilihan[id] === undefined) return;
    let q = parseInt(document.getElementById('qi-' + id).value) + delta;
    if (q < 1) q = 1;
    if (q > 10) q = 10;
    pilihan[id] = q;
    document.getElementById('qi-' + id).value = q;
    document.getElementById('qv-' + id).textContent = q;
    const h = window['harga_' + id] || 0;
    document.getElementById('sub-' + id).textContent = 'Rp ' + (h * q).toLocaleString('id-ID');
    updateTotal();
}

function updateTotal() {
    let total = 0, itemCount = 0;
    for (const [id, qty] of Object.entries(pilihan)) {
        total += (window['harga_' + id] || 0) * qty;
        itemCount += qty;
    }
    document.getElementById('grand-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
    document.getElementById('jumlah-item').textContent = itemCount > 0 ? itemCount + ' item dipilih' : '';
    document.getElementById('btnPesan').disabled = Object.keys(pilihan).length === 0;
}
</script>

<?php include '../includes/footer.php'; ?>
