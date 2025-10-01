<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/auth.php';
require_admin();

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];

/* === Actions: update status / delete === */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400);
    die('Invalid CSRF token');
  }

  if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id = (int)($_POST['order_id'] ?? 0);
    $st = $_POST['status'] ?? '';
    $allowed = ['pending','processing','shipped','delivered','cancelled'];
    if ($id > 0 && in_array($st, $allowed, true)) {
      $stmt = $mysqli->prepare("UPDATE orders SET status=? WHERE id=?");
      $stmt->bind_param('si', $st, $id);
      $stmt->execute(); $stmt->close();
    }
    header('Location: manageOrder.php'); exit;
  }

  if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)($_POST['order_id'] ?? 0);
    if ($id > 0) {
      $stmt = $mysqli->prepare("DELETE FROM orders WHERE id=?");
      $stmt->bind_param('i', $id);
      $stmt->execute(); $stmt->close();
    }
    header('Location: manageOrder.php'); exit;
  }
}

/* === Fetch orders (join user) === */
$q = "
  SELECT o.id, o.total, o.status, o.created_at,
         u.name AS customer, u.email
  FROM orders o
  JOIN users u ON u.id = o.user_id
  ORDER BY o.id DESC
";
$orders = $mysqli->query($q)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Order</title>
  <link rel="stylesheet" href="../css/order.css">

</head>
<body>
  <div class="container">
        <h1>Manage Order</h1>

        <div class="filters">
            <div class="filter-group">
                <label for="customerFilter">Customer</label>
                <input type="text" id="customerFilter" placeholder="Search by Customer Name">
            </div>
            <div class="filter-group">
                <label for="statusFilter">Status</label>
                <select id="statusFilter">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="shipped">Shipped</option>
                    <option value="delivered">Delivered</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="totalFilter">Total Range</label>
                <select id="totalFilter">
                    <option value="">All Totals</option>
                    <option value="0-100">Rp 0 - Rp 100,000</option>
                    <option value="100-500">Rp 100,000 - Rp 500,000</option>
                    <option value="500-1000">Rp 500,000 - Rp 1,000,000</option>
                    <option value="1000+">Rp 1,000,000+</option>
                </select>
            </div>
            <button class="btn-reset" onclick="resetFilters()">Reset</button>
        </div>

        <table id="orderTable">
            <thead>
                <tr>
                    <th>ID Order</th>
                    <th>Customer</th>
                    <th>Status Order</th>
                    <th>Total Order</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="orderTableBody">
                <!-- Data will be inserted here -->
            </tbody>
        </table>
    </div>

    <script>
        // Sample order data
        let orders = [
            { id: '1759225985222', customer: 'John Doe', status: 'pending', total: 150000 },
            { id: '1759226001922', customer: 'Jane Smith', status: 'processing', total: 325000 },
            { id: '1759226015432', customer: 'Bob Johnson', status: 'shipped', total: 275000 },
            { id: '1759226028765', customer: 'Alice Williams', status: 'delivered', total: 450000 },
            { id: '1759226042198', customer: 'Charlie Brown', status: 'pending', total: 180000 },
            { id: '1759226055631', customer: 'Diana Prince', status: 'processing', total: 550000 },
            { id: '1759226069064', customer: 'Ethan Hunt', status: 'cancelled', total: -125000 },
            { id: '1759226082497', customer: 'Fiona Green', status: 'delivered', total: 890000 }
        ];

        function renderOrders(ordersToRender = orders) {
            const tbody = document.getElementById('orderTableBody');
            tbody.innerHTML = '';

            ordersToRender.forEach(order => {
                const row = document.createElement('tr');
                if (order.total < 0) {
                    row.classList.add('row-negative');
                }

                row.innerHTML = `
                    <td>${order.id}</td>
                    <td>${order.customer}</td>
                    <td>
                        <select class="status-select status-${order.status}" onchange="updateStatus('${order.id}', this.value)">
                            <option value="pending" ${order.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="processing" ${order.status === 'processing' ? 'selected' : ''}>Processing</option>
                            <option value="shipped" ${order.status === 'shipped' ? 'selected' : ''}>Shipped</option>
                            <option value="delivered" ${order.status === 'delivered' ? 'selected' : ''}>Delivered</option>
                            <option value="cancelled" ${order.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                        </select>
                    </td>
                    <td>Rp ${order.total.toLocaleString('id-ID')}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-edit" onclick="editOrder('${order.id}')">Edit</button>
                            <button class="btn-delete" onclick="deleteOrder('${order.id}')">Delete</button>
                        </div>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        function updateStatus(orderId, newStatus) {
            const order = orders.find(o => o.id === orderId);
            if (order) {
                order.status = newStatus;
                console.log(`Order ${orderId} status updated to: ${newStatus}`);
                
                // Update the select styling
                const select = event.target;
                select.className = `status-select status-${newStatus}`;
            }
        }

        function editOrder(orderId) {
            alert(`Edit order: ${orderId}`);
        }

        function deleteOrder(orderId) {
            if (confirm(`Are you sure you want to delete order ${orderId}?`)) {
                orders = orders.filter(o => o.id !== orderId);
                applyFilters();
            }
        }

        function addOrder() {
            alert('Add new order functionality');
        }

        function resetFilters() {
            document.getElementById('customerFilter').value = '';
            document.getElementById('statusFilter').value = '';
            document.getElementById('totalFilter').value = '';
            renderOrders(orders);
        }

        function applyFilters() {
            const customerFilter = document.getElementById('customerFilter').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value;
            const totalFilter = document.getElementById('totalFilter').value;

            let filtered = orders.filter(order => {
                const matchCustomer = order.customer.toLowerCase().includes(customerFilter);
                const matchStatus = !statusFilter || order.status === statusFilter;
                
                let matchTotal = true;
                if (totalFilter) {
                    const total = Math.abs(order.total);
                    if (totalFilter === '0-100') matchTotal = total <= 100000;
                    else if (totalFilter === '100-500') matchTotal = total > 100000 && total <= 500000;
                    else if (totalFilter === '500-1000') matchTotal = total > 500000 && total <= 1000000;
                    else if (totalFilter === '1000+') matchTotal = total > 1000000;
                }

                return matchCustomer && matchStatus && matchTotal;
            });

            renderOrders(filtered);
        }

        // Add event listeners for filters
        document.getElementById('customerFilter').addEventListener('input', applyFilters);
        document.getElementById('statusFilter').addEventListener('change', applyFilters);
        document.getElementById('totalFilter').addEventListener('change', applyFilters);

        // Initial render
        renderOrders();
    </script>
</body>
</html>
