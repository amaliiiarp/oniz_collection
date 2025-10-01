<?php
// admin/manageProduct.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/auth.php';
require_admin();

$errors = [];
$ok = null;

/* === HANDLE SUBMIT ADD PRODUCT === */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name  = trim($_POST['name'] ?? '');
  $price = (int)($_POST['price'] ?? 0);
  $stock = (int)($_POST['stock'] ?? 0);
  $catId = (int)($_POST['category_id'] ?? 0);
  $desc  = trim($_POST['description'] ?? '');

  $featured    = isset($_POST['featured']) ? 1 : 0;
  $best_seller = isset($_POST['best_seller']) ? 1 : 0;
  $new_arrival = isset($_POST['new_arrival']) ? 1 : 0;
  $on_sale     = isset($_POST['on_sale']) ? 1 : 0;

  if ($name === '') $errors[] = 'Product name wajib';
  if ($price < 0)   $errors[] = 'Price tidak valid';
  if ($stock < 0)   $errors[] = 'Stock tidak valid';
  if ($catId <= 0)  $errors[] = 'Category wajib';

  /* upload image (opsional) */
  $image_path = null;
  if (!empty($_FILES['image']['name'])) {
    $f = $_FILES['image'];
    if ($f['error'] === UPLOAD_ERR_OK) {
      if ($f['size'] > 2 * 1024 * 1024) $errors[] = 'Gambar maksimal 2MB';
      $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
      if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $errors[] = 'Format gambar harus jpg/jpeg/png/webp';
      if (!$errors) {
        $fname = 'prod_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $destFs = __DIR__ . '/../img/' . $fname;  // filesystem path
        if (move_uploaded_file($f['tmp_name'], $destFs)) {
          $image_path = '/img/' . $fname;        // URL path
        } else {
          $errors[] = 'Gagal upload gambar';
        }
      }
    } else {
      $errors[] = 'Upload error';
    }
  }

  if (!$errors) {
    $stmt = $mysqli->prepare(
      "INSERT INTO products
       (name, price, stock, category_id, description, image_path, featured, best_seller, new_arrival, on_sale)
       VALUES (?,?,?,?,?,?,?,?,?,?)"
    );
    $stmt->bind_param(
      'siiissiiii',
      $name, $price, $stock, $catId, $desc, $image_path,
      $featured, $best_seller, $new_arrival, $on_sale
    );
    if ($stmt->execute()) $ok = 'Produk ditambahkan';
    else $errors[] = 'DB error saat menambah produk';
    $stmt->close();
  }
}

/* === DATA UNTUK UI === */
$cats = $mysqli->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$rows = $mysqli->query(
  "SELECT p.*, c.name AS category_name
   FROM products p
   JOIN categories c ON c.id = p.category_id
   ORDER BY p.id DESC"
)->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Product Management - Admin Dashboard</title>
  <link rel="stylesheet" href="../css/product.css">

</head>
<body>
  <div class="container">
        <div class="header">
            <h1>Manage Product</h1>
        </div>

        <div class="form-section">
            <div class="form-row">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" id="searchName" placeholder="Search by Product Name" oninput="searchProducts()">
                </div>
                <div class="form-group">
                    <label>Price Range</label>
                    <select id="searchPrice" onchange="searchProducts()">
                        <option value="">All Prices</option>
                        <option value="0-100000">< Rp 100.000</option>
                        <option value="100000-500000">Rp 100.000 - 500.000</option>
                        <option value="500000-1000000">Rp 500.000 - 1.000.000</option>
                        <option value="1000000-999999999">> Rp 1.000.000</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Stock Status</label>
                    <select id="searchStock" onchange="searchProducts()">
                        <option value="">All Stock</option>
                        <option value="available">In Stock (> 10)</option>
                        <option value="low">Low Stock (1-10)</option>
                        <option value="out">Out of Stock (0)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select id="searchCategory" onchange="searchProducts()">
                        <option value="">All Categories</option>
                        <option value="denim-tote">Tote Denim</option>
                        <option value="denim-crossbody">Sling Denim</option>
                        <option value="denim-shoulder">Shoulder Bag Denim</option>
                        <option value="denim-backpack">Backpack Denim</option>
                        <option value="denim-messenger">Messenger Denim</option>
                        <option value="denim-handbag">Handbag Denim</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="clearfix">
            <button class="btn-add-product" onclick="openModal()">Add Product</button>
        </div>

        <table class="product-table">
            <thead>
                <tr>
                    <th>ID Product</th>
                    <th>Name Product</th>
                    <th>Price Product</th>
                    <th>Stock Product</th>
                    <th>Image Product</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="productTableBody">
                <!-- Products will be added here -->
            </tbody>
        </table>
    </div>

    <!-- Modal Form -->
    <div class="modal" id="productModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Product</h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>

            <form id="productForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="productName">Product Name *</label>
                        <input type="text" id="productName" required placeholder="Enter product name">
                    </div>

                    <div class="form-group">
                        <label for="productPrice">Price *</label>
                        <input type="number" id="productPrice" required placeholder="0">
                    </div>

                    <div class="form-group">
                        <label for="productStock">Stock *</label>
                        <input type="number" id="productStock" required placeholder="0">
                    </div>

                    <div class="form-group">
                        <label for="productCategory">Category *</label>
                        <select id="productCategory" required>
                            <option value="">Select Category</option>
                            <option value="denim-tote">Tote Denim</option>
                            <option value="denim-crossbody">Sling Denim</option>
                            <option value="denim-shoulder">Shoulder Bag Denim</option>
                            <option value="denim-backpack">Backpack Denim</option>
                            <option value="denim-messenger">Messenger Denim</option>
                            <option value="denim-handbag">Handbag Denim</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="productDescription">Description</label>
                        <textarea id="productDescription" placeholder="Enter product description"></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label>Product Features</label>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" id="featured" value="featured">
                                <label for="featured">Featured Product</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="bestseller" value="bestseller">
                                <label for="bestseller">Best Seller</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="newArrival" value="newArrival">
                                <label for="newArrival">New Arrival</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="discount" value="discount">
                                <label for="discount">On Sale</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group full-width">
                        <label>Product Image</label>
                        <div class="image-upload" onclick="document.getElementById('imageInput').click()">
                            <input type="file" id="imageInput" accept="image/*" onchange="handleImageUpload(this)">
                            <div id="uploadText">
                                <p style="font-size: 48px; margin-bottom: 10px;">📷</p>
                                <p>Click to upload product image</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Add Product</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let products = [
            { id: 1759225985222, name: 'Tote Bag Classic', price: 250000, stock: 15, category: 'denim-tote' },
            { id: 1759226001922, name: 'Crossbody Mini', price: 180000, stock: 8, category: 'denim-crossbody' },
            { id: 1759226015432, name: 'Shoulder Bag Large', price: 320000, stock: 0, category: 'denim-shoulder' },
            { id: 1759226028765, name: 'Backpack Urban', price: 450000, stock: 20, category: 'denim-backpack' },
            { id: 1759226042198, name: 'Messenger Pro', price: 380000, stock: 5, category: 'denim-messenger' },
            { id: 1759226055631, name: 'Handbag Elegant', price: 420000, stock: 12, category: 'denim-handbag' }
        ];

        function openModal() {
            document.getElementById('productModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('productModal').style.display = 'none';
            document.getElementById('productForm').reset();
            document.getElementById('uploadText').innerHTML = '<p style="font-size: 48px; margin-bottom: 10px;">📷</p><p>Click to upload product image</p>';
        }

        function handleImageUpload(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('uploadText').innerHTML = '<p style="font-size: 48px; margin-bottom: 10px;">✓</p><p>Image uploaded successfully</p>';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        document.getElementById('productForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const features = [];
            document.querySelectorAll('.checkbox-item input:checked').forEach(cb => {
                features.push(cb.value);
            });

            const product = {
                id: Date.now(),
                name: document.getElementById('productName').value,
                price: parseInt(document.getElementById('productPrice').value),
                stock: parseInt(document.getElementById('productStock').value),
                category: document.getElementById('productCategory').value,
                description: document.getElementById('productDescription').value,
                features: features
            };

            products.push(product);
            renderProducts();
            closeModal();
        });

        function renderProducts(productsToRender = products) {
            const tbody = document.getElementById('productTableBody');
            tbody.innerHTML = '';

            productsToRender.forEach(product => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${product.id}</td>
                    <td>${product.name}</td>
                    <td>Rp ${product.price.toLocaleString('id-ID')}</td>
                    <td>${product.stock}</td>
                    <td>Image Product</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-edit" onclick="editProduct(${product.id})">Edit</button>
                            <button class="btn-delete" onclick="deleteProduct(${product.id})">Delete</button>
                        </div>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        function deleteProduct(id) {
            if (confirm('Are you sure you want to delete this product?')) {
                products = products.filter(p => p.id !== id);
                searchProducts();
            }
        }

        function editProduct(id) {
            alert('Edit functionality will be implemented');
        }

        function searchProducts() {
            const nameFilter = document.getElementById('searchName').value.toLowerCase();
            const priceRange = document.getElementById('searchPrice').value;
            const stockStatus = document.getElementById('searchStock').value;
            const category = document.getElementById('searchCategory').value;

            let filtered = products.filter(product => {
                const matchName = product.name.toLowerCase().includes(nameFilter);
                
                let matchPrice = true;
                if (priceRange) {
                    const [min, max] = priceRange.split('-').map(Number);
                    matchPrice = product.price >= min && product.price <= max;
                }

                let matchStock = true;
                if (stockStatus === 'available') matchStock = product.stock > 10;
                else if (stockStatus === 'low') matchStock = product.stock >= 1 && product.stock <= 10;
                else if (stockStatus === 'out') matchStock = product.stock === 0;

                const matchCategory = !category || product.category === category;

                return matchName && matchPrice && matchStock && matchCategory;
            });

            renderProducts(filtered);
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('productModal');
            if (event.target === modal) {
                closeModal();
            }
        }

        // Initialize
        renderProducts();
    </script>
</body>
</html>
