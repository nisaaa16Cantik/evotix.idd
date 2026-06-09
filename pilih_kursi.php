<?php
/**
 * views/pilih_kursi.php
 * Evotix — Seat Selection Page
 */
session_start();

$schedule_id = filter_input(INPUT_GET, 'schedule_id', FILTER_VALIDATE_INT);
if (!$schedule_id || $schedule_id <= 0) {
    die('<div style="font-family:sans-serif;padding:2rem;background:#2A1617;color:#FFFB97;text-align:center;">
        <h2>❌ Jadwal tidak valid</h2>
        <a href="index.php" style="color:#FE7F42">← Kembali ke Beranda</a>
    </div>');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Pilih Kursi — Evotix.id</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet"/>
<script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js" defer></script>
<style>
/* ── Reset & Variables ── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:       #2A1617;
  --card:     #7A4B47;
  --card2:    #5C3534;
  --card3:    #3D2120;
  --yellow:   #FFFB97;
  --orange:   #FE7F42;
  --orange-dk:#D95E1E;
  --red:      #B32C1A;
  --white:    #FFFFFF;
  --gray-lt:  #D9C8C8;
  --gray:     #9C7E7E;
  --r-sm:     8px;
  --r-md:     14px;
  --r-lg:     20px;
  --shadow:   0 8px 32px rgba(0,0,0,.45);
  --tr:       .2s ease;
}
html{scroll-behavior:smooth}
body{background:var(--bg);color:var(--white);font-family:'DM Sans',sans-serif;min-height:100vh;line-height:1.6}
a{color:inherit;text-decoration:none}

/* ── Navbar ── */
.navbar{
  position:sticky;top:0;z-index:100;
  display:flex;align-items:center;justify-content:space-between;
  padding:0 clamp(1rem,5vw,3rem);height:64px;
  background:rgba(42,22,23,.92);backdrop-filter:blur(12px);
  border-bottom:1px solid rgba(254,127,66,.2)
}
.nav-logo{font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:.06em;color:var(--yellow)}
.nav-links{display:flex;align-items:center;gap:1.5rem}
.nav-links a{font-size:.9rem;font-weight:500;color:var(--gray-lt);transition:color var(--tr)}
.nav-links a:hover{color:var(--yellow)}
.btn-nav{
  padding:.4rem 1.1rem;border-radius:50px;font-weight:700!important;
  background:var(--orange);color:var(--bg)!important;transition:background var(--tr)
}
.btn-nav:hover{background:var(--orange-dk)}

/* ── Back link ── */
.back-link{
  display:inline-flex;align-items:center;gap:.4rem;
  margin:1.5rem clamp(1rem,4vw,2.5rem) 0;
  color:var(--gray-lt);font-size:.9rem;font-weight:500;
  transition:color var(--tr)
}
.back-link:hover{color:var(--yellow)}

/* ── Page wrapper ── */
.page-wrapper{max-width:900px;margin:0 auto;padding:1.5rem clamp(1rem,4vw,2rem) 8rem}

/* ── Schedule info card ── */
.schedule-info{
  background:var(--card);border-radius:var(--r-lg);
  padding:1.25rem 1.5rem;margin-bottom:2rem;
  display:flex;align-items:center;justify-content:space-between;
  flex-wrap:wrap;gap:1rem;box-shadow:var(--shadow)
}
.sched-title{font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:.04em;color:var(--yellow)}
.sched-meta{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:.3rem}
.sched-chip{
  display:inline-flex;align-items:center;gap:.35rem;
  background:var(--card2);border-radius:50px;
  padding:.3rem .85rem;font-size:.8rem;font-weight:600;color:var(--gray-lt)
}
.sched-price{
  font-family:'Bebas Neue',sans-serif;font-size:1.6rem;
  letter-spacing:.04em;color:var(--orange)
}

/* ── Legend ── */
.legend{
  display:flex;flex-wrap:wrap;gap:1rem;
  margin-bottom:1.5rem;padding:.85rem 1.25rem;
  background:var(--card2);border-radius:var(--r-md)
}
.legend-item{display:flex;align-items:center;gap:.5rem;font-size:.82rem;font-weight:600;color:var(--gray-lt)}
.legend-swatch{width:22px;height:22px;border-radius:5px;flex-shrink:0}
.sw-vacant  {background:var(--yellow)}
.sw-selected{background:var(--orange);box-shadow:0 0 8px rgba(254,127,66,.6)}
.sw-locked  {background:var(--card);border:2px solid var(--gray)}
.sw-occupied{background:var(--red)}

/* ── Screen indicator ── */
.screen-wrap{text-align:center;margin-bottom:1.75rem}
.screen-bar{
  display:inline-block;width:min(320px,80%);height:8px;
  background:linear-gradient(90deg,transparent,var(--yellow),transparent);
  border-radius:4px;margin-bottom:.4rem
}
.screen-label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--gray)}

/* ── Seat grid ── */
.seat-area{
  background:var(--card);border-radius:var(--r-lg);
  padding:1.75rem;box-shadow:var(--shadow);margin-bottom:2rem;
  overflow-x:auto
}
.seat-grid{
  display:grid;
  grid-template-columns:28px repeat(var(--cols,10), 1fr);
  gap:6px;
  min-width:320px
}
/* Row label */
.row-label{
  display:flex;align-items:center;justify-content:center;
  font-size:.72rem;font-weight:800;color:var(--gray);
  height:38px
}
/* Seat button */
.seat{
  width:100%;height:38px;border-radius:6px;border:2px solid transparent;
  font-size:.7rem;font-weight:700;cursor:pointer;
  transition:transform var(--tr),box-shadow var(--tr),background var(--tr),border-color var(--tr);
  position:relative;
  display:flex;align-items:center;justify-content:center
}
.seat-label{pointer-events:none;font-size:.62rem;font-weight:800;line-height:1}

/* Vacant */
.seat.vacant{
  background:var(--yellow);color:var(--bg);border-color:transparent
}
.seat.vacant:hover{
  transform:translateY(-3px) scale(1.08);
  box-shadow:0 6px 16px rgba(255,251,151,.4);
  border-color:var(--white)
}
/* Selected (by this user) */
.seat.selected{
  background:var(--orange);color:var(--bg);
  border-color:var(--white);
  transform:translateY(-3px) scale(1.08);
  box-shadow:0 6px 20px rgba(254,127,66,.55)
}
/* Locked by another user */
.seat.locked{
  background:var(--card2);color:var(--gray);
  border-color:var(--gray);cursor:not-allowed;opacity:.65
}
/* Occupied / sold */
.seat.occupied{
  background:var(--red);color:rgba(255,255,255,.5);
  border-color:transparent;cursor:not-allowed
}
/* Aisle gap */
.seat.aisle{background:transparent;border:none;cursor:default;pointer-events:none}

/* ── Loading skeleton ── */
.loading-grid{display:flex;flex-direction:column;gap:8px}
.loading-row{display:flex;gap:6px}
.skeleton{
  height:38px;border-radius:6px;
  background:linear-gradient(90deg,var(--card2) 25%,var(--card) 50%,var(--card2) 75%);
  background-size:200% 100%;
  animation:shimmer 1.4s infinite
}
@keyframes shimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}

/* ── Error state ── */
.error-state{
  text-align:center;padding:3rem;color:var(--gray-lt)
}
.error-state i{font-size:3rem;color:var(--red);display:block;margin-bottom:1rem}

/* ── Selection summary (sticky bottom) ── */
.booking-bar{
  position:fixed;bottom:0;left:0;right:0;z-index:50;
  background:rgba(42,22,23,.95);backdrop-filter:blur(14px);
  border-top:1px solid rgba(254,127,66,.3);
  padding:1rem clamp(1rem,5vw,2.5rem);
  transform:translateY(100%);
  transition:transform .35s cubic-bezier(.25,.46,.45,.94)
}
.booking-bar.visible{transform:translateY(0)}
.booking-bar-inner{
  max-width:900px;margin:0 auto;
  display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap
}
.booking-summary{flex:1;min-width:0}
.booking-seats{
  font-size:.82rem;color:var(--gray-lt);margin-bottom:.15rem
}
.booking-seats strong{color:var(--yellow)}
.booking-total{
  font-family:'Bebas Neue',sans-serif;font-size:1.5rem;
  letter-spacing:.04em;color:var(--orange)
}
.btn-confirm{
  display:inline-flex;align-items:center;gap:.5rem;
  padding:.85rem 2rem;border-radius:50px;border:none;
  font-family:'DM Sans',sans-serif;font-weight:800;font-size:.95rem;
  background:var(--orange);color:var(--bg);cursor:pointer;
  transition:background var(--tr),transform var(--tr),box-shadow var(--tr);
  box-shadow:0 4px 16px rgba(254,127,66,.35);flex-shrink:0
}
.btn-confirm:hover{background:var(--orange-dk);transform:translateY(-2px);box-shadow:0 8px 24px rgba(254,127,66,.5)}
.btn-confirm:disabled{
  background:var(--card2);color:var(--gray);box-shadow:none;
  cursor:not-allowed;transform:none
}

/* ── Lock timer ── */
.lock-timer{
  display:none;align-items:center;gap:.4rem;
  font-size:.8rem;font-weight:700;color:var(--orange);
  background:rgba(254,127,66,.12);border:1px solid rgba(254,127,66,.3);
  border-radius:50px;padding:.35rem .9rem
}
.lock-timer.visible{display:inline-flex}
.timer-val{font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:.04em}

/* ── Countdown warning ── */
.timer-warn{color:#ff4444!important}

/* ── Footer ── */
.site-footer{
  text-align:center;padding:1.5rem;color:var(--gray);
  font-size:.82rem;border-top:1px solid rgba(255,255,255,.06);margin-top:4rem
}

/* ── Responsive ── */
@media(max-width:600px){
  .seat{height:32px}
  .row-label{height:32px;font-size:.65rem}
  .seat-grid{gap:4px}
  .booking-bar-inner{flex-direction:column;align-items:stretch}
  .btn-confirm{width:100%;justify-content:center}
  .schedule-info{flex-direction:column;align-items:flex-start}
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
      <a href="logout.php" class="btn-nav">Logout</a>
    <?php else: ?>
      <a href="login.php" class="btn-nav">Login</a>
    <?php endif; ?>
  </div>
</nav>

<a href="javascript:history.back()" class="back-link">← Kembali ke Jadwal</a>

<main class="page-wrapper">

  <!-- Schedule info (populated by JS) -->
  <div class="schedule-info" id="scheduleInfo">
    <div>
      <div class="sched-title" id="infoTitle">Memuat jadwal...</div>
      <div class="sched-meta" id="infoMeta"></div>
    </div>
    <div class="sched-price" id="infoPrice"></div>
  </div>

  <!-- Legend -->
  <div class="legend">
    <div class="legend-item"><div class="legend-swatch sw-vacant"></div> Tersedia</div>
    <div class="legend-item"><div class="legend-swatch sw-selected"></div> Dipilih</div>
    <div class="legend-item"><div class="legend-swatch sw-locked"></div> Dikunci (sementara)</div>
    <div class="legend-item"><div class="legend-swatch sw-occupied"></div> Terjual</div>
  </div>

  <!-- Screen indicator -->
  <div class="screen-wrap">
    <div class="screen-bar"></div>
    <div class="screen-label">Layar</div>
  </div>

  <!-- Seat area (populated by JS) -->
  <div class="seat-area" id="seatArea">
    <!-- Loading skeleton -->
    <div class="loading-grid" id="loadingSkeleton">
      <?php for ($r = 0; $r < 6; $r++): ?>
      <div class="loading-row">
        <?php for ($c = 0; $c < 11; $c++): ?>
        <div class="skeleton" style="width:<?= $c===0?'28px':'100%' ?>;flex:<?= $c===0?'0 0 28px':'1' ?>"></div>
        <?php endfor; ?>
      </div>
      <?php endfor; ?>
    </div>
    <div id="seatGrid" style="display:none"></div>
    <div class="error-state" id="seatError" style="display:none">
      <i class="ph ph-warning-circle"></i>
      <p id="seatErrorMsg">Gagal memuat denah kursi.</p>
      <button onclick="loadSeats()" style="margin-top:1rem;padding:.6rem 1.5rem;background:var(--orange);color:var(--bg);border:none;border-radius:50px;font-weight:700;cursor:pointer">
        Coba Lagi
      </button>
    </div>
  </div>

</main>

<footer class="site-footer">
  <p>© <?= date('Y') ?> Evotix.id. All rights reserved.</p>
</footer>

<!-- Booking bar (sticky bottom) -->
<div class="booking-bar" id="bookingBar">
  <div class="booking-bar-inner">
    <div class="booking-summary">
      <div class="booking-seats">Kursi dipilih: <strong id="selectedLabels">—</strong></div>
      <div class="booking-total" id="totalPrice">Rp 0</div>
    </div>
    <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
      <div class="lock-timer" id="lockTimer">
        <i class="ph ph-timer"></i>
        Dikunci: <span class="timer-val" id="timerVal">10:00</span>
      </div>
      <button class="btn-confirm" id="btnConfirm" disabled>
        <i class="ph ph-credit-card"></i>
        Lanjut ke Pembayaran
      </button>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  const SCHEDULE_ID  = <?= (int)$schedule_id ?>;
  const API_SEATS    = '../api/get_seats.php';
  const API_LOCK     = '../api/lock_seat.php';
  const LOCK_SECONDS = 600; // 10 minutes
  const POLL_MS      = 15000; // re-fetch seats every 15s to catch other users' changes

  // ── State ─────────────────────────────────────────────────
  let allSeats      = [];
  let selectedIds   = new Set();   // seat_ids chosen by this user
  let seatPrice     = 0;
  let lockTimerInt  = null;
  let lockSecondsLeft = 0;
  let pollInterval  = null;

  // ── DOM refs ───────────────────────────────────────────────
  const skeleton     = document.getElementById('loadingSkeleton');
  const gridEl       = document.getElementById('seatGrid');
  const errorEl      = document.getElementById('seatError');
  const errorMsgEl   = document.getElementById('seatErrorMsg');
  const bookingBar   = document.getElementById('bookingBar');
  const btnConfirm   = document.getElementById('btnConfirm');
  const selectedLbl  = document.getElementById('selectedLabels');
  const totalPriceEl = document.getElementById('totalPrice');
  const lockTimerEl  = document.getElementById('lockTimer');
  const timerValEl   = document.getElementById('timerVal');
  const infoTitle    = document.getElementById('infoTitle');
  const infoMeta     = document.getElementById('infoMeta');
  const infoPriceEl  = document.getElementById('infoPrice');

  // ── Helpers ────────────────────────────────────────────────
  function fmtRp(n) {
    return 'Rp ' + n.toLocaleString('id-ID');
  }
  function fmtTime(s) {
    const m = Math.floor(s / 60), sec = s % 60;
    return String(m).padStart(2,'0') + ':' + String(sec).padStart(2,'0');
  }

  // ── Load seats from API ────────────────────────────────────
  async function loadSeats() {
    try {
      errorEl.style.display  = 'none';
      if (allSeats.length === 0) {
        skeleton.style.display = 'block';
        gridEl.style.display   = 'none';
      }

      const res  = await fetch(`${API_SEATS}?schedule_id=${SCHEDULE_ID}`, { cache: 'no-store' });
      const data = await res.json();

      if (data.error) throw new Error(data.error);

      allSeats  = data.seats;
      seatPrice = data.price;

      // Populate schedule info
      infoTitle.textContent = data.film_title;
      infoMeta.innerHTML = `
        <span class="sched-chip"><i class="ph ph-buildings"></i>${escHtml(data.studio_name)}</span>
        <span class="sched-chip"><i class="ph ph-calendar-blank"></i>${escHtml(data.show_date)}</span>
        <span class="sched-chip"><i class="ph ph-clock"></i>${escHtml(data.show_time)}</span>
      `;
      infoPriceEl.textContent = fmtRp(data.price) + ' / kursi';

      renderGrid(data.seats);

      skeleton.style.display = 'none';
      gridEl.style.display   = 'block';

    } catch (err) {
      skeleton.style.display = 'none';
      errorMsgEl.textContent = err.message || 'Gagal memuat denah kursi.';
      errorEl.style.display  = 'block';
    }
  }

  // ── Render seat grid ───────────────────────────────────────
  function renderGrid(seats) {
    if (!seats.length) {
      gridEl.innerHTML = '<p style="color:var(--gray-lt);text-align:center;padding:2rem">Tidak ada kursi ditemukan.</p>';
      return;
    }

    // Group seats by row
    const rowMap = {};
    seats.forEach(s => {
      if (!rowMap[s.row]) rowMap[s.row] = [];
      rowMap[s.row].push(s);
    });

    const rows   = Object.keys(rowMap).sort();
    const maxCols = Math.max(...Object.values(rowMap).map(r => r.length));

    // Insert aisle after col 5 if cols > 6
    const hasAisle = maxCols > 6;

    // Set CSS grid columns: row-label + seats (+ aisle gap)
    const gridCols = hasAisle ? maxCols + 1 : maxCols; // +1 for aisle spacer
    gridEl.style.setProperty('--cols', gridCols);
    gridEl.style.display = 'grid';
    gridEl.style.gridTemplateColumns = `28px repeat(${gridCols}, 1fr)`;
    gridEl.style.gap = '6px';

    gridEl.innerHTML = '';

    rows.forEach(row => {
      // Row label
      const label = document.createElement('div');
      label.className = 'row-label';
      label.textContent = row;
      gridEl.appendChild(label);

      const seatList = rowMap[row].sort((a,b) => a.number - b.number);
      let colIdx = 0;

      seatList.forEach(seat => {
        // Insert aisle gap after col 5 (between seats 5 and 6)
        if (hasAisle && colIdx === 5) {
          const aisle = document.createElement('div');
          aisle.className = 'seat aisle';
          gridEl.appendChild(aisle);
        }

        const btn = document.createElement('button');
        btn.className  = 'seat';
        btn.dataset.id = seat.seat_id;
        btn.dataset.label = seat.label;
        btn.innerHTML  = `<span class="seat-label">${escHtml(seat.label)}</span>`;

        // Determine status — selectedIds takes priority (user's own selection)
        const isSelected = selectedIds.has(seat.seat_id);
        if (isSelected) {
          btn.classList.add('selected');
        } else if (seat.status === 'occupied') {
          btn.classList.add('occupied');
          btn.disabled = true;
          btn.title = 'Kursi sudah terjual';
        } else if (seat.status === 'locked') {
          btn.classList.add('locked');
          btn.disabled = true;
          btn.title = 'Kursi sedang dipesan orang lain (maks. 10 menit)';
        } else {
          btn.classList.add('vacant');
        }

        btn.addEventListener('click', handleSeatClick);
        gridEl.appendChild(btn);
        colIdx++;
      });
    });
  }

  // ── Handle seat click ──────────────────────────────────────
  function handleSeatClick(e) {
    const btn    = e.currentTarget;
    const seatId = parseInt(btn.dataset.id, 10);
    const label  = btn.dataset.label;

    if (btn.disabled) return;

    if (selectedIds.has(seatId)) {
      // Deselect
      selectedIds.delete(seatId);
      btn.classList.replace('selected', 'vacant');
    } else {
      // Select (max 6 seats)
      if (selectedIds.size >= 6) {
        showToast('Maksimal 6 kursi per pemesanan.', 'warn');
        return;
      }
      selectedIds.add(seatId);
      btn.classList.replace('vacant', 'selected');
    }

    updateSummary();
  }

  // ── Update bottom bar summary ──────────────────────────────
  function updateSummary() {
    if (selectedIds.size === 0) {
      bookingBar.classList.remove('visible');
      btnConfirm.disabled = true;
      return;
    }

    // Get labels for selected seats
    const labels = [...selectedIds].map(id => {
      const seat = allSeats.find(s => s.seat_id === id);
      return seat ? seat.label : id;
    });

    selectedLbl.textContent = labels.join(', ');
    totalPriceEl.textContent = fmtRp(selectedIds.size * seatPrice);
    btnConfirm.disabled = false;
    bookingBar.classList.add('visible');
  }

  // ── Confirm → lock seats then redirect ────────────────────
  btnConfirm.addEventListener('click', async function () {
    if (selectedIds.size === 0) return;

    btnConfirm.disabled = true;
    btnConfirm.innerHTML = '<i class="ph ph-spinner" style="animation:spin 1s linear infinite"></i> Mengunci...';

    try {
      const res  = await fetch(API_LOCK, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({
          schedule_id: SCHEDULE_ID,
          seat_ids:    [...selectedIds],
        }),
      });
      const data = await res.json();

      if (data.error) {
        // Some seats became unavailable — refresh grid
        showToast(data.error, 'error');
        selectedIds.clear();
        await loadSeats();
        updateSummary();
        btnConfirm.disabled = false;
        btnConfirm.innerHTML = '<i class="ph ph-credit-card"></i> Lanjut ke Pembayaran';
        return;
      }

      // Lock successful — start countdown timer
      startLockTimer(LOCK_SECONDS);

      // Redirect to payment page
      const seatParam = [...selectedIds].join(',');
      window.location.href = `pembayaran.php?schedule_id=${SCHEDULE_ID}&seats=${seatParam}`;

    } catch (err) {
      showToast('Terjadi kesalahan. Coba lagi.', 'error');
      btnConfirm.disabled = false;
      btnConfirm.innerHTML = '<i class="ph ph-credit-card"></i> Lanjut ke Pembayaran';
    }
  });

  // ── Lock countdown timer ───────────────────────────────────
  function startLockTimer(seconds) {
    lockSecondsLeft = seconds;
    lockTimerEl.classList.add('visible');
    timerValEl.textContent = fmtTime(lockSecondsLeft);
    timerValEl.classList.remove('timer-warn');

    clearInterval(lockTimerInt);
    lockTimerInt = setInterval(() => {
      lockSecondsLeft--;
      timerValEl.textContent = fmtTime(lockSecondsLeft);

      if (lockSecondsLeft <= 60) timerValEl.classList.add('timer-warn');

      if (lockSecondsLeft <= 0) {
        clearInterval(lockTimerInt);
        lockTimerEl.classList.remove('visible');
        showToast('Waktu penguncian kursi habis. Silakan pilih ulang.', 'warn');
        selectedIds.clear();
        loadSeats();
        updateSummary();
      }
    }, 1000);
  }

  // ── Polling: refresh seats every 15s (for multi-user) ─────
  function startPolling() {
    pollInterval = setInterval(async () => {
      // Only re-fetch if user hasn't locked yet
      if (lockTimerInt) return;
      const res  = await fetch(`${API_SEATS}?schedule_id=${SCHEDULE_ID}`, { cache: 'no-store' });
      const data = await res.json();
      if (data.seats) {
        allSeats = data.seats;
        // Re-render but preserve selectedIds
        renderGrid(data.seats);
      }
    }, POLL_MS);
  }

  // ── Simple toast notification ──────────────────────────────
  function showToast(msg, type = 'info') {
    const colors = { info:'#7A4B47', warn:'#D95E1E', error:'#B32C1A' };
    const t = document.createElement('div');
    t.textContent = msg;
    Object.assign(t.style, {
      position:'fixed', bottom:'100px', left:'50%', transform:'translateX(-50%)',
      background: colors[type] || colors.info,
      color:'#fff', padding:'.75rem 1.5rem', borderRadius:'50px',
      fontWeight:'700', fontSize:'.9rem', zIndex:'200',
      boxShadow:'0 4px 20px rgba(0,0,0,.4)',
      transition:'opacity .4s ease',
      whiteSpace:'nowrap', maxWidth:'90vw'
    });
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity='0'; setTimeout(()=>t.remove(), 400); }, 3500);
  }

  // ── XSS safety ────────────────────────────────────────────
  function escHtml(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
  }

  // ── Spinner keyframe ───────────────────────────────────────
  const style = document.createElement('style');
  style.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
  document.head.appendChild(style);

  // ── Init ──────────────────────────────────────────────────
  loadSeats();
  startPolling();

  // Cleanup on leave
  window.addEventListener('beforeunload', () => {
    clearInterval(pollInterval);
    clearInterval(lockTimerInt);
  });

})();
</script>
</body>
</html>