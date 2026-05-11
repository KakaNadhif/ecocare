<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (isUserLoggedIn()) { redirect('/ecocare/public/dashboard.php'); }

$error = '';
$redirect = $_GET['redirect'] ?? '/ecocare/public/dashboard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Email dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND is_active=1 LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $conn->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_email']= $user['email'];
            redirect($redirect);
        } else {
            $error = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="login-page">
  <div class="login-left">
    <div class="login-left-logo">Eco<span>Care</span></div>

    <div class="login-illustration">
      <img src="../assets/img/bro.svg" alt="Ilustrasi EcoCare" style="width:100%;max-width:400px;height:auto;display:block;">
    </div>

    <div class="login-quote">
      "Bersama menjaga lingkungan,<br>satu laporan pada satu waktu."
    </div>
  </div>

  <div class="login-right">
    <h1>Selamat Datang</h1>
    <p>Silakan masukkan akun Anda untuk mulai melapor.</p>

    <?php if ($error): ?>
    <div class="alert alert-danger" data-auto-close>❌ <?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Email:</label>
        <input type="email" name="email" class="form-control" placeholder="Masukkan Email" required value="<?= sanitize($_POST['email']??'') ?>" autofocus>
      </div>
      <div class="form-group">
        <label class="form-label">Password:</label>
        <div style="position:relative;">
          <input type="password" name="password" class="form-control" placeholder="Masukkan Password" required id="pwInput" style="padding-right:44px;">
          <button type="button" onclick="togglePw('pwInput')" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:none;cursor:pointer;color:var(--text-muted);font-size:1rem;">👁</button>
        </div>
      </div>
      <div style="text-align:right;margin-bottom:24px;">
        <a href="#" style="color:var(--primary);font-size:0.85rem;font-weight:500;text-decoration:none;">Lupa Password?</a>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;height:48px;font-size:0.95rem;">Masuk</button>
    </form>

    <p style="text-align:center;margin-top:24px;font-size:0.88rem;color:var(--text-muted);">
      Belum punya akun? <a href="register.php" style="color:var(--primary);font-weight:600;">Daftar sekarang</a>
    </p>

    <p style="text-align:center;margin-top:8px;font-size:0.85rem;">
      <a href="../index.php" style="color:var(--text-muted);text-decoration:none;">← Kembali ke Beranda</a>
    </p>

  </div>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
