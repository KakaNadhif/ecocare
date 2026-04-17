<?php
function db() {
    require_once __DIR__ . '/../config/database.php';
    return \getConnection();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim((string)$data)));
}

function generateKodeLaporan() {
    $conn = getConnection();
    $year = date('Y');
    $result = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE YEAR(tanggal_lapor) = $year");
    $row = $result->fetch_assoc();
    $nomor = str_pad($row['total'] + 1, 3, '0', STR_PAD_LEFT);
    $conn->close();
    return "ECO-$year-$nomor";
}

function getStatusBadge($status) {
    $badges = [
        'menunggu' => ['class' => 'badge-warning',  'label' => 'Menunggu',  'icon' => '⏳'],
        'diproses' => ['class' => 'badge-info',     'label' => 'Diproses',  'icon' => '🔄'],
        'selesai'  => ['class' => 'badge-success',  'label' => 'Selesai',   'icon' => '✅'],
        'ditolak'  => ['class' => 'badge-danger',   'label' => 'Ditolak',   'icon' => '❌'],
    ];
    return $badges[$status] ?? $badges['menunggu'];
}

function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireUserLogin() {
    if (!isUserLoggedIn()) {
        header('Location: /ecocare/public/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: /ecocare/admin/login.php');
        exit;
    }
}

function uploadFile($file, $folder = 'uploads/pengaduan/') {
    $allowed = ['jpg','jpeg','png','pdf','doc','docx'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return ['error' => 'Format file tidak diizinkan'];
    if ($file['size'] > 5 * 1024 * 1024) return ['error' => 'Ukuran file maksimal 5MB'];
    $filename = uniqid('eco_') . '.' . $ext;
    $basePath = dirname(__DIR__) . '/';
    if (move_uploaded_file($file['tmp_name'], $basePath . $folder . $filename)) {
        return ['success' => true, 'filename' => $filename];
    }
    return ['error' => 'Gagal mengupload file'];
}

function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'Baru saja';
    if ($diff < 3600)    return floor($diff/60) . ' menit lalu';
    if ($diff < 86400)   return floor($diff/3600) . ' jam lalu';
    if ($diff < 2592000) return floor($diff/86400) . ' hari lalu';
    return date('d M Y', strtotime($datetime));
}

function redirect($url) {
    header("Location: $url");
    exit;
}
