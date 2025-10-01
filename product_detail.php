<?php
// product_detail.php
require_once __DIR__ . '/config/db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { http_response_code(400); die('Invalid product id'); }

// Produk + kategori
$stmt = $mysqli->prepare("
  SELECT p.id, p.name, p.price, p.stock, p.description, p.image_path,
         p.featured, p.best_seller, p.new_arrival, p.on_sale,
         c.name AS category
  FROM products p
  JOIN categories c ON c.id = p.category_id
  WHERE p.id = ?
  LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) { http_response_code(404); die('Produk tidak ditemukan'); }

// Related untuk grid bawah
$rel = $mysqli->prepare("
  SELECT id, name, price, image_path
  FROM products
  WHERE id <> ? AND (SELECT category_id FROM products WHERE id = ?) = category_id
  ORDER BY created_at DESC, id DESC
  LIMIT 8
");
$rel->bind_param('ii', $id, $id);
$rel->execute();
$related = $rel->get_result()->fetch_all(MYSQLI_ASSOC);
$rel->close();

// Thumbnails (max 4)
$thumbs = [];
if (!empty($product['image_path'])) $thumbs[] = $product['image_path'];
foreach ($related as $r) {
  if (!empty($r['image_path'])) $thumbs[] = $r['image_path'];
  if (count($thumbs) >= 4) break;
}
while (count($thumbs) < 4) { $thumbs[] = 'img/placeholder.png'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($product['name']) ?> | oniz.collection</title>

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
      <li><a href="home.php">home</a></li>
      <li><a href="home.php#about">about us</a></li>
      <li><a href="product.php" class="active">products</a></li>
      <li><a href="home.php#customer">customers</a></li>
    </ul>

    <div class="nav-icon">
      <a href="#"><i class='bx bx-search-alt'></i></a>
      <a href="cart.php"><i class='bx bx-cart-add'></i></a>
      <a href="/auth/login.php"><i class='bx bx-user'></i></a>
    </div>
  </header>

  <section class="product's" id="product's">
    <div class="detail-container">
      <div class="row-detail">
        <div class="col-2">
          <img src="<?= $product['image_path'] ?: 'img/placeholder.png' ?>" alt="<?= htmlspecialchars($product['name']) ?>" id="detailProduct">
          <div class="small-img-row">
            <?php foreach ($thumbs as $t): ?>
              <div class="small-img col">
                <img src="<?= htmlspecialchars($t) ?>" alt="thumb" class="small-img">
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="col-2">
          <p>Home / <?= htmlspecialchars($product['category']) ?></p>
          <h1><?= htmlspecialchars($product['name']) ?></h1>
          <h4>Rp.<?= number_format((int)$product['price'], 0, ',', '.') ?></h4>

          <div class="options" style="margin-bottom:10px;">
            <select>
              <option>Select Color</option>
              <option>Blue</option>
              <option>White</option>
              <option>Black</option>
            </select>
            <!-- qty di form add-to-cart (di bawah) -->
          </div>

          <!-- ==== FORM ADD TO CART (perbaikan) ==== -->
          <form action="/cart.php?action=add" method="post" style="display:inline;">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <input
              type="number"
              name="qty"
              value="<?= ($product['stock'] > 0) ? 1 : 0 ?>"
              min="1"
              max="<?= max(1,(int)$product['stock']) ?>"
              <?= ($product['stock'] <= 0) ? 'disabled' : '' ?>
            >
            <button type="submit" class="btn-add" <?= ($product['stock'] <= 0) ? 'disabled style="opacity:.6;cursor:not-allowed;"' : '' ?>>
              <?= ($product['stock'] <= 0) ? 'Out of Stock' : 'Add To Cart' ?>
            </button>
          </form>
          <!-- ======================================= -->

          <h3>Product Details</h3>
          <p><?= nl2br(htmlspecialchars($product['description'] ?: 'No description.')) ?></p>
          <?php if ($product['stock']<=0): ?>
            <p style="color:#e11d48">Stock: Out of stock</p>
          <?php else: ?>
            <p>Stock: <?= (int)$product['stock'] ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Related / Other products -->
    <div class="products">
      <?php foreach ($related as $r): ?>
        <div class="row">
          <a href="product_detail.php?id=<?= $r['id'] ?>">
            <img src="<?= $r['image_path'] ?: 'img/placeholder.png' ?>" alt="<?= htmlspecialchars($r['name']) ?>">
          </a>
          <div class="product-text"></div>
          <div class="heart-icon"><i class='bx bx-heart'></i></div>
          <div class="rating">
            <i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star-half'></i>
          </div>
          <div class="price">
            <h4><?= htmlspecialchars($r['name']) ?></h4>
            <p>Rp.<?= number_format((int)$r['price'], 0, ',', '.') ?></p>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (!$related): ?>
        <div class="row"><img src="img/placeholder.png" alt=""><div class="price"><h4>—</h4><p>—</p></div></div>
        <div class="row"><img src="img/placeholder.png" alt=""><div class="price"><h4>—</h4><p>—</p></div></div>
        <div class="row"><img src="img/placeholder.png" alt=""><div class="price"><h4>—</h4><p>—</p></div></div>
      <?php endif; ?>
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

  <script>
    // ganti gambar utama saat thumbnail diklik
    document.querySelectorAll('.small-img-row img').forEach(img=>{
      img.addEventListener('click', ()=> {
        const main = document.getElementById('detailProduct');
        main.src = img.src;
      });
    });
  </script>
</body>
</html>
