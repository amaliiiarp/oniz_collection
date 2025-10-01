<?php
require_once __DIR__.'/../config/db.php';
if (session_status()===PHP_SESSION_NONE) session_start();

$errors = [];
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $name  = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $pass  = $_POST['password'] ?? '';
  $pass2 = $_POST['password2'] ?? '';

  if ($name==='') $errors[]='Nama wajib diisi';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[]='Email tidak valid';
  if (strlen($pass) < 6) $errors[]='Password minimal 6 karakter';
  if ($pass !== $pass2) $errors[]='Konfirmasi password tidak sama';

  if (!$errors) {
    // cek email unik
    $stmt = $mysqli->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute(); $stmt->store_result();
    if ($stmt->num_rows > 0) $errors[]='Email sudah terdaftar';
    $stmt->close();
  }

  if (!$errors) {
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $publicId = (int)round(microtime(true)*1000);
    $role = 'User';
    $stmt = $mysqli->prepare("INSERT INTO users(public_id,name,email,password_hash,role) VALUES(?,?,?,?,?)");
    $stmt->bind_param('issss', $publicId, $name, $email, $hash, $role);
    if ($stmt->execute()) {
      $_SESSION['flash'] = 'Registrasi berhasil, silakan login.';
      header('Location: ../auth/login.php'); exit;
    } else {
      $errors[] = 'Gagal simpan user';
    }
    $stmt->close();
  }
}
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Register</title>
<link rel="stylesheet" href="../css/auth.css">
</head>
<body>
   <div class="container">
    <div class="form-box" role="form" aria-labelledby="register-title">
      <h1 id="register-title">Registrasi Account</h1>

      <form id="registerForm" novalidate>
        <div class="input-group">
          <input type="text" id="firstName" placeholder="First Name" required aria-label="First Name">
        </div>
        <div class="input-group">
          <input type="text" id="lastName" placeholder="Last Name" required aria-label="Last Name">
        </div>
        <div class="input-group">
          <input type="email" id="registerEmail" placeholder="Email" required aria-label="Email">
        </div>
        <div class="input-group">
          <input type="password" id="registerPassword" placeholder="Password" required aria-label="Password" autocomplete="new-password">
        </div>
        <div class="input-group">
          <input type="password" id="registerConfirm" placeholder="Confirm Password" required aria-label="Confirm Password" autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-secondary">Register</button>

        <div class="alt-link">
          Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </div>
      </form>

      <div class="divider"><span>OR</span></div>

      <div class="social-signin">
        <p>Register with</p>
        <div class="social-buttons">
          <button class="btn btn-social btn-facebook" id="regFacebook">
            <!-- icon fb -->
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
            </svg>
            Facebook
          </button>

          <button class="btn btn-social btn-google" id="regGoogle">
            <!-- icon google -->
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
              <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
              <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
              <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            Google
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.getElementById('registerForm').addEventListener('submit', function(e){
      e.preventDefault();
      const pass = document.getElementById('registerPassword').value.trim();
      const conf = document.getElementById('registerConfirm').value.trim();
      if(pass !== conf){
        alert('Passwords do not match!');
        return;
      }
      // TODO: ganti dengan logic register beneran
      alert('Registration successful! Please check your email to verify your account.');
    });

    document.getElementById('regFacebook').onclick = () => alert('Facebook sign up will be implemented');
    document.getElementById('regGoogle').onclick = () => alert('Google sign up will be implemented');
  </script>
</body>
</html>
