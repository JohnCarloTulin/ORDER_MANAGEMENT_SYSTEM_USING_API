<?php
require_once 'core/dbConfig.php';

if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
$user = $_SESSION['user'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light text-dark">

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

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-10 col-xl-9">

      <!-- Welcome Banner -->
      <div class="alert alert-secondary border-dark border-2 shadow-sm mb-4" role="alert">
        <div class="d-flex align-items-center">
          <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
          </div>
          <div>
            <h5 class="alert-heading mb-1 fw-bold">Welcome Back!</h5>
            <p class="mb-0">Ready to manage your store? Let's get started.</p>
          </div>
        </div>
      </div>

      <div class="row g-4">
        
        <!-- User Profile Card -->
        <div class="col-12 col-lg-4">
          <div class="card border-dark shadow-sm h-100">
            <div class="card-body text-center p-4">
              <div class="bg-dark text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 90px; height: 90px;">
                <i class="bi bi-person-fill fs-1"></i>
              </div>
              <h4 class="fw-bold mb-2"><?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?></h4>
              <p class="text-muted mb-3">@<?= htmlspecialchars($user['username']) ?></p>
              <?php if ($user['is_super']): ?>
                <span class="badge bg-dark px-3 py-2">
                  Super Administrator
                </span>
              <?php elseif ($user['is_admin']): ?>
                <span class="badge bg-secondary px-3 py-2">
                  Administrator
                </span>
              <?php else: ?>
                <span class="badge bg-light text-dark border px-3 py-2">
                  <i class="bi bi-person me-1"></i>User
                </span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Navigation Menu -->
        <div class="col-12 col-lg-8">
          <div class="card border-dark shadow-sm h-100">
            <div class="card-header bg-white border-dark pt-4 pb-3">
              <h5 class="mb-0 fw-bold fs-3">Navigation Menu</h5>
            </div>
            <div class="card-body p-4 pt-2">
              <div class="row g-3">
                
                <?php if ($user['is_admin'] || $user['is_super']): ?>
                <div class="col-12">
                  <a href="cashier.php" class="btn btn-outline-dark btn-lg w-100 fw-bold shadow-sm text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between">
                      <span>
                        <i class="bi bi-cart-check-fill fs-5 me-2"></i>
                        <span>Point of Sale (Cashier)</span>
                      </span>
                    </div>
                  </a>
                </div>
                <?php endif; ?>

                <?php if ($user['is_super']): ?>
                <div class="col-12 col-md-6">
                  <a href="all_users.php" class="btn btn-outline-dark btn-lg w-100 shadow-sm text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between">
                      <span>
                        <i class="bi bi-people-fill fs-5 me-2"></i>
                        <span>Manage Users</span>
                      </span>
                    </div>
                  </a>
                </div>
                <?php endif; ?>

                <?php if ($user['is_admin'] || $user['is_super']): ?>
                <div class="col-12 col-md-6">
                  <a href="api/add_product.php" class="btn btn-outline-dark btn-lg w-100 shadow-sm text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between">
                      <span>
                        <span>Add Product</span>
                      </span>
                    </div>
                  </a>
                </div>
                
                <div class="col-12 col-md-6">
                  <a href="reports.php" class="btn btn-outline-dark btn-lg w-100 shadow-sm text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between">
                      <span>
                        <i class="bi bi-graph-up-arrow fs-5 me-2"></i>
                        <span>View Reports</span>
                      </span>
                    </div>
                  </a>
                </div>
                <?php endif; ?>

                <div class="col-12">
                  <hr class="my-2 border-dark">
                </div>

                <div class="col-12">
                  <button id="logoutBtn" class="btn btn-outline-dark btn-lg w-100 shadow-sm">
                    <div class="d-flex align-items-center justify-content-center">
                      <i class="bi bi-box-arrow-right fs-5 me-2"></i>
                      <span class="fw-bold">Logout</span>
                    </div>
                  </button>
                </div>

              </div>
            </div>
          </div>
        </div>

      </div>

    </div>
  </div>
</div>

<script>
document.getElementById('logoutBtn').addEventListener('click', async ()=>{
  await fetch('api/api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({action:'logout'})
  });
  location.href = 'login.php';
});

</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
