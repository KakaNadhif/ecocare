<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();
$conn=getConnection(); $success=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $action=$_POST['action']??'';
    if($action==='add'){$nama=sanitize($_POST['nama']??'');$desk=sanitize($_POST['deskripsi']??'');$icon=sanitize($_POST['icon']??'📋');if(!$nama){$error='Nama wajib diisi.';}else{$stmt=$conn->prepare("INSERT INTO kategori (nama,deskripsi,icon) VALUES (?,?,?)");$stmt->bind_param('sss',$nama,$desk,$icon);$stmt->execute()?$success='Kategori ditambahkan!':$error='Gagal.';$stmt->close();}}
    elseif($action==='edit'){$id=intval($_POST['id']);$nama=sanitize($_POST['nama']??'');$desk=sanitize($_POST['deskripsi']??'');$icon=sanitize($_POST['icon']??'📋');if(!$nama){$error='Nama wajib diisi.';}else{$stmt=$conn->prepare("UPDATE kategori SET nama=?,deskripsi=?,icon=? WHERE id=?");$stmt->bind_param('sssi',$nama,$desk,$icon,$id);$stmt->execute()?$success='Kategori diperbarui!':$error='Gagal.';$stmt->close();}}
    elseif($action==='delete'){$id=intval($_POST['id']);$c=$conn->query("SELECT COUNT(*) as c FROM pengaduan WHERE kategori_id=$id")->fetch_assoc();if($c['c']>0){$error='Tidak bisa dihapus, masih ada laporan terkait.';}else{$conn->query("DELETE FROM kategori WHERE id=$id");$success='Kategori dihapus!';}}
}
$kategoris=$conn->query("SELECT k.*,(SELECT COUNT(*) FROM pengaduan WHERE kategori_id=k.id) as total FROM kategori k ORDER BY k.nama")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Kategori – EcoCare Admin</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<nav class="navbar"><a href="../index.php" class="navbar-brand">Eco<span>Care</span></a><ul class="nav-links"><li style="color:var(--text-secondary);font-size:.85rem;"><?= sanitize($_SESSION['admin_nama']) ?></li></ul><a href="logout.php" class="btn btn-sm btn-danger">Logout</a></nav>
<div class="admin-layout">
  <aside class="sidebar">
    <div style="padding:16px 20px 12px;"><div style="font-size:1rem;font-weight:700;color:white;">Dashboard Admin</div></div>
    <div class="sidebar-label">Menu</div>
    <a href="dashboard.php"><img src="../assets/img/home.svg">Dashboard</a>
    <a href="pengaduan.php"><img src="../assets/img/report.svg">Kelola Pengaduan</a>
    <a href="users.php"><img src="../assets/img/person.svg" width="23px">Data Pengguna</a>
    <a href="kategori.php" class="active"><img src="../assets/img/category.svg">Kelola Kategori</a>
    <a href="event.php"><img src="../assets/img/notif.svg">Event & Notifikasi</a>
    <div class="sidebar-label" style="margin-top:8px;">Akun</div>
    <a href="profil.php">Profil</a>
    <a href="logout.php" style="color:rgba(252,165,165,.8)">Logout</a>
  </aside>
  <main class="admin-content">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;">
      <div><h1 style="font-size:1.6rem;font-weight:800;margin-bottom:4px;">Kelola Kategori</h1><p style="color:var(--text-secondary);font-size:.88rem;">Atur kategori pengaduan yang tersedia</p></div>
      <button class="btn btn-primary" onclick="openModal('modal-add')">+ Tambah Kategori</button>
    </div>
    <?php if($success): ?><div class="alert alert-success" data-auto-close>✅ <?=$success?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-danger" data-auto-close>❌ <?=$error?></div><?php endif; ?>
    <div class="eco-table" style="overflow:hidden;">
      <table style="width:100%;border-collapse:collapse;">
        <thead><tr><th>No</th><th>Icon</th><th>Nama Kategori</th><th>Deskripsi</th><th>Total Laporan</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if(empty($kategoris)): ?><tr><td colspan="6"><div class="empty-state"><div class="icon">🏷️</div><h3>Belum ada kategori</h3></div></td></tr>
          <?php else: foreach($kategoris as $i=>$k): ?>
          <tr>
            <td style="color:var(--text-muted);font-size:.82rem;"><?=$i+1?></td>
            <td style="font-size:1.3rem;text-align:center;"><?= $k['icon'] ?></td>
            <td style="font-weight:600;"><?= sanitize($k['nama']) ?></td>
            <td style="color:var(--text-muted);font-size:.84rem;max-width:260px;"><?= $k['deskripsi']?sanitize($k['deskripsi']):'-' ?></td>
            <td><span class="badge badge-primary"><?=$k['total']?> laporan</span></td>
            <td>
              <div style="display:flex;gap:6px;">
                <button class="btn btn-warning btn-sm" style="color:white;" onclick="editKat(<?=$k['id']?>,'<?=addslashes($k['nama'])?>','<?=addslashes($k['deskripsi'])?>','<?=addslashes($k['icon'])?>')">✏️ Edit</button>
                <?php if($k['total']==0): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus kategori ini?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$k['id']?>"><button type="submit" class="btn btn-danger btn-sm">🗑</button></form>
                <?php else: ?><button class="btn btn-secondary btn-sm" disabled>🔒</button><?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<div class="modal-overlay" id="modal-add" style="display:none;">
  <div class="modal"><div class="modal-header"><h3>Tambah Kategori</h3><button class="modal-close" onclick="closeModal('modal-add')">✕</button></div>
  <div class="modal-body"><form method="POST"><input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Icon</label><input type="text" name="icon" class="form-control" placeholder="Emoji icon" value="📋" maxlength="4"></div>
      <div class="form-group"><label class="form-label">Nama Kategori <span class="req">*</span></label><input type="text" name="nama" class="form-control" placeholder="Nama kategori" required></div>
    </div>
    <div class="form-group"><label class="form-label">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi singkat..."></textarea></div>
    <div class="modal-footer" style="border:none;padding:0;"><button type="button" class="btn btn-secondary" onclick="closeModal('modal-add')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
  </form></div></div>
</div>

<div class="modal-overlay" id="modal-edit" style="display:none;">
  <div class="modal"><div class="modal-header"><h3>Edit Kategori</h3><button class="modal-close" onclick="closeModal('modal-edit')">✕</button></div>
  <div class="modal-body"><form method="POST"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="edit-id">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Icon</label><input type="text" name="icon" id="edit-icon" class="form-control" maxlength="4"></div>
      <div class="form-group"><label class="form-label">Nama <span class="req">*</span></label><input type="text" name="nama" id="edit-nama" class="form-control" required></div>
    </div>
    <div class="form-group"><label class="form-label">Deskripsi</label><textarea name="deskripsi" id="edit-desk" class="form-control" rows="3"></textarea></div>
    <div class="modal-footer" style="border:none;padding:0;"><button type="button" class="btn btn-secondary" onclick="closeModal('modal-edit')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
  </form></div></div>
</div>

<script src="../assets/js/main.js"></script>
<script>function editKat(id,nama,desk,icon){document.getElementById('edit-id').value=id;document.getElementById('edit-nama').value=nama;document.getElementById('edit-desk').value=desk;document.getElementById('edit-icon').value=icon;openModal('modal-edit');}</script>
</body></html>
