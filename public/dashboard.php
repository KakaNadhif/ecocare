<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireUserLogin();

$conn = getConnection();
$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT p.*, k.nama as kategori FROM pengaduan p JOIN kategori k ON p.kategori_id=k.id WHERE p.user_id=? ORDER BY p.tanggal_lapor DESC");
$stmt->bind_param('i', $userId);
$stmt->execute();
$myLaporan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stats = ['menunggu'=>0,'diproses'=>0,'selesai'=>0,'ditolak'=>0];
foreach ($myLaporan as $l) $stats[$l['status']]++;

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li><a href="../index.php">Beranda</a></li>
    <li><a href="dashboard.php" class="active">Dashboard</a></li>
    <li><a href="buat-laporan.php">Buat Laporan</a></li>
    <li><a href="cek-status.php">Cek Status</a></li>
  </ul>
  <div style="display:flex;align-items:center;gap:12px;">
    <div class="profile-avatar"><?= strtoupper(substr($_SESSION['user_nama'],0,1)) ?></div>
    <span style="font-weight:600;font-size:0.9rem;"><?= sanitize($_SESSION['user_nama']) ?></span>
    <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
  </div>
</nav>

<div class="user-page-header">
  <div style="max-width:1100px;margin:0 auto;">
    <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:4px;">Dashboard Saya</h1>
    <p style="color:var(--text-secondary);">Selamat datang, <?= sanitize($_SESSION['user_nama']) ?>! Pantau semua laporan Anda di sini.</p>
  </div>
</div>

<div style="max-width:1100px;margin:0 auto;padding:32px 48px 60px;">
  <!-- Stats -->
  <div class="stat-cards" style="margin-bottom:32px;">
    <div class="stat-card">
      <div class="stat-card-icon" style="background:var(--mint);">📋</div>
      <div class="stat-card-info"><div class="number"><?= count($myLaporan) ?></div><div class="label">Total Laporan</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-card-icon" style="background:#fef3c7;">⏳</div>
      <div class="stat-card-info"><div class="number" style="color:var(--warning);"><?= $stats['menunggu'] ?></div><div class="label">Menunggu</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-card-icon" style="background:#dbeafe;">🔄</div>
      <div class="stat-card-info"><div class="number" style="color:#0284c7;"><?= $stats['diproses'] ?></div><div class="label">Diproses</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-card-icon" style="background:var(--mint);">✅</div>
      <div class="stat-card-info"><div class="number" style="color:var(--primary);"><?= $stats['selesai'] ?></div><div class="label">Selesai</div></div>
    </div>
  </div>

  <!-- Laporan -->
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h2 style="font-size:1.2rem;font-weight:700;">Laporan Saya</h2>
    <a href="buat-laporan.php" class="btn btn-primary btn-sm">+ Buat Laporan Baru</a>
  </div>

  <div class="eco-table" style="overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;">
      <thead>
        <tr>
          <th>KODE</th><th>JUDUL</th><th>KATEGORI</th><th>TANGGAL</th><th>STATUS</th><th>AKSI</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($myLaporan)): ?>
        <tr><td colspan="6">
          <div class="empty-state">
            <div class="icon">📭</div>
            <h3>Belum ada laporan</h3>
            <p>Mulai buat laporan pertamamu sekarang!</p>
            <a href="buat-laporan.php" class="btn btn-primary btn-sm" style="margin-top:16px;">+ Buat Laporan</a>
          </div>
        </td></tr>
        <?php else: foreach ($myLaporan as $l): $b = getStatusBadge($l['status']); ?>
        <tr>
          <td><code><?= $l['kode_laporan'] ?></code></td>
          <td style="font-weight:500;max-width:240px;"><span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:240px;"><?= sanitize($l['judul']) ?></span></td>
          <td><span class="badge badge-primary"><?= sanitize($l['kategori']) ?></span></td>
          <td style="font-size:0.83rem;color:var(--text-muted);"><?= date('d M Y', strtotime($l['tanggal_lapor'])) ?></td>
          <td><span class="badge <?= $b['class'] ?>"><?= $b['icon'] ?> <?= $b['label'] ?></span></td>
          <td><a href="cek-status.php?kode=<?= $l['kode_laporan'] ?>" class="btn btn-primary btn-sm">Detail</a></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
