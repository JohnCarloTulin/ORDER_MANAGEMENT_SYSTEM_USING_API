<?php if (isset($_SESSION)) {}?>
<!-- 
  This is the login page for the TULIN POS SYSTEM.
  I keep this session check here for future session logic or debugging.
  Currently, it does nothing but ensures the $_SESSION variable exists.
-->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
<div class="container">
  <div class="row justify-content-center align-items-center min-vh-100">
    <div class="col-12 col-md-8 col-lg-7">
      <div class="card border-0 shadow-lg rounded-4 bg-white">

        <!-- Header -->
        <div class="card-header bg-dark text-white text-center py-4 border-0 rounded-top-4">
          <h3 class="mb-0 fw-bold display-6">TULIN POS SYSTEM</h3>
          <small class="opacity-75 fw-light">Order Management System</small>
        </div>

        <div class="card-body p-5 bg-light bg-opacity-50">

          <!-- Login form -->
          <form id="loginForm">
            <div class="mb-4">
              <label class="form-label text-secondary fw-semibold small text-uppercase">Username</label>
              <input name="username" class="form-control form-control-lg border-2 border-dark rounded-3 shadow-sm" placeholder="Enter your username" required>
            </div>
            <div class="mb-4">
              <label class="form-label text-secondary fw-semibold small text-uppercase">Password</label>
              <input name="password" type="password" class="form-control form-control-lg border-2 border-dark rounded-3 shadow-sm" placeholder="Enter your password" required>
            </div>
            <div class="d-grid gap-2">
              <button class="btn btn-dark btn-lg fw-bold shadow rounded-3 py-3" type="submit">
                <span class="me-2"></span>Login
              </button>
            </div>
          </form>
          <hr class="my-4 border-secondary border-opacity-25">
          <p class="text-center mb-0">
            <span class="text-muted">Don't have an account?</span>
            <a href="register.php" class="text-decoration-none fw-bold text-dark ms-1">Create account</a>
          </p>
        </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelector('#loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  // Grab form data and convert it to a plain JS object
  const data = Object.fromEntries(new FormData(e.target));

  // Send login request to backend API
  // This keeps the login process asynchronous and avoids full page reloads
  const res = await fetch('api/api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'login', ...data }) // Include form data with action identifier
  });

  const json = await res.json(); // Parse JSON response from backend

  if (json.success) {
    // If login successful, show success alert and redirect to dashboard
    Swal.fire({
      title: 'Login Successful',
      text: 'You will be redirected to your dashboard.',
      icon: 'success',
      timer: 2000,
      showConfirmButton: false
    }).then(() => {
      location.href = 'index.php'; // Redirect to main dashboard
    });
  } else {
    // If login fails, show error message from backend or fallback
    Swal.fire('Error', json.message || 'Login failed', 'error');
  }
});

</script>
</body>
</html>
