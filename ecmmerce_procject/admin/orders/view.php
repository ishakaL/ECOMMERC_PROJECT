<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$orderId = sanitize_int($_GET['id'] ?? 0);
if ($orderId <= 0) {
    redirect(BASE_URL . '/admin/orders/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid order update.');
        redirect(BASE_URL . '/admin/orders/view.php?id=' . $orderId);
    }
    $status = sanitize_text($_POST['status'] ?? 'Pending');
    $allowed = ['Pending', 'Processing', 'Shipped', 'Completed', 'Cancelled'];
    if (!in_array($status, $allowed, true)) {
        $status = 'Pending';
    }
    $stmt = $pdo->prepare('UPDATE orders SET status = :status, updated_at = NOW() WHERE id = :id');
    $stmt->execute([':status' => $status, ':id' => $orderId]);
    set_flash('success', 'Order status updated.');
    redirect(BASE_URL . '/admin/orders/view.php?id=' . $orderId);
}

$orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
$orderStmt->execute([':id' => $orderId]);
$order = $orderStmt->fetch();
if (!$order) {
    redirect(BASE_URL . '/admin/orders/index.php');
}

$itemsStmt = $pdo->prepare('SELECT oi.quantity, oi.unit_price, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = :order_id');
$itemsStmt->execute([':order_id' => $orderId]);
$items = $itemsStmt->fetchAll();
?>
<?php include __DIR__ . '/../header.php'; ?>
<div class="mx-auto max-w-4xl space-y-6">
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Order #<?php echo escape($order['id']); ?></p>
                <h1 class="text-3xl font-semibold text-slate-900">Order details</h1>
            </div>
            <form method="post" class="grid gap-3 sm:w-72">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Status</span>
                    <select name="status" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required>
                        <?php foreach (['Pending', 'Processing', 'Shipped', 'Completed', 'Cancelled'] as $statusOption): ?>
                            <option value="<?php echo escape($statusOption); ?>" <?php echo $order['status'] === $statusOption ? 'selected' : ''; ?>><?php echo escape($statusOption); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Update status</button>
            </form>
        </div>
    </div>
    <div class="grid gap-6 lg:grid-cols-[1.4fr_0.6fr]">
        <div class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold text-slate-900">Customer details</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-sm text-slate-500">Name</p>
                    <p class="mt-2 font-medium text-slate-900"><?php echo escape($order['customer_name']); ?></p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Email</p>
                    <p class="mt-2 font-medium text-slate-900"><?php echo escape($order['customer_email']); ?></p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Phone</p>
                    <p class="mt-2 font-medium text-slate-900"><?php echo escape($order['customer_phone']); ?></p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Created</p>
                    <p class="mt-2 font-medium text-slate-900"><?php echo escape(date('M j, Y H:i', strtotime($order['created_at']))); ?></p>
                </div>
            </div>
            <div class="mt-6 rounded-3xl border border-slate-200 bg-slate-50 p-5">
                <p class="text-sm text-slate-500">Shipping address</p>
                <p class="mt-2 text-slate-900"><?php echo nl2br(escape($order['shipping_address'])); ?></p>
                <p class="mt-3 text-sm text-slate-500">City</p>
                <p class="text-slate-900"><?php echo escape($order['city']); ?></p>
                <p class="mt-3 text-sm text-slate-500">Postal code</p>
                <p class="text-slate-900"><?php echo escape($order['postal_code']); ?></p>
            </div>
        </div>
        <aside class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold text-slate-900">Order summary</h2>
            <div class="mt-4 space-y-4">
                <?php foreach ($items as $item): ?>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 p-4">
                        <p class="font-medium text-slate-900"><?php echo escape($item['name']); ?></p>
                        <p class="mt-2 text-sm text-slate-600">Qty <?php echo escape($item['quantity']); ?> × ₦<?php echo number_format($item['unit_price'], 2); ?></p> <!-- Updated display from USD to NGN -->
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-6 rounded-3xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                <div class="flex items-center justify-between py-2"><span>Total</span><span class="font-semibold text-slate-900">₦<?php echo number_format($order['total_amount'], 2); ?></span></div> <!-- Updated display from USD to NGN -->
                <div class="flex items-center justify-between py-2"><span>Status</span><span><?php echo escape($order['status']); ?></span></div>
            </div>
        </aside>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>