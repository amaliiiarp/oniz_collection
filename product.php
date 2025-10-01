<?php
require_once __DIR__ . '/config/db.php';

$q = "
  SELECT
    p.id, p.name, p.price, p.image_path,
    p.featured, p.best_seller, p.new_arrival, p.on_sale,
    c.name AS category
  FROM products p
  JOIN categories c ON c.id = p.category_id
  ORDER BY p.created_at DESC, p.id DESC
";
$rows = $mysqli->query($q)->fetch_all(MYSQLI_ASSOC);

function renderBadge($r) {
  if (!empty($r['on_sale']))     return 'Sale';
  if (!empty($r['new_arrival'])) return 'New';
  if (!empty($r['featured']))    return 'Featured';
  if (!empty($r['best_seller'])) return 'Best';
  return '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>oniz.collection</title>

  <!-- gunakan path relatif dari root -->
  <link rel="stylesheet" href="css/style.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Jost:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">
</head>
<body>
  <!-- Header -->
  <header>
    <a href="home.php" class="logo"><img src="img/logo3.png" style="width: 100px;" alt="oniz.collection"></a>

    <ul class="navbar">
      <li><a href="home.php">home</a></li>
      <li><a href="home.php#about">about us</a></li>
      <li><a class="active" href="product.php">products</a></li>
      <li><a href="home.php#customer">customers</a></li>
    </ul>

    <div class="nav-icon">
      <a href="#"><i class='bx bx-search-alt'></i></a>
      <a href="cart.php"><i class='bx bx-cart-add'></i></a>
      <a href="/auth/login.php"><i class='bx bx-user'></i></a>
    </div>
  </header>

  <!-- Section Products -->
  <!-- catatan: kelas "product's" sebenarnya kurang valid karena ada tanda petik,
       tapi dibiarkan agar cocok dengan CSS kamu -->
  <section class="product's" id="product's">
    <div class="center-text-pro">
      <h2>Our Product's</h2>
      <p>Dapatkan tas jeans yang tak hanya tampil gaya, tetapi juga tahan lama dan praktis. Setiap tas kami dirancang dengan perhatian khusus pada kualitas bahan dan detail jahitan, memastikan bahwa Anda mendapatkan produk yang dapat diandalkan dalam berbagai situasi.</p>
    </div>

    <div class="products">
      <?php if (!$rows): ?>
        <p style="text-align:center; width:100%; opacity:.8;">Belum ada produk. Silakan kembali lagi nanti.</p>
      <?php else: ?>
        <?php foreach ($rows as $p): ?>
          <div class="row">
            <a href="product_detail.php?id=<?= $p['id'] ?>">
              <?php if (!empty($p['image_path'])): ?>
                <img src="<?= htmlspecialchars($p['image_path']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
              <?php else: ?>
                <img src="img/placeholder.png" alt="<?= htmlspecialchars($p['name']) ?>">
              <?php endif; ?>
            </a>

            <?php $badge = renderBadge($p); ?>
            <?php if ($badge): ?>
              <div class="product-text">
                <h5><?= htmlspecialchars($badge) ?></h5>
              </div>
            <?php endif; ?>

            <div class="heart-icon">
              <i class='bx bx-heart'></i>
            </div>

            <!-- rating dummy (UI saja) -->
            <div class="rating">
              <i class='bx bxs-star'></i>
              <i class='bx bxs-star'></i>
              <i class='bx bxs-star'></i>
              <i class='bx bxs-star'></i>
              <i class='bx bxs-star-half'></i>
            </div>

            <div class="price">
              <h4><?= htmlspecialchars($p['name']) ?></h4>
              <p>Rp.<?= number_format((int)$p['price'], 0, ',', '.') ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- (opsional) pagination statis kamu dibiarkan -->
    <div class="page-btn">
      <span>1</span>
      <span>2</span>
      <span>3</span>
      <span>&#8594;</span>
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
      <span><i class='bx bxs-map'></i>Jl. Kenangan No.10 Bogor, Jawa Barat</span>
      <span><i class='bx bxs-phone'></i>+628590439000</span>
      <span><i class='bx bxs-envelope'></i>oniz.collection@gmail.com</span>
    </div>
  </section>
  <div class="copyright">
    <p>&#169; CarpoolVenom All Right Reserved</p>
  </div>
</body>
</html>
