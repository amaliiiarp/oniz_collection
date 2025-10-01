<?php
// home.php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../middleware/auth.php';
require_user();

$newProducts = $mysqli->query("
  SELECT id, name, price, image_path
  FROM products
  ORDER BY created_at DESC, id DESC
  LIMIT 3
")->fetch_all(MYSQLI_ASSOC);

// 6 produk populer (featured/best/new lalu newest)
$popular = $mysqli->query("
  SELECT id, name, price, image_path,
         (featured + best_seller + new_arrival + on_sale) AS score
  FROM products
  ORDER BY score DESC, created_at DESC, id DESC
  LIMIT 6
")->fetch_all(MYSQLI_ASSOC);

$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>oniz.collection</title>
  <link rel="stylesheet" href="css/style.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Jost:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">
 
</head>
<body>
  <header>
    <a href="home.php" class="logo"><img src="img/logo3.png" style="width: 100px;" alt="oniz.collection"></a>

    <ul class="navbar">
      <li><a class="active" href="home.php">home</a></li>
      <li><a href="home.php#about">about us</a></li>
      <li><a href="product.php">products</a></li>
      <li><a href="home.php#customer">customers</a></li>
    </ul>

    <div class="nav-icon">
      <a href="#"><i class='bx bx-search-alt'></i></a>
      <a href="cart.html"><i class='bx bx-cart-add'></i></a>

      <div class="profile-dropdown">
        <a href="#" class="profile-trigger">
          <i class='bx bx-user'></i>
        </a>
        <div class="profile-menu" id="profileMenu">
          <?php if ($user): ?>
            <div style="padding:10px 12px;opacity:.8">Hello, <strong><?= htmlspecialchars($user['name']) ?></strong></div>
            <?php if (($user['role'] ?? '') === 'Admin' || ($user['role'] ?? '') === 'Manager'): ?>
              <a href="/admin/dashboard.php"><i class='bx bx-grid-alt'></i><span>Admin Dashboard</span></a>
            <?php endif; ?>
            <a href="/auth/logout.php"><i class='bx bx-log-out'></i><span>Log Out</span></a>
          <?php else: ?>
            <a href="/auth/login.php"><i class='bx bx-user-circle'></i><span>Sign In</span></a>
            <a href="/auth/register.php"><i class='bx bx-user-plus'></i><span>Create Account</span></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </header>

  <!-- Hero -->
  <section class="main-home">
    <div class="main-text">
      <h5>Oniz Collection</h5>
      <h1>New Summer <br> Collection 2024</h1>
      <p>Gaya dalam Genggaman, Kualitas di Setiap Jahitan</p>

      <a href="product.php" class="main-btn">Shop Now <i class='bx bx-right-arrow-alt'></i></a>
    </div>
  </section>

  <!-- New Collection -->
  <section class="new-product" id="new">
    <div class="center-text">
      <h2>Our New <span>Collection</span></h2>
      <p>Jangan Lewatkan! Koleksi Tas Terbaru Kami Minggu Ini.</p>
    </div>

    <div class="box-card">
      <?php foreach ($newProducts as $p): ?>
        <div class="box">
          <a href="product_detail.php?id=<?= $p['id'] ?>">
            <img src="<?= $p['image_path'] ?: 'img/placeholder.png' ?>" alt="<?= htmlspecialchars($p['name']) ?>">
          </a>
        </div>
      <?php endforeach; ?>

      <?php if (!$newProducts): ?>
        <!-- fallback jika belum ada data -->
        <div class="box"><a href="product.php"><img src="img/placeholder.png" alt=""></a></div>
        <div class="box"><a href="product.php"><img src="img/placeholder.png" alt=""></a></div>
        <div class="box"><a href="product.php"><img src="img/placeholder.png" alt=""></a></div>
      <?php endif; ?>
    </div>
  </section>

  <!-- About Us -->
  <section class="about" id="about">
    <div class="about-img">
      <img src="img/about_img2.png" alt="About Oniz">
    </div>
    <div class="about-text">
      <h2>About Us</h2>
      <p>Selamat datang di Oniz.Collection, tempat di mana kreativitas dan kualitas bertemu dalam setiap jahitan. Kami adalah toko tas yang menghadirkan koleksi tas buatan tangan dengan sentuhan personal dan penuh dedikasi...</p>
      <p>Oniz.Collection bukan hanya sekadar toko tas, tetapi juga tempat di mana Anda dapat menemukan produk yang unik, dibuat dengan penuh cinta dan keahlian.</p>
      <a href="product.php" class="btn-about">Read More</a>
    </div>
  </section>

  <!-- Popular Products -->
  <section class="product-s" id="product-s">
    <div class="heading">
      <h2>Our Popular Products</h2>
    </div>

    <div class="product-container">
      <?php foreach ($popular as $p): ?>
        <div class="box-product">
          <a href="product_detail.php?id=<?= $p['id'] ?>">
            <img src="<?= $p['image_path'] ?: 'img/placeholder.png' ?>" alt="<?= htmlspecialchars($p['name']) ?>">
          </a>
          <h2><?= htmlspecialchars($p['name']) ?></h2>
          <span>Rp.<?= number_format((int)$p['price'], 0, ',', '.') ?></span>
          <a href="product_detail.php?id=<?= $p['id'] ?>"><i class='bx bxs-cart'></i></a>
        </div>
      <?php endforeach; ?>

      <?php if (!$popular): ?>
        <!-- fallback jika belum ada data -->
        <div class="box-product"><img src="img/placeholder.png" alt=""><h2>—</h2><span>—</span><i class='bx bxs-cart'></i></div>
        <div class="box-product"><img src="img/placeholder.png" alt=""><h2>—</h2><span>—</span><i class='bx bxs-cart'></i></div>
        <div class="box-product"><img src="img/placeholder.png" alt=""><h2>—</h2><span>—</span><i class='bx bxs-cart'></i></div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Customer (tetap statis, sesuai UI kamu) -->
  <section class="customer" id="customer">
    <div class="heading-cust"><h2>Our Customer's</h2></div>
    <div class="container-cust">
      <div class="box-cust">
        <img src="img/person1.jpg" alt=""><h2>Rina</h2>
        <p>"Tasnya luar biasa! ..."</p>
        <div class="stars"><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star-half'></i></div>
      </div>
      <div class="box-cust">
        <img src="img/person2.jpg" alt=""><h2>Denny</h2>
        <p>"Saya sangat terkesan ..."</p>
        <div class="stars"><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star-half'></i></div>
      </div>
      <div class="box-cust">
        <img src="img/person3.jpg" alt=""><h2>Andy</h2>
        <p>"Saya suka banget ..."</p>
        <div class="stars"><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star-half'></i></div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <section class="footer" id="footer">
    <div class="footer-box">
      <a href="#" class="logo-footer"><i class='bx bx-shopping-bag'></i></a>
      <p>Lorem ipsum dolor sit amet <br> consectetur adipisicing elit.</p>
      <div class="social">
        <a href="#"><i class='bx bxl-facebook-circle'></i></a>
        <a href="#"><i class='bx bxl-twitter'></i></a>
        <a href="#"><i class='bx bxl-instagram'></i></a>
      </div>
    </div>
    <div class="footer-box">
      <h3>Support</h3>
      <li><a href="#">Products</a></li>
      <li><a href="#">Help</a></li>
      <li><a href="#">Return Policy</a></li>
      <li><a href="#">Term of Use</a></li>
    </div>
    <div class="footer-box">
      <h3>New Guides</h3>
      <li><a href="#">Payment</a></li>
      <li><a href="#">Our Blogs</a></li>
      <li><a href="#">Our Partners</a></li>
      <li><a href="#">Shop Now</a></li>
    </div>
    <div class="footer-box contact">
      <h3>Contact</h3>
      <span><i class='bx bxs-map'></i>Perum. Cibubur Country Cluster The Ranch Jl.Boulevard No.53, Bogor, Jawa Barat</span>
      <span><i class='bx bxs-phone'></i>+6285235889930</span>
      <span><i class='bx bxs-envelope'></i>oniz.collection@gmail.com</span>
    </div>
  </section>
  <div class="copyright">
    <p>&#169; CarpoolVenom All Right Reserved</p>
  </div>

  <script>
    // Profile Dropdown Toggle
    document.addEventListener('DOMContentLoaded', function() {
      const trigger = document.querySelector('.profile-trigger');
      const menu = document.getElementById('profileMenu');
      if (!trigger || !menu) return;
      trigger.addEventListener('click', function(e){ e.preventDefault(); menu.classList.toggle('show'); });
      document.addEventListener('click', function(e){ if (!e.target.closest('.profile-dropdown')) menu.classList.remove('show'); });
    });
  </script>
</body>
</html>
