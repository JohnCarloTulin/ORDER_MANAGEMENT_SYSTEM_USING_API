<!-- register.php -->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Create Account</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<div class="container">
  <div class="row justify-content-center align-items-center min-vh-100 py-5">
    <div class="col-12 col-md-8 col-lg-7 col-xl-6">
      <div class="card border-0 shadow-lg rounded-4 bg-white">
        <div class="card-header bg-gradient bg-dark text-white text-center py-4 border-0 rounded-top-4">
          <h3 class="mb-0 fw-bold display-6">Register</h3>
          <small class="text-white-50 fw-light">Create your account to start</small>
        </div>
        <div class="card-body p-5 bg-light bg-opacity-50">
          <form id="registerForm">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label text-secondary fw-semibold small text-uppercase">First Name</label>
                <input name="firstname" class="form-control form-control-lg border-2 border-dark rounded-3 shadow-sm" placeholder="Enter first name" required>
              </div>
              <div class="col-12">
                <label class="form-label text-secondary fw-semibold small text-uppercase">Last Name</label>
                <input name="lastname" class="form-control form-control-lg border-2 border-dark rounded-3 shadow-sm" placeholder="Enter last name" required>
              </div>
              <div class="col-12">
                <label class="form-label text-secondary fw-semibold small text-uppercase">Username</label>
                <input name="username" class="form-control form-control-lg border-2 border-dark rounded-3 shadow-sm" placeholder="Choose a username" required>
              </div>
              <div class="col-12">
                <label class="form-label text-secondary fw-semibold small text-uppercase">Password</label>
                <input name="password" type="password" class="form-control form-control-lg border-2 border-dark rounded-3 shadow-sm" placeholder="Password (min. 8 characters)" required>
              </div>
              <div class="col-12">
                <label class="form-label text-secondary fw-semibold small text-uppercase">Confirm Password</label>
                <input name="confirm" type="password" class="form-control form-control-lg border-2 border-dark rounded-3 shadow-sm" placeholder="Confirm password" required>
              </div>
              <div class="col-12">
                <div class="d-grid gap-2 mt-2">
                  <button class="btn btn-dark btn-lg fw-bold shadow rounded-3 py-3" type="submit">
                    <span class="me-2"></span>Create Account
                  </button>
                </div>
              </div>
            </div>
          </form>
          <hr class="my-4 border-secondary border-opacity-25">
          <p class="text-center mb-0">
            <span class="text-muted">Already have an account?</span>
            <a href="login.php" class="text-decoration-none fw-bold text-dark ms-1">Back to Login</a>
          </p>
        </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelector('#registerForm').addEventListener('submit', async (e) => {
  e.preventDefault();

  const data = Object.fromEntries(new FormData(e.target));

  const res = await fetch('api/api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'register', ...data })
  });

  const json = await res.json();

  if (json.dark) {
    Swal.fire('dark', json.message, 'dark')
      .then(() => location.href = 'login.php');
  } else {
    Swal.fire('Error', json.message, 'error');
  }
});

</script>
</body>
</html>