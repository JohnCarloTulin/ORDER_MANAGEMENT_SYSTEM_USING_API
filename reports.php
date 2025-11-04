<?php
// Include database configuration and session initialization
require_once 'core/dbConfig.php';

// Access control: only admin or super admin can view reports
if (!isset($_SESSION['user']) || (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super'])) {
    header('Location: index.php'); // Redirect unauthorized users
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports - Tulin POS</title>

  <!-- Bootstrap CSS for styling -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons for UI -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <!-- SweetAlert2 for notifications -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">

<!-- Gradient Header with current date -->
<div class="bg-dark text-white shadow">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center py-4">
      <div>
        <h4 class="mb-0 fw-bold">
          <i class="bi bi-shop-window me-2"></i>Tulin POS System
        </h4>
        <small class="opacity-75">Transaction Reports & Analytics</small>
      </div>
      <div class="text-end">
        <div class="badge bg-white text-dark px-3 py-2 fs-6">
          <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y') // Show today's date ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="container py-5">
  <div class="row">
    <div class="col-12">

      <!-- Breadcrumb navigation for better UX -->
      <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
          <li class="breadcrumb-item">
            <a href="index.php" class="text-decoration-none text-black">
              <i class="bi bi-house-door me-1 text-black"></i>Dashboard
            </a>
          </li>
          <li class="breadcrumb-item active" aria-current="page">Transaction Reports</li>
        </ol>
      </nav>

      <!-- Page header -->
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2 class="fw-bold mb-1">
            <i class="bi bi-graph-up-arrow text-dark me-2"></i>Transaction History
          </h2>
          <p class="text-muted mb-0">View and analyze all your transactions</p>
        </div>
        <a href="index.php" class="btn btn-outline-dark btn-lg">
          <i class="bi bi-arrow-left me-2"></i>Back
        </a>
      </div>

      <!-- Filter options card -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-0 pt-4 pb-3">
          <h5 class="mb-0 fw-bold">
            <i class="bi bi-funnel-fill text-dark me-2"></i>Filter Options
          </h5>
        </div>
        <div class="card-body p-4">
          <div class="row g-3 align-items-end">
            
            <!-- Start Date Input -->
            <div class="col-12 col-md-3">
              <label class="form-label fw-bold">
                <i class="bi bi-calendar-event text-dark me-1"></i>Start Date
              </label>
              <input id="date_start" class="form-control form-control-lg" type="date">
            </div>

            <!-- End Date Input -->
            <div class="col-12 col-md-3">
              <label class="form-label fw-bold">
                <i class="bi bi-calendar-check text-dark me-1"></i>End Date
              </label>
              <input id="date_end" class="form-control form-control-lg" type="date">
            </div>

            <!-- Filter & Export Buttons -->
            <div class="col-12 col-md-6">
              <div class="d-flex gap-2">
                <button id="filterBtn" class="btn btn-dark btn-lg flex-fill shadow-sm">
                  <i class="bi bi-search me-2"></i>Apply Filter
                </button>
                <a id="exportPdf" class="btn btn-danger btn-lg flex-fill shadow-sm text-white text-decoration-none" href="#" target="_blank">
                  <i class="bi bi-file-pdf-fill me-2"></i>Export PDF
                </a>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- Stats Cards Row -->
      <div class="row g-3 mb-4">
        <!-- Total Revenue -->
        <div class="col-12 col-md-4">
          <div class="card border-0 bg-light border-start border-dark border-4 shadow-sm">
            <div class="card-body py-3">
              <div class="d-flex align-items-center">
                <div class="bg-dark text-white rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                  <i class="bi bi-cash-stack fs-4"></i>
                </div>
                <div>
                  <small class="text-muted d-block">Total Revenue</small>
                  <h4 class="mb-0 fw-bold text-dark">₱<span id="grandTotalDisplay">0.00</span></h4>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Total Transactions -->
        <div class="col-12 col-md-4">
          <div class="card border-0 bg-light border-start border-dark border-4 shadow-sm">
            <div class="card-body py-3">
              <div class="d-flex align-items-center">
                <div class="bg-dark text-white rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                  <i class="bi bi-receipt fs-4"></i>
                </div>
                <div>
                  <small class="text-muted d-block">Total Transactions</small>
                  <h4 class="mb-0 fw-bold text-dark"><span id="totalTransactions">0</span></h4>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Average Order -->
        <div class="col-12 col-md-4">
          <div class="card border-0 bg-light border-start border-dark border-4 shadow-sm">
            <div class="card-body py-3">
              <div class="d-flex align-items-center">
                <div class="bg-dark text-white rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                  <i class="bi bi-graph-up fs-4"></i>
                </div>
                <div>
                  <small class="text-muted d-block">Average Order</small>
                  <h4 class="mb-0 fw-bold text-dark">₱<span id="averageOrder">0.00</span></h4>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Transactions Table -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-4 pb-3">
          <h5 class="mb-0 fw-bold">
            <i class="bi bi-table text-warning me-2"></i>All Transactions
          </h5>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0" id="ordersTable">
              <thead class="table-dark">
                <tr>
                  <th class="px-4 py-3"><i class="bi bi-hash me-1"></i>Order ID</th>
                  <th class="py-3"><i class="bi bi-calendar3 me-1"></i>Date</th>
                  <th class="py-3"><i class="bi bi-person-fill me-1"></i>Cashier</th>
                  <th class="py-3 text-end pe-4"><i class="bi bi-cash-coin me-1"></i>Total (PHP)</th>
                </tr>
              </thead>
              <tbody id="ordersBody">
                <tr>
                  <td colspan="4" class="text-center py-5">
                    <div class="text-muted">
                      <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                      <p class="mb-0">No transactions found</p>
                    </div>
                  </td>
                </tr>
              </tbody>
              <tfoot class="table-light border-top border-2">
                <tr>
                  <th colspan="3" class="text-end py-3 px-4 fs-5"><i class="bi bi-calculator text-dark me-2"></i>Grand Total:</th>
                  <th class="text-end py-3 pe-4 fs-5 text-dark">₱<span id="grandTotal">0.00</span></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Script: Fetch and display orders, update stats, handle filter -->
<script>
async function loadOrders() {
  const start = document.getElementById('date_start').value; // Filter start date
  const end = document.getElementById('date_end').value;     // Filter end date

  // Fetch orders from backend API
  const res = await fetch('api/api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'get_orders', date_start: start || null, date_end: end || null })
  });
  const json = await res.json();

  // Handle error response
  if (!json.success) { 
    document.getElementById('ordersBody').innerHTML = `
      <tr>
        <td colspan="4" class="text-center py-5">
          <div class="text-danger">
            <i class="bi bi-exclamation-triangle fs-1 d-block mb-2"></i>
            <p class="mb-0">Error loading transactions</p>
          </div>
        </td>
      </tr>
    `; 
    return; 
  }

  // Sort transactions by date ascending
  json.data.sort((a, b) => new Date(a.date_added) - new Date(b.date_added));

  // Generate table rows dynamically
  const rows = json.data.map(o => `<tr>
    <td class="px-4 py-3"><strong>#${o.id}</strong></td>
    <td class="py-3">${o.date_added}</td>
    <td class="py-3">${o.cashier_name ?? 'N/A'}</td>
    <td class="py-3 text-end pe-4"><strong>₱${Number(o.total).toFixed(2)}</strong></td>
  </tr>`).join('');

  // If no orders, display placeholder
  document.getElementById('ordersBody').innerHTML = rows || `
    <tr>
      <td colspan="4" class="text-center py-5">
        <div class="text-muted">
          <i class="bi bi-inbox fs-1 d-block mb-2"></i>
          <p class="mb-0">No orders found for this period</p>
        </div>
      </td>
    </tr>
  `;

  // Update Grand Total
  const total = json.data.reduce((s,o)=> s + parseFloat(o.total), 0);
  document.getElementById('grandTotal').innerText = Number(total).toFixed(2);
  document.getElementById('grandTotalDisplay').innerText = Number(total).toFixed(2);

  // Update total transactions
  document.getElementById('totalTransactions').innerText = json.data.length;

  // Update average order
  const avg = json.data.length > 0 ? total / json.data.length : 0;
  document.getElementById('averageOrder').innerText = Number(avg).toFixed(2);

  // Update Export PDF link dynamically with filter params
  const params = new URLSearchParams();
  if (start) params.set('date_start', start);
  if (end) params.set('date_end', end);
  document.getElementById('exportPdf').href = 'generate_report.php?' + params.toString();
}

// Event listener for Apply Filter button
document.getElementById('filterBtn').addEventListener('click', loadOrders);

// Initial load of orders on page load
loadOrders();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
