<?php
require_once __DIR__ . '/auth.php';

function escape($value) {
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function sanitize_text($value) {
    return trim(filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS));
}

function sanitize_email($value) {
    return filter_var(trim($value), FILTER_SANITIZE_EMAIL);
}

function sanitize_int($value) {
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
}

function set_flash($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function display_flash() {
    if (!empty($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $type => $message) {
            printf('<div class="mb-4 rounded-md px-4 py-3 text-sm %s">%s</div>',
                $type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800',
                escape($message)
            );
        }
        unset($_SESSION['flash']);
    }
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function get_setting(PDO $pdo, $key) {
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = :key LIMIT 1');
    $stmt->execute([':key' => $key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : null;
}

function get_all_settings(PDO $pdo) {
    $stmt = $pdo->query('SELECT `key`, value FROM settings');
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['key']] = $row['value'];
    }
    return $settings;
}

function validate_image_upload(array $file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Image upload failed. Please try again.';
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return 'Image must be under 2MB.';
    }

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($fileInfo, $file['tmp_name']);
    finfo_close($fileInfo);

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES, true) || !in_array($extension, ALLOWED_IMAGE_EXTENSIONS, true)) {
        return 'Only JPG, PNG, and WEBP images are allowed.';
    }

    return true;
}

function upload_image(array $file) {
    $validation = validate_image_upload($file);
    if ($validation !== true) {
        return ['error' => $validation];
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid('prod_', true) . '.' . $extension;
    $destination = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['error' => 'Unable to save the uploaded file.'];
    }

    return ['path' => $filename];
}

function get_cart_token() {
    if (!empty($_COOKIE['cart_token'])) {
        return $_COOKIE['cart_token'];
    }

    $token = bin2hex(random_bytes(24));
    setcookie('cart_token', $token, [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    return $token;
}

function sync_cart_after_login(PDO $pdo, $userId) {
    $token = get_cart_token();
    $stmt = $pdo->prepare('SELECT id, product_id, quantity FROM cart WHERE session_token = :token');
    $stmt->execute([':token' => $token]);
    $sessionItems = $stmt->fetchAll();

    foreach ($sessionItems as $item) {
        $find = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id LIMIT 1');
        $find->execute([':user_id' => $userId, ':product_id' => $item['product_id']]);
        $existing = $find->fetch();
        if ($existing) {
            $update = $pdo->prepare('UPDATE cart SET quantity = :quantity, updated_at = NOW() WHERE id = :id');
            $update->execute([':quantity' => $existing['quantity'] + $item['quantity'], ':id' => $existing['id']]);
            $pdo->prepare('DELETE FROM cart WHERE id = :id')->execute([':id' => $item['id']]);
        } else {
            $pdo->prepare('UPDATE cart SET user_id = :user_id, session_token = NULL, updated_at = NOW() WHERE session_token = :token AND product_id = :product_id')
                ->execute([':user_id' => $userId, ':token' => $token, ':product_id' => $item['product_id']]);
        }
    }
}

function get_cart_items(PDO $pdo) {
    $token = get_cart_token();
    $userId = $_SESSION['user_id'] ?? null;

    if ($userId) {
        $stmt = $pdo->prepare('SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.stock, p.image
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
    } else {
        $stmt = $pdo->prepare('SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.stock, p.image
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.session_token = :token');
        $stmt->execute([':token' => $token]);
    }

    return $stmt->fetchAll();
}
