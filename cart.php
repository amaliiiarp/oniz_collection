<?php
// cart.php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// -------- CONFIG --------
$TAX_RATE = 0.10; // 10% pajak (ubah sesuai kebutuhan)

// Inisialisasi cart session
$_SESSION['cart'] = $_SESSION['cart'] ?? []; // ['product_id' => qty]

// -------- ACTION HANDLER --------
$action = $_REQUEST['action'] ?? '';

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $id  = (int)($_POST['product_id'] ?? 0);
  $qty = max(1, (int)($_POST['qty'] ?? 1));
  if ($id > 0) {
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + $qty;
  }
  header('Location: /cart.php'); exit;
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  // expects qty[product_id] => number
  foreach (($_POST['qty'] ?? []) as $pid => $q) {
    $pid = (int)$pid;
    $q   = max(0, (int)$q);
    if ($q === 0) unset($_SESSION['cart'][$pid]);
    else $_SESSION['cart'][$pid] = $q;
  }
  header('Location: /cart.php'); exit;
}

if ($action === 'remove') {
  $id = (int)($_GET['id'] ?? 0);
  unset($_SESSION['cart'][$id]);
  header('Location: /cart.php'); exit;
}

if ($action === 'clear') {
  $_SESSION['cart'] = [];
  header('Location: /cart.php'); exit;
}

// -------- FETCH PRODUCTS IN CART --------
$cart = $_SESSION['cart'];
$items = [];
$subtotal = 0;

if ($cart) {
  $ids = array_map('intval', array_keys($cart));
  $in  = implode(',', array_fill(0, count($ids), '?'));
  $types = str_repeat('i', count($ids));

  $sql = "SELECT id, name, price, image_path FROM products WHERE id IN ($in)";
  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param($types, ...$ids);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($p = $res->fetch_assoc()) {
    $pid = (int)$p['id'];
    $qty = (int)($cart[$pid] ?? 0);
    $line = (int)$p['price'] * $qty;
    $p['qty'] = $qty;
    $p['line_total'] = $line;
    $items[] = $p;
    $subtotal += $line;
  }
  $stmt->close();
}

$tax   = (int) round($subtotal * $TAX_RATE);
$total = $subtotal + $tax;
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
  <style>
    /* guard kecil kalau style.css belum cover tombol */
    .cart-actions{display:flex;gap:8px;align-items:center;margin:10px 0}
    .btn{border:0;border-radius:10px;padding:8px 12px;cursor:pointer}
    .btn-dark{background:#111;color:#fff}
    .btn-light{background:#eee}
    .cart-info img{width:80px;height:auto;border-radius:10px;border:1px solid #eee}
    input[type=number]{border:1px solid #ddd;border-radius:8px;padding:6px 8px;width:70px}
  </style>
</head>
<body>
  <header>
    <a href="home.php" class="logo"><img src="img/logo3.png" style="width: 100px;" alt="oniz.collection"></a>

    <ul class="navbar">
      <li><a href="home.php">home</a></li>
      <li><a href="home.php#about">about us</a></li>
      <li><a href="product.php">products</a></li>
      <li><a href="home.php#customer">customers</a></li>
    </ul>

    <div class="nav-icon">
      <a href="#"><i class='bx bx-search-alt'></i></a>
      <a href="cart.php"><i class='bx bx-cart-add'></i></a>
      <a href="/auth/login.php"><i class='bx bx-user'></i></a>
    </div>
  </header>

  <section class="cart-page" id="cart-page">
    <div class="small-container cart-page">

      <form method="post" action="cart.php?action=update">
        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Quantity</th>
              <th>Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$items): ?>
              <tr>
                <td colspan="3" style="text-align:center; padding:24px;">Keranjang masih kosong. <a href="product.php">Belanja sekarang</a>.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td>
                    <div class="cart-info">
                      <a href="product_detail.php?id=<?= $it['id'] ?>">
                        <img src="<?= $it['image_path'] ?: 'img/placeholder.png' ?>" alt="<?= htmlspecialchars($it['name']) ?>">
                      </a>
                      <div>
                        <p><?= htmlspecialchars($it['name']) ?></p>
                        <small>Price: Rp.<?= number_format((int)$it['price'], 0, ',', '.') ?></small><br>
                        <a href="cart.php?action=remove&id=<?= $it['id'] ?>" onclick="return confirm('Remove this item?')">Remove</a>
                      </div>
                    </div>
                  </td>
                  <td>
                    <input type="number" name="qty[<?= $it['id'] ?>]" value="<?= $it['qty'] ?>" min="0">
                  </td>
                  <td>Rp.<?= number_format((int)$it['line_total'], 0, ',', '.') ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>

        <?php if ($items): ?>
          <div class="cart-actions">
            <button type="submit" class="btn btn-dark">Update Cart</button>
            <a class="btn btn-light" href="cart.php?action=clear" onclick="return confirm('Clear cart?')">Clear Cart</a>
            <a class="btn btn-light" href="product.php">Continue Shopping</a>
          </div>
        <?php endif; ?>
      </form>

      <div class="total-price">
        <table>
          <tr>
            <td>Subtotal</td>
            <td id="subtotal">Rp.<?= number_format($subtotal, 0, ',', '.') ?></td>
          </tr>
          <tr>
            <td>Tax (<?= (int)($TAX_RATE*100) ?>%)</td>
            <td id="tax">Rp.<?= number_format($tax, 0, ',', '.') ?></td>
          </tr>
          <tr>
            <td>Total</td>
            <td><strong>Rp.<?= number_format($total, 0, ',', '.') ?></strong></td>
          </tr>
        </table>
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
      <span><i class='bx bxs-map'></i>Jl. Kenangan No.10 Bogor, Jawa Barat</span>
      <span><i class='bx bxs-phone'></i>+628590439000</span>
      <span><i class='bx bxs-envelope'></i>oniz.collection@gmail.com</span>
    </div>
  </section>
  <div class="copyright">
    <p>&#169; CarpoolVenom All Right Reserved</p>
  </div>

  <script src="script.js"></script>
</body>
</html>
