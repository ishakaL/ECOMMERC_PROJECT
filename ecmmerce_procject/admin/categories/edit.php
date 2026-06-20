<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$categoryId = sanitize_int($_GET['id'] ?? 0);
if ($categoryId <= 0) {
    redirect(BASE_URL . '/admin/categories/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $categoryId]);
$category = $stmt->fetch();
if (!$category) {
    redirect(BASE_URL . '/admin/categories/index.php');
}

$errors = [];
$name = $category['name'];
$description = $category['description'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    }

    $name = sanitize_text($_POST['name'] ?? '');
    $description = sanitize_text($_POST['description'] ?? '');

    if ($name === '') {
        $errors[] = 'Category name is required.';
    }

    if (empty($errors)) {
        $update = $pdo->prepare('UPDATE categories SET name = :name, description = :description, updated_at = NOW() WHERE id = :id');
        $update->execute([':name' => $name, ':description' => $description, ':id' => $categoryId]);
        set_flash('success', 'Category updated successfully.');
        redirect(BASE_URL . '/admin/categories/index.php');
    }
}
?>
<?php include __DIR__ . '/../header.php'; ?>
<div class="mx-auto max-w-3xl rounded-3xl bg-white p-8 shadow-sm">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Edit category</p>
            <h1 class="text-3xl font-semibold text-slate-900">Update category information</h1>
        </div>
        <a href="<?php echo BASE_URL; ?>/admin/categories/index.php" class="rounded-full border border-slate-300 px-5 py-3 text-sm text-slate-700 hover:bg-slate-100">Back to list</a>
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
    <form method="post" class="mt-8 grid gap-6">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Category name</span>
            <input type="text" name="name" value="<?php echo escape($name); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required>
        </label>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Description</span>
            <textarea name="description" rows="4" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3"><?php echo escape($description); ?></textarea>
        </label>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Save changes</button>
    </form>
</div>
<?php include __DIR__ . '/../footer.php'; ?>