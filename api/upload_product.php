<?php
require_once __DIR__ . '/../core/dbConfig.php';

// --- Authorization ---
if (
    !isset($_SESSION['user']) ||
    (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super'])
) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// --- Validate request method ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// --- Input validation ---
$name  = trim($_POST['name'] ?? '');
$price = (float)($_POST['price'] ?? 0);

if (!$name || $price <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

// --- Prepare upload directory ---
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// --- Handle image upload ---
$imagePath = null;

if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $tmp      = $_FILES['image']['tmp_name'];
    $origName = basename($_FILES['image']['name']);
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    // Ensure valid image extension (security measure)
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid image type']);
        exit;
    }

    $filename = uniqid('tulin_pos_prod_') . '.' . $ext;
    $dest     = $uploadDir . $filename;

    // Relative path for display
    if (move_uploaded_file($tmp, $dest)) {
        $imagePath = 'uploads/' . $filename; 
    }
}

// --- Insert product into database ---
$stmt = $pdo->prepare("
    INSERT INTO products (name, price, image, added_by)
    VALUES (?, ?, ?, ?)
");
$success = $stmt->execute([$name, $price, $imagePath, $_SESSION['user']['id']]);

// --- Response ---
echo json_encode([
    'success' => $success,
    'message' => $success ? 'Product added successfully' : 'Failed to add product',
    'image'   => $imagePath
]);
