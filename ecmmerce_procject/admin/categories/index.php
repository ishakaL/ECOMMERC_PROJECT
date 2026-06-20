<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $deleteId = sanitize_int($_POST['delete_id']);
        if ($deleteId > 0) {
            $pdo->prepare('DELETE FROM categories WHERE id = :id')->execute([':id' => $deleteId]);
            set_flash('success', 'Category deleted successfully.');
            redirect(BASE_URL . '/admin/categories/index.php');
        }
    } else {
        set_flash('error', 'Invalid delete request.');
        redirect(BASE_URL . '/admin/categories/index.php');
    }
}

$categories = $pdo->query('SELECT id, name, description FROM categories ORDER BY name')->fetchAll();
?>
<?php include __DIR__ . '/../header.php'; ?>
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Categories</p>
            <h1 class="text-3xl font-semibold text-slate-900">Manage categories</h1>
        </div>
        <a href="<?php echo BASE_URL; ?>/admin/categories/add.php" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Add category</a>
    </div>
    <div class="overflow-x-auto rounded-3xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-left text-sm text-slate-600">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-900">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Description</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td class="px-4 py-4 font-medium text-slate-900"><?php echo escape($category['name']); ?></td>
                        <td class="px-4 py-4"><?php echo escape($category['description']); ?></td>
                        <td class="px-4 py-4 space-x-2">
                            <a href="<?php echo BASE_URL; ?>/admin/categories/edit.php?id=<?php echo escape($category['id']); ?>" class="rounded-full border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Edit</a>
                            <form method="post" class="inline-block" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="delete_id" value="<?php echo escape($category['id']); ?>">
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