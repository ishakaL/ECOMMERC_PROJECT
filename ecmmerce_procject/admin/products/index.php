<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $deleteId = sanitize_int($_POST['delete_id']);
        if ($deleteId > 0) {
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
            $stmt->execute([':id' => $deleteId]);
            set_flash('success', 'Product deleted successfully.');
            redirect(BASE_URL . '/admin/products/index.php');
        }
    } else {
        set_flash('error', 'Invalid delete request.');
        redirect(BASE_URL . '/admin/products/index.php');
    }
}

$products = $pdo->query('SELECT p.id, p.name, p.price, p.stock, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC')->fetchAll();
?>
<?php include __DIR__ . '/../header.php'; ?>
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Products</p>
            <h1 class="text-3xl font-semibold text-slate-900">Manage products</h1>
        </div>
        <a href="<?php echo BASE_URL; ?>/admin/products/add.php" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Add product</a>
    </div>
    <div class="overflow-x-auto rounded-3xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-left text-sm text-slate-600">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-900">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Price</th>
                    <th class="px-4 py-3">Stock</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td class="px-4 py-4 font-medium text-slate-900"><?php echo escape($product['name']); ?></td>
                        <td class="px-4 py-4"><?php echo escape($product['category_name']); ?></td>
                        <td class="px-4 py-4">₦<?php echo number_format($product['price'], 2); ?></td> <!-- Updated display from USD to NGN -->
                        <td class="px-4 py-4"><?php echo escape($product['stock']); ?></td>
                        <td class="px-4 py-4 space-x-2">
                            <a href="<?php echo BASE_URL; ?>/admin/products/edit.php?id=<?php echo escape($product['id']); ?>" class="rounded-full border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Edit</a>
                            <form method="post" class="inline-block" onsubmit="return confirm('Delete this product?');">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="delete_id" value="<?php echo escape($product['id']); ?>">
                                <button type="submit" class="rounded-full bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>