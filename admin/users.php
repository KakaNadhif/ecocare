<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$conn = getConnection();
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action']??'';
    if ($action === 'toggle') {
        $uid = intval($_POST['uid']); $status = intval($_POST['status']);
        $conn->query("UPDATE users SET is_active=$status WHERE id=$uid");
        $success = 'Status pengguna diperbarui!';
    } elseif ($action === 'delete') {
        $uid = intval($_POST['uid']);
        $conn->query("UPDATE pengaduan SET user_id=NULL WHERE user_id=$uid");
        $conn->query("DELETE FROM users WHERE id=$uid");
        $success = 'Pengguna berhasil dihapus!';
    }
}

$users = $conn->query("SELECT u.*, (SELECT COUNT(*) FROM pengaduan WHERE user_id=u.id) as total_laporan FROM users u ORDER BY u.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Data Pengguna – EcoCare Admin</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links"><li style="color:var(--text-secondary);font-size:.85rem;"><?= sanitize($_SESSION['admin_nama']) ?></li></ul>
  <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
</nav>
<div class="admin-layout">
  <aside class="sidebar">
    <div style="padding:16px 20px 12px;"><div style="font-size:1rem;font-weight:700;color:white;">Dashboard Admin</div></div>
    <div class="sidebar-label">Menu</div>
    <a href="dashboard.php"><img src="../assets/img/home.svg">Dashboard</a>
    <a href="pengaduan.php"><img src="../assets/img/report.svg">Kelola Pengaduan</a>
    <a href="users.php" class="active"><img src="../assets/img/person.svg" width="23px">Data Pengguna</a>
    <a href="kategori.php"><img src="../assets/img/category.svg">Kelola Kategori</a>
    <a href="event.php"><img src="../assets/img/notif.svg">Event & Notifikasi</a>
    <div class="sidebar-label" style="margin-top:8px;">Akun</div>
    <a href="profil.php">Profil</a>
    <a href="logout.php" style="color:rgba(252,165,165,.8)">Logout</a>
  </aside>
  <main class="admin-content">
    <div style="margin-bottom:22px;">
      <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:4px;">Data Pengguna</h1>
      <p style="color:var(--text-secondary);font-size:.88rem;"><?= count($users) ?> pengguna terdaftar</p>
    </div>

    <?php if($success): ?><div class="alert alert-success" data-auto-close>✅ <?= $success ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-danger" data-auto-close>❌ <?= $error ?></div><?php endif; ?>

    <div class="eco-table" style="overflow:hidden;">
      <table style="width:100%;border-collapse:collapse;">
        <thead><tr><th>No</th><th>Nama</th><th>Email</th><th>No. HP</th><th>Total Laporan</th><th>Daftar</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if(empty($users)): ?><tr><td colspan="8"><div class="empty-state"><div class="icon">👥</div><h3>Belum ada pengguna</h3></div></td></tr>
          <?php else: foreach($users as $i=>$u): ?>
          <tr>
            <td style="color:var(--text-muted);font-size:.82rem;"><?=$i+1?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px;">
                <div class="profile-avatar" style="width:34px;height:34px;font-size:.85rem;"><?= strtoupper(substr($u['nama'],0,1)) ?></div>
                <div><div style="font-weight:600;font-size:.88rem;"><?= sanitize($u['nama']) ?></div></div>
              </div>
            </td>
            <td style="font-size:.86rem;"><?= sanitize($u['email']) ?></td>
            <td style="font-size:.84rem;color:var(--text-muted);"><?= $u['no_hp']?sanitize($u['no_hp']):'-' ?></td>
            <td><span class="badge badge-primary"><?= $u['total_laporan'] ?> laporan</span></td>
            <td style="font-size:.8rem;color:var(--text-muted);white-space:nowrap;"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
            <td>
              <?php if($u['is_active']): ?>
              <span class="badge badge-success">✅ Aktif</span>
              <?php else: ?>
              <span class="badge badge-danger">❌ Nonaktif</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:6px;">
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                  <input type="hidden" name="status" value="<?= $u['is_active']?0:1 ?>">
                  <button type="submit" class="btn btn-sm <?= $u['is_active']?'btn-warning':'btn-success' ?>" style="color:white;"><?= $u['is_active']?'Nonaktifkan':'Aktifkan' ?></button>
                </form>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus pengguna ini? Semua laporan akan dipertahankan.')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
