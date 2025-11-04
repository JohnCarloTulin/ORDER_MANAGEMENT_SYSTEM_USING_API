<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../core/dbConfig.php';

// Decode raw JSON input from request body
$input = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $input['action'] ?? ''; // determine what operation to perform

// Helper function: output JSON and stop script execution
function respond($data) {
    echo json_encode($data);
    exit;
}

// Session validation helper — ensures request is authenticated
function require_auth() {
    if (!isset($_SESSION['user'])) respond(['success'=>false,'message'=>'Unauthorized']);
}

// Refresh user data in session after modification (ensures role/suspension updates are reflected)
function refresh_session_user($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT id, username, firstname, lastname, is_admin, is_super, suspended FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $u = $stmt->fetch();
    if ($u) {
        $_SESSION['user'] = $u;
    }
}

// Action routing — handles multiple backend functions depending on "action" parameter
switch ($action) {

    // ===== USER REGISTRATION (public) =====
    case 'register':
        // Sanitize and validate required fields
        $username = trim($input['username'] ?? '');
        $firstname = trim($input['firstname'] ?? '');
        $lastname = trim($input['lastname'] ?? '');
        $password = $input['password'] ?? '';
        $confirm = $input['confirm'] ?? '';

        // Basic validation — required fields, password length and match check
        if (!$username || !$firstname || !$lastname || !$password || !$confirm) {
            respond(['success' => false, 'message' => 'All fields are required']);
        }
        if (strlen($password) < 8) {
            respond(['success' => false, 'message' => 'Password must be at least 8 characters']);
        }
        if ($password !== $confirm) {
            respond(['success' => false, 'message' => 'Passwords do not match']);
        }

        // Prevent duplicate usernames
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) respond(['success'=>false,'message'=>'Username already exists']);

        // Hash password and store new user
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, firstname, lastname, is_admin, is_super, password) VALUES (?, ?, ?, 0, 0, ?)");
        $success = $stmt->execute([$username, $firstname, $lastname, $hash]);
        respond(['success' => $success, 'message' => $success ? 'Registered successfully' : 'Registration failed']);
        break;

    // ===== LOGIN =====
    case 'login':
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        if (!$username || !$password) respond(['success'=>false,'message'=>'All fields required']);

        // Look up user credentials
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Validate credentials, suspension status, and set session data
        if ($user && $user['suspended'] == 0 && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'firstname' => $user['firstname'],
                'lastname' => $user['lastname'],
                'is_admin' => (int)$user['is_admin'],
                'is_super' => (int)$user['is_super'],
                'suspended' => (int)$user['suspended'],
            ];
            respond(['success'=>true]);
        } else {
            respond(['success'=>false,'message'=>'Invalid credentials or suspended account']);
        }
        break;

    // ===== LOGOUT =====
    case 'logout':
        session_destroy(); // clear session data completely
        respond(['success'=>true]);
        break;

    // ===== FETCH USERS (Super Admin only) =====
    case 'get_users':
        require_auth();
        if (!$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);

        // Optional search filter
        $search = '%' . ($input['search'] ?? '') . '%';
        $stmt = $pdo->prepare("SELECT id, username, firstname, lastname, is_admin, is_super, suspended, date_added 
                               FROM users 
                               WHERE username LIKE ? OR firstname LIKE ? OR lastname LIKE ? 
                               ORDER BY id DESC");
        $stmt->execute([$search,$search,$search]);
        respond(['success'=>true,'data'=>$stmt->fetchAll()]);
        break;

    // ===== CREATE USER (Super Admin only) =====
    case 'add_user':
        require_auth();
        if (!$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);

        // Collect and validate input
        $username = trim($input['username'] ?? '');
        $firstname = trim($input['firstname'] ?? '');
        $lastname = trim($input['lastname'] ?? '');
        $password = $input['password'] ?? '';
        $is_admin = isset($input['is_admin']) ? (int)$input['is_admin'] : 0;
        $is_super = isset($input['is_super']) ? (int)$input['is_super'] : 0;

        if (!$username || !$firstname || !$lastname || !$password) {
            respond(['success' => false, 'message' => 'All fields are required']);
        }
        if (strlen($password) < 8) {
            respond(['success' => false, 'message' => 'Password must be at least 8 characters']);
        }

        // Enforce username uniqueness
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) respond(['success'=>false,'message'=>'Username already exists']);

        // Insert new account
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, firstname, lastname, is_admin, is_super, password) VALUES (?, ?, ?, ?, ?, ?)");
        $success = $stmt->execute([$username, $firstname, $lastname, $is_admin, $is_super, $hash]);
        respond(['success'=>$success]);
        break;

    // ===== SUSPEND USER =====
    case 'suspend_user':
        require_auth();
        if (!$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);
        $id = (int)($input['id'] ?? 0);
        if (!$id) respond(['success'=>false,'message'=>'Invalid user']);
        $stmt = $pdo->prepare("UPDATE users SET suspended = 1 WHERE id = ?");
        $stmt->execute([$id]);
        respond(['success'=>true]);
        break;

    // ===== ADD PRODUCT (Admin or Super Admin) =====
    case 'add_product':
        require_auth();
        if (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);

        // Validate input
        $name = trim($input['name'] ?? '');
        $price = $input['price'] ?? 0;
        $image = trim($input['image'] ?? null);
        if (!$name || $price <= 0) respond(['success'=>false,'message'=>'Invalid input']);

        // Insert product entry linked to current user
        $stmt = $pdo->prepare("INSERT INTO products (name, price, image, added_by) VALUES (?, ?, ?, ?)");
        $success = $stmt->execute([$name, $price, $image, $_SESSION['user']['id']]);
        respond(['success'=>$success, 'message'=>$success ? 'Product added' : 'Failed']);
        break;

    // ===== FETCH PRODUCTS (Public endpoint) =====
    case 'get_products':
        $stmt = $pdo->query("SELECT p.*, CONCAT(u.firstname, ' ', u.lastname) AS added_by_username 
                             FROM products p 
                             LEFT JOIN users u ON p.added_by = u.id 
                             ORDER BY p.date_added DESC");
        respond(['success'=>true,'data'=>$stmt->fetchAll()]);
        break;

    // ===== DELETE PRODUCT =====
    case 'delete_product':
        require_auth();
        if (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super']) {
            respond(['success' => false, 'message' => 'Unauthorized']);
        }

        $id = (int)($input['id'] ?? 0);
        if (!$id) respond(['success' => false, 'message' => 'Invalid product ID']);

        // Verify product existence
        $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) respond(['success' => false, 'message' => 'Product not found']);

        // Delete record from DB
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $success = $stmt->execute([$id]);

        // Also remove image file if present
        if ($success && !empty($product['image']) && file_exists("../uploads/" . $product['image'])) {
            unlink("../uploads/" . $product['image']);
        }

        respond([
            'success' => $success,
            'message' => $success ? 'Product deleted successfully.' : 'Failed to delete product.'
        ]);
        break;

    // ===== SAVE ORDER (Admin/Cashier) =====
    case 'save_order':
        require_auth();
        if (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);
        $items = $input['items'] ?? [];
        $total = $input['total'] ?? 0;
        if (empty($items)) respond(['success'=>false,'message'=>'No items to save']);

        // Use transaction for atomic order + items insertion
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO orders (total, cashier_id) VALUES (?, ?)");
            $stmt->execute([$total, $_SESSION['user']['id']]);
            $orderId = $pdo->lastInsertId();

            $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES (?, ?, ?, ?)");
            foreach ($items as $it) {
                $stmtItem->execute([$orderId, $it['product_id'], $it['qty'], $it['subtotal']]);
            }

            $pdo->commit();
            respond(['success'=>true,'message'=>'Order saved']);
        } catch (Exception $e) {
            $pdo->rollBack();
            respond(['success'=>false,'message'=>'Failed to save order: ' . $e->getMessage()]);
        }
        break;

    // ===== FETCH ORDERS (Reports) =====
    case 'get_orders':
        require_auth();
        if (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super']) {
            respond(['success'=>false,'message'=>'Unauthorized']);
        }

        // Filter by optional date range
        $start = isset($input['date_start']) && $input['date_start'] ? $input['date_start'] . ' 00:00:00' : null;
        $end = isset($input['date_end']) && $input['date_end'] ? $input['date_end'] . ' 23:59:59' : null;

        // Dynamically build WHERE clause
        $sql = "SELECT o.id, o.total, o.cashier_id, o.date_added, 
                       CONCAT(u.firstname, ' ', u.lastname) AS cashier_name
                FROM orders o
                LEFT JOIN users u ON o.cashier_id = u.id";
        $params = [];
        if ($start && $end) {
            $sql .= " WHERE o.date_added BETWEEN ? AND ?";
            $params = [$start, $end];
        } elseif ($start) {
            $sql .= " WHERE o.date_added >= ?";
            $params = [$start];
        } elseif ($end) {
            $sql .= " WHERE o.date_added <= ?";
            $params = [$end];
        }
        $sql .= " ORDER BY o.date_added DESC";

        // Fetch orders with related cashier info
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        // Attach individual items to each order
        foreach ($orders as &$o) {
            $stmt = $pdo->prepare("SELECT oi.*, p.name AS product_name 
                                   FROM order_items oi 
                                   LEFT JOIN products p ON oi.product_id = p.id 
                                   WHERE oi.order_id = ?");
            $stmt->execute([$o['id']]);
            $o['items'] = $stmt->fetchAll();
        }

        respond(['success'=>true,'data'=>$orders]);
        break;

    // ===== GET SINGLE USER (Super Admin only) =====
    case 'get_user':
        require_auth();
        if (!$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);
        $id = (int)($input['id'] ?? 0);
        if (!$id) respond(['success'=>false,'message'=>'Invalid user ID']);

        $stmt = $pdo->prepare("SELECT id, username, firstname, lastname, is_admin, is_super, suspended 
                               FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if ($user) respond(['success'=>true,'data'=>$user]);
        else respond(['success'=>false,'message'=>'User not found']);
        break;

    // ===== EDIT USER (Super Admin only) =====
    case 'edit_user':
        require_auth();
        if (!$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);

        $id = (int)($input['id'] ?? 0);
        $username = trim($input['username'] ?? '');
        $firstname = trim($input['firstname'] ?? '');
        $lastname = trim($input['lastname'] ?? '');
        $password = trim($input['password'] ?? '');
        $is_admin = isset($input['is_admin']) ? (int)$input['is_admin'] : 0;
        $is_super = isset($input['is_super']) ? (int)$input['is_super'] : 0;

        // Validate base input
        if (!$id || !$username || !$firstname || !$lastname) {
            respond(['success'=>false,'message'=>'All fields are required']);
        }

        // Ensure unique username
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $id]);
        if ($stmt->fetch()) respond(['success'=>false,'message'=>'Username already exists']);

        // Update with or without password change
        if ($password) {
            if (strlen($password) < 8) respond(['success'=>false,'message'=>'Password must be at least 8 characters']);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username=?, firstname=?, lastname=?, is_admin=?, is_super=?, password=? WHERE id=?");
            $success = $stmt->execute([$username, $firstname, $lastname, $is_admin, $is_super, $hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username=?, firstname=?, lastname=?, is_admin=?, is_super=? WHERE id=?");
            $success = $stmt->execute([$username, $firstname, $lastname, $is_admin, $is_super, $id]);
        }

        respond(['success'=>$success, 'message'=>$success ? 'User updated successfully' : 'Failed to update user']);
        break;

    // ===== UNSUSPEND USER =====
    case 'unsuspend_user':
        require_auth();
        if (!$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);
        $id = (int)($input['id'] ?? 0);
        if (!$id) respond(['success'=>false,'message'=>'Invalid user']);
        $stmt = $pdo->prepare("UPDATE users SET suspended = 0 WHERE id = ?");
        $stmt->execute([$id]);
        respond(['success'=>true, 'message'=>'User unsuspended successfully']);
        break;

    // ===== DELETE USER =====
    case 'delete_user':
        require_auth();
        if (!$_SESSION['user']['is_super']) respond(['success'=>false,'message'=>'Unauthorized']);
        $id = (int)($input['id'] ?? 0);
        if (!$id) respond(['success'=>false,'message'=>'Invalid user ID']);

        // Prevent self-deletion
        if ($id == $_SESSION['user']['id']) {
            respond(['success'=>false,'message'=>'You cannot delete your own account.']);
        }

        // Verify target exists before deletion
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) respond(['success'=>false,'message'=>'User not found.']);

        // Execute deletion
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $success = $stmt->execute([$id]);

        respond([
            'success' => $success,
            'message' => $success ? 'User deleted successfully' : 'Failed to delete user'
        ]);
        break;

    // ===== DEFAULT: Unknown action =====
    default:
        respond(['success'=>false,'message'=>'Invalid action']);
}
