<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Unable to validate your request.';
    } else {
        $action = $_POST['action'] ?? '';
        $cartId = sanitize_int($_POST['cart_id'] ?? 0);

        if ($cartId <= 0) {
            $errors[] = 'Invalid cart item.';
        } else {
            $token = get_cart_token();
            $userId = $_SESSION['user_id'] ?? null;
            $query = 'SELECT id, quantity, product_id FROM cart WHERE id = :id AND ' . ($userId ? 'user_id = :user_id' : 'session_token = :token');
            $params = [':id' => $cartId];
            if ($userId) {
                $params[':user_id'] = $userId;
            } else {
                $params[':token'] = $token;
            }
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $cartItem = $stmt->fetch();

            if (!$cartItem) {
                $errors[] = 'Cart item not found.';
            } else {
                if ($action === 'update') {
                    $quantity = max(1, sanitize_int($_POST['quantity'] ?? 1));
                    $productStmt = $pdo->prepare('SELECT stock FROM products WHERE id = :id LIMIT 1');
                    $productStmt->execute([':id' => $cartItem['product_id']]);
                    $product = $productStmt->fetch();

                    if (!$product) {
                        $errors[] = 'Product no longer exists.';
                    } elseif ($quantity > $product['stock']) {
                        $errors[] = 'Quantity exceeds available stock.';
                    } else {
                        $update = $pdo->prepare('UPDATE cart SET quantity = :quantity, updated_at = NOW() WHERE id = :id');
                        $update->execute([':quantity' => $quantity, ':id' => $cartId]);
                        set_flash('success', 'Cart updated successfully.');
                        redirect(BASE_URL . '/cart.php');
                    }
                } elseif ($action === 'remove') {
                    $delete = $pdo->prepare('DELETE FROM cart WHERE id = :id');
                    $delete->execute([':id' => $cartId]);
                    set_flash('success', 'Item removed from cart.');
                    redirect(BASE_URL . '/cart.php');
                }
            }
        }
    }
}

$cartItems = get_cart_items($pdo);
$total = array_reduce($cartItems, fn($sum, $item) => $sum + ($item['price'] * $item['quantity']), 0.0);
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="rounded-3xl bg-white p-8 shadow-sm sm:p-10">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Shopping cart</p>
            <h1 class="mt-3 text-4xl font-semibold text-slate-900">Review your items</h1>
        </div>
        <a href="<?php echo BASE_URL; ?>/products.php" class="text-sm font-medium text-slate-700 hover:text-slate-900">Continue shopping</a>
    </div>
    <?php if (!empty($errors)): ?>
        <div class="mt-6 rounded-3xl bg-rose-50 p-5 text-sm text-rose-700">
            <ul class="list-disc space-y-1 pl-5">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo escape($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</section>
<section class="mt-8 grid gap-6 xl:grid-cols-[2fr_1fr]">
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <?php if (empty($cartItems)): ?>
            <div class="rounded-3xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-slate-600">
                Your cart is empty. <a href="<?php echo BASE_URL; ?>/products.php" class="font-semibold text-slate-900 hover:text-slate-700">Browse products</a>.
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($cartItems as $item): ?>
                    <div class="grid gap-4 rounded-3xl border border-slate-200 p-4 sm:grid-cols-[120px_1fr_150px]">
                        <img src="<?php echo !empty($item['image']) ? UPLOAD_URL . escape($item['image']) : BASE_URL . '/assets/images/default-product.svg'; ?>" alt="<?php echo escape($item['name']); ?>" class="h-28 w-full rounded-3xl object-cover" />
                        <div class="space-y-2">
                            <h2 class="text-lg font-semibold text-slate-900"><?php echo escape($item['name']); ?></h2>
                            <p class="text-sm text-slate-500">Unit price: ₦<?php echo number_format($item['price'], 2); ?></p> <!-- Updated display from USD to NGN -->
                            <p class="text-sm text-slate-500">Stock: <?php echo escape($item['stock']); ?></p>
                        </div>
                        <div class="space-y-3">
                            <form method="post" class="grid gap-3">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="cart_id" value="<?php echo escape($item['id']); ?>">
                                <input type="hidden" name="action" value="update">
                                <label class="block text-sm font-medium text-slate-700">Quantity</label>
                                <input type="number" name="quantity" min="1" max="<?php echo escape($item['stock']); ?>" value="<?php echo escape($item['quantity']); ?>" class="w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-slate-400 focus:outline-none">
                                <button type="submit" class="w-full rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Update</button>
                            </form>
                            <form method="post" class="grid gap-2">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="cart_id" value="<?php echo escape($item['id']); ?>">
                                <input type="hidden" name="action" value="remove">
                                <button type="submit" class="w-full rounded-full bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Remove</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <aside class="rounded-3xl bg-white p-6 shadow-sm">
        <h2 class="text-xl font-semibold text-slate-900">Order summary</h2>
        <div class="mt-4 space-y-3 rounded-3xl border border-slate-200 bg-slate-50 p-5">
            <div class="flex items-center justify-between text-sm text-slate-600">
                <span>Subtotal</span>
                <span>₦<?php echo number_format($total, 2); ?></span> <!-- Updated display from USD to NGN -->
            </div>
            <div class="flex items-center justify-between text-sm text-slate-600">
                <span>Shipping</span>
                <span>Calculated at checkout</span>
            </div>
            <div class="flex items-center justify-between border-t border-slate-200 pt-4 text-lg font-semibold text-slate-900">
                <span>Total</span>
                <span>₦<?php echo number_format($total, 2); ?></span> <!-- Updated display from USD to NGN -->
            </div>
        </div>
        <a href="<?php echo BASE_URL; ?>/checkout.php" class="mt-6 inline-flex w-full items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Proceed to Checkout</a>
    </aside>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>