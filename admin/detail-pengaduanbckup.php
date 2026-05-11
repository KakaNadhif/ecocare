<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$conn = getConnection();
$id = intval($_GET['id']??0);
if (!$id) { redirect('pengaduan.php'); }

$stmt = $conn->prepare("SELECT p.*,k.nama as kategori FROM pengaduan p JOIN kategori k ON p.kategori_id=k.id WHERE p.id=?");
$stmt->bind_param('i',$id); $stmt->execute();
$p = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$p) redirect('pengaduan.php');

$success=$error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=$_POST['action']??''; $adminId=$_SESSION['admin_id'];
    if ($action==='update_status') {
        $status=sanitize($_POST['status']??'');
        if (!in_array($status,['menunggu','diproses','selesai','ditolak'])) { $error='Status tidak valid.'; }
        else {
            $lama=$p['status'];
            $stmt=$conn->prepare("UPDATE pengaduan SET status=?,admin_id=? WHERE id=?"); $stmt->bind_param('sii',$status,$adminId,$id); 
            if ($stmt->execute()) {
                $ket="Status diubah dari $lama ke $status";
                $stmt2=$conn->prepare("INSERT INTO log_aktivitas (pengaduan_id,admin_id,status_lama,status_baru,keterangan) VALUES (?,?,?,?,?)"); $stmt2->bind_param('iisss',$id,$adminId,$lama,$status,$ket); $stmt2->execute(); $stmt2->close();
                $p['status']=$status; $success='Status berhasil diperbarui!';
            } else $error='Gagal update status.';
            $stmt->close();
        }
    } elseif ($action==='kirim_tanggapan') {
        $isi=sanitize($_POST['isi_tanggapan']??'');
        if (!$isi) $error='Tanggapan tidak boleh kosong.';
        else {
            $stmt=$conn->prepare("INSERT INTO tanggapan (pengaduan_id,admin_id,isi_tanggapan) VALUES (?,?,?)"); $stmt->bind_param('iis',$id,$adminId,$isi);
            if ($stmt->execute()) {
                $stmt2=$conn->prepare("UPDATE pengaduan SET tanggapan=?,admin_id=? WHERE id=?"); $stmt2->bind_param('sii',$isi,$adminId,$id); $stmt2->execute(); $stmt2->close();
                $success='Tanggapan berhasil dikirim!';
            } else $error='Gagal kirim tanggapan.';
            $stmt->close();
        }
    }
}

$tanggapanList=$conn->query("SELECT t.*,a.nama as admin_nama FROM tanggapan t JOIN admin a ON t.admin_id=a.id WHERE t.pengaduan_id=$id ORDER BY t.created_at ASC")->fetch_all(MYSQLI_ASSOC);
$conn->close();
$badge=getStatusBadge($p['status']);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Detail Pengaduan – EcoCare Admin</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links"><li style="color:var(--text-secondary);font-size:.85rem;">👋 <?= sanitize($_SESSION['admin_nama']) ?></li></ul>
  <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
</nav>
<div class="admin-layout">
  <aside class="sidebar">
    <div style="padding:16px 20px 12px;"><div style="font-size:1rem;font-weight:700;color:white;">🛡️ Admin Panel</div></div>
    <div class="sidebar-label">Menu</div>
    <a href="dashboard.php">Dashboard</a>
    <a href="pengaduan.php" class="active">Kelola Pengaduan</a>
    <a href="users.php">Data Pengguna</a>
    <a href="kategori.php">Kelola Kategori</a>
    <div class="sidebar-label" style="margin-top:8px;">Akun</div>
    <a href="profil.php">Profil</a>
    <a href="logout.php" style="color:rgba(252,165,165,.8)">Logout</a>
  </aside>
  <main class="admin-content">
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
      <a href="pengaduan.php" class="btn btn-secondary btn-sm">← Kembali</a>
      <div><h1 style="font-size:1.4rem;font-weight:800;margin-bottom:2px;">Detail Pengaduan</h1><code><?= $p['kode_laporan'] ?></code></div>
      <span class="badge <?= $badge['class'] ?>" style="font-size:.9rem;padding:8px 16px;margin-left:auto;"><?= $badge['icon'] ?> <?= $badge['label'] ?></span>
    </div>

    <?php if($success): ?><div class="alert alert-success" data-auto-close>✅ <?= $success ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-danger" data-auto-close>❌ <?= $error ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:22px;align-items:start;">
      <div>
        <div class="card" style="margin-bottom:18px;">
          <div class="card-header"><div class="card-title">Isi Laporan</div></div>
          <div class="card-body">
            <h2 style="font-size:1.05rem;font-weight:700;margin-bottom:14px;line-height:1.4;"><?= sanitize($p['judul']) ?></h2>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;">
              <div style="background:var(--bg);border-radius:var(--radius-sm);padding:10px;"><div style="font-size:.7rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-bottom:3px;">Kategori</div><div style="font-weight:600;font-size:.87rem;"><?= sanitize($p['kategori']) ?></div></div>
              <div style="background:var(--bg);border-radius:var(--radius-sm);padding:10px;"><div style="font-size:.7rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-bottom:3px;">Tanggal Lapor</div><div style="font-weight:600;font-size:.87rem;"><?= date('d M Y H:i',strtotime($p['tanggal_lapor'])) ?></div></div>
              <?php if($p['lokasi']): ?><div style="background:var(--bg);border-radius:var(--radius-sm);padding:10px;grid-column:1/-1;"><div style="font-size:.7rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-bottom:3px;">Lokasi</div><div style="font-weight:600;font-size:.87rem;"><?= sanitize($p['lokasi']) ?></div></div><?php endif; ?>
            </div>
            <div style="background:var(--bg);border-radius:var(--radius-sm);padding:14px;margin-bottom:12px;"><p style="font-size:.9rem;line-height:1.7;"><?= nl2br(sanitize($p['isi_laporan'])) ?></p></div>
            <?php if($p['lampiran']): ?><div style="padding:10px 14px;background:var(--mint);border-radius:var(--radius-sm);font-size:.84rem;">📎 <a href="../uploads/pengaduan/<?= $p['lampiran'] ?>" target="_blank" style="color:var(--primary);font-weight:600;">Lihat Lampiran</a></div><?php endif; ?>
          </div>
        </div>
        <div class="card" style="margin-bottom:18px;">
          <div class="card-header"><div class="card-title">Data Pelapor</div></div>
          <div class="card-body" style="padding:0;">
            <table style="width:100%;font-size:.87rem;">
              <tr style="border-bottom:1px solid var(--border-light);"><td style="padding:12px 20px;color:var(--text-muted);font-weight:600;width:110px;">Nama</td><td style="padding:12px 20px;font-weight:600;"><?= sanitize($p['nama_pelapor']) ?></td></tr>
              <tr style="border-bottom:1px solid var(--border-light);"><td style="padding:12px 20px;color:var(--text-muted);font-weight:600;">Email</td><td style="padding:12px 20px;"><a href="mailto:<?= $p['email_pelapor'] ?>" style="color:var(--primary);"><?= sanitize($p['email_pelapor']) ?></a></td></tr>
              <tr><td style="padding:12px 20px;color:var(--text-muted);font-weight:600;">No. HP</td><td style="padding:12px 20px;"><?= $p['no_hp']?sanitize($p['no_hp']):'<span style="color:var(--text-muted)">-</span>' ?></td></tr>
            </table>
          </div>
        </div>
        <div class="card" style="margin-bottom:18px;">
          <div class="card-header"><div class="card-title">Riwayat Tanggapan <span class="badge badge-primary"><?= count($tanggapanList) ?></span></div></div>
          <div style="<?= empty($tanggapanList)?'padding:16px 20px;':'' ?>">
            <?php if(empty($tanggapanList)): ?><p style="text-align:center;color:var(--text-muted);font-size:.87rem;">Belum ada tanggapan</p>
            <?php else: foreach($tanggapanList as $t): ?>
            <div style="padding:14px 20px;border-bottom:1px solid var(--border-light);">
              <div style="display:flex;justify-content:space-between;margin-bottom:7px;"><span style="font-weight:700;font-size:.85rem;color:var(--primary);">🛡️ <?= sanitize($t['admin_nama']) ?></span><span style="font-size:.76rem;color:var(--text-muted);"><?= date('d M Y H:i',strtotime($t['created_at'])) ?></span></div>
              <p style="font-size:.88rem;line-height:1.65;"><?= nl2br(sanitize($t['isi_tanggapan'])) ?></p>
            </div>
            <?php endforeach; endif; ?>
          </div>
          <div style="padding:14px 20px;border-top:1px solid var(--border-light);background:var(--bg);">
            <form method="POST"><input type="hidden" name="action" value="kirim_tanggapan">
              <div class="form-group" style="margin-bottom:10px;"><textarea name="isi_tanggapan" class="form-control" rows="3" placeholder="Tulis tanggapan..." required></textarea></div>
              <button type="submit" class="btn btn-primary btn-sm">Kirim Tanggapan</button>
            </form>
          </div>
        </div>
      </div>

      <div>
        <div class="card" style="border-top:4px solid var(--primary);margin-bottom:16px;">
          <div class="card-header"><div class="card-title">Update Status</div></div>
          <div class="card-body">
            <form method="POST"><input type="hidden" name="action" value="update_status">
              <div class="form-group">
                <label class="form-label">Status <span class="req">*</span></label>
                <select name="status" class="form-control" required>
                  <option value="menunggu" <?=$p['status']==='menunggu'?'selected':''?>>⏳ Menunggu</option>
                  <option value="diproses" <?=$p['status']==='diproses'?'selected':''?>>🔄 Diproses</option>
                  <option value="selesai"  <?=$p['status']==='selesai' ?'selected':''?>>✅ Selesai</option>
                  <option value="ditolak"  <?=$p['status']==='ditolak' ?'selected':''?>>❌ Ditolak</option>
                </select>
              </div>
              <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Simpan Status</button>
            </form>
          </div>
        </div>
        <div class="card" style="background:var(--bg);">
          <div class="card-body">
            <h4 style="font-size:.84rem;font-weight:700;margin-bottom:12px;">📊 Info</h4>
            <div style="font-size:.82rem;display:flex;flex-direction:column;gap:8px;">
              <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Kode</span><strong><?= $p['kode_laporan'] ?></strong></div>
              <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Tanggapan</span><strong><?= count($tanggapanList) ?></strong></div>
              <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Update</span><strong><?= date('d/m/Y H:i',strtotime($p['tanggal_update'])) ?></strong></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
