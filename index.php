<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$conn = getConnection();
$stats = [];
$res = $conn->query("SELECT status, COUNT(*) as c FROM pengaduan GROUP BY status");
while ($r = $res->fetch_assoc()) $stats[$r['status']] = $r['c'];
$total = array_sum($stats);

$recent = $conn->query("SELECT p.kode_laporan, p.judul, p.status, p.tanggal_lapor, k.nama as kategori FROM pengaduan p JOIN kategori k ON p.kategori_id=k.id ORDER BY p.tanggal_lapor DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
$conn->close();

$userNama = $_SESSION['user_nama'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EcoCare – Laporkan Masalah Lingkunganmu</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <a href="index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li><a href="index.php" class="active">Beranda</a></li>
    <li><a href="#cara-melapor">Alur Laporan</a></li>
    <li><a href="#statistik">Statistik</a></li>
    <li><a href="#laporan-terkini">Laporan Terkini</a></li>
  </ul>
  <?php if ($userNama): ?>
  <div style="display:flex;align-items:center;gap:12px;">
    <a href="public/dashboard.php" style="display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--text);font-weight:600;font-size:0.9rem;">
      <div class="profile-avatar"><?= strtoupper(substr($userNama,0,1)) ?></div>
      <?= sanitize($userNama) ?>
    </a>
    <a href="public/logout.php" class="btn btn-sm btn-secondary">Keluar</a>
  </div>
  <?php else: ?>
  <a href="public/login.php" class="btn btn-sm btn-outline-primary btn-nav-login">Masuk</a>
  <?php endif; ?>
</nav>

<section class="hero" id="beranda">
  <div class="hero-content animate">
    <h1>Laporkan Masalah Lingkunganmu, Mari Pulihkan Bersama</h1>
    <p>Sampaikan keluhan terkait lingkungan di sekitarmu secara langsung kepada pihak berwenang. Pantau status laporanmu hingga tuntas.</p>
    <div class="hero-actions">
      <a href="public/buat-laporan.php" class="btn btn-primary btn-lg">Buat Laporan</a>
      <a href="public/cek-status.php" class="btn btn-outline-primary btn-lg">Cek Status Laporan</a>
    </div>
  </div>

  <div class="hero-illustration">
    <img src="assets/img/amico.svg" alt="Ilustrasi Pengaduan Lingkungan" style="width:100%;max-width:520px;height:auto;display:block;">
  </div>
</section>

<div class="stats-bar" id="statistik">
  <div class="stat-item">
    <div class="stat-number" data-count="<?= $total ?>"><?= $total ?></div>
    <div class="stat-label">Total Laporan</div>
  </div>
  <div class="stat-item">
    <div class="stat-number" data-count="<?= $stats['menunggu']??0 ?>"><?= $stats['menunggu']??0 ?></div>
    <div class="stat-label">Menunggu</div>
  </div>
  <div class="stat-item">
    <div class="stat-number" data-count="<?= $stats['diproses']??0 ?>"><?= $stats['diproses']??0 ?></div>
    <div class="stat-label">Diproses</div>
  </div>
  <div class="stat-item">
    <div class="stat-number" data-count="<?= $stats['selesai']??0 ?>"><?= $stats['selesai']??0 ?></div>
    <div class="stat-label">Diselesaikan</div>
  </div>
</div>

<section class="section section-white" id="cara-melapor">
  <div class="container" style="max-width:1100px;margin:0 auto;">
    <div class="section-header">
      <h2>Bagaimana Cara Melapor?</h2>
      <p>Proses pengaduan yang mudah, cepat, dan transparan hanya dengan 3 langkah</p>
    </div>
    <div class="steps-grid">
      <div class="step-card">
        <img src="assets/img/mdi_form.svg" class="step-icon" alt="Proses Tindak Lanjut">
        <h3>1. Tulis Laporan</h3>
        <p>Jelaskan masalah lingkungan yang kamu temui dengan detail beserta foto bukti lokasi.</p>
      </div>
      <div class="step-card">
        <img src="assets/img/mdi_gear.svg" class="step-icon" alt="Proses Tindak Lanjut">
        <h3>2. Proses Tindak Lanjut</h3>
        <p>Laporanmu akan diverifikasi dan langsung diteruskan ke instansi terkait untuk segera ditangani.</p>
      </div>
      <div class="step-card">
        <img src="assets/img/material-symbols_check.svg" class="step-icon" alt="Proses Tindak Lanjut">
        <h3>3. Masalah Selesai</h3>
        <p>Dapatkan notifikasi real-time saat masalah di lingkunganmu sudah berhasil diselesaikan.</p>
      </div>
    </div>
  </div>
</section>

<section class="section section-mint" id="laporan-terkini">
  <div class="table-section">
    <div class="table-header" style="margin-bottom:24px;">
      <div>
        <h2>Laporan Terkini</h2>
        <p>Transparansi penanganan setiap pengaduan yang masuk</p>
      </div>
      <a href="public/daftar-laporan.php" class="btn btn-primary btn-sm">Lihat Semua →</a>
    </div>

    <div class="eco-table" style="overflow:hidden;">
      <table style="width:100%;border-collapse:collapse;">
        <thead>
          <tr>
            <th>KODE LAPORAN</th>
            <th>JUDUL</th>
            <th>KATEGORI</th>
            <th>TANGGAL</th>
            <th>STATUS</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recent)): ?>
          <tr><td colspan="5"><div class="empty-state"><div class="icon">📭</div><h3>Belum ada laporan</h3></div></td></tr>
          <?php else: foreach ($recent as $p): $b = getStatusBadge($p['status']); ?>
          <tr>
            <td><code><?= $p['kode_laporan'] ?></code></td>
            <td style="max-width:280px;font-weight:500;"><?= sanitize($p['judul']) ?></td>
            <td><span class="badge badge-primary"><?= sanitize($p['kategori']) ?></span></td>
            <td style="color:var(--text-muted);font-size:0.85rem;"><?= date('d M Y', strtotime($p['tanggal_lapor'])) ?></td>
            <td><span class="badge <?= $b['class'] ?>"><?= $b['icon'] ?> <?= $b['label'] ?></span></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<footer>
  <div class="footer-grid">
    <div>
      <div class="footer-brand">Eco<span>Care</span></div>
      <p>Platform pelaporan masalah lingkungan yang transparan dan terpercaya. Bersama kita jaga bumi untuk generasi mendatang.</p>
    </div>
    <div>
      <h4>Navigasi</h4>
      <ul>
        <li><a href="index.php">Beranda</a></li>
        <li><a href="public/buat-laporan.php">Buat Laporan</a></li>
        <li><a href="public/daftar-laporan.php">Daftar Laporan</a></li>
        <li><a href="public/cek-status.php">Cek Status</a></li>
      </ul>
    </div>
    <div>
      <h4>Lainnya</h4>
      <ul>
        <li><a href="public/login.php">Login</a></li>
        <li><a href="public/register.php">Daftar Akun</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <p>© <?= date('Y') ?> EcoCare – Sistem Pengaduan Lingkungan.</p>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
