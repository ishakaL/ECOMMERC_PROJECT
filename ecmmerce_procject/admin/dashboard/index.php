<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$totalProducts = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalOrders = $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$revenue = $pdo->query('SELECT IFNULL(SUM(total_amount), 0) FROM orders')->fetchColumn();
$recentOrders = $pdo->query('SELECT id, customer_name, total_amount, status, created_at FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll();
?>
<?php include __DIR__ . '/../header.php'; ?>
<div class="grid gap-6 xl:grid-cols-3">
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Products</p>
        <p class="mt-4 text-4xl font-semibold text-slate-900"><?php echo escape($totalProducts); ?></p>
        <p class="mt-2 text-sm text-slate-500">Active inventory items.</p>
    </div>
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Orders</p>
        <p class="mt-4 text-4xl font-semibold text-slate-900"><?php echo escape($totalOrders); ?></p>
        <p class="mt-2 text-sm text-slate-500">Total orders received.</p>
    </div>
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Revenue</p>
        <p class="mt-4 text-4xl font-semibold text-slate-900">₦<?php echo number_format($revenue, 2); ?></p> <!-- Updated display from USD to NGN -->
        <p class="mt-2 text-sm text-slate-500">Gross revenue from sales.</p>
    </div>
</div>
<section class="mt-8 rounded-3xl bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Recent activity</p>
            <h2 class="mt-2 text-2xl font-semibold text-slate-900">Recent orders</h2>
        </div>
        <a href="<?php echo BASE_URL; ?>/admin/orders/index.php" class="text-sm font-medium text-slate-700 hover:text-slate-900">View all orders</a>
    </div>
    <div class="mt-6 overflow-x-auto">
        <table class="min-w-full text-left text-sm text-slate-600">
            <thead class="border-b border-slate-200 text-slate-900">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach ($recentOrders as $order): ?>
                    <tr>
                        <td class="px-4 py-4 font-semibold text-slate-900">#<?php echo escape($order['id']); ?></td>
                        <td class="px-4 py-4"><?php echo escape($order['customer_name']); ?></td>
                        <td class="px-4 py-4">₦<?php echo number_format($order['total_amount'], 2); ?></td> <!-- Updated display from USD to NGN -->
                        <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"><?php echo escape($order['status']); ?></span></td>
                        <td class="px-4 py-4"><?php echo escape(date('M j, Y', strtotime($order['created_at']))); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../footer.php'; ?>