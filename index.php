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

<section class="section section-white" id="cara-melapor">
  <div class="container" style="max-width:1100px;margin:0 auto;">
    <div class="section-header">
      <h2>Bagaimana Cara Melapor?</h2>
      <p>Proses pengaduan yang mudah, cepat, dan transparan hanya dengan 3 langkah</p>
    </div>
    <div class="steps-grid">
      <div class="step-card">
        <svg class="step-icon" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="8" y="4" width="32" height="40" rx="4" fill="currentColor" opacity=".15"/>
          <rect x="14" y="14" width="20" height="3" rx="1.5" fill="currentColor"/>
          <rect x="14" y="21" width="16" height="3" rx="1.5" fill="currentColor"/>
          <rect x="14" y="28" width="18" height="3" rx="1.5" fill="currentColor"/>
          <rect x="8" y="4" width="32" height="8" rx="4" fill="currentColor" opacity=".3"/>
        </svg>
        <h3>1. Tulis Laporan</h3>
        <p>Jelaskan masalah lingkungan yang kamu temui dengan detail beserta foto bukti lokasi.</p>
      </div>
      <div class="step-card">
        <svg class="step-icon" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="24" cy="24" r="18" fill="currentColor" opacity=".15"/>
          <path d="M24 14 L24 24 L32 28" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
          <circle cx="24" cy="24" r="3" fill="currentColor"/>
          <path d="M18 10 Q24 6 30 10" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" fill="none"/>
          <path d="M36 30 Q38 36 34 40" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" fill="none"/>
          <path d="M12 30 Q10 36 14 40" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" fill="none"/>
        </svg>
        <h3>2. Proses Tindak Lanjut</h3>
        <p>Laporanmu akan diverifikasi dan langsung diteruskan ke instansi terkait untuk segera ditangani.</p>
      </div>
      <div class="step-card">
        <svg class="step-icon" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="24" cy="24" r="18" fill="currentColor" opacity=".15"/>
          <path d="M14 24 L21 31 L34 18" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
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

<section id="about-me" class="about-me-section">
  <div class="container">
    <div class="about-me-grid">
      
      <div class="profile-image-wrapper">
        <div class="image-frame">
          <img src="assets/img/profile.jpeg" alt="Foto Profil Saya" class="profile-img">
        </div>
        <div class="experience-badge">
          <span class="badge-number">#</span>
          <span class="badge-text">Web<br>Developer</span>
        </div>
      </div>

      <div class="profile-content">
        <span class="greeting">Halo, perkenalkan!</span>
        <h2 class="profile-name">Saya <span>Kaka Nadhif Ahnaf Zano</span></h2>
        <h3 class="profile-role">Siswa SMK Telkom Sidoarjo</h3>
        
        <p class="profile-desc">
          Saya adalah orang di balik pembuatan website <strong>EcoCare</strong> ini. Sebagai siswa yang sedang menjalankan Uji Kenaikan Level, saya memiliki minat yang besar dalam merancang antarmuka (UI/UX) dan membangun sistem berbasis web yang fungsional serta bermanfaat bagi masyarakat.
        </p>

        <div class="skills-wrapper">
          <h4 class="skills-title">Keahlian & Teknologi:</h4>
          <div class="skills-tags">
            <span class="tag">Figma (UI/UX)</span>
            <span class="tag">HTML & CSS</span>
          </div>
        </div>

      </div>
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
        <li><a href="admin/login.php">Admin Panel</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <p>© <?= date('Y') ?> EcoCare – Sistem Pengaduan Lingkungan. Dibuat untuk lingkungan yang lebih baik. 🌿</p>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
