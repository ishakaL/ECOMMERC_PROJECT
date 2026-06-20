<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$orders = $pdo->query('SELECT id, customer_name, customer_email, total_amount, status, created_at FROM orders ORDER BY created_at DESC')->fetchAll();
?>
<?php include __DIR__ . '/../header.php'; ?>
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Orders</p>
            <h1 class="text-3xl font-semibold text-slate-900">View and manage orders</h1>
        </div>
    </div>
    <div class="overflow-x-auto rounded-3xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-left text-sm text-slate-600">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-900">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Created</th>
                    <th class="px-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="px-4 py-4 font-medium text-slate-900">#<?php echo escape($order['id']); ?></td>
                        <td class="px-4 py-4"><?php echo escape($order['customer_name']); ?><br><span class="text-xs text-slate-500"><?php echo escape($order['customer_email']); ?></span></td>
                        <td class="px-4 py-4">₦<?php echo number_format($order['total_amount'], 2); ?></td> <!-- Updated display from USD to NGN -->
                        <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"><?php echo escape($order['status']); ?></span></td>
                        <td class="px-4 py-4"><?php echo escape(date('M j, Y', strtotime($order['created_at']))); ?></td>
                        <td class="px-4 py-4"><a href="<?php echo BASE_URL; ?>/admin/orders/view.php?id=<?php echo escape($order['id']); ?>" class="rounded-full border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">View</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>