<?php
session_start();

if (!isset($_SESSION['films'])) {
    $_SESSION['films'] = [
        ['id' => 1, 'judul' => 'Avengers: Doomsday',     'genre' => 'Action',  'durasi' => 148, 'rating' => 'SU',  'sutradara' => 'Russo Brothers',         'status' => 'Tayang',      'poster' => '🦸'],
        ['id' => 2, 'judul' => 'Mission: Impossible 8',  'genre' => 'Action',  'durasi' => 163, 'rating' => 'R13', 'sutradara' => 'Christopher McQuarrie',  'status' => 'Tayang',      'poster' => '🕵️'],
        ['id' => 3, 'judul' => 'Jumbo',                  'genre' => 'Animasi', 'durasi' => 95,  'rating' => 'SU',  'sutradara' => 'Ryan Adriandhy',         'status' => 'Tayang',      'poster' => '🐘'],
        ['id' => 4, 'judul' => 'The Dark Knight Returns','genre' => 'Action',  'durasi' => 152, 'rating' => 'R13', 'sutradara' => 'Christopher Nolan',      'status' => 'Coming Soon', 'poster' => '🦇'],
    ];
}

if (!isset($_SESSION['studios'])) {
    $_SESSION['studios'] = [
        ['id' => 1, 'nama' => 'Studio A', 'kapasitas' => 120, 'tipe' => 'Regular', 'fasilitas' => 'AC, Dolby Sound',       'status' => 'Aktif'],
        ['id' => 2, 'nama' => 'Studio B', 'kapasitas' => 80,  'tipe' => 'Premium', 'fasilitas' => 'AC, IMAX, Recliner',    'status' => 'Aktif'],
        ['id' => 3, 'nama' => 'Studio C', 'kapasitas' => 60,  'tipe' => 'Regular', 'fasilitas' => 'AC, Stereo',            'status' => 'Aktif'],
        ['id' => 4, 'nama' => 'Studio D', 'kapasitas' => 100, 'tipe' => '4DX',     'fasilitas' => 'AC, 4DX, Motion Seat', 'status' => 'Maintenance'],
    ];
}

if (!isset($_SESSION['tikets'])) {
    $_SESSION['tikets'] = [
        ['id' => 1, 'film' => 'Avengers: Doomsday',     'studio' => 'Studio A', 'tanggal' => '2026-06-06', 'jam' => '13:00', 'kursi' => 'A5', 'harga' => 50000, 'status' => 'terjual',  'pembeli' => 'Andi Pratama'],
        ['id' => 2, 'film' => 'Avengers: Doomsday',     'studio' => 'Studio A', 'tanggal' => '2026-06-06', 'jam' => '13:00', 'kursi' => 'B3', 'harga' => 50000, 'status' => 'terjual',  'pembeli' => 'Siti Nurhaliza'],
        ['id' => 3, 'film' => 'Mission: Impossible 8',  'studio' => 'Studio B', 'tanggal' => '2026-06-07', 'jam' => '16:30', 'kursi' => 'C1', 'harga' => 65000, 'status' => 'tersedia', 'pembeli' => ''],
        ['id' => 4, 'film' => 'Mission: Impossible 8',  'studio' => 'Studio B', 'tanggal' => '2026-06-07', 'jam' => '16:30', 'kursi' => 'D7', 'harga' => 65000, 'status' => 'dipesan',  'pembeli' => 'Budi Santoso'],
        ['id' => 5, 'film' => 'Jumbo',                  'studio' => 'Studio C', 'tanggal' => '2026-06-08', 'jam' => '10:00', 'kursi' => 'A1', 'harga' => 45000, 'status' => 'terjual',  'pembeli' => 'Dewi Lestari'],
        ['id' => 6, 'film' => 'Jumbo',                  'studio' => 'Studio C', 'tanggal' => '2026-06-08', 'jam' => '10:00', 'kursi' => 'B8', 'harga' => 45000, 'status' => 'tersedia', 'pembeli' => ''],
        ['id' => 7, 'film' => 'The Dark Knight Returns','studio' => 'Studio A', 'tanggal' => '2026-06-09', 'jam' => '19:00', 'kursi' => 'E4', 'harga' => 75000, 'status' => 'terjual',  'pembeli' => 'Rizky Maulana'],
        ['id' => 8, 'film' => 'The Dark Knight Returns','studio' => 'Studio A', 'tanggal' => '2026-06-09', 'jam' => '19:00', 'kursi' => 'E5', 'harga' => 75000, 'status' => 'dipesan',  'pembeli' => 'Fitriani'],
    ];
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function badgeStatus($status) {
    $map = [
        'terjual'      => ['label' => 'Terjual',      'class' => 'badge-terjual'],
        'dipesan'      => ['label' => 'Dipesan',      'class' => 'badge-dipesan'],
        'tersedia'     => ['label' => 'Tersedia',     'class' => 'badge-tersedia'],
        'Tayang'       => ['label' => 'Tayang',       'class' => 'badge-terjual'],
        'Coming Soon'  => ['label' => 'Coming Soon',  'class' => 'badge-dipesan'],
        'Aktif'        => ['label' => 'Aktif',        'class' => 'badge-terjual'],
        'Maintenance'  => ['label' => 'Maintenance',  'class' => 'badge-dipesan'],
        'Tidak Aktif'  => ['label' => 'Tidak Aktif',  'class' => 'badge-tersedia'],
    ];
    $b = $map[$status] ?? ['label' => $status, 'class' => ''];
    return "<span class=\"badge {$b['class']}\">{$b['label']}</span>";
}

function nextId($arr) {
    if (empty($arr)) return 1;
    return max(array_column($arr, 'id')) + 1;
}

function getFilmNames() {
    return array_column($_SESSION['films'], 'judul');
}

function getStudioNames() {
    return array_column($_SESSION['studios'], 'nama');
}
