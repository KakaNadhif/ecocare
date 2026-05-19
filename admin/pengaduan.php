<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();
if (isset($_GET['delete'])) { $conn=getConnection(); $conn->query("DELETE FROM pengaduan WHERE id=".intval($_GET['delete'])); $conn->close(); header('Location: pengaduan.php'); exit; }
$conn=getConnection();
$perPage=15; $page=max(1,intval($_GET['page']??1)); $offset=($page-1)*$perPage;
$search=sanitize($_GET['search']??''); $statusF=sanitize($_GET['status']??''); $katF=intval($_GET['kategori']??0);
$where=["1=1"]; $params=[]; $types='';
if($search){$where[]="(p.judul LIKE ? OR p.kode_laporan LIKE ? OR p.nama_pelapor LIKE ?)";$like="%$search%";$params[]=$like;$params[]=$like;$params[]=$like;$types.='sss';}
if($statusF){$where[]="p.status=?";$params[]=$statusF;$types.='s';}
if($katF){$where[]="p.kategori_id=?";$params[]=$katF;$types.='i';}
$ws=implode(' AND ',$where);
$stmt=$conn->prepare("SELECT COUNT(*) as c FROM pengaduan p WHERE $ws"); if($types) $stmt->bind_param($types,...$params); $stmt->execute(); $total=$stmt->get_result()->fetch_assoc()['c']; $totalPages=ceil($total/$perPage); $stmt->close();
$ap=array_merge($params,[$perPage,$offset]); $at=$types.'ii';
$stmt=$conn->prepare("SELECT p.*,k.nama as kategori FROM pengaduan p JOIN kategori k ON p.kategori_id=k.id WHERE $ws ORDER BY p.tanggal_lapor DESC LIMIT ? OFFSET ?"); $stmt->bind_param($at,...$ap); $stmt->execute(); $list=$stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
$kategoris=$conn->query("SELECT * FROM kategori ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
$sRes=$conn->query("SELECT status,COUNT(*) as c FROM pengaduan GROUP BY status"); $stats=[];
while($r=$sRes->fetch_assoc()) $stats[$r['status']]=$r['c'];
$conn->close();
function bQ2($e=[]){$p=array_merge($_GET,$e);unset($p['page']);return http_build_query(array_filter($p));}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Kelola Pengaduan – EcoCare Admin</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links"><li style="color:var(--text-secondary);font-size:0.85rem;"><?= sanitize($_SESSION['admin_nama']) ?></li></ul>
  <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
</nav>
<div class="admin-layout">
  <aside class="sidebar">
    <div style="padding:16px 20px 12px;"><div style="font-size:1rem;font-weight:700;color:white;">Dashboard Admin</div></div>
    <div class="sidebar-label">Menu</div>
    <a href="dashboard.php"><img src="../assets/img/home.svg">Dashboard</a>
    <a href="pengaduan.php" class="active"><img src="../assets/img/report.svg">Kelola Pengaduan</a>
    <a href="users.php"><img src="../assets/img/person.svg" width="23px">Data Pengguna</a>
    <a href="kategori.php"><img src="../assets/img/category.svg">Kelola Kategori</a>
    <a href="event.php"><img src="../assets/img/notif.svg">Event & Notifikasi</a>
    <div class="sidebar-label" style="margin-top:8px;">Filter</div>
    <a href="pengaduan.php?status=menunggu" <?=$_GET['status']??''==='menunggu'?'class="active"':''?>>Menunggu<span style="margin-left:auto;background:rgba(251,191,36,.3);color:#fbbf24;padding:1px 7px;border-radius:10px;font-size:.72rem;"><?=$stats['menunggu']??0?></span></a>
    <a href="pengaduan.php?status=diproses" <?=$_GET['status']??''==='diproses'?'class="active"':''?>>Diproses<span style="margin-left:auto;background:rgba(59,130,246,.3);color:#60a5fa;padding:1px 7px;border-radius:10px;font-size:.72rem;"><?= $stats['diproses']??0 ?></span></a>
    <a href="pengaduan.php?status=selesai" <?=$_GET['status']??''==='selesai'?'class="active"':''?>>Selesai<span style="margin-left:auto;background:rgba(59, 246, 90, 0.3);color:#4de451;padding:1px 7px;border-radius:10px;font-size:.72rem;"><?= $stats['selesai']??0 ?></span></a>
    <div class="sidebar-label" style="margin-top:8px;">Akun</div>
    <a href="profil.php">Profil</a>
    <a href="logout.php" style="color:rgba(252,165,165,.8)">Logout</a>
  </aside>
  <main class="admin-content">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;">
      <div><h1 style="font-size:1.6rem;font-weight:800;margin-bottom:4px;">Kelola Pengaduan</h1><p style="color:var(--text-secondary);font-size:.88rem;"><?=$total?> laporan ditemukan</p></div>
    </div>
    <div class="card" style="margin-bottom:18px;"><div class="card-body">
      <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
        <div class="form-group" style="flex:1;min-width:180px;margin-bottom:0;"><label class="form-label">Cari</label><input type="text" name="search" class="form-control" placeholder="Kode, judul, nama..." value="<?=$search?>"></div>
        <div class="form-group" style="min-width:140px;margin-bottom:0;"><label class="form-label">Status</label><select name="status" class="form-control"><option value="">Semua</option><option value="menunggu" <?=$statusF==='menunggu'?'selected':''?>>⏳ Menunggu</option><option value="diproses" <?=$statusF==='diproses'?'selected':''?>>🔄 Diproses</option><option value="selesai" <?=$statusF==='selesai'?'selected':''?>>✅ Selesai</option><option value="ditolak" <?=$statusF==='ditolak'?'selected':''?>>❌ Ditolak</option></select></div>
        <div class="form-group" style="min-width:160px;margin-bottom:0;"><label class="form-label">Kategori</label><select name="kategori" class="form-control"><option value="">Semua</option><?php foreach($kategoris as $k): ?><option value="<?=$k['id']?>" <?=$katF===$k['id']?'selected':''?>><?=sanitize($k['nama'])?></option><?php endforeach; ?></select></div>
        <div style="display:flex;gap:8px;"><button type="submit" class="btn btn-primary" style="height:44px;">Cari</button><a href="pengaduan.php" class="btn btn-secondary" style="height:44px;">Reset</a></div>
      </form>
    </div></div>
    <div class="eco-table" style="overflow:hidden;">
      <table style="width:100%;border-collapse:collapse;">
        <thead><tr><th>No</th><th>Kode</th><th>Pelapor</th><th>Judul</th><th>Kategori</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if(empty($list)): ?><tr><td colspan="8"><div class="empty-state"><div class="icon">📭</div><h3>Tidak ada laporan</h3></div></td></tr>
          <?php else: foreach($list as $i=>$p): $b=getStatusBadge($p['status']); ?>
          <tr>
            <td style="color:var(--text-muted);font-size:0.82rem;"><?=$offset+$i+1?></td>
            <td><code style="font-size:0.78rem;"><?=$p['kode_laporan']?></code></td>
            <td><div style="font-weight:600;font-size:0.86rem;"><?=sanitize($p['nama_pelapor'])?></div><div style="font-size:0.76rem;color:var(--text-muted);"><?=sanitize($p['email_pelapor'])?></div></td>
            <td style="max-width:200px;"><span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;font-size:0.86rem;font-weight:500;"><?=sanitize($p['judul'])?></span></td>
            <td style="font-size:0.82rem;color:var(--text-muted);"><?=sanitize($p['kategori'])?></td>
            <td style="font-size:0.8rem;color:var(--text-muted);white-space:nowrap;"><?=date('d/m/Y',strtotime($p['tanggal_lapor']))?></td>
            <td><span class="badge <?=$b['class']?>" style="font-size:.72rem;"><?=$b['icon']?> <?=$b['label']?></span></td>
            <td><div style="display:flex;gap:6px;"><a href="detail-pengaduan.php?id=<?=$p['id']?>" class="btn btn-primary btn-sm">✏️ Tinjau</a><a href="pengaduan.php?delete=<?=$p['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus laporan ini?')">🗑</a></div></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?php if($totalPages>1): ?><div class="pagination"><?php if($page>1): ?><a href="?<?=bQ2(['page'=>$page-1])?>" class="page-link">← Prev</a><?php endif; ?><?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?><a href="?<?=bQ2(['page'=>$i])?>" class="page-link <?=$i===$page?'active':''?>"><?=$i?></a><?php endfor; ?><?php if($page<$totalPages): ?><a href="?<?=bQ2(['page'=>$page+1])?>" class="page-link">Next →</a><?php endif; ?></div><?php endif; ?>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
