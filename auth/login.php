<?php
require_once __DIR__.'/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email && $pass) {
        $stmt = $mysqli->prepare("SELECT id,name,email,password_hash,role FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        if ($user && $user['password_hash'] === md5($pass)) {
            // simpan session user
            $_SESSION['user'] = [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role']
            ];

            // redirect sesuai role
            if ($user['role'] === 'Admin' || $user['role'] === 'Manager') {
                header('Location: /Tugasproject-Web/admin/dashboard.php');
            } else {
                header('Location: /Tugasproject-Web/home.php');
            }
            exit;
        } else {
            $errors[] = 'Email atau password salah!';
        }
    } else {
        $errors[] = 'Semua field harus diisi!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign In</title>
  <link rel="stylesheet" href="../css/auth.css">
</head>
<body>
  <div class="container">
    <div class="form-box">
      <h1>Sign In</h1>

      <?php if ($errors): ?>
        <div class="error-box" style="color:red; margin-bottom:10px;">
          <?php foreach ($errors as $e) echo "<p>".htmlspecialchars($e)."</p>"; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="login.php">
        <div class="input-group">
          <input type="email" name="email" placeholder="Email address" required>
        </div>
        <div class="input-group">
          <input type="password" name="password" placeholder="Password" required>
        </div>

        <div class="forgot-password">
          <a href="#">Forgot password?</a>
        </div>

        <button type="submit" class="btn btn-primary">Login</button>

        <div class="alt-link">
          Belum punya akun? <a href="register.php">Daftar di sini</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
