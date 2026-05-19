<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
$conn=getConnection();
$kategoris=$conn->query("SELECT * FROM kategori ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
$success=$error=''; $kodeLaporan='';
$prefill=['nama'=>'','email'=>'','no_hp'=>''];
if(isUserLoggedIn()){$prefill['nama']=$_SESSION['user_nama'];$prefill['email']=$_SESSION['user_email'];}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $nama    = sanitize($_POST['nama']??'');
    $email   = sanitize($_POST['email']??'');
    $noHp    = sanitize($_POST['no_hp']??'');
    $katId   = intval($_POST['kategori_id']??0);
    $judul   = sanitize($_POST['judul']??'');
    $isi     = sanitize($_POST['isi_laporan']??'');
    $lokasi  = sanitize($_POST['lokasi']??'');
    $tgl     = $_POST['tanggal_kejadian']??'';
    $lat     = $_POST['latitude']??'';
    $lng     = $_POST['longitude']??'';
    $userId  = $_SESSION['user_id']??null;

    $latVal  = is_numeric($lat) ? floatval($lat) : null;
    $lngVal  = is_numeric($lng) ? floatval($lng) : null;

    if(!$nama||!$email||!$katId||!$judul||!$isi){
        $error='Harap lengkapi semua field yang wajib diisi.';
    } elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){
        $error='Format email tidak valid.';
    } else {
        $lampiran=null;
        if(!empty($_FILES['lampiran']['name'])){
            $up=uploadFile($_FILES['lampiran']);
            isset($up['error'])?$error=$up['error']:$lampiran=$up['filename'];
        }
        if(!$error){
            $kode=generateKodeLaporan();
            $tglVal2=$tgl?:null;
            $stmt=$conn->prepare(
                "INSERT INTO pengaduan
                 (kode_laporan,user_id,nama_pelapor,email_pelapor,no_hp,kategori_id,
                  judul,isi_laporan,lokasi,latitude,longitude,tanggal_kejadian,lampiran)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $stmt->bind_param('sisssisssddds',
                $kode,$userId,$nama,$email,$noHp,$katId,$judul,$isi,$lokasi,
                $latVal,$lngVal,$tglVal2,$lampiran
            );
            if($stmt->execute()){
                $kodeLaporan=$kode;
                $success='Laporan berhasil dikirim!';
            } else {
                $error='Gagal menyimpan laporan: '.$conn->error;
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
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Buat Laporan – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<style>
#map-picker{height:360px;width:100%;border-radius:var(--radius-sm);border:1.5px solid var(--border);z-index:1;transition:border-color .2s;}
#map-picker.has-pin{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,107,74,.1);}
.pin-info{display:none;align-items:center;gap:10px;padding:10px 14px;background:var(--mint);border:1px solid var(--border);border-radius:var(--radius-sm);margin-top:10px;font-size:.85rem;color:var(--primary-dark);}
.pin-info.show{display:flex;}
.pin-info .coords{font-family:monospace;font-weight:700;font-size:.82rem;}
.map-instruction{display:flex;align-items:center;gap:8px;padding:10px 14px;background:#fffbeb;border:1px solid #fcd34d;border-radius:var(--radius-sm);margin-bottom:10px;font-size:.83rem;color:#92400e;}
.map-search-wrap{position:relative;margin-bottom:10px;}
.map-search-wrap input{padding-right:72px;}
.map-search-btn{position:absolute;right:6px;top:50%;transform:translateY(-50%);background:var(--primary);color:white;border:none;border-radius:7px;padding:6px 14px;font-size:.82rem;cursor:pointer;font-weight:600;font-family:inherit;transition:background .2s;white-space:nowrap;}
.map-search-btn:hover{background:var(--primary-dark);}
</style>
</head>
<body>

<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li><a href="../index.php">Beranda</a></li>
    <?php if(isUserLoggedIn()): ?>
    <li><a href="dashboard.php">Dashboard</a></li>
    <?php endif; ?>
    <li><a href="buat-laporan.php" class="active">Buat Laporan</a></li>
    <li><a href="cek-status.php">Cek Status</a></li>
    <li><a href="notifikasi.php">Notifikasi</a></li>
  </ul>
  <?php if(isUserLoggedIn()): ?>
  <div style="display:flex;align-items:center;gap:10px;">
    <a href="dashboard.php" style="display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--text);font-weight:600;font-size:0.9rem;">
    <div class="profile-avatar"><?=strtoupper(substr($_SESSION['user_nama'],0,1))?></div>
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

<?php if($success && $kodeLaporan): ?>
<div class="card" style="border-top:4px solid var(--primary);text-align:center;">
  <div style="padding:48px 32px;">
    <h2 style="color:var(--primary);font-size:1.5rem;font-weight:800;margin-bottom:8px;">Laporan Berhasil Dikirim!</h2>
    <p style="color:var(--text-secondary);margin-bottom:28px;">Terima kasih telah peduli lingkungan. Simpan kode laporan berikut:</p>
    <div style="background:var(--mint);border:2px dashed var(--border);border-radius:var(--radius-sm);padding:20px;display:inline-block;min-width:280px;margin-bottom:28px;">
      <div style="font-size:.75rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-bottom:8px;">Kode Laporan</div>
      <div style="font-size:1.8rem;font-weight:800;color:var(--primary);letter-spacing:2px;"><?=$kodeLaporan?></div>
    </div>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
      <button onclick="copyText('<?=$kodeLaporan?>')" class="btn btn-primary">Salin Kode</button>
      <a href="cek-status.php?kode=<?=$kodeLaporan?>" class="btn btn-outline-primary">Cek Status</a>
      <?php if(isUserLoggedIn()): ?>
      <a href="dashboard.php" class="btn btn-secondary">Dashboard</a>
      <?php endif; ?>
      <a href="buat-laporan.php" class="btn btn-secondary">Laporan Baru</a>
    </div>
  </div>
</div>

<?php else: ?>

<?php if($error): ?>
<div class="alert alert-danger" data-auto-close>❌ <?=$error?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <div class="card-title">Formulir Laporan</div>
    <span style="font-size:.8rem;color:var(--text-muted);">* Wajib diisi</span>
  </div>
  <div class="card-body">
    <form method="POST" enctype="multipart/form-data">

      <div style="background:var(--mint);border-radius:var(--radius-sm);padding:14px 18px;margin-bottom:22px;border-left:4px solid var(--primary);">
        <strong style="font-size:.88rem;">Data Pelapor</strong>
        <p style="font-size:.8rem;color:var(--text-secondary);margin-top:3px;">Identitas Anda dijaga kerahasiaannya.</p>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Lengkap <span class="req">*</span></label>
          <input type="text" name="nama" class="form-control" required
            value="<?=sanitize($_POST['nama']??$prefill['nama'])?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" required
            value="<?=sanitize($_POST['email']??$prefill['email'])?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">No. HP</label>
        <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx"
          value="<?=sanitize($_POST['no_hp']??$prefill['no_hp'])?>">
      </div>

      <hr style="border:none;border-top:1px solid var(--border-light);margin:22px 0;">

      <div style="background:var(--mint);border-radius:var(--radius-sm);padding:14px 18px;margin-bottom:22px;border-left:4px solid var(--accent);">
        <strong style="font-size:.88rem;">Detail Laporan</strong>
        <p style="font-size:.8rem;color:var(--text-secondary);margin-top:3px;">Jelaskan masalah lingkungan selengkap mungkin.</p>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kategori <span class="req">*</span></label>
          <select name="kategori_id" class="form-control" required>
            <option value="">-- Pilih Kategori --</option>
            <?php foreach($kategoris as $k): ?>
            <option value="<?=$k['id']?>" <?=(($_POST['kategori_id']??'')==$k['id'])?'selected':''?>>
              <?=$k['icon']?> <?=sanitize($k['nama'])?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Tanggal Kejadian</label>
          <input type="date" name="tanggal_kejadian" class="form-control"
            max="<?=date('Y-m-d')?>" value="<?=$_POST['tanggal_kejadian']??''?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Judul Laporan <span class="req">*</span></label>
        <input type="text" name="judul" class="form-control" placeholder="Judul singkat dan jelas"
          required value="<?=sanitize($_POST['judul']??'')?>" maxlength="255">
      </div>

      <div class="form-group">
        <label class="form-label">Isi Laporan <span class="req">*</span></label>
        <textarea name="isi_laporan" class="form-control" rows="5"
          placeholder="Jelaskan masalah secara detail..." required><?=sanitize($_POST['isi_laporan']??'')?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">Nama Lokasi / Alamat</label>
        <input type="text" name="lokasi" class="form-control"
          placeholder="Contoh: Jl. Flamboyan No.5, Surabaya"
          value="<?=sanitize($_POST['lokasi']??'')?>">
        <p class="form-hint">Isi alamat teks, atau gunakan peta di bawah untuk pin lokasi yang lebih akurat.</p>
      </div>

      <div class="form-group">
        <label class="form-label" style="display:flex;align-items:center;gap:8px;">
          Pin Lokasi di Peta
          <span style="background:var(--mint);color:var(--primary);font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:20px;">OPSIONAL</span>
        </label>

        <div class="map-search-wrap">
          <input type="text" id="mapSearch" class="form-control"
            placeholder="🔍 Cari lokasi... (contoh: Surabaya, Sidoarjo)" autocomplete="off">
          <button type="button" class="map-search-btn" id="searchBtn" onclick="searchLocation()">Cari</button>
        </div>

        <div class="map-instruction">
          <span><strong>Klik pada peta</strong> untuk memasang pin lokasi kejadian. Pin bisa di-drag untuk dipindahkan.</span>
        </div>

        <div id="map-picker"></div>

        <div class="pin-info" id="pinInfo">
          <div style="flex:1;">
            <div style="font-weight:600;margin-bottom:2px;">Lokasi berhasil dipilih!</div>
            <div class="coords" id="coordsDisplay">–</div>
          </div>
          <button type="button" onclick="clearPin()"
            style="background:#fee2e2;color:#dc2626;border:none;border-radius:6px;padding:5px 12px;font-size:.78rem;font-weight:700;cursor:pointer;white-space:nowrap;">
            ✕ Hapus Pin
          </button>
        </div>

        <input type="hidden" name="latitude"  id="inputLat" value="<?=htmlspecialchars($_POST['latitude']??'')?>">
        <input type="hidden" name="longitude" id="inputLng" value="<?=htmlspecialchars($_POST['longitude']??'')?>">
      </div>

      <div class="form-group">
        <label class="form-label">Lampiran Bukti</label>
        <div class="upload-area">
          <input type="file" name="lampiran" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
          <div style="font-size:1.6rem;margin-bottom:8px;">📎</div>
          <strong style="font-size:.9rem;">Klik atau drag file ke sini</strong>
          <p>JPG, PNG, PDF, DOC • Maks 5MB</p>
        </div>
      </div>

      <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:var(--radius-sm);padding:12px 16px;margin-bottom:22px;font-size:.82rem;color:#92400e;">
        Pastikan laporan Anda benar dan dapat dipertanggungjawabkan.
      </div>

      <div style="display:flex;gap:12px;">
        <button type="submit" class="btn btn-primary btn-lg" style="flex:1;justify-content:center;">Kirim Laporan</button>
        <a href="../index.php" class="btn btn-secondary btn-lg">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php endif; ?>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../assets/js/main.js"></script>

<script>
// ============================================================
// LEAFLET MAP PICKER
// ============================================================

var map = L.map('map-picker', {
    center: [-2.5489, 118.0149],
    zoom: 5
});

// Tile OpenStreetMap
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19
}).addTo(map);

// Custom icon hijau
var greenIcon = L.divIcon({
    className: '',
    html: '<div style="width:30px;height:30px;background:#1A6B4A;border:3px solid white;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 3px 10px rgba(0,0,0,.3);"></div>',
    iconSize: [30, 30],
    iconAnchor: [15, 30],
    popupAnchor: [0, -32]
});

var marker = null;

// Restore pin jika ada koordinat dari POST (waktu form error)
var savedLat = parseFloat(document.getElementById('inputLat').value);
var savedLng = parseFloat(document.getElementById('inputLng').value);
if (savedLat && savedLng) {
    map.setView([savedLat, savedLng], 15);
    placePin(savedLat, savedLng);
}

// Klik peta → pasang/pindah pin
map.on('click', function(e) {
    placePin(e.latlng.lat, e.latlng.lng);
});

function placePin(lat, lng) {
    if (marker) map.removeLayer(marker);

    marker = L.marker([lat, lng], { icon: greenIcon, draggable: true }).addTo(map);
    marker.bindPopup(makePopupHTML(lat, lng)).openPopup();

    // Drag pin → update koordinat
    marker.on('dragend', function(e) {
        var p = e.target.getLatLng();
        updateCoords(p.lat, p.lng);
        marker.setPopupContent(makePopupHTML(p.lat, p.lng)).openPopup();
    });

    updateCoords(lat, lng);
    document.getElementById('map-picker').classList.add('has-pin');
}

function makePopupHTML(lat, lng) {
    return '<div style="text-align:center;font-family:Inter,sans-serif;min-width:140px;">' +
        '<strong style="color:#1A6B4A;">📍 Lokasi Dipilih</strong><br>' +
        '<small style="color:#666;">' + lat.toFixed(6) + ', ' + lng.toFixed(6) + '</small><br>' +
        '<small style="color:#999;font-size:.7rem;">Drag untuk memindahkan</small>' +
        '</div>';
}

function updateCoords(lat, lng) {
    document.getElementById('inputLat').value = lat.toFixed(8);
    document.getElementById('inputLng').value = lng.toFixed(8);
    document.getElementById('coordsDisplay').textContent =
        'Lat: ' + lat.toFixed(6) + '   |   Lng: ' + lng.toFixed(6);
    document.getElementById('pinInfo').classList.add('show');
}

function clearPin() {
    if (marker) { map.removeLayer(marker); marker = null; }
    document.getElementById('inputLat').value = '';
    document.getElementById('inputLng').value = '';
    document.getElementById('pinInfo').classList.remove('show');
    document.getElementById('map-picker').classList.remove('has-pin');
}

// ============================================================
// SEARCH LOKASI — Nominatim (OpenStreetMap Geocoding)
// ============================================================
function searchLocation() {
    var q = document.getElementById('mapSearch').value.trim();
    if (!q) return;

    var btn = document.getElementById('searchBtn');
    btn.textContent = '⏳'; btn.disabled = true;

    fetch('https://nominatim.openstreetmap.org/search?format=json&q='
        + encodeURIComponent(q) + '&limit=1&countrycodes=id', {
        headers: { 'Accept-Language': 'id' }
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.length > 0) {
            var lat = parseFloat(data[0].lat);
            var lng = parseFloat(data[0].lon);
            map.flyTo([lat, lng], 15, { duration: 1.2 });
            placePin(lat, lng);
            showToast('📍 ' + data[0].display_name.split(',')[0] + ' ditemukan!', 'success');
        } else {
            showToast('Lokasi tidak ditemukan. Coba kata kunci berbeda.', 'warning');
        }
    })
    .catch(() => showToast('Gagal mencari lokasi. Periksa koneksi internet.', 'danger'))
    .finally(() => { btn.textContent = 'Cari'; btn.disabled = false; });
}

// Enter key pada search box
document.getElementById('mapSearch').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); searchLocation(); }
});

// ============================================================
// TOMBOL LOKASI SAYA (Geolocation)
// ============================================================
var geoBtn = L.control({ position: 'topleft' });
geoBtn.onAdd = function() {
    var btn = L.DomUtil.create('button');
    btn.innerHTML = '📌';
    btn.title = 'Gunakan lokasi saya';
    btn.style.cssText = 'width:34px;height:34px;border:2px solid rgba(0,0,0,.2);border-radius:4px;background:white;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;box-shadow:0 1px 5px rgba(0,0,0,.2);margin-top:4px;';
    L.DomEvent.on(btn, 'click', function(e) {
        L.DomEvent.stopPropagation(e);
        if (!navigator.geolocation) { showToast('Browser tidak mendukung geolokasi.', 'warning'); return; }
        btn.innerHTML = '⏳';
        navigator.geolocation.getCurrentPosition(function(pos) {
            var lat = pos.coords.latitude, lng = pos.coords.longitude;
            map.flyTo([lat, lng], 16, { duration: 1.2 });
            placePin(lat, lng);
            showToast('📌 Lokasi Anda berhasil dideteksi!', 'success');
            btn.innerHTML = '📌';
        }, function() {
            showToast('Tidak bisa mendapatkan lokasi Anda.', 'danger');
            btn.innerHTML = '📌';
        });
    });
    return btn;
};
geoBtn.addTo(map);
</script>

</body>
</html>
