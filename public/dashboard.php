<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireUserLogin();

$conn = getConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $delId = intval($_POST['laporan_id'] ?? 0);

    if ($delId > 0) {
        $chk = $conn->prepare("SELECT id, status, lampiran FROM pengaduan WHERE id = ? AND user_id = ?");
        $chk->bind_param('ii', $delId, $userId);
        $chk->execute();
        $lap = $chk->get_result()->fetch_assoc();
        $chk->close();

        if (!$lap) {
            $deleteError = 'Laporan tidak ditemukan atau bukan milik Anda.';
        } elseif ($lap['status'] !== 'menunggu') {
            $deleteError = 'Laporan yang sudah diproses, selesai, atau ditolak tidak bisa dihapus.';
        } else {
            if ($lap['lampiran']) {
                $filePath = dirname(__DIR__) . '/uploads/pengaduan/' . $lap['lampiran'];
                if (file_exists($filePath)) unlink($filePath);
            }
            $del = $conn->prepare("DELETE FROM pengaduan WHERE id = ? AND user_id = ?");
            $del->bind_param('ii', $delId, $userId);
            if ($del->execute()) {
                $deleteSuccess = 'Laporan berhasil dihapus.';
            } else {
                $deleteError = 'Gagal menghapus laporan.';
            }
            $del->close();
        }
    }
}

$stmt = $conn->prepare("SELECT p.*, k.nama as kategori FROM pengaduan p JOIN kategori k ON p.kategori_id = k.id WHERE p.user_id = ? ORDER BY p.tanggal_lapor DESC");
$stmt->bind_param('i', $userId);
$stmt->execute();
$myLaporan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stats = ['menunggu'=>0,'diproses'=>0,'selesai'=>0,'ditolak'=>0];
foreach ($myLaporan as $l) $stats[$l['status']]++;

$resNotif = $conn->query("SELECT COUNT(*) as c FROM notifikasi_user WHERE user_id=$userId AND is_read=0");
$unreadNotif = $resNotif ? intval($resNotif->fetch_assoc()['c']) : 0;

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
    <li>
      <a href="notifikasi.php" style="position:relative;">
        Notifikasi
        <?php if($unreadNotif > 0): ?>
        <span style="position:absolute;top:-4px;right:-4px;background:#dc2626;color:white;border-radius:50%;width:18px;height:18px;font-size:.65rem;font-weight:800;display:flex;align-items:center;justify-content:center;border:2px solid white;line-height:1;"><?=$unreadNotif?></span>
        <?php endif; ?>
      </a>
    </li>
  </ul>
  <div style="display:flex;align-items:center;gap:12px;">
    <div class="profile-avatar"><?=strtoupper(substr($_SESSION['user_nama'],0,1))?></div>
    <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
  </div>
</nav>

<div style="background:var(--bg-gradient);padding:36px 48px;border-bottom:1px solid var(--border);">
  <div style="max-width:1100px;margin:0 auto;">
    <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:4px;">Dashboard Saya</h1>
    <p style="color:var(--text-secondary);">Selamat datang, <?=sanitize($_SESSION['user_nama'])?>! Pantau dan kelola semua laporan Anda di sini.</p>
  </div>
</div>

<div style="max-width:1100px;margin:0 auto;padding:32px 48px 60px;">

  <?php if (!empty($deleteSuccess)): ?>
  <div class="alert alert-success" data-auto-close>✅ <?=$deleteSuccess?></div>
  <?php endif; ?>
  <?php if (!empty($deleteError)): ?>
  <div class="alert alert-danger" data-auto-close>❌ <?=$deleteError?></div>
  <?php endif; ?>

  <div class="stat-cards" style="margin-bottom:32px;">
    <div class="stat-card"><img src="../assets/img/document.svg" alt="Total Laporan" style="width: 45px;"><div class="stat-card-info"><div class="number"><?=count($myLaporan)?></div><div class="label">Total Laporan</div></div></div>
    <div class="stat-card"><img src="../assets/img/time.svg" alt="Menunggu" style="width: 45px;"><div class="stat-card-info"><div class="number"><?=$stats['menunggu']?></div><div class="label">Menunggu</div></div></div>
    <div class="stat-card"><img src="../assets/img/process.svg" alt="Proses" style="width: 45px;"><div class="stat-card-info"><div class="number"><?=$stats['diproses']?></div><div class="label">Diproses</div></div></div>
    <div class="stat-card"><img src="../assets/img/succes.svg" alt="Sukses" style="width: 45px;"><div class="stat-card-info"><div class="number"><?=$stats['selesai']?></div><div class="label">Selesai</div></div></div>
  </div>

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <div>
      <h2 style="font-size:1.2rem;font-weight:700;">Laporan Saya</h2>
      <p style="font-size:.82rem;color:var(--text-muted);margin-top:3px;">
        Laporan berstatus <span class="badge badge-warning" style="font-size:.72rem;">⏳ Menunggu</span> dapat diedit &amp; dihapus.
      </p>
    </div>
    <a href="buat-laporan.php" class="btn btn-primary btn-sm">+ Buat Laporan Baru</a>
  </div>

  <div class="eco-table" style="overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;">
      <thead>
        <tr>
          <th>KODE</th>
          <th>JUDUL</th>
          <th>KATEGORI</th>
          <th>TANGGAL</th>
          <th>STATUS</th>
          <th>AKSI</th>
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
          <td><code><?=$l['kode_laporan']?></code></td>
          <td style="font-weight:500;max-width:220px;">
            <span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:220px;"><?=sanitize($l['judul'])?></span>
          </td>
          <td><span class="badge badge-primary"><?=sanitize($l['kategori'])?></span></td>
          <td style="font-size:.83rem;color:var(--text-muted);white-space:nowrap;"><?=date('d M Y',strtotime($l['tanggal_lapor']))?></td>
          <td><span class="badge <?=$b['class']?>"><?=$b['icon']?> <?=$b['label']?></span></td>
          <td>
            <div style="display:flex;gap:8px;align-items:center;">
              <a href="cek-status.php?kode=<?=$l['kode_laporan']?>" class="btn btn-primary btn-sm">👁 Detail</a>

              <?php if ($l['status'] === 'menunggu'): ?>
              <a href="edit-laporan.php?id=<?=$l['id']?>" class="btn btn-sm"
                style="background:#d97706;color:white;"
                title="Edit laporan ini">
                ✏️ Edit
              </a>
              <?php else: ?>
              <button class="btn btn-sm" disabled
                style="background:#e2e8f0;color:#94a3b8;cursor:not-allowed;"
                title="Hanya laporan berstatus Menunggu yang bisa diedit">
                🔒 Edit
              </button>
              <?php endif; ?>

              <?php if ($l['status'] === 'menunggu'): ?>
              <button
                class="btn btn-danger btn-sm"
                onclick="confirmDelete('<?=sanitize($l['kode_laporan'])?>',<?=$l['id']?>)"
                title="Hapus laporan ini">
                🗑 Hapus
              </button>
              <?php else: ?>
              <button class="btn btn-sm" disabled
                style="background:#e2e8f0;color:#94a3b8;cursor:not-allowed;"
                title="Hanya laporan berstatus Menunggu yang bisa dihapus">
                🔒 Hapus
              </button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <div style="margin-top:16px;padding:14px 18px;background:var(--mint);border-radius:var(--radius-sm);border-left:4px solid var(--primary);font-size:.83rem;color:var(--primary-dark);">
    <strong>Ketentuan edit & hapus laporan:</strong> Hanya laporan berstatus <strong>Menunggu</strong> yang dapat diedit atau dihapus.
    Setelah laporan berstatus <strong>Diproses</strong>, <strong>Selesai</strong>, atau <strong>Ditolak</strong>, laporan tidak dapat diubah maupun dihapus.
  </div>
</div>
<div class="modal-overlay" id="modal-delete" style="display:none;">
  <div class="modal" style="max-width:440px;">
    <div class="modal-header">
      <h3>Konfirmasi Hapus Laporan</h3>
      <button class="modal-close" onclick="closeModal('modal-delete')">✕</button>
    </div>
    <div class="modal-body" style="text-align:center;padding:32px 24px;">
      <div class="delete-modal-icon">🗑️</div>
      <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:10px;">Hapus Laporan Ini?</h3>
      <p style="color:var(--text-secondary);font-size:.9rem;margin-bottom:16px;">
        Anda akan menghapus laporan dengan kode:
      </p>
      <div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px;margin-bottom:20px;">
        <code id="delete-kode" style="font-size:1rem;font-weight:700;">-</code>
      </div>
      <p style="color:#dc2626;font-size:.83rem;font-weight:600;margin-bottom:24px;">
        Tindakan ini tidak dapat dibatalkan!
      </p>
      <form method="POST" action="dashboard.php" id="delete-form">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="laporan_id" id="delete-form-id" value="">
        <div style="display:flex;gap:12px;justify-content:center;">
          <button type="button" class="btn btn-secondary" onclick="closeModal('modal-delete')">Batal</button>
          <button type="submit" class="btn btn-danger">🗑 Ya, Hapus Sekarang</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
