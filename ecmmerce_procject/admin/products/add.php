<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];
$name = '';
$categoryId = 0;
$price = '';
$stock = '';
$sku = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    }

    $name = sanitize_text($_POST['name'] ?? '');
    $categoryId = sanitize_int($_POST['category_id'] ?? 0);
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
    $stock = sanitize_int($_POST['stock'] ?? 0);
    $sku = sanitize_text($_POST['sku'] ?? '');
    $description = sanitize_text($_POST['description'] ?? '');

    if ($name === '') {
        $errors[] = 'Product name is required.';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Please select a category.';
    }
    if ($price === false || $price <= 0) {
        $errors[] = 'Enter a valid price.';
    }
    if ($stock < 0) {
        $errors[] = 'Stock cannot be negative.';
    }
    if ($sku === '') {
        $errors[] = 'SKU is required.';
    }
    if ($description === '') {
        $errors[] = 'Please provide a product description.';
    }

    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = upload_image($_FILES['image']);
        if (!empty($upload['error'])) {
            $errors[] = $upload['error'];
        } else {
            $imagePath = $upload['path'];
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO products (category_id, name, sku, description, price, stock, image, created_at, updated_at) VALUES (:category_id, :name, :sku, :description, :price, :stock, :image, NOW(), NOW())');
        $stmt->execute([
            ':category_id' => $categoryId,
            ':name' => $name,
            ':sku' => $sku,
            ':description' => $description,
            ':price' => $price,
            ':stock' => $stock,
            ':image' => $imagePath,
        ]);
        set_flash('success', 'Product added successfully.');
        redirect(BASE_URL . '/admin/products/index.php');
    }
}
?>
<?php include __DIR__ . '/../header.php'; ?>
<div class="mx-auto max-w-3xl rounded-3xl bg-white p-8 shadow-sm">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Add product</p>
            <h1 class="text-3xl font-semibold text-slate-900">Create a new product</h1>
        </div>
        <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="rounded-full border border-slate-300 px-5 py-3 text-sm text-slate-700 hover:bg-slate-100">Back to list</a>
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
    <form method="post" enctype="multipart/form-data" class="mt-8 grid gap-6">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Product name</span>
            <input type="text" name="name" value="<?php echo escape($name); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required>
        </label>
        <div class="grid gap-6 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Category</span>
                <select name="category_id" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required>
                    <option value="0">Choose category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo escape($category['id']); ?>" <?php echo $categoryId === $category['id'] ? 'selected' : ''; ?>><?php echo escape($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Price</span>
                <input type="number" min="0" step="0.01" name="price" value="<?php echo escape($price); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required>
            </label>
        </div>
        <div class="grid gap-6 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Stock</span>
                <input type="number" min="0" name="stock" value="<?php echo escape($stock); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required>
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">SKU</span>
                <input type="text" name="sku" value="<?php echo escape($sku); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required>
            </label>
        </div>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Description</span>
            <textarea name="description" rows="4" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required><?php echo escape($description); ?></textarea>
        </label>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Product image</span>
            <input type="file" name="image" accept="image/*" class="mt-2 block w-full text-sm text-slate-700" />
        </label>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Save product</button>
    </form>
</div>
<?php include __DIR__ . '/../footer.php'; ?>