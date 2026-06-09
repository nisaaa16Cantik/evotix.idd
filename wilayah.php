<?php
require_once '../includes/config.php';
$pageTitle = 'Lokasi Bioskop Surabaya';

$bioskops = $conn->query("SELECT * FROM wilayah WHERE nama_kota='Surabaya' ORDER BY nama_bioskop")->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../includes/header.php'; ?>

<div class="section">
    <div style="margin-bottom:36px;">
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(255,251,151,0.08);border:1px solid rgba(255,251,151,0.2);color:var(--fire-yellow);padding:5px 14px;border-radius:100px;font-size:12px;font-weight:700;letter-spacing:2px;margin-bottom:16px;">
            📍 SURABAYA
        </div>
        <h1 style="font-family:var(--font-display);font-size:clamp(36px,6vw,64px);letter-spacing:3px;line-height:1;">
            LOKASI <span style="color:var(--fire-orange)">BIOSKOP</span>
        </h1>
        <p style="color:var(--text-muted);margin-top:10px;font-size:15px;">Dua lokasi strategis di Surabaya, siap melayani kamu setiap hari.</p>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:20px;">
    <?php foreach($bioskops as $b): ?>
        <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;transition:all 0.3s;"
             onmouseover="this.style.borderColor='var(--fire-orange)';this.style.transform='translateY(-4px)'"
             onmouseout="this.style.borderColor='var(--border)';this.style.transform='none'">
            <!-- Header card -->
            <div style="background:linear-gradient(135deg,var(--fire-red),rgba(42,22,23,0.8));padding:28px;position:relative;overflow:hidden;">
                <div style="position:absolute;right:-20px;top:-20px;width:100px;height:100px;border-radius:50%;border:1px solid rgba(255,255,255,0.1);"></div>
                <div style="font-size:36px;margin-bottom:8px;">🎬</div>
                <div style="font-family:var(--font-display);font-size:22px;letter-spacing:1px;color:white;line-height:1.1;">
                    <?= htmlspecialchars($b['nama_bioskop']) ?>
                </div>
            </div>
            <!-- Body card -->
            <div style="padding:24px;">
                <div style="display:flex;gap:10px;margin-bottom:12px;align-items:flex-start;">
                    <span style="font-size:16px;flex-shrink:0;margin-top:2px;">📍</span>
                    <span style="font-size:14px;color:var(--text-muted);line-height:1.6;"><?= htmlspecialchars($b['alamat']) ?></span>
                </div>
                <div style="display:flex;gap:10px;margin-bottom:20px;align-items:center;">
                    <span style="font-size:16px;flex-shrink:0;">📞</span>
                    <span style="font-size:14px;color:var(--text-muted);"><?= htmlspecialchars($b['telepon']) ?></span>
                </div>
                <div style="display:flex;gap:10px;">
                    <a href="films.php" class="btn-pesan" style="flex:1;display:block;text-align:center;">Lihat Film →</a>
                    <?php if($b['maps_url']): ?>
                    <a href="<?= htmlspecialchars($b['maps_url']) ?>" target="_blank"
                       style="padding:10px 16px;border:1px solid var(--border);border-radius:8px;font-size:13px;color:var(--text-muted);transition:all 0.2s;white-space:nowrap;"
                       onmouseover="this.style.borderColor='var(--fire-orange)';this.style.color='var(--fire-orange)'"
                       onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                        🗺️ Maps
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>

    <!-- Info jam operasional -->
    <div style="margin-top:32px;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;">
        <h3 style="font-family:var(--font-display);font-size:22px;letter-spacing:1px;margin-bottom:16px;">🕐 Jam Operasional</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;">
            <div>
                <div style="font-size:12px;color:var(--fire-orange);font-weight:700;letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Senin — Jumat</div>
                <div style="font-family:var(--font-display);font-size:24px;">10:00 — 23:00</div>
            </div>
            <div>
                <div style="font-size:12px;color:var(--fire-orange);font-weight:700;letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Sabtu — Minggu</div>
                <div style="font-family:var(--font-display);font-size:24px;">09:00 — 24:00</div>
            </div>
            <div>
                <div style="font-size:12px;color:var(--fire-orange);font-weight:700;letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Hari Libur Nasional</div>
                <div style="font-family:var(--font-display);font-size:24px;">09:00 — 24:00</div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
