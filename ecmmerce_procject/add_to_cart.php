<?php
// add_to_cart.php
// Endpoint to add products to cart (supports AJAX and normal POST fallback)

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// CART FIX START: Centralized add-to-cart logic (DRY, same behavior as product.php)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/products.php');
}

// Detect AJAX requests. If request is not AJAX, perform a redirect fallback
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

$response = ['success' => false, 'message' => 'Invalid request.'];

// Helper to send response: JSON for AJAX, flash + redirect for normal requests
function send_response(array $response, bool $isAjax, string $fallbackUrl)
{
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    // Non-AJAX: set a flash message and redirect to a sensible page
    if (!empty($response['success'])) {
        set_flash('success', $response['message'] ?? '');
    } else {
        set_flash('error', $response['message'] ?? '');
    }
    redirect($fallbackUrl);
}

try {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $response['message'] = 'Invalid CSRF token.';
        send_response($response, $isAjax, $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php');
    }

    $productId = sanitize_int($_POST['product_id'] ?? 0);
    $quantity = max(1, sanitize_int($_POST['quantity'] ?? 1));

    if ($productId <= 0) {
        $response['message'] = 'Invalid product.';
        send_response($response, $isAjax, $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php');
    }

    // Check product availability
    $stmt = $pdo->prepare('SELECT id, stock FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();
    if (!$product) {
        $response['message'] = 'Product not found.';
        send_response($response, $isAjax, $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php');
    }
    if ($quantity > $product['stock']) {
        $response['message'] = 'Requested quantity exceeds stock.';
        send_response($response, $isAjax, $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/product.php?id=' . $productId);
    }

    $token = get_cart_token();
    $userId = $_SESSION['user_id'] ?? null;

    // Find existing cart item (by user_id OR session_token)
    $checkSql = 'SELECT id, quantity FROM cart WHERE product_id = :product_id AND ' . ($userId ? 'user_id = :user_id' : 'session_token = :token') . ' LIMIT 1';
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute($userId ? [':product_id' => $productId, ':user_id' => $userId] : [':product_id' => $productId, ':token' => $token]);
    $existing = $checkStmt->fetch();

    if ($existing) {
        $newQty = min($product['stock'], $existing['quantity'] + $quantity);
        $update = $pdo->prepare('UPDATE cart SET quantity = :quantity, updated_at = NOW() WHERE id = :id');
        $update->execute([':quantity' => $newQty, ':id' => $existing['id']]);
    } else {
        $insert = $pdo->prepare('INSERT INTO cart (user_id, session_token, product_id, quantity, created_at, updated_at) VALUES (:user_id, :token, :product_id, :quantity, NOW(), NOW())');
        $insert->execute([
            ':user_id' => $userId,
            ':token' => $token,
            ':product_id' => $productId,
            ':quantity' => $quantity,
        ]);
    }

    // Recompute cart count to return to client
    $cartItems = get_cart_items($pdo);
    $cartCount = array_sum(array_column($cartItems, 'quantity')) ?: 0;

    $response['success'] = true;
    $response['message'] = 'Added to cart.';
    $response['count'] = $cartCount;

    send_response($response, $isAjax, BASE_URL . '/cart.php');

} catch (PDOException $e) {
    error_log('Add to cart failed: ' . $e->getMessage());
    $response['message'] = 'Unable to add to cart. Please try again.';
    send_response($response, $isAjax, $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php');
}
// CART FIX END

?>