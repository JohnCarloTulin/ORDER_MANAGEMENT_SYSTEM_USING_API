<?php
require_once '../core/dbConfig.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['user']) ||
    (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super'])
) {
    header('Location: index.php');
    exit;
}

$products = [];

try {
    $stmt = $pdo->query("SELECT name FROM products ORDER BY name ASC");
    $products = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $products = [];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Product - Tulin POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-white text-black">

  <!-- Header -->
  <div class="bg-dark text-white shadow">
    <div class="container">
      <div class="d-flex justify-content-between align-items-center py-4">
        <div>
          <h4 class="mb-0 fw-bold">
            <i class="bi bi-shop-window me-2"></i>Tulin POS System
          </h4>
          <small class="text-secondary">Order Management Dashboard</small>
        </div>
        <div class="text-end">
          <div class="badge bg-light text-dark px-3 py-2 fs-6">
            <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y') ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main -->
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-6">

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
          <div class="d-flex justify-content-between align-items-center">
            <ol class="breadcrumb mb-0">
              <li class="breadcrumb-item">
                <a href="../index.php" class="text-dark text-decoration-none">Dashboard</a>
              </li>
              <li class="breadcrumb-item active" aria-current="page">Add/Delete Product</li>
            </ol>
            <a href="../index.php" class="btn btn-outline-dark btn-lg">
              <i class="bi bi-arrow-left me-2"></i>Back
            </a>
          </div>
        </nav>

        <!-- Add Product -->
        <div class="card border border-dark shadow-sm mb-4">
          <div class="card-header bg-white border-bottom border-dark pt-4 pb-3">
            <h5 class="mb-0 fw-bold">Add Product</h5>
          </div>
          <div class="card-body p-4">
            <form id="productForm" method="POST" enctype="multipart/form-data">
              <div class="mb-4">
                <label class="form-label fw-bold">Product Name</label>
                <input name="name" class="form-control border-dark" placeholder="Enter product name" required>
              </div>
              <div class="mb-4">
                <label class="form-label fw-bold">Price (PHP)</label>
                <div class="input-group">
                  <span class="input-group-text border-dark bg-white text-black">₱</span>
                  <input name="price" type="number" step="0.01" class="form-control border-dark" placeholder="0.00" required>
                </div>
              </div>
              <div class="mb-4">
                <label class="form-label fw-bold">Product Image</label>
                <input name="image" type="file" accept="image/*" class="form-control border-dark" id="imageInput" required>
              </div>
              <button class="btn btn-dark w-100" name="add_product" type="submit">Add Product</button>
            </form>
          </div>
        </div>

        <!-- Delete Product -->
        <div class="card border border-dark shadow-sm">
          <div class="card-header bg-white border-bottom border-dark pt-4 pb-3">
            <h5 class="mb-0 fw-bold">Delete Product</h5>
          </div>
          <div class="card-body p-4">
            <form id="deleteForm" method="POST">
              <div class="mb-4">
                <label class="form-label fw-bold">Select Product</label>
                <select name="delete_name" class="form-select border-dark" required>
                  <option value="">-- Choose a product to delete --</option>
                  <?php foreach ($products as $p): ?>
                    <option value="<?= htmlspecialchars($p) ?>">
                      <?= htmlspecialchars($p) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button type="submit" name="delete_product" class="btn btn-dark w-100">Delete Product</button>
            </form>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Handle Add Product
if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);

    if (!empty($_FILES['image']['name'])) {
        $imageName = time() . '_' . basename($_FILES['image']['name']);
        $target = '../uploads/' . $imageName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $stmt = $pdo->prepare("INSERT INTO products (name, price, image, added_by) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $price, $imageName, $_SESSION['user']['id']]);
            echo "<script>
                Swal.fire('Success', 'Product added successfully!', 'success')
                .then(() => { window.location.href = window.location.pathname; });
            </script>";
            exit;
        } else {
            echo "<script>Swal.fire('Error', 'Failed to upload image.', 'error');</script>";
        }
    } else {
        echo "<script>Swal.fire('Error', 'Please upload an image.', 'error');</script>";
    }
}

// Handle Delete Product
if (isset($_POST['delete_product'])) {
    $deleteName = trim($_POST['delete_name']);
    $stmt = $pdo->prepare("SELECT image FROM products WHERE name = ?");
    $stmt->execute([$deleteName]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        if (!empty($product['image']) && file_exists('../uploads/' . $product['image'])) {
            unlink('../uploads/' . $product['image']);
        }

        $deleteStmt = $pdo->prepare("DELETE FROM products WHERE name = ?");
        $deleteStmt->execute([$deleteName]);

        echo "<script>
            Swal.fire('Deleted!', 'Product has been removed.', 'success')
            .then(() => { window.location.href = window.location.pathname; });
        </script>";
        exit;
    } else {
        echo "<script>
            Swal.fire('Error', 'Product not found.', 'error')
            .then(() => { window.location.href = window.location.pathname; });
        </script>";
        exit;
    }
}
?>
