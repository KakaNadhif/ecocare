<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireUserLogin();

$conn    = getConnection();
$userId  = $_SESSION['user_id'];
$id      = intval($_GET['id'] ?? 0);

if (!$id) redirect('dashboard.php');

$stmt = $conn->prepare(
    "SELECT p.*, k.nama as kategori_nama
     FROM pengaduan p
     JOIN kategori k ON p.kategori_id = k.id
     WHERE p.id = ? AND p.user_id = ?"
);
$stmt->bind_param('ii', $id, $userId);
$stmt->execute();
$lap = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$lap) {
    redirect('dashboard.php');
}

if ($lap['status'] !== 'menunggu') {
    redirect('dashboard.php?err=cannot_edit');
}

$kategoris = $conn->query("SELECT * FROM kategori ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $chk = $conn->prepare("SELECT status FROM pengaduan WHERE id = ? AND user_id = ?");
    $chk->bind_param('ii', $id, $userId);
    $chk->execute();
    $currentStatus = $chk->get_result()->fetch_assoc()['status'] ?? '';
    $chk->close();

    if ($currentStatus !== 'menunggu') {
        $error = 'Laporan sudah tidak dapat diedit karena statusnya telah berubah.';
    } else {
        $judul  = sanitize($_POST['judul']      ?? '');
        $isi    = sanitize($_POST['isi_laporan'] ?? '');
        $lokasi = sanitize($_POST['lokasi']      ?? '');
        $katId  = intval($_POST['kategori_id']   ?? 0);
        $tgl    = $_POST['tanggal_kejadian']     ?? '';
        $lat    = $_POST['latitude']             ?? '';
        $lng    = $_POST['longitude']            ?? '';

        $latVal = is_numeric($lat) ? floatval($lat) : null;
        $lngVal = is_numeric($lng) ? floatval($lng) : null;

        if (!$judul || !$isi || !$katId) {
            $error = 'Judul, isi laporan, dan kategori wajib diisi.';
        } else {
            $lampiran = $lap['lampiran'];

            if (!empty($_FILES['lampiran']['name'])) {
                $up = uploadFile($_FILES['lampiran']);
                if (isset($up['error'])) {
                    $error = $up['error'];
                } else {
                    if ($lap['lampiran']) {
                        $oldPath = dirname(__DIR__) . '/uploads/pengaduan/' . $lap['lampiran'];
                        if (file_exists($oldPath)) unlink($oldPath);
                    }
                    $lampiran = $up['filename'];
                }
            }

            if (isset($_POST['hapus_lampiran']) && $lap['lampiran']) {
                $oldPath = dirname(__DIR__) . '/uploads/pengaduan/' . $lap['lampiran'];
                if (file_exists($oldPath)) unlink($oldPath);
                $lampiran = null;
            }

            if (!$error) {
                $tglVal = $tgl ?: null;
                $stmt = $conn->prepare(
                    "UPDATE pengaduan
                     SET judul=?, isi_laporan=?, lokasi=?, kategori_id=?,
                         tanggal_kejadian=?, latitude=?, longitude=?, lampiran=?
                     WHERE id=? AND user_id=? AND status='menunggu'"
                );
                $stmt->bind_param(
                    'sssisddsii',
                    $judul, $isi, $lokasi, $katId,
                    $tglVal, $latVal, $lngVal, $lampiran,
                    $id, $userId
                );

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $success = 'Laporan berhasil diperbarui!';
                    $lap['judul']            = $judul;
                    $lap['isi_laporan']      = $isi;
                    $lap['lokasi']           = $lokasi;
                    $lap['kategori_id']      = $katId;
                    $lap['tanggal_kejadian'] = $tglVal;
                    $lap['latitude']         = $latVal;
                    $lap['longitude']        = $lngVal;
                    $lap['lampiran']         = $lampiran;
                } else {
                    $error = 'Gagal memperbarui laporan. Pastikan status masih Menunggu.';
                }
                $stmt->close();
            }
        }
    }
}

$conn->close();

$hasCoords = !empty($lap['latitude']) && !empty($lap['longitude']);
$mapLat    = $hasCoords ? floatval($lap['latitude'])  : null;
$mapLng    = $hasCoords ? floatval($lap['longitude']) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Laporan – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<style>
#map-picker{height:340px;width:100%;border-radius:var(--radius-sm);border:1.5px solid var(--border);z-index:1;transition:border-color .2s;}
#map-picker.has-pin{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,107,74,.1);}
.pin-info{display:none;align-items:center;gap:10px;padding:10px 14px;background:var(--mint);border:1px solid var(--border);border-radius:var(--radius-sm);margin-top:10px;font-size:.85rem;color:var(--primary-dark);}
.pin-info.show{display:flex;}
.map-instruction{display:flex;align-items:center;gap:8px;padding:10px 14px;background:#fffbeb;border:1px solid #fcd34d;border-radius:var(--radius-sm);margin-bottom:10px;font-size:.83rem;color:#92400e;}
.map-search-wrap{position:relative;margin-bottom:10px;}
.map-search-wrap input{padding-right:72px;}
.map-search-btn{position:absolute;right:6px;top:50%;transform:translateY(-50%);background:var(--primary);color:white;border:none;border-radius:7px;padding:6px 14px;font-size:.82rem;cursor:pointer;font-weight:600;font-family:inherit;transition:background .2s;}
.map-search-btn:hover{background:var(--primary-dark);}
</style>
</head>
<body>

<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links">
    <li><a href="../index.php">Beranda</a></li>
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="daftar-laporan.php">Laporan</a></li>
  </ul>
  <div style="display:flex;align-items:center;gap:10px;">
    <div class="profile-avatar"><?=strtoupper(substr($_SESSION['user_nama'],0,1))?></div>
    <span style="font-weight:600;font-size:.9rem;"><?=sanitize($_SESSION['user_nama'])?></span>
    <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
  </div>
</nav>

<div class="page-header">
  <div style="max-width:760px;margin:0 auto;">
    <div class="breadcrumb">
      <a href="../index.php">Beranda</a><span>/</span>
      <a href="dashboard.php">Dashboard</a><span>/</span>
      <span>Edit Laporan</span>
    </div>
    <h1>Edit Laporan</h1>
    <p>Perbarui informasi laporan Anda. Hanya laporan berstatus <strong>Menunggu</strong> yang dapat diedit.</p>
  </div>
</div>

<div style="max-width:760px;margin:0 auto;padding:32px 20px 60px;">

  <div style="display:flex;align-items:center;gap:12px;padding:12px 18px;background:var(--mint);border-radius:var(--radius-sm);border:1px solid var(--border);margin-bottom:22px;">
    <span style="font-size:1.2rem;">📋</span>
    <div>
      <div style="font-size:.75rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Kode Laporan</div>
      <div style="font-weight:800;font-size:1rem;color:var(--primary);letter-spacing:1px;"><?=sanitize($lap['kode_laporan'])?></div>
    </div>
    <span class="badge badge-warning" style="margin-left:auto;">⏳ Menunggu</span>
  </div>

  <?php if($success): ?>
  <div class="alert alert-success" data-auto-close>
    ✅ <?=$success?>
    <a href="dashboard.php" style="margin-left:12px;font-weight:700;color:var(--primary);">← Kembali ke Dashboard</a>
  </div>
  <?php endif; ?>
  <?php if($error): ?>
  <div class="alert alert-danger" data-auto-close>❌ <?=$error?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Form Edit Laporan</div>
      <span style="font-size:.8rem;color:var(--text-muted);">* Wajib diisi</span>
    </div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data">

        <div style="background:var(--mint);border-radius:var(--radius-sm);padding:14px 18px;margin-bottom:22px;border-left:4px solid var(--accent);">
          <strong style="font-size:.88rem;">Detail Laporan</strong>
          <p style="font-size:.8rem;color:var(--text-secondary);margin-top:3px;">Ubah informasi yang perlu diperbaiki.</p>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Kategori <span class="req">*</span></label>
            <select name="kategori_id" class="form-control" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach($kategoris as $k): ?>
              <option value="<?=$k['id']?>"
                <?=$lap['kategori_id']==$k['id']?'selected':''?>>
                <?=$k['icon']?> <?=sanitize($k['nama'])?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Tanggal Kejadian</label>
            <input type="date" name="tanggal_kejadian" class="form-control"
              max="<?=date('Y-m-d')?>"
              value="<?=sanitize($lap['tanggal_kejadian']??'')?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Judul Laporan <span class="req">*</span></label>
          <input type="text" name="judul" class="form-control"
            placeholder="Judul singkat dan jelas"
            required maxlength="255"
            value="<?=sanitize($lap['judul'])?>">
        </div>

        <div class="form-group">
          <label class="form-label">Isi Laporan <span class="req">*</span></label>
          <textarea name="isi_laporan" class="form-control" rows="6" required
            placeholder="Jelaskan masalah secara detail..."><?=sanitize($lap['isi_laporan'])?></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Nama Lokasi / Alamat</label>
          <input type="text" name="lokasi" class="form-control"
            placeholder="Contoh: Jl. Flamboyan No.5, Surabaya"
            value="<?=sanitize($lap['lokasi']??'')?>">
        </div>

        <div class="form-group">
          <label class="form-label" style="display:flex;align-items:center;gap:8px;">
            Pin Lokasi di Peta
            <span style="background:var(--mint);color:var(--primary);font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:20px;">OPSIONAL</span>
          </label>

          <div class="map-search-wrap">
            <input type="text" id="mapSearch" class="form-control"
              placeholder="🔍 Cari lokasi... (contoh: Surabaya)" autocomplete="off">
            <button type="button" class="map-search-btn" id="searchBtn" onclick="searchLocation()">Cari</button>
          </div>

          <div class="map-instruction">
            <span><strong>Klik pada peta</strong> untuk mengubah pin lokasi. Pin juga bisa di-drag.</span>
          </div>

          <div id="map-picker" class="<?=$hasCoords?'has-pin':''?>"></div>

          <div class="pin-info <?=$hasCoords?'show':''?>" id="pinInfo">
            <span style="font-size:1.1rem;">📍</span>
            <div style="flex:1;">
              <div style="font-weight:600;margin-bottom:2px;">Lokasi dipilih</div>
              <div id="coordsDisplay" style="font-family:monospace;font-weight:700;font-size:.82rem;">
                <?=$hasCoords ? 'Lat: '.number_format($mapLat,6).'   |   Lng: '.number_format($mapLng,6) : '–'?>
              </div>
            </div>
            <button type="button" onclick="clearPin()"
              style="background:#fee2e2;color:#dc2626;border:none;border-radius:6px;padding:5px 12px;font-size:.78rem;font-weight:700;cursor:pointer;white-space:nowrap;">
              ✕ Hapus Pin
            </button>
          </div>

          <input type="hidden" name="latitude"  id="inputLat" value="<?=htmlspecialchars($lap['latitude']??'')?>">
          <input type="hidden" name="longitude" id="inputLng" value="<?=htmlspecialchars($lap['longitude']??'')?>">
        </div>

        <div class="form-group">
          <label class="form-label">Lampiran Bukti</label>

          <?php if ($lap['lampiran']): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:var(--bg);border:1.5px solid var(--border);border-radius:var(--radius-sm);margin-bottom:10px;">
            <span style="font-size:1.2rem;">📎</span>
            <div style="flex:1;">
              <div style="font-weight:600;font-size:.87rem;">Lampiran saat ini:</div>
              <a href="../uploads/pengaduan/<?=$lap['lampiran']?>" target="_blank"
                style="color:var(--primary);font-size:.83rem;font-weight:500;">
                <?=sanitize($lap['lampiran'])?>
              </a>
            </div>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.83rem;color:#dc2626;font-weight:600;">
              <input type="checkbox" name="hapus_lampiran" value="1" style="accent-color:#dc2626;">
              Hapus lampiran
            </label>
          </div>
          <p class="form-hint">Upload file baru di bawah untuk mengganti, atau centang "Hapus lampiran" untuk menghapusnya.</p>
          <?php endif; ?>

          <div class="upload-area">
            <input type="file" name="lampiran" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
            <div style="font-size:1.4rem;margin-bottom:6px;">📎</div>
            <strong style="font-size:.88rem;"><?=$lap['lampiran']?'Ganti lampiran':'Klik atau drag file ke sini'?></strong>
            <p>JPG, PNG, PDF, DOC • Maks 5MB</p>
          </div>
        </div>

        <div style="display:flex;gap:12px;margin-top:8px;">
          <button type="submit" class="btn btn-primary btn-lg" style="flex:1;justify-content:center;">
            Simpan Perubahan
          </button>
          <a href="dashboard.php" class="btn btn-secondary btn-lg">Batal</a>
        </div>

      </form>
    </div>
  </div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../assets/js/main.js"></script>

<script>
var savedLat = <?=($hasCoords && $mapLat) ? $mapLat : 'null'?>;
var savedLng = <?=($hasCoords && $mapLng) ? $mapLng : 'null'?>;

var map = L.map('map-picker', {
    center: savedLat ? [savedLat, savedLng] : [-2.5489, 118.0149],
    zoom:   savedLat ? 15 : 5
});

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19
}).addTo(map);

var greenIcon = L.divIcon({
    className: '',
    html: '<div style="width:30px;height:30px;background:#1A6B4A;border:3px solid white;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 3px 10px rgba(0,0,0,.3);"></div>',
    iconSize: [30,30], iconAnchor: [15,30], popupAnchor: [0,-32]
});

var marker = null;

if (savedLat && savedLng) {
    placePin(savedLat, savedLng);
}

map.on('click', function(e) {
    placePin(e.latlng.lat, e.latlng.lng);
});

function placePin(lat, lng) {
    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng], { icon: greenIcon, draggable: true }).addTo(map);
    marker.bindPopup(makePopup(lat, lng)).openPopup();
    marker.on('dragend', function(e) {
        var p = e.target.getLatLng();
        updateCoords(p.lat, p.lng);
        marker.setPopupContent(makePopup(p.lat, p.lng)).openPopup();
    });
    updateCoords(lat, lng);
    document.getElementById('map-picker').classList.add('has-pin');
}

function makePopup(lat, lng) {
    return '<div style="text-align:center;font-family:Inter,sans-serif;min-width:140px;">' +
        '<strong style="color:#1A6B4A;">📍 Lokasi Dipilih</strong><br>' +
        '<small>' + lat.toFixed(6) + ', ' + lng.toFixed(6) + '</small><br>' +
        '<small style="color:#999;">Drag untuk memindahkan</small></div>';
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
            var lat = parseFloat(data[0].lat), lng = parseFloat(data[0].lon);
            map.flyTo([lat, lng], 15, { duration: 1.2 });
            placePin(lat, lng);
            showToast('📍 ' + data[0].display_name.split(',')[0] + ' ditemukan!', 'success');
        } else {
            showToast('Lokasi tidak ditemukan.', 'warning');
        }
    })
    .catch(() => showToast('Gagal mencari lokasi.', 'danger'))
    .finally(() => { btn.textContent = 'Cari'; btn.disabled = false; });
}

document.getElementById('mapSearch').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); searchLocation(); }
});

var geoBtn = L.control({ position: 'topleft' });
geoBtn.onAdd = function() {
    var btn = L.DomUtil.create('button');
    btn.innerHTML = '📌'; btn.title = 'Gunakan lokasi saya';
    btn.style.cssText = 'width:34px;height:34px;border:2px solid rgba(0,0,0,.2);border-radius:4px;background:white;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;box-shadow:0 1px 5px rgba(0,0,0,.2);margin-top:4px;';
    L.DomEvent.on(btn, 'click', function(e) {
        L.DomEvent.stopPropagation(e);
        if (!navigator.geolocation) { showToast('Browser tidak mendukung geolokasi.', 'warning'); return; }
        btn.innerHTML = '⏳';
        navigator.geolocation.getCurrentPosition(function(pos) {
            var lat = pos.coords.latitude, lng = pos.coords.longitude;
            map.flyTo([lat, lng], 16, { duration: 1.2 });
            placePin(lat, lng);
            showToast('📌 Lokasi Anda terdeteksi!', 'success');
            btn.innerHTML = '📌';
        }, function() {
            showToast('Tidak bisa mendapat lokasi.', 'danger');
            btn.innerHTML = '📌';
        });
    });
    return btn;
};
geoBtn.addTo(map);
</script>

</body>
</html>
