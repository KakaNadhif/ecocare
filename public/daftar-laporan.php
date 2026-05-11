<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

$conn = getConnection();
$perPage = 10; $page = max(1,intval($_GET['page']??1)); $offset=($page-1)*$perPage;
$search=sanitize($_GET['search']??''); $statusF=sanitize($_GET['status']??''); $katF=intval($_GET['kategori']??0);
$where=["1=1"]; $params=[]; $types='';
if($search){$where[]="(p.judul LIKE ? OR p.kode_laporan LIKE ?)";$like="%$search%";$params[]=$like;$params[]=$like;$types.='ss';}
if($statusF){$where[]="p.status=?";$params[]=$statusF;$types.='s';}
if($katF){$where[]="p.kategori_id=?";$params[]=$katF;$types.='i';}
$ws=implode(' AND ',$where);
$stmt=$conn->prepare("SELECT COUNT(*) as c FROM pengaduan p WHERE $ws");
if($types) $stmt->bind_param($types,...$params);
$stmt->execute(); $total=$stmt->get_result()->fetch_assoc()['c']; $totalPages=ceil($total/$perPage); $stmt->close();
$ap=array_merge($params,[$perPage,$offset]); $at=$types.'ii';
$stmt=$conn->prepare("SELECT p.kode_laporan,p.judul,p.status,p.tanggal_lapor,p.lokasi,k.nama as kategori FROM pengaduan p JOIN kategori k ON p.kategori_id=k.id WHERE $ws ORDER BY p.tanggal_lapor DESC LIMIT ? OFFSET ?");
$stmt->bind_param($at,...$ap); $stmt->execute(); $list=$stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
$kategoris=$conn->query("SELECT * FROM kategori ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
$conn->close();
function bQ($e=[]){$p=array_merge($_GET,$e);unset($p['page']);return http_build_query(array_filter($p));}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Laporan – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li><a href="../index.php">Beranda</a></li>
    <?php if (isUserLoggedIn()): ?><li><a href="dashboard.php">Dashboard</a></li><?php endif; ?>
    <li><a href="daftar-laporan.php" class="active">Laporan</a></li>
    <li><a href="cek-status.php">Cek Status</a></li>
  </ul>
  <?php if (isUserLoggedIn()): ?>
  <div style="display:flex;align-items:center;gap:10px;">
    <div class="profile-avatar"><?= strtoupper(substr($_SESSION['user_nama'],0,1)) ?></div>
    <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
  </div>
  <?php else: ?>
  <a href="login.php" class="btn btn-sm btn-outline-primary btn-nav-login">Masuk</a>
  <?php endif; ?>
</nav>

<div class="page-header">
  <div style="max-width:1100px;margin:0 auto;">
    <div class="breadcrumb"><a href="../index.php">Beranda</a><span>/</span><span>Daftar Laporan</span></div>
    <h1>Daftar Laporan Publik</h1>
    <p>Transparansi penanganan seluruh pengaduan yang masuk</p>
  </div>
</div>

<div style="max-width:1100px;margin:0 auto;padding:32px 20px 60px;">
  <div class="card" style="margin-bottom:20px;">
    <div class="card-body">
      <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
        <div class="form-group" style="flex:1;min-width:200px;margin-bottom:0;">
          <label class="form-label">Cari</label>
          <input type="text" name="search" class="form-control" placeholder="Judul atau kode laporan..." value="<?= $search ?>">
        </div>
        <div class="form-group" style="min-width:150px;margin-bottom:0;">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <option value="">Semua</option>
            <option value="menunggu" <?= $statusF==='menunggu'?'selected':'' ?>>⏳ Menunggu</option>
            <option value="diproses" <?= $statusF==='diproses'?'selected':'' ?>>🔄 Diproses</option>
            <option value="selesai"  <?= $statusF==='selesai' ?'selected':'' ?>>✅ Selesai</option>
            <option value="ditolak"  <?= $statusF==='ditolak' ?'selected':'' ?>>❌ Ditolak</option>
          </select>
        </div>
        <div class="form-group" style="min-width:170px;margin-bottom:0;">
          <label class="form-label">Kategori</label>
          <select name="kategori" class="form-control">
            <option value="">Semua</option>
            <?php foreach($kategoris as $k): ?><option value="<?=$k['id']?>" <?=$katF===$k['id']?'selected':''?>><?=sanitize($k['nama'])?></option><?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;gap:8px;margin-bottom:0;">
          <button type="submit" class="btn btn-primary" style="height:44px;">🔍 Cari</button>
          <a href="daftar-laporan.php" class="btn btn-secondary" style="height:44px;">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
    <p style="font-size:0.85rem;color:var(--text-muted);">Menampilkan <strong><?= count($list) ?></strong> dari <strong><?= $total ?></strong> laporan</p>
    <a href="buat-laporan.php" class="btn btn-primary btn-sm">+ Buat Laporan</a>
  </div>

  <div class="eco-table" style="overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;">
      <thead><tr><th>KODE</th><th>JUDUL</th><th>KATEGORI</th><th>LOKASI</th><th>TANGGAL</th><th>STATUS</th><th>AKSI</th></tr></thead>
      <tbody>
        <?php if(empty($list)): ?>
        <tr><td colspan="7"><div class="empty-state"><div class="icon">📭</div><h3>Tidak ada laporan</h3></div></td></tr>
        <?php else: foreach($list as $p): $b=getStatusBadge($p['status']); ?>
        <tr>
          <td><code><?= $p['kode_laporan'] ?></code></td>
          <td style="max-width:240px;font-weight:500;"><span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:240px;"><?= sanitize($p['judul']) ?></span></td>
          <td><span class="badge badge-primary"><?= sanitize($p['kategori']) ?></span></td>
          <td style="font-size:0.82rem;color:var(--text-muted);max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $p['lokasi']?sanitize($p['lokasi']):'-' ?></td>
          <td style="font-size:0.82rem;color:var(--text-muted);white-space:nowrap;"><?= date('d M Y',strtotime($p['tanggal_lapor'])) ?></td>
          <td><span class="badge <?= $b['class'] ?>"><?= $b['icon'] ?> <?= $b['label'] ?></span></td>
          <td><a href="cek-status.php?kode=<?= $p['kode_laporan'] ?>" class="btn btn-primary btn-sm">Detail</a></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <?php if($totalPages>1): ?>
  <div class="pagination">
    <?php if($page>1): ?><a href="?<?= bQ(['page'=>$page-1]) ?>" class="page-link">← Prev</a><?php endif; ?>
    <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?><a href="?<?= bQ(['page'=>$i]) ?>" class="page-link <?= $i===$page?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
    <?php if($page<$totalPages): ?><a href="?<?= bQ(['page'=>$page+1]) ?>" class="page-link">Next →</a><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
