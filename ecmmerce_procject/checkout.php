<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$cartItems = get_cart_items($pdo);
if (empty($cartItems)) {
    set_flash('error', 'Your cart is empty. Add items before checkout.');
    redirect(BASE_URL . '/cart.php');
}

$errors = [];
$name = '';
$email = '';
$phone = '';
$address = '';
$city = '';
$postalCode = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid checkout attempt.';
    }

    $name = sanitize_text($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $phone = sanitize_text($_POST['phone'] ?? '');
    $address = sanitize_text($_POST['address'] ?? '');
    $city = sanitize_text($_POST['city'] ?? '');
    $postalCode = sanitize_text($_POST['postal_code'] ?? '');

    if ($name === '') {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if ($address === '') {
        $errors[] = 'Shipping address is required.';
    }
    if ($city === '') {
        $errors[] = 'City is required.';
    }
    if ($postalCode === '') {
        $errors[] = 'Postal code is required.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $userId = $_SESSION['user_id'] ?? null;
            $subtotal = array_reduce($cartItems, fn($sum, $item) => $sum + ($item['price'] * $item['quantity']), 0.0);

            $stmt = $pdo->prepare('INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, shipping_address, city, postal_code, total_amount, status, created_at, updated_at) VALUES (:user_id, :name, :email, :phone, :address, :city, :postal_code, :total_amount, :status, NOW(), NOW())');
            $stmt->execute([
                ':user_id' => $userId,
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':address' => $address,
                ':city' => $city,
                ':postal_code' => $postalCode,
                ':total_amount' => $subtotal,
                ':status' => 'Pending',
            ]);

            $orderId = $pdo->lastInsertId();
            foreach ($cartItems as $item) {
                $stmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price, created_at, updated_at) VALUES (:order_id, :product_id, :quantity, :unit_price, NOW(), NOW())');
                $stmt->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':unit_price' => $item['price'],
                ]);
                $pdo->prepare('UPDATE products SET stock = stock - :quantity, updated_at = NOW() WHERE id = :product_id')
                    ->execute([':quantity' => $item['quantity'], ':product_id' => $item['product_id']]);
            }

            $token = get_cart_token();
            if (!empty($_SESSION['user_id'])) {
                $delete = $pdo->prepare('DELETE FROM cart WHERE user_id = :user_id');
                $delete->execute([':user_id' => $_SESSION['user_id']]);
            } else {
                $delete = $pdo->prepare('DELETE FROM cart WHERE session_token = :token');
                $delete->execute([':token' => $token]);
            }

            $pdo->commit();
            set_flash('success', 'Your order has been placed successfully.');
            redirect(BASE_URL . '/index.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Checkout failed: ' . $e->getMessage());
            $errors[] = 'An error occurred while placing your order. Please try again.';
        }
    }
}

$total = array_reduce($cartItems, fn($sum, $item) => $sum + ($item['price'] * $item['quantity']), 0.0);
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="rounded-3xl bg-white p-8 shadow-sm sm:p-10">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Checkout</p>
            <h1 class="mt-3 text-4xl font-semibold text-slate-900">Complete your order</h1>
        </div>
        <div class="text-sm text-slate-600">Order total: <span class="font-semibold text-slate-900">₦<?php echo number_format($total, 2); ?></span></div> <!-- Updated display from USD to NGN -->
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
    <div class="mt-8 grid gap-8 xl:grid-cols-[2fr_1fr]">
        <form method="post" class="space-y-6 rounded-3xl border border-slate-200 bg-slate-50 p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <h2 class="text-xl font-semibold text-slate-900">Shipping information</h2>
            <div class="grid gap-6 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Full name</span>
                    <input type="text" name="name" value="<?php echo escape($name); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-white px-4 py-3 focus:border-slate-400 focus:outline-none" required>
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Email</span>
                    <input type="email" name="email" value="<?php echo escape($email); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-white px-4 py-3 focus:border-slate-400 focus:outline-none" required>
                </label>
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Phone</span>
                    <input type="text" name="phone" value="<?php echo escape($phone); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-white px-4 py-3 focus:border-slate-400 focus:outline-none">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Postal code</span>
                    <input type="text" name="postal_code" value="<?php echo escape($postalCode); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-white px-4 py-3 focus:border-slate-400 focus:outline-none" required>
                </label>
            </div>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Shipping address</span>
                <textarea name="address" rows="4" class="mt-2 w-full rounded-3xl border border-slate-200 bg-white px-4 py-3 focus:border-slate-400 focus:outline-none" required><?php echo escape($address); ?></textarea>
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">City</span>
                <input type="text" name="city" value="<?php echo escape($city); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-white px-4 py-3 focus:border-slate-400 focus:outline-none" required>
            </label>
            <button type="submit" class="w-full rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Place order</button>
        </form>
        <aside class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold text-slate-900">Order summary</h2>
            <div class="mt-6 space-y-4">
                <?php foreach ($cartItems as $item): ?>
                    <div class="flex items-center justify-between gap-4 rounded-3xl border border-slate-200 bg-slate-50 p-4">
                        <div>
                            <p class="text-sm font-semibold text-slate-900"><?php echo escape($item['name']); ?></p>
                            <p class="text-xs text-slate-500">Qty <?php echo escape($item['quantity']); ?></p>
                        </div>
                        <p class="text-sm font-semibold text-slate-900">₦<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p> <!-- Updated display from USD to NGN -->
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-6 rounded-3xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                <div class="flex items-center justify-between py-2">
                    <span>Subtotal</span>
                    <span>₦<?php echo number_format($total, 2); ?></span> <!-- Updated display from USD to NGN -->
                </div>
                <div class="flex items-center justify-between py-2">
                    <span>Shipping</span>
                    <span>Calculated later</span>
                </div>
                <div class="mt-4 flex items-center justify-between border-t border-slate-200 pt-4 text-base font-semibold text-slate-900">
                    <span>Estimated total</span>
                    <span>₦<?php echo number_format($total, 2); ?></span> <!-- Updated display from USD to NGN -->
                </div>
            </div>
        </aside>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>