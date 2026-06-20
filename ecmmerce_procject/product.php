<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$productId = sanitize_int($_GET['id'] ?? 0);
if ($productId <= 0) {
    redirect(BASE_URL . '/products.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Unable to validate the add to cart request.');
    } else {
        $quantity = max(1, sanitize_int($_POST['quantity'] ?? 1));
        $stmt = $pdo->prepare('SELECT id, stock FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $productId]);
        $productRecord = $stmt->fetch();

        if (!$productRecord) {
            set_flash('error', 'Product not found.');
        } elseif ($quantity > $productRecord['stock']) {
            set_flash('error', 'Requested quantity is not available.');
        } else {
            $token = get_cart_token();
            $userId = $_SESSION['user_id'] ?? null;
            $stmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE product_id = :product_id AND ' . ($userId ? 'user_id = :user_id' : 'session_token = :token') . ' LIMIT 1');
            $stmt->execute($userId ? [':product_id' => $productId, ':user_id' => $userId] : [':product_id' => $productId, ':token' => $token]);
            $existing = $stmt->fetch();

            if ($existing) {
                $newQty = min($productRecord['stock'], $existing['quantity'] + $quantity);
                $updateStmt = $pdo->prepare('UPDATE cart SET quantity = :quantity, updated_at = NOW() WHERE id = :id');
                $updateStmt->execute([':quantity' => $newQty, ':id' => $existing['id']]);
            } else {
                $insertStmt = $pdo->prepare('INSERT INTO cart (user_id, session_token, product_id, quantity, created_at, updated_at) VALUES (:user_id, :token, :product_id, :quantity, NOW(), NOW())');
                $insertStmt->execute([
                    ':user_id' => $userId,
                    ':token' => $token,
                    ':product_id' => $productId,
                    ':quantity' => $quantity,
                ]);
            }
            set_flash('success', 'Product added to cart successfully.');
            redirect(BASE_URL . '/cart.php');
        }
    }
}

$stmt = $pdo->prepare('SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = :id LIMIT 1');
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();
if (!$product) {
    redirect(BASE_URL . '/products.php');
}
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="grid gap-8 lg:grid-cols-[1.2fr_0.8fr]">
    <div class="rounded-3xl bg-white p-6 shadow-sm lg:p-8">
        <img src="<?php echo !empty($product['image']) ? UPLOAD_URL . escape($product['image']) : BASE_URL . '/assets/images/default-product.svg'; ?>" alt="<?php echo escape($product['name']); ?>" class="w-full rounded-3xl object-cover shadow-sm" />
        <div class="mt-8">
            <p class="text-xs uppercase tracking-[0.28em] text-slate-500"><?php echo escape($product['category_name']); ?></p>
            <h1 class="mt-3 text-4xl font-semibold text-slate-900"><?php echo escape($product['name']); ?></h1>
            <p class="mt-3 text-2xl font-semibold text-slate-900">₦<?php echo number_format($product['price'], 2); ?></p> <!-- Updated display from USD to NGN -->
            <p class="mt-4 text-slate-600 leading-7"><?php echo nl2br(escape($product['description'])); ?></p>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <div class="rounded-3xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Available stock</p>
                    <p class="mt-2 text-lg font-semibold text-slate-900"><?php echo escape($product['stock']); ?></p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">SKU</p>
                    <p class="mt-2 text-lg font-semibold text-slate-900"><?php echo escape($product['sku']); ?></p>
                </div>
            </div>
        </div>
    </div>
    <aside class="rounded-3xl bg-white p-6 shadow-sm lg:p-8">
        <h2 class="text-xl font-semibold text-slate-900">Purchase details</h2>
        <form action="<?php echo BASE_URL; ?>/product.php?id=<?php echo escape($productId); ?>" method="post" class="mt-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Quantity</span>
                <input type="number" name="quantity" min="1" max="<?php echo escape($product['stock']); ?>" value="1" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
            </label>
            <button type="submit" class="w-full rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Add to Cart</button>
        </form>

        <div class="mt-8 rounded-3xl bg-slate-50 p-4 text-slate-700">
            <p class="text-sm">Secure checkout and verified inventory management.</p>
            <p class="mt-3 text-sm">Order items are stored safely and stock levels are updated automatically on checkout.</p>
        </div>
    </aside>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>