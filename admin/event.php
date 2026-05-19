<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$conn    = getConnection();
$adminId = $_SESSION['admin_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'kirim_event') {
        $judul  = sanitize($_POST['judul'] ?? '');
        $isi    = sanitize($_POST['isi']   ?? '');
        $tipe   = sanitize($_POST['tipe']  ?? 'info');
        $target = sanitize($_POST['target'] ?? 'semua');
        $userIds = $_POST['user_ids'] ?? [];

        if (!$judul || !$isi) {
            $error = 'Judul dan isi notifikasi wajib diisi.';
        } elseif (!in_array($tipe, ['info','warning','success','danger'])) {
            $error = 'Tipe tidak valid.';
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO events (admin_id, judul, isi, tipe, target) VALUES (?,?,?,?,?)"
            );
            $stmt->bind_param('issss', $adminId, $judul, $isi, $tipe, $target);
            $stmt->execute();
            $eventId = $stmt->insert_id;
            $stmt->close();

            if ($target === 'semua') {
                $users = $conn->query("SELECT id FROM users WHERE is_active=1");
                $stmtN = $conn->prepare(
                    "INSERT IGNORE INTO notifikasi_user (event_id, user_id) VALUES (?,?)"
                );
                while ($u = $users->fetch_assoc()) {
                    $stmtN->bind_param('ii', $eventId, $u['id']);
                    $stmtN->execute();
                }
                $stmtN->close();
                $jumlahUser = $conn->query("SELECT COUNT(*) as c FROM users WHERE is_active=1")->fetch_assoc()['c'];
                $success = "Event berhasil dikirim ke $jumlahUser pengguna!";
            } else {
                if (empty($userIds)) {
                    $error = 'Pilih minimal 1 pengguna untuk target individual.';
                    $conn->query("DELETE FROM events WHERE id=$eventId");
                } else {
                    $stmtN = $conn->prepare(
                        "INSERT IGNORE INTO notifikasi_user (event_id, user_id) VALUES (?,?)"
                    );
                    foreach ($userIds as $uid) {
                        $uid = intval($uid);
                        if ($uid > 0) {
                            $stmtN->bind_param('ii', $eventId, $uid);
                            $stmtN->execute();
                        }
                    }
                    $stmtN->close();
                    $success = 'Event berhasil dikirim ke ' . count($userIds) . ' pengguna!';
                }
            }
        }
    } elseif ($action === 'hapus_event') {
        $eid = intval($_POST['event_id'] ?? 0);
        if ($eid) {
            $conn->query("DELETE FROM events WHERE id=$eid");
            $success = 'Event berhasil dihapus.';
        }
    }
}

$events = $conn->query(
    "SELECT e.*, a.nama as admin_nama,
     (SELECT COUNT(*) FROM notifikasi_user WHERE event_id=e.id) as total_penerima,
     (SELECT COUNT(*) FROM notifikasi_user WHERE event_id=e.id AND is_read=1) as total_dibaca
     FROM events e JOIN admin a ON e.admin_id=a.id
     ORDER BY e.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$allUsers = $conn->query(
    "SELECT id, nama, email FROM users WHERE is_active=1 ORDER BY nama"
)->fetch_all(MYSQLI_ASSOC);

$conn->close();

function tipeBadge($tipe) {
    return [
        'info'    => ['bg'=>'#dbeafe','color'=>'#1e40af','label'=>'ℹ️ Info'],
        'success' => ['bg'=>'#d1fae5','color'=>'#065f46','label'=>'✅ Sukses'],
        'warning' => ['bg'=>'#fef3c7','color'=>'#92400e','label'=>'⚠️ Peringatan'],
        'danger'  => ['bg'=>'#fee2e2','color'=>'#991b1b','label'=>'🚨 Penting'],
    ][$tipe] ?? ['bg'=>'#dbeafe','color'=>'#1e40af','label'=>'ℹ️ Info'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Event – EcoCare Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.event-card {
    background: white;
    border-radius: var(--radius);
    border: 1px solid var(--border-light);
    box-shadow: var(--shadow-sm);
    margin-bottom: 14px;
    overflow: hidden;
    transition: box-shadow .2s;
}
.event-card:hover { box-shadow: var(--shadow); }
.event-card-header {
    padding: 14px 20px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    border-bottom: 1px solid var(--border-light);
}
.event-card-body { padding: 12px 20px; font-size: .88rem; color: var(--text-secondary); line-height: 1.6; }
.event-card-footer {
    padding: 10px 20px;
    background: var(--bg);
    border-top: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    gap: 16px;
    font-size: .78rem;
    color: var(--text-muted);
}
.stat-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: var(--mint);
    color: var(--primary-dark);
    padding: 4px 10px;
    border-radius: 20px;
    font-size: .75rem;
    font-weight: 700;
}
.tipe-bar {
    width: 4px;
    flex-shrink: 0;
    border-radius: 4px;
    align-self: stretch;
}
/* User checkbox list */
.user-checklist {
    max-height: 200px;
    overflow-y: auto;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 8px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.user-check-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 8px;
    cursor: pointer;
    transition: background .15s;
    font-size: .87rem;
}
.user-check-item:hover { background: var(--mint); }
.user-check-item input { accent-color: var(--primary); width: 16px; height: 16px; cursor: pointer; }
</style>
</head>
<body>

<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li style="color:var(--text-secondary);font-size:.85rem;"><?=sanitize($_SESSION['admin_nama'])?></li>
  </ul>
  <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
</nav>

<div class="admin-layout">
  <aside class="sidebar">
    <div style="padding:16px 20px 12px;"><div style="font-size:1rem;font-weight:700;color:white;">Dashboard Admin</div></div>
    <div class="sidebar-label">Menu</div>
    <a href="dashboard.php"><img src="../assets/img/home.svg">Dashboard</a>
    <a href="pengaduan.php"><img src="../assets/img/report.svg">Kelola Pengaduan</a>
    <a href="users.php"><img src="../assets/img/person.svg" width="23px">Data Pengguna</a>
    <a href="kategori.php"><img src="../assets/img/category.svg">Kelola Kategori</a>
    <a href="event.php" class="active"><img src="../assets/img/notif.svg">Event & Notifikasi</a>
    <div class="sidebar-label" style="margin-top:8px;">Akun</div>
    <a href="profil.php">Profil</a>
    <a href="logout.php" style="color:rgba(252,165,165,.8)">Logout</a>
  </aside>

  <main class="admin-content">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;">
      <div>
        <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:4px;">Event & Notifikasi</h1>
        <p style="color:var(--text-secondary);font-size:.88rem;">Kirim pengumuman dan notifikasi kepada pengguna</p>
      </div>
      <button class="btn btn-primary" onclick="openModal('modal-kirim')">
        + Kirim Event Baru
      </button>
    </div>

    <?php if($success): ?><div class="alert alert-success" data-auto-close>✅ <?=$success?></div><?php endif; ?>
    <?php if($error):   ?><div class="alert alert-danger"  data-auto-close>❌ <?=$error?></div><?php endif; ?>

    <div class="stat-cards" style="margin-bottom:24px;">
      <div class="stat-card">
        <div class="stat-card"><img src="../assets/img/event.svg" alt="User" style="width: 32px;"></div>
        <div class="stat-card-info">
          <div class="number"><?=count($events)?></div>
          <div class="label">Total Event</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-card"><img src="../assets/img/people.svg" alt="User" style="width: 32px;"></div>
        <div class="stat-card-info">
          <div class="number"><?=count($allUsers)?></div>
          <div class="label">Pengguna Aktif</div>
        </div>
      </div>
    </div>

    <?php if (empty($events)): ?>
    <div class="card">
      <div class="card-body">
        <div class="empty-state">
          <h3>Belum ada event</h3>
          <p>Klik tombol "Kirim Event Baru" untuk membuat pengumuman.</p>
        </div>
      </div>
    </div>
    <?php else: ?>
    <?php foreach ($events as $ev):
      $tb = tipeBadge($ev['tipe']);
      $tipeColors = ['info'=>'#3b82f6','success'=>'#1A6B4A','warning'=>'#d97706','danger'=>'#dc2626'];
      $barColor = $tipeColors[$ev['tipe']] ?? '#3b82f6';
      $pctBaca = $ev['total_penerima'] > 0
        ? round($ev['total_dibaca'] / $ev['total_penerima'] * 100) : 0;
    ?>
    <div class="event-card">
      <div class="event-card-header">
        <div class="tipe-bar" style="background:<?=$barColor?>;min-height:40px;"></div>
        <div style="flex:1;">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:5px;flex-wrap:wrap;">
            <h3 style="font-size:1rem;font-weight:700;"><?=sanitize($ev['judul'])?></h3>
            <span style="background:<?=$tb['bg']?>;color:<?=$tb['color']?>;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;"><?=$tb['label']?></span>
            <span style="background:var(--bg);color:var(--text-muted);padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:600;">
              <?=$ev['target']==='semua'?'Semua Pengguna':'Individual'?>
            </span>
          </div>
          <div style="font-size:.78rem;color:var(--text-muted);">
            Dikirim oleh <strong><?=sanitize($ev['admin_nama'])?></strong> • <?=date('d M Y H:i',strtotime($ev['created_at']))?>
          </div>
        </div>
        <form method="POST" onsubmit="return confirm('Hapus event ini? Semua notifikasi terkait akan terhapus.')">
          <input type="hidden" name="action" value="hapus_event">
          <input type="hidden" name="event_id" value="<?=$ev['id']?>">
          <button type="submit" class="btn btn-danger btn-sm">🗑</button>
        </form>
      </div>

      <div class="event-card-body"><?=nl2br(sanitize($ev['isi']))?></div>

      <div class="event-card-footer">
        <span class="stat-pill"> <?=$ev['total_penerima']?> penerima</span>
        <span class="stat-pill"> <?=$ev['total_dibaca']?> dibaca</span>
        <div style="flex:1;display:flex;align-items:center;gap:8px;">
          <div style="flex:1;background:var(--border-light);border-radius:4px;height:6px;overflow:hidden;">
            <div style="height:100%;width:<?=$pctBaca?>%;background:var(--primary);border-radius:4px;transition:width .6s;"></div>
          </div>
          <span style="font-weight:700;color:var(--primary);font-size:.78rem;"><?=$pctBaca?>%</span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

  </main>
</div>

<div class="modal-overlay" id="modal-kirim" style="display:none;">
  <div class="modal" style="max-width:580px;">
    <div class="modal-header">
      <h3>Kirim Event / Notifikasi</h3>
      <button class="modal-close" onclick="closeModal('modal-kirim')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="kirim_event">

        <div class="form-group">
          <label class="form-label">Judul Notifikasi <span class="req">*</span></label>
          <input type="text" name="judul" class="form-control"
            placeholder="Contoh: Pemeliharaan Sistem" required maxlength="255">
        </div>

        <div class="form-group">
          <label class="form-label">Isi Pesan <span class="req">*</span></label>
          <textarea name="isi" class="form-control" rows="4"
            placeholder="Tulis isi notifikasi selengkap mungkin..." required></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Tipe Notifikasi</label>
            <select name="tipe" class="form-control" id="selectTipe">
              <option value="info">ℹ️ Info</option>
              <option value="success">✅ Sukses / Kabar Baik</option>
              <option value="warning">⚠️ Peringatan</option>
              <option value="danger">🚨 Penting / Darurat</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Target Penerima</label>
            <select name="target" class="form-control" id="selectTarget"
              onchange="toggleTarget(this.value)">
              <option value="semua">👥 Semua Pengguna (<?=count($allUsers)?>)</option>
              <option value="individual">👤 Pilih Pengguna Tertentu</option>
            </select>
          </div>
        </div>

        <div class="form-group" id="userListWrap" style="display:none;">
          <label class="form-label">Pilih Pengguna <span class="req">*</span></label>
          <div style="display:flex;gap:8px;margin-bottom:8px;">
            <button type="button" class="btn btn-sm btn-primary" onclick="checkAll(true)">Pilih Semua</button>
            <button type="button" class="btn btn-sm btn-secondary" onclick="checkAll(false)">Batal Semua</button>
          </div>
          <div class="user-checklist">
            <?php foreach ($allUsers as $u): ?>
            <label class="user-check-item">
              <input type="checkbox" name="user_ids[]" value="<?=$u['id']?>">
              <div>
                <div style="font-weight:600;"><?=sanitize($u['nama'])?></div>
                <div style="font-size:.78rem;color:var(--text-muted);"><?=sanitize($u['email'])?></div>
              </div>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div style="margin-bottom:16px;">
          <label class="form-label">Preview</label>
          <div id="notifPreview" style="padding:14px 16px;border-radius:var(--radius-sm);border-left:4px solid #3b82f6;background:#eff6ff;font-size:.88rem;">
            <strong id="previewJudul" style="display:block;margin-bottom:4px;">Judul notifikasi...</strong>
            <span id="previewIsi" style="color:#64748b;">Isi pesan akan tampil di sini.</span>
          </div>
        </div>

        <div class="modal-footer" style="border:none;padding:0;">
          <button type="button" class="btn btn-secondary" onclick="closeModal('modal-kirim')">Batal</button>
          <button type="submit" class="btn btn-primary">Kirim Sekarang</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
function toggleTarget(val) {
    document.getElementById('userListWrap').style.display = val === 'individual' ? 'block' : 'none';
}

function checkAll(state) {
    document.querySelectorAll('.user-checklist input[type="checkbox"]').forEach(cb => cb.checked = state);
}

const tipeStyles = {
    info:    { border:'#3b82f6', bg:'#eff6ff'  },
    success: { border:'#1A6B4A', bg:'#f0fdf4'  },
    warning: { border:'#d97706', bg:'#fffbeb'  },
    danger:  { border:'#dc2626', bg:'#fef2f2'  },
};

function updatePreview() {
    const judul = document.querySelector('[name="judul"]').value || 'Judul notifikasi...';
    const isi   = document.querySelector('[name="isi"]').value   || 'Isi pesan akan tampil di sini.';
    const tipe  = document.getElementById('selectTipe').value;
    const s     = tipeStyles[tipe] || tipeStyles.info;

    const box = document.getElementById('notifPreview');
    box.style.borderLeftColor = s.border;
    box.style.background      = s.bg;
    document.getElementById('previewJudul').textContent = judul;
    document.getElementById('previewIsi').textContent   = isi;
}

document.querySelector('[name="judul"]').addEventListener('input', updatePreview);
document.querySelector('[name="isi"]').addEventListener('input', updatePreview);
document.getElementById('selectTipe').addEventListener('change', updatePreview);
</script>
</body>
</html>
