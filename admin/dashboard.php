<?php
// ===================== DEBUG (hapus di produksi) =====================
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
// ====================================================================

// Koneksi & auth
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/auth.php';
require_admin(); 
// ------------------- Query agregat (cards) -------------------
$totalUsers    = (int)($mysqli->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0);
$totalProducts = (int)($mysqli->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'] ?? 0);
$pendingOrders = (int)($mysqli->query("SELECT COUNT(*) AS c FROM orders WHERE status='pending'")->fetch_assoc()['c'] ?? 0);

// ------------------- Data tabel ringkas ---------------------
$latestProducts = $mysqli->query("
  SELECT id, name, price, stock
  FROM products
  ORDER BY id DESC
  LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$latestOrders = $mysqli->query("
  SELECT o.id, u.name AS customer, o.status, o.total
  FROM orders o
  JOIN users u ON u.id = o.user_id
  ORDER BY o.id DESC
  LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$latestUsers = $mysqli->query("
  SELECT id, name, email, role
  FROM users
  ORDER BY id DESC
  LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$adminName = $_SESSION['user']['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Panel | Oniz.Collection</title>

  <link rel="stylesheet" href="../css/dashboard.css">

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Jost:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css" />
</head>
<body>
  <div class="sidebar">
    <h2>Admin Panel</h2>
    <ul>
      <li><a href="#dashboard"><i class='bx bx-home'></i> Dashboard</a></li>
      <li><a href="#products"><i class='bx bx-package'></i> Manage Products</a></li>
      <li><a href="#orders"><i class='bx bx-receipt'></i> Manage Orders</a></li>
      <li><a href="#users"><i class='bx bx-user'></i> Manage Users</a></li>
      <li><a href="#reports"><i class='bx bx-bar-chart-alt'></i> Reports</a></li>
      <li><a href="#settings"><i class='bx bx-cog'></i> Settings</a></li>
      <li><a href="../auth/logout.php"><i class='bx bx-log-out'></i> Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <header>
      <h2>Welcome, <?= htmlspecialchars($adminName) ?></h2>
      <p>Manage your store efficiently</p>
    </header>

    <!-- Dashboard -->
    <section id="dashboard">
      <h3>Dashboard</h3>
      <div class="stats">
        <div class="stat">
          <p>Total Users</p>
          <h4><?= number_format($totalUsers, 0, ',', '.') ?></h4>
        </div>
        <div class="stat">
          <p>Total Products</p>
          <h4><?= number_format($totalProducts, 0, ',', '.') ?></h4>
        </div>
        <div class="stat">
          <p>Pending Orders</p>
          <h4><?= number_format($pendingOrders, 0, ',', '.') ?></h4>
        </div>
      </div>
    </section>

    <!-- Manage Products -->
    <section id="products">
      <h3>Manage Products</h3>
      <a href="manageProduct.php"><button class="add-btn">Add New Product</button></a>
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Name</th><th>Price</th><th>Stock</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($latestProducts): ?>
            <?php foreach ($latestProducts as $p): ?>
              <tr>
                <td><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['name']) ?></td>
                <td>Rp.<?= number_format((int)$p['price'], 0, ',', '.') ?></td>
                <td><?= (int)$p['stock'] ?></td>
                <td class="actions">
                  <a href="editProduct.php?id=<?= $p['id'] ?>"><button>Edit</button></a>
                  <a href="deleteProduct.php?id=<?= $p['id'] ?>" onclick="return confirm('Delete product #<?= $p['id'] ?>?')"><button>Delete</button></a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align:center;opacity:.7">No products</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <!-- Manage Orders -->
    <section id="orders">
      <h3>Manage Orders</h3>
      <table>
        <thead>
          <tr>
            <th>Order ID</th><th>Customer</th><th>Status</th><th>Total</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($latestOrders): ?>
            <?php foreach ($latestOrders as $o): ?>
              <tr>
                <td><?= $o['id'] ?></td>
                <td><?= htmlspecialchars($o['customer']) ?></td>
                <td><?= htmlspecialchars($o['status']) ?></td>
                <td>Rp.<?= number_format((int)$o['total'], 0, ',', '.') ?></td>
                <td><a href="orderDetail.php?id=<?= $o['id'] ?>"><button>Details</button></a></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align:center;opacity:.7">No orders</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <!-- Manage Users -->
    <section id="users">
      <h3>Manage Users</h3>
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($latestUsers): ?>
            <?php foreach ($latestUsers as $u): ?>
              <tr>
                <td><?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['role']) ?></td>
                <td class="actions">
                  <a href="editUser.php?id=<?= $u['id'] ?>"><button>Edit</button></a>
                  <a href="deleteUser.php?id=<?= $u['id'] ?>" onclick="return confirm('Delete user #<?= $u['id'] ?>?')"><button>Delete</button></a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align:center;opacity:.7">No users</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <!-- Reports -->
    <section id="reports">
      <h3>Reports</h3>
      <p>View detailed analytics and performance reports here.</p>
    </section>

    <!-- Settings -->
    <section id="settings">
      <h3>Settings</h3>
      <p>Customize your preferences here.</p>
    </section>
  </div>
</body>
</html>
