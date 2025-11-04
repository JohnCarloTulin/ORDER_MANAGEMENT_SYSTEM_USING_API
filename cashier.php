<?php
require_once 'core/dbConfig.php'; // Include DB connection & config

// Redirect to login if user session not set
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }

// Check if user has admin or super privileges
// Non-admin users get redirected to main page
if (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super']) { header('Location: index.php'); exit; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Tulin - Order Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <style>
    * { font-family: Arial, sans-serif; }

    .ordered-section { display: flex; flex-direction: column; height: 100%; min-height: 600px; }
    .ordered-items { flex: 1; overflow-y: auto; }
    .ordered-footer { border-top: 1px solid rgba(0,0,0,0.2); padding-top: 1rem; }
    .card-img-top { height: 150px; object-fit: cover; width: 100%; }
  </style>
</head>
<body>
  <div class="container mt-5">
    <div class="row">

      <!-- Menu Section -->
      <div class="col-md-9 mb-3 mb-md-0 pe-md-3">
        <div class="border rounded p-0 bg-white">
          <div class="bg-light pt-0 px-3 border-bottom border-secondary border-opacity-50">
            <h2 class="mb-3 pt-3">Menu</h2>
          </div>
          <div class="row g-3 p-3" id="menuList">
            <!-- Products will be dynamically injected via JS -->
          </div>
        </div>
      </div>

      <!-- Ordered Items Section -->
      <div class="col-md-3 ps-md-3">
        <div class="border rounded p-0 bg-white h-100 ordered-section">
          <div class="bg-light pt-0 px-3 border-bottom border-secondary border-opacity-50">
            <h2 class="mb-3 pt-3">Ordered Items</h2>
          </div>

          <div class="p-3 ordered-items" id="checkoutItems"></div>

          <div class="p-3 ordered-footer">
            <h2 id="totalSumOfOrder">Total: 0 PHP</h2>
            <input type="number" id="tendered" class="form-control mb-3" placeholder="Enter the amount here" required>
            <div class="text-end">
              <button id="payBtn" class="btn btn-success w-30">Pay!</button>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

<script>
$(document).ready(function(){
  let total = 0;
  let cart = []; // Local cart to hold {product_id, name, price, qty, subtotal}

  // Fetch products from backend API
  function loadProducts(){
    $.ajax({
      url:'api/api.php',
      method:'POST',
      contentType:'application/json',
      data: JSON.stringify({action:'get_products'}),
      success: function(res){
        if (!res.success) return alert('Failed to load products'); // Error fallback
        const html = res.data.map(p => `
          <div class="col-md-3">
            <div class="card">
              <img src="${p.image ? 'uploads/' + p.image : 'resources/default.png'}" class="card-img-top" alt="${p.name}">
              <div class="card-body">
                <h5 class="card-title fs-2 mb-0">${p.name}</h5>
                <p class="card-text fs-2 mb-0">${Number(p.price).toFixed(2)} PHP</p>
                <input type="number" class="form-control mb-2 quantity" data-id="${p.id}" placeholder="Enter how many" min="1">
                <div class="text-end">
                  <button class="btn btn-primary py-1 add-to-order" data-id="${p.id}" data-name="${p.name}" data-price="${p.price}">Add to order</button>
                </div>
              </div>
            </div>
          </div>
        `).join('');
        $('#menuList').html(html); // Inject products into menu
      }
    });
  }

  // Render current cart and calculate total
  function renderCart(){
    let html = '';
    total = 0;
    cart.forEach(item => {
      total += item.subtotal;
      html += `
        <div class="card mb-3 mt-4">
          <div class="card-body p-3">
            <div class="d-flex justify-content-between">
              <h5 class="card-title mb-0 fs-2">${item.name}</h5>
            </div>
            <div class="text-end">
              <small class="text-success fs-5">Qty: ${item.qty}</small>
            </div>
          </div>
        </div>
      `;
    });
    $('#checkoutItems').html(html);
    $('#totalSumOfOrder').text(`Total: ${total.toFixed(2)} PHP`);
  }

  // Handle adding items to cart
  $(document).on('click', '.add-to-order', function(){
    const id = parseInt($(this).data('id'));
    const name = $(this).data('name');
    const price = parseFloat($(this).data('price'));
    const qtyInput = $(this).closest('.card').find('.quantity');
    const qty = parseInt(qtyInput.val());
    if (!qty || qty <= 0) { alert('Please enter a valid quantity!'); return; }

    const existing = cart.find(c=>c.product_id === id);
    if (existing) {
      existing.qty += qty; // Update quantity if already in cart
      existing.subtotal = existing.qty * existing.price;
    } else {
      cart.push({product_id:id, name, price, qty, subtotal: price * qty});
    }
    qtyInput.val(''); // Clear input after adding
    renderCart();
  });

  // Handle payment & order saving
  $('#payBtn').on('click', function(){
    if (!cart.length) return alert('Cart is empty');
    const tendered = $('#tendered').val().trim();
    if (!tendered || Number(tendered) <= 0) return alert('Please enter a valid tendered amount');
    if (tendered < total) return alert ('Insufficient tendered amount');

    const items = cart.map(c => ({product_id:c.product_id, qty:c.qty, subtotal:c.subtotal}));
    const payload = { action:'save_order', items, total: total };
    $.ajax({
      url:'api/api.php',
      method:'POST',
      contentType:'application/json',
      data: JSON.stringify(payload),
      success: function(res){
        if (res.success) {
          alert('Payment successful & order saved'); // Feedback to user
          cart = []; // Clear cart after payment
          renderCart();
        } else {
          alert(res.message || 'Failed saving order'); // Backend error fallback
        }
      }
    });
  });

  loadProducts(); // Initial product load
});
</script>
</body>
</html>
