<?php /* cek-status.php */ ?>
<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

$conn = getConnection();
$pengaduan = null; $error = '';
$kodeInput = sanitize($_GET['kode']??$_POST['kode']??'');

if ($kodeInput) {
    $stmt = $conn->prepare("SELECT p.*, k.nama as kategori FROM pengaduan p JOIN kategori k ON p.kategori_id=k.id WHERE p.kode_laporan=?");
    $stmt->bind_param('s', $kodeInput);
    $stmt->execute();
    $pengaduan = $stmt->get_result()->fetch_assoc();
    if (!$pengaduan) $error = 'Kode laporan tidak ditemukan.';
    $stmt->close();

    if ($pengaduan) {
        $tanggapanList = $conn->query("SELECT t.*, a.nama as admin_nama FROM tanggapan t JOIN admin a ON t.admin_id=a.id WHERE t.pengaduan_id={$pengaduan['id']} ORDER BY t.created_at ASC")->fetch_all(MYSQLI_ASSOC);
    }
}

$conn->close();

function getStep($s) { return ['menunggu'=>1,'diproses'=>2,'selesai'=>3,'ditolak'=>3][$s]??1; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cek Status – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li><a href="../index.php">Beranda</a></li>
    <?php if (isUserLoggedIn()): ?><li><a href="dashboard.php">Dashboard</a></li><?php endif; ?>
    <li><a href="buat-laporan.php">Buat Laporan</a></li>
    <li><a href="cek-status.php" class="active">Cek Status</a></li>
    <li>
      <a href="notifikasi.php" style="position:relative;">
        Notifikasi
      </a>
    </li>
  </ul>
  <?php if (isUserLoggedIn()): ?>
  <div style="display:flex;align-items:center;gap:10px;">
    <a href="dashboard.php" style="display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--text);font-weight:600;font-size:0.9rem;">
    <div class="profile-avatar"><?= strtoupper(substr($_SESSION['user_nama'],0,1)) ?></div>
    <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
  </div>
  <?php else: ?>
  <a href="login.php" class="btn btn-sm btn-outline-primary btn-nav-login">Masuk</a>
  <?php endif; ?>
</nav>

<div class="page-header">
  <div style="max-width:760px;margin:0 auto;">
    <div class="breadcrumb"><a href="../index.php">Beranda</a><span>/</span><span>Cek Status</span></div>
    <h1>Cek Status Laporan</h1>
    <p>Masukkan kode laporan untuk melihat perkembangan pengaduan Anda</p>
  </div>
</div>

<div style="max-width:760px;margin:0 auto;padding:32px 20px 60px;">

  <div class="card" style="margin-bottom:24px;">
    <div class="card-body">
      <form method="GET" style="display:flex;gap:12px;align-items:flex-end;">
        <div class="form-group" style="flex:1;margin-bottom:0;">
          <label class="form-label">Kode Laporan</label>
          <input type="text" name="kode" class="form-control" placeholder="Contoh: ECO-2024-001" value="<?= $kodeInput ?>" style="text-transform:uppercase;letter-spacing:1px;" id="kodeInput">
        </div>
        <button type="submit" class="btn btn-primary" style="height:44px;">🔍 Cari</button>
      </form>
    </div>
  </div>

  <?php if ($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

  <?php if ($pengaduan):
    $badge = getStatusBadge($pengaduan['status']);
    $step  = getStep($pengaduan['status']);
  ?>
  <div class="card" style="border-top:4px solid var(--primary);margin-bottom:20px;">
    <div class="card-header">
      <div><div class="card-title">Detail Laporan</div><code style="font-size:0.78rem;"><?= $pengaduan['kode_laporan'] ?></code></div>
      <span class="badge <?= $badge['class'] ?>" style="font-size:0.88rem;padding:7px 14px;"><?= $badge['icon'] ?> <?= $badge['label'] ?></span>
    </div>
    <div class="card-body">
      <?php if ($pengaduan['status']!=='ditolak'): ?>
      <div style="margin-bottom:24px;">
        <div style="font-size:0.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:14px;">Progress</div>
        <div class="tracker">
          <div class="tracker-step done"><div class="tracker-dot">✓</div><div class="tracker-label">Diterima</div></div>
          <div class="tracker-step <?= $step>=2?($step===2?'active':'done'):'' ?>"><div class="tracker-dot"><?= $step>2?'✓':'2' ?></div><div class="tracker-label">Diproses</div></div>
          <div class="tracker-step <?= $step>=3?'done':'' ?>"><div class="tracker-dot"><?= $step>=3?'✓':'3' ?></div><div class="tracker-label">Selesai</div></div>
        </div>
      </div>
      <?php else: ?>
      <div class="alert alert-danger" style="margin-bottom:20px;">❌ Laporan ini ditolak. Lihat tanggapan admin di bawah.</div>
      <?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px;">
        <div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px;"><div style="font-size:0.72rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-bottom:3px;">Kategori</div><div style="font-weight:600;font-size:0.88rem;"><?= sanitize($pengaduan['kategori']) ?></div></div>
        <div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px;"><div style="font-size:0.72rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-bottom:3px;">Tanggal Lapor</div><div style="font-weight:600;font-size:0.88rem;"><?= date('d F Y', strtotime($pengaduan['tanggal_lapor'])) ?></div></div>
        <?php if ($pengaduan['lokasi']): ?><div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px;grid-column:1/-1;"><div style="font-size:0.72rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-bottom:3px;">Lokasi</div><div style="font-weight:600;font-size:0.88rem;"><?= sanitize($pengaduan['lokasi']) ?></div></div><?php endif; ?>
      </div>

      <h3 style="font-size:1rem;font-weight:700;margin-bottom:10px;"><?= sanitize($pengaduan['judul']) ?></h3>
      <p style="font-size:0.9rem;color:var(--text-secondary);line-height:1.7;margin-bottom:16px;"><?= nl2br(sanitize($pengaduan['isi_laporan'])) ?></p>

      <?php if (!empty($tanggapanList)): ?>
      <div style="border-top:1px solid var(--border-light);padding-top:16px;margin-top:4px;">
        <div style="font-size:0.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:14px;">💬 Tanggapan Petugas</div>
        <?php foreach ($tanggapanList as $t): ?>
        <div style="background:var(--mint);border-radius:var(--radius-sm);padding:14px 16px;margin-bottom:10px;">
          <div style="display:flex;justify-content:space-between;margin-bottom:7px;">
            <span style="font-weight:700;font-size:0.85rem;color:var(--primary);">🛡️ <?= sanitize($t['admin_nama']) ?></span>
            <span style="font-size:0.75rem;color:var(--text-muted);"><?= date('d M Y H:i', strtotime($t['created_at'])) ?></span>
          </div>
          <p style="font-size:0.88rem;line-height:1.65;"><?= nl2br(sanitize($t['isi_tanggapan'])) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div style="background:var(--bg);border-radius:var(--radius-sm);padding:18px;text-align:center;color:var(--text-muted);font-size:0.88rem;margin-top:8px;">
        ⏳ Tanggapan petugas belum tersedia. Kami akan segera menindaklanjuti.
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div style="display:flex;gap:12px;justify-content:center;">
    <button onclick="copyText('<?= $pengaduan['kode_laporan'] ?>')" class="btn btn-primary btn-sm">📋 Salin Kode</button>
    <a href="daftar-laporan.php" class="btn btn-secondary btn-sm">Daftar Laporan</a>
  </div>

  <?php elseif (!$kodeInput): ?>
  <div class="card">
    <div class="card-body">
      <div class="empty-state">
        <div class="icon">🔍</div>
        <h3>Masukkan Kode Laporan</h3>
        <p>Format: <strong>ECO-TAHUN-NOMOR</strong><br>Contoh: <strong>ECO-2024-001</strong></p>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<script src="../assets/js/main.js"></script>
<script>document.getElementById('kodeInput')?.addEventListener('input',function(){this.value=this.value.toUpperCase();});</script>
</body>
</html>
