<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$conn = getConnection();
$sRes = $conn->query("SELECT status, COUNT(*) as c FROM pengaduan GROUP BY status");
$stats = [];
while ($r = $sRes->fetch_assoc()) $stats[$r['status']] = $r['c'];
$total = array_sum($stats);
$totalUsers = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$recent = $conn->query("SELECT p.*,k.nama as kategori FROM pengaduan p JOIN kategori k ON p.kategori_id=k.id ORDER BY p.tanggal_lapor DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard – EcoCare Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li style="color:var(--text-secondary);font-size:0.85rem;"><?= sanitize($_SESSION['admin_nama']) ?></li>
  </ul>
  <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
</nav>

<div class="admin-layout">
  <aside class="sidebar">
    <div style="padding:16px 20px 12px;"><div style="font-size:1rem;font-weight:700;color:white;">Dashboard Admin</div></div>
    <div class="sidebar-label">Menu</div>
    <a href="dashboard.php" class="active"><img src="../assets/img/home.svg">Dashboard</a>
    <a href="pengaduan.php"><img src="../assets/img/report.svg">Kelola Pengaduan</a>
    <a href="users.php"><img src="../assets/img/person.svg" width="23px">Data Pengguna</a>
    <a href="kategori.php"><img src="../assets/img/category.svg">Kelola Kategori</a>
    <a href="event.php"><img src="../assets/img/notif.svg">Event & Notifikasi</a>
    <div class="sidebar-label" style="margin-top:8px;">Filter</div>
    <a href="pengaduan.php?status=menunggu">Menunggu <span style="margin-left:auto;background:rgba(251,191,36,.3);color:#fbbf24;padding:1px 7px;border-radius:10px;font-size:.72rem;"><?= $stats['menunggu']??0 ?></span></a>
    <a href="pengaduan.php?status=diproses">Diproses <span style="margin-left:auto;background:rgba(59,130,246,.3);color:#60a5fa;padding:1px 7px;border-radius:10px;font-size:.72rem;"><?= $stats['diproses']??0 ?></span></a>
    <a href="pengaduan.php?status=selesai">Selesai <span style="margin-left:auto;background:rgba(59, 246, 90, 0.3);color:#4de451;padding:1px 7px;border-radius:10px;font-size:.72rem;"><?= $stats['selesai']??0 ?></span></a>
    <div class="sidebar-label" style="margin-top:8px;">Akun</div>
    <a href="profil.php">Profil</a>
    <a href="logout.php" style="color:rgba(252,165,165,.8)">Logout</a>
  </aside>

  <main class="admin-content">
    <div style="margin-bottom:24px;">
      <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:4px;">Dashboard</h1>
      <p style="color:var(--text-secondary);font-size:0.88rem;">Selamat datang, <?= sanitize($_SESSION['admin_nama']) ?>!</p>
    </div>

    <div class="stat-cards">
      <div class="stat-card"><img src="../assets/img/document.svg" alt="Total Laporan" style="width: 45px;"><div class="stat-card-info"><div class="number"><?= $total ?></div><div class="label">Total Laporan</div></div></div>
      <div class="stat-card"><img src="../assets/img/time.svg" alt="Menunggu" style="width: 45px;"><div class="stat-card-info"><div class="number"><?= $stats['menunggu']??0 ?></div><div class="label">Menunggu</div></div></div>
      <div class="stat-card"><img src="../assets/img/process.svg" alt="Proses" style="width: 45px;"><div class="stat-card-info"><div class="number"><?= $stats['diproses']??0 ?></div><div class="label">Diproses</div></div></div>
      <div class="stat-card"><img src="../assets/img/succes.svg" alt="Sukses" style="width: 45px;"><div class="stat-card-info"><div class="number"><?= $stats['selesai']??0 ?></div><div class="label">Selesai</div></div></div>
      <div class="stat-card"><img src="../assets/img/people.svg" alt="User" style="width: 50px;"><div class="stat-card-info"><div class="number"><?= $totalUsers ?></div><div class="label">Pengguna</div></div></div>
    </div>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:22px;align-items:start;">
      <div class="card">
        <div class="card-header"><div class="card-title">Laporan Terbaru</div><a href="pengaduan.php" class="btn btn-primary btn-sm">Lihat Semua</a></div>
        <div style="overflow-x:auto;">
          <table style="width:100%;border-collapse:collapse;font-size:0.87rem;">
            <thead><tr style="background:var(--primary);">
              <th style="padding:12px 16px;text-align:left;color:white;font-size:0.75rem;text-transform:uppercase;letter-spacing:.5px;">Kode</th>
              <th style="padding:12px 16px;text-align:left;color:white;font-size:0.75rem;text-transform:uppercase;letter-spacing:.5px;">Judul</th>
              <th style="padding:12px 16px;text-align:left;color:white;font-size:0.75rem;text-transform:uppercase;letter-spacing:.5px;">Waktu</th>
              <th style="padding:12px 16px;text-align:left;color:white;font-size:0.75rem;text-transform:uppercase;letter-spacing:.5px;">Status</th>
              <th style="padding:12px 16px;text-align:left;color:white;font-size:0.75rem;text-transform:uppercase;letter-spacing:.5px;">Aksi</th>
            </tr></thead>
            <tbody>
              <?php foreach($recent as $p): $b=getStatusBadge($p['status']); ?>
              <tr style="border-bottom:1px solid var(--border-light);">
                <td style="padding:13px 16px;"><code><?= $p['kode_laporan'] ?></code></td>
                <td style="padding:13px 16px;max-width:200px;"><span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;font-weight:500;"><?= sanitize($p['judul']) ?></span></td>
                <td style="padding:13px 16px;color:var(--text-muted);font-size:0.8rem;white-space:nowrap;"><?= timeAgo($p['tanggal_lapor']) ?></td>
                <td style="padding:13px 16px;"><span class="badge <?= $b['class'] ?>" style="font-size:.72rem;"><?= $b['icon'] ?> <?= $b['label'] ?></span></td>
                <td style="padding:13px 16px;"><a href="detail-pengaduan.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm">Tinjau</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><div class="card-title">Persentase Status</div></div>
        <div class="card-body">
          <?php
          $statusList=['menunggu'=>['Menunggu','#d97706'],'diproses'=>['Diproses','#0284c7'],'selesai'=>['Selesai','var(--primary)'],'ditolak'=>['Ditolak','#dc2626']];
          foreach($statusList as $k=>[$label,$color]):
            $count=$stats[$k]??0; $pct=$total>0?round($count/$total*100):0;
          ?>
          <div style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;font-size:0.82rem;font-weight:600;margin-bottom:5px;"><span><?= $label ?></span><span><?= $count ?> (<?= $pct ?>%)</span></div>
            <div style="background:var(--bg);border-radius:6px;height:8px;overflow:hidden;"><div style="height:100%;width:<?= $pct ?>%;background:<?= $color ?>;border-radius:6px;"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
