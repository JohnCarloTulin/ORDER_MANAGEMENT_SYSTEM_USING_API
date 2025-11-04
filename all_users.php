<?php
require_once 'core/dbConfig.php';

if (!isset($_SESSION['user']) || !$_SESSION['user']['is_super']) {
  header('Location: index.php');
  exit;
}

$currentUser = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">

<!-- Header -->
<div class="bg-dark text-white shadow">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center py-4">
      <div>
        <h4 class="mb-0 fw-bold">
          <i class="bi bi-people-fill me-2"></i>User Management
        </h4>
        <small class="text-secondary">Super Administrator Panel</small>
      </div>
      <div class="text-end">
        <div class="badge bg-white text-dark px-3 py-2 fs-6">
          <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y') ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Main -->
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-10 col-xl-9">

      <!-- Card -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
          <h5 class="fw-bold mb-0"><i class="bi bi-person-gear text-dark me-2"></i>Manage Users</h5>
          <div>
            <a href="index.php" class="btn btn-outline-dark me-2">
              <i class="bi bi-arrow-left"></i> Back
            </a>
            <button id="addUserBtn" class="btn btn-dark">
              <i class="bi bi-plus-circle me-1"></i> Add New User
            </button>
          </div>
        </div>

        <div class="card-body p-4">
          <input id="searchInput" class="form-control mb-3 shadow-sm" placeholder="Search users...">
          <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
              <thead class="table-dark">
                <tr>
                  <th>Username</th>
                  <th>Full Name</th>
                  <th>Admin</th>
                  <th>Super</th>
                  <th>Status</th>
                  <th>Date Added</th>
                  <th class="text-center">Action</th>
                </tr>
              </thead>
              <tbody id="userTableBody">
                <tr><td colspan="7" class="text-center py-4">Loading...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="text-center text-muted small mt-4">
        <i class="bi bi-shield-lock me-1"></i>Super Administrator Access Only
      </div>

    </div>
  </div>
</div>

<!-- User Modal -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form id="userForm" class="modal-content shadow-lg">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="userModalTitle">Add New User</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" name="id" id="user_id">
        <div class="mb-2">
          <input name="username" id="username" class="form-control" placeholder="Username" required>
        </div>
        <div class="d-flex gap-2 mb-2">
          <input name="firstname" id="firstname" class="form-control" placeholder="First name" required>
          <input name="lastname" id="lastname" class="form-control" placeholder="Last name" required>
        </div>
        <input name="password" id="password" class="form-control" type="password" placeholder="Password (leave blank to keep same)">
        <div class="form-check mt-3">
          <input class="form-check-input" type="checkbox" value="1" id="is_admin" name="is_admin">
          <label class="form-check-label" for="is_admin">Administrator (Cashier)</label>
        </div>
        <div class="form-check mt-1">
          <input class="form-check-input" type="checkbox" value="1" id="is_super" name="is_super">
          <label class="form-check-label" for="is_super">Super Administrator</label>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-dark" type="submit" id="saveUserBtn">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
const userTableBody = document.getElementById('userTableBody');
const userModal = new bootstrap.Modal(document.getElementById('userModal'));
const userForm = document.getElementById('userForm');
let isEditMode = false; // Track if modal is in edit or add mode

// Load users from backend API, optionally filter by search term
async function loadUsers(searchTerm = '') {
  // Fetch users via POST request
  const response = await fetch('api/api.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'get_users', search: searchTerm }) // Send search query
  });

  const result = await response.json();

  if (result.success) {
    // Populate table rows dynamically
    if (result.data.length) {
      userTableBody.innerHTML = result.data.map(user => `
        <tr>
          <td>${user.username}</td>
          <td>${user.firstname} ${user.lastname}</td>
          <td>${user.is_admin ? '<span class="badge bg-dark">Yes</span>' : '<span class="badge bg-secondary">No</span>'}</td>
          <td>${user.is_super ? '<span class="badge bg-dark">Yes</span>' : '<span class="badge bg-secondary">No</span>'}</td>
          <td>${user.suspended ? '<span class="badge bg-secondary">Suspended</span>' : '<span class="badge bg-dark">Active</span>'}</td>
          <td>${user.date_added}</td>
          <td class="text-center">
            <!-- Edit, Suspend/Unsuspend, Delete actions -->
            <button class="btn btn-sm btn-warning me-1" onclick="editUser(${user.id})"><i class="bi bi-pencil"></i></button>
            ${user.suspended
              ? `<button class="btn btn-sm btn-success me-1" onclick="unsuspendUser(${user.id})"><i class="bi bi-unlock"></i></button>`
              : `<button class="btn btn-sm btn-danger me-1" onclick="suspendUser(${user.id})"><i class="bi bi-lock"></i></button>`}
            <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${user.id}, '${user.username}')">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        </tr>
      `).join('');
    } else {
      // No users found
      userTableBody.innerHTML = '<tr><td colspan="7" class="text-center py-4">No users found</td></tr>';
    }
  } else {
    // Error loading users
    userTableBody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error loading users</td></tr>';
  }
}

// Suspend user with confirmation
async function suspendUser(userId) {
  const confirmAction = await Swal.fire({
    title: 'Suspend user?', icon: 'warning', showCancelButton: true
  }).then(r => r.isConfirmed);
  if (!confirmAction) return;

  // Call backend API to suspend
  const response = await fetch('api/api.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'suspend_user', id: userId })
  });
  const result = await response.json();

  if (result.success) {
    Swal.fire('Suspended', 'User suspended successfully.', 'success');
    loadUsers(); // Refresh table
  } else {
    Swal.fire('Error', result.message || 'Failed to suspend user', 'error');
  }
}

// Unsuspend user with confirmation
async function unsuspendUser(userId) {
  const confirmAction = await Swal.fire({
    title: 'Unsuspend user?', icon: 'question', showCancelButton: true
  }).then(r => r.isConfirmed);
  if (!confirmAction) return;

  const response = await fetch('api/api.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'unsuspend_user', id: userId })
  });
  const result = await response.json();

  if (result.success) {
    Swal.fire('Activated', 'User unsuspended successfully.', 'success');
    loadUsers();
  } else {
    Swal.fire('Error', result.message || 'Failed to unsuspend user', 'error');
  }
}

// Delete user with irreversible confirmation
async function deleteUser(userId, username) {
  const confirmDelete = await Swal.fire({
    title: `Delete user "${username}"?`,
    text: "This action cannot be undone.",
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Yes, delete it",
    confirmButtonColor: "#d33",
  }).then(r => r.isConfirmed);

  if (!confirmDelete) return;

  const response = await fetch('api/api.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'delete_user', id: userId })
  });
  const result = await response.json();

  if (result.success) {
    Swal.fire('Deleted', 'User has been removed.', 'success');
    loadUsers(); // Refresh table after deletion
  } else {
    Swal.fire('Error', result.message || 'Failed to delete user', 'error');
  }
}

// Edit user: populate modal with existing data
function editUser(userId) {
  fetch('api/api.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'get_user', id: userId })
  })
  .then(response => response.json())
  .then(result => {
    if (result.success) {
      const user = result.data;
      isEditMode = true;
      document.getElementById('userModalTitle').textContent = 'Edit User';
      document.getElementById('user_id').value = user.id;
      document.getElementById('username').value = user.username;
      document.getElementById('firstname').value = user.firstname;
      document.getElementById('lastname').value = user.lastname;
      document.getElementById('is_admin').checked = !!user.is_admin;
      document.getElementById('is_super').checked = !!user.is_super;
      document.getElementById('password').value = ''; // Leave blank for unchanged password
      userModal.show(); // Show modal
    } else {
      Swal.fire('Error', 'Failed to load user details', 'error');
    }
  });
}

// Open modal to add new user
document.getElementById('addUserBtn').addEventListener('click', () => {
  userForm.reset();
  isEditMode = false;
  document.getElementById('userModalTitle').textContent = 'Add New User';
  userModal.show();
});

// Save or update user
userForm.addEventListener('submit', async event => {
  event.preventDefault();
  // Collect form data
  const formData = Object.fromEntries(new FormData(userForm));
  // Convert checkboxes to numeric values for backend
  formData.is_admin = document.getElementById('is_admin').checked ? 1 : 0;
  formData.is_super = document.getElementById('is_super').checked ? 1 : 0;
  formData.action = isEditMode ? 'edit_user' : 'add_user';

  // Send to backend
  const response = await fetch('api/api.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify(formData)
  });
  const result = await response.json();

  if (result.success) {
    Swal.fire('Success', isEditMode ? 'User updated' : 'User added', 'success');
    userModal.hide(); // Close modal
    loadUsers(); // Refresh table
  } else {
    Swal.fire('Error', result.message || 'Failed to save user', 'error');
  }
});

// Live search: filter users as typing
document.getElementById('searchInput').addEventListener('input', event => loadUsers(event.target.value));

// Initial table load
loadUsers();
</script>

</body>
</html>