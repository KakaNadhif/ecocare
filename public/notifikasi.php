<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireUserLogin();

$conn   = getConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'baca_satu') {
        $nid = intval($_POST['notif_id'] ?? 0);
        $stmt = $conn->prepare(
            "UPDATE notifikasi_user SET is_read=1, read_at=NOW() WHERE id=? AND user_id=?"
        );
        $stmt->bind_param('ii', $nid, $userId);
        $stmt->execute();
        $stmt->close();

    } elseif ($action === 'baca_semua') {
        $conn->query(
            "UPDATE notifikasi_user SET is_read=1, read_at=NOW()
             WHERE user_id=$userId AND is_read=0"
        );
    }

    header('Location: notifikasi.php');
    exit;
}

$notifs = $conn->query(
    "SELECT n.id, n.is_read, n.read_at, n.created_at,
            e.judul, e.isi, e.tipe, e.created_at as event_at
     FROM notifikasi_user n
     JOIN events e ON n.event_id = e.id
     WHERE n.user_id = $userId
     ORDER BY n.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$unread = count(array_filter($notifs, fn($n) => !$n['is_read']));

$conn->close();

function notifStyle($tipe) {
    return [
        'info'    => ['border'=>'#3b82f6','bg'=>'#eff6ff','icon'=>'ℹ️','label'=>'Info'],
        'success' => ['border'=>'#1A6B4A','bg'=>'#f0fdf4','icon'=>'✅','label'=>'Kabar Baik'],
        'warning' => ['border'=>'#d97706','bg'=>'#fffbeb','icon'=>'⚠️','label'=>'Peringatan'],
        'danger'  => ['border'=>'#dc2626','bg'=>'#fef2f2','icon'=>'🚨','label'=>'Penting'],
    ][$tipe] ?? ['border'=>'#3b82f6','bg'=>'#eff6ff','icon'=>'ℹ️','label'=>'Info'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifikasi – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.notif-item {
    background: white;
    border-radius: var(--radius);
    border: 1px solid var(--border-light);
    border-left: 4px solid var(--border);
    box-shadow: var(--shadow-sm);
    padding: 18px 20px;
    margin-bottom: 12px;
    display: flex;
    gap: 16px;
    align-items: flex-start;
    transition: all .2s;
    position: relative;
}
.notif-item:hover { box-shadow: var(--shadow); transform: translateX(2px); }
.notif-item.unread { background: white; }
.notif-item.read   { background: var(--bg); opacity: .85; }

.notif-icon {
    width: 42px; height: 42px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
}

.notif-dot {
    position: absolute;
    top: 18px; right: 18px;
    width: 8px; height: 8px;
    background: var(--primary);
    border-radius: 50%;
}

.notif-title {
    font-weight: 700;
    font-size: .95rem;
    margin-bottom: 5px;
    color: var(--text);
}

.notif-body {
    font-size: .87rem;
    color: var(--text-secondary);
    line-height: 1.6;
    margin-bottom: 8px;
}

.notif-meta {
    font-size: .75rem;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: 10px;
}

.badge-tipe {
    padding: 2px 8px;
    border-radius: 20px;
    font-size: .7rem;
    font-weight: 700;
}
</style>
</head>
<body>

<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li><a href="../index.php">Beranda</a></li>
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="buat-laporan.php">Buat Laporan</a></li>
    <li><a href="cek-status.php">Cek Status</a></li>
    <li>
      <a href="notifikasi.php" class="active" style="position:relative;">
        Notifikasi
        <?php if($unread > 0): ?>
        <span style="position:absolute;top:-4px;right:-4px;background:#dc2626;color:white;border-radius:50%;width:18px;height:18px;font-size:.65rem;font-weight:800;display:flex;align-items:center;justify-content:center;border:2px solid white;"><?=$unread?></span>
        <?php endif; ?>
      </a>
    </li>
  </ul>
  <div style="display:flex;align-items:center;gap:10px;">
    <a href="dashboard.php" style="display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--text);font-weight:600;font-size:0.9rem;">
    <div class="profile-avatar"><?=strtoupper(substr($_SESSION['user_nama'],0,1))?></div>
    <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
  </div>
</nav>

<div class="page-header">
  <div style="max-width:760px;margin:0 auto;">
    <div class="breadcrumb">
      <a href="../index.php">Beranda</a><span>/</span>
      <a href="dashboard.php">Dashboard</a><span>/</span>
      <span>Notifikasi</span>
    </div>
    <h1>Notifikasi</h1>
    <p>Pengumuman dan informasi terbaru dari EcoCare</p>
  </div>
</div>

<div style="max-width:760px;margin:0 auto;padding:32px 20px 60px;">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
      <span style="font-size:.88rem;color:var(--text-muted);">
        <?=count($notifs)?> notifikasi
        <?php if($unread > 0): ?>
        • <strong style="color:var(--primary);"><?=$unread?> belum dibaca</strong>
        <?php else: ?>
        • <span style="color:var(--primary);">Semua sudah dibaca</span>
        <?php endif; ?>
      </span>
    </div>
    <?php if($unread > 0): ?>
    <form method="POST">
      <input type="hidden" name="action" value="baca_semua">
      <button type="submit" class="btn btn-sm btn-primary">Tandai Semua Dibaca</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if (empty($notifs)): ?>
  <div class="card">
    <div class="card-body">
      <div class="empty-state">
        <h3>Belum ada notifikasi</h3>
        <p>Notifikasi dari admin akan muncul di sini.</p>
      </div>
    </div>
  </div>

  <?php else: foreach ($notifs as $n):
    $s = notifStyle($n['tipe']);
  ?>
  <div class="notif-item <?=$n['is_read']?'read':'unread'?>"
    style="border-left-color:<?=$s['border']?>;">

    <?php if (!$n['is_read']): ?>
    <div class="notif-dot"></div>
    <?php endif; ?>

    <div class="notif-icon" style="background:<?=$s['bg']?>;">
      <?=$s['icon']?>
    </div>

    <div style="flex:1;min-width:0;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;flex-wrap:wrap;">
        <div class="notif-title"><?=sanitize($n['judul'])?></div>
        <span class="badge-tipe"
          style="background:<?=$s['bg']?>;color:<?=$s['border']?>;">
          <?=$s['label']?>
        </span>
        <?php if (!$n['is_read']): ?>
        <span style="background:#dc2626;color:white;padding:2px 8px;border-radius:20px;font-size:.68rem;font-weight:800;">BARU</span>
        <?php endif; ?>
      </div>

      <div class="notif-body"><?=nl2br(sanitize($n['isi']))?></div>

      <div class="notif-meta">
        <span>🕐 <?=timeAgo($n['created_at'])?></span>
        <?php if ($n['is_read'] && $n['read_at']): ?>
        <span>• Dibaca <?=timeAgo($n['read_at'])?></span>
        <?php endif; ?>

        <?php if (!$n['is_read']): ?>
        <form method="POST" style="margin-left:auto;">
          <input type="hidden" name="action" value="baca_satu">
          <input type="hidden" name="notif_id" value="<?=$n['id']?>">
          <button type="submit"
            style="background:none;border:none;color:var(--primary);font-size:.78rem;font-weight:700;cursor:pointer;font-family:inherit;padding:0;">
            Tandai dibaca
          </button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php endforeach; endif; ?>

</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
