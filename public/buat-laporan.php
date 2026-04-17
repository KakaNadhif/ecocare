<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

$conn = getConnection();
$kategoris = $conn->query("SELECT * FROM kategori ORDER BY nama")->fetch_all(MYSQLI_ASSOC);

$success = $error = '';
$kodeLaporan = '';

$prefill = ['nama'=>'','email'=>'','no_hp'=>''];
if (isUserLoggedIn()) {
    $prefill['nama']  = $_SESSION['user_nama'];
    $prefill['email'] = $_SESSION['user_email'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = sanitize($_POST['nama']??'');
    $email  = sanitize($_POST['email']??'');
    $noHp   = sanitize($_POST['no_hp']??'');
    $katId  = intval($_POST['kategori_id']??0);
    $judul  = sanitize($_POST['judul']??'');
    $isi    = sanitize($_POST['isi_laporan']??'');
    $lokasi = sanitize($_POST['lokasi']??'');
    $tgl    = $_POST['tanggal_kejadian']??'';
    $userId = $_SESSION['user_id'] ?? null;

    if (!$nama||!$email||!$katId||!$judul||!$isi) {
        $error = 'Harap lengkapi semua field yang wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $lampiran = null;
        if (!empty($_FILES['lampiran']['name'])) {
            $up = uploadFile($_FILES['lampiran']);
            isset($up['error']) ? $error = $up['error'] : $lampiran = $up['filename'];
        }

        if (!$error) {
            $kode = generateKodeLaporan();
            $tglVal = $tgl ?: null;
            $stmt = $conn->prepare("INSERT INTO pengaduan (kode_laporan,user_id,nama_pelapor,email_pelapor,no_hp,kategori_id,judul,isi_laporan,lokasi,tanggal_kejadian,lampiran) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('sisssisssss', $kode, $userId, $nama, $email, $noHp, $katId, $judul, $isi, $lokasi, $tglVal, $lampiran);
            if ($stmt->execute()) {
                $kodeLaporan = $kode;
                $success = 'Laporan berhasil dikirim!';
            } else {
                $error = 'Gagal menyimpan laporan.';
            }
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Buat Laporan – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li><a href="../index.php">Beranda</a></li>
    <?php if (isUserLoggedIn()): ?><li><a href="dashboard.php">Dashboard</a></li><?php endif; ?>
    <li><a href="daftar-laporan.php">Laporan</a></li>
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
  <div style="max-width:760px;margin:0 auto;">
    <div class="breadcrumb"><a href="../index.php">Beranda</a><span>/</span><span>Buat Laporan</span></div>
    <h1>Buat Laporan Pengaduan</h1>
    <p>Sampaikan masalah lingkungan dengan detail agar dapat ditangani dengan cepat</p>
  </div>
</div>

<div style="max-width:760px;margin:0 auto;padding:32px 20px 60px;">

<?php if ($success && $kodeLaporan): ?>
<div class="card" style="border-top:4px solid var(--primary);text-align:center;padding:0;">
  <div style="padding:48px 32px;">
    <div style="font-size:3rem;margin-bottom:16px;">🌿</div>
    <h2 style="color:var(--primary);font-size:1.5rem;font-weight:800;margin-bottom:8px;">Laporan Berhasil Dikirim!</h2>
    <p style="color:var(--text-secondary);margin-bottom:28px;">Terima kasih telah peduli dengan lingkungan. Simpan kode laporan berikut:</p>
    <div style="background:var(--mint);border:2px dashed var(--border);border-radius:var(--radius-sm);padding:20px;display:inline-block;min-width:280px;margin-bottom:28px;">
      <div style="font-size:0.75rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;">Kode Laporan</div>
      <div style="font-size:1.8rem;font-weight:800;color:var(--primary);letter-spacing:2px;" id="kode"><?= $kodeLaporan ?></div>
    </div>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
      <button onclick="copyText('<?= $kodeLaporan ?>')" class="btn btn-primary">📋 Salin Kode</button>
      <a href="cek-status.php?kode=<?= $kodeLaporan ?>" class="btn btn-outline-primary">🔍 Cek Status</a>
      <a href="buat-laporan.php" class="btn btn-secondary">Laporan Baru</a>
    </div>
    <p style="margin-top:20px;font-size:0.8rem;color:var(--text-muted);">⚠️ Simpan kode ini untuk memantau perkembangan laporan Anda.</p>
  </div>
</div>

<?php else: ?>

<?php if ($error): ?><div class="alert alert-danger" data-auto-close>❌ <?= $error ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><div class="card-title">📝 Formulir Laporan</div><span style="font-size:0.8rem;color:var(--text-muted);">* Wajib diisi</span></div>
  <div class="card-body">
    <form method="POST" enctype="multipart/form-data">

      <div style="background:var(--mint);border-radius:var(--radius-sm);padding:14px 18px;margin-bottom:22px;border-left:4px solid var(--primary);">
        <strong style="font-size:0.88rem;">👤 Data Pelapor</strong>
        <p style="font-size:0.8rem;color:var(--text-secondary);margin-top:3px;">Identitas Anda dijaga kerahasiaannya.</p>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Lengkap <span class="req">*</span></label>
          <input type="text" name="nama" class="form-control" placeholder="Nama lengkap Anda" required value="<?= sanitize($_POST['nama']??$prefill['nama']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" placeholder="email@contoh.com" required value="<?= sanitize($_POST['email']??$prefill['email']) ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">No. HP / WhatsApp</label>
        <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" value="<?= sanitize($_POST['no_hp']??$prefill['no_hp']) ?>">
      </div>

      <hr style="border:none;border-top:1px solid var(--border-light);margin:22px 0;">

      <div style="background:var(--mint);border-radius:var(--radius-sm);padding:14px 18px;margin-bottom:22px;border-left:4px solid var(--accent);">
        <strong style="font-size:0.88rem;">🌿 Detail Laporan</strong>
        <p style="font-size:0.8rem;color:var(--text-secondary);margin-top:3px;">Jelaskan masalah lingkungan dengan selengkap mungkin.</p>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kategori <span class="req">*</span></label>
          <select name="kategori_id" class="form-control" required>
            <option value="">-- Pilih Kategori --</option>
            <?php foreach ($kategoris as $k): ?>
            <option value="<?= $k['id'] ?>" <?= (($_POST['kategori_id']??'')==$k['id'])?'selected':'' ?>><?= $k['icon'] ?> <?= sanitize($k['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Tanggal Kejadian</label>
          <input type="date" name="tanggal_kejadian" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= $_POST['tanggal_kejadian']??'' ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Judul Laporan <span class="req">*</span></label>
        <input type="text" name="judul" class="form-control" placeholder="Judul singkat dan jelas" required value="<?= sanitize($_POST['judul']??'') ?>" maxlength="255">
      </div>

      <div class="form-group">
        <label class="form-label">Isi Laporan <span class="req">*</span></label>
        <textarea name="isi_laporan" class="form-control" placeholder="Jelaskan masalah secara detail: apa yang terjadi, di mana, kapan, dan dampaknya..." required rows="6"><?= sanitize($_POST['isi_laporan']??'') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">Lokasi Kejadian</label>
        <input type="text" name="lokasi" class="form-control" placeholder="Alamat atau nama lokasi" value="<?= sanitize($_POST['lokasi']??'') ?>">
      </div>

      <div class="form-group">
        <label class="form-label">Lampiran Bukti</label>
        <div class="upload-area">
          <input type="file" name="lampiran" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
          <div style="font-size:1.6rem;margin-bottom:8px;">📎</div>
          <strong style="font-size:0.9rem;">Klik atau drag file ke sini</strong>
          <p>JPG, PNG, PDF, DOC • Maks 5MB</p>
        </div>
      </div>

      <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:var(--radius-sm);padding:12px 16px;margin-bottom:22px;font-size:0.82rem;color:#92400e;">
        ⚠️ Pastikan laporan Anda benar dan dapat dipertanggungjawabkan.
      </div>

      <div style="display:flex;gap:12px;">
        <button type="submit" class="btn btn-primary btn-lg" style="flex:1;justify-content:center;">🌿 Kirim Laporan</button>
        <a href="../index.php" class="btn btn-secondary btn-lg">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
