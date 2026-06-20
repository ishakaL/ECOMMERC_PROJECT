<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$stmt = $pdo->prepare('SELECT id, total_amount, status, created_at FROM orders WHERE user_id = :user_id ORDER BY created_at DESC');
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<section class="rounded-3xl bg-white p-8 shadow-sm sm:p-10">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">My account</p>
            <h1 class="mt-3 text-4xl font-semibold text-slate-900">Order history</h1>
        </div>
        <p class="text-sm text-slate-600">Signed in as <?php echo escape($_SESSION['user_email']); ?></p>
    </div>
    <div class="mt-8 overflow-x-auto rounded-3xl border border-slate-200 bg-slate-50 p-6">
        <?php if (empty($orders)): ?>
            <p class="text-sm text-slate-600">You have no past orders yet.</p>
        <?php else: ?>
            <table class="min-w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 text-slate-900">
                    <tr>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Placed</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="px-4 py-4 font-semibold text-slate-900">#<?php echo escape($order['id']); ?></td>
                            <td class="px-4 py-4"><?php echo escape(date('M j, Y', strtotime($order['created_at']))); ?></td>
                            <td class="px-4 py-4">₦<?php echo number_format($order['total_amount'], 2); ?></td> <!-- Updated display from USD to NGN -->
                            <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"><?php echo escape($order['status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>