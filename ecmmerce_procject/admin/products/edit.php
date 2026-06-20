<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$productId = sanitize_int($_GET['id'] ?? 0);
if ($productId <= 0) {
    redirect(BASE_URL . '/admin/products/index.php');
}

$productStmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
$productStmt->execute([':id' => $productId]);
$product = $productStmt->fetch();
if (!$product) {
    redirect(BASE_URL . '/admin/products/index.php');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];
$name = $product['name'];
$categoryId = $product['category_id'];
$price = $product['price'];
$stock = $product['stock'];
$sku = $product['sku'];
$description = $product['description'];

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

    $imagePath = $product['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = upload_image($_FILES['image']);
        if (!empty($upload['error'])) {
            $errors[] = $upload['error'];
        } else {
            $imagePath = $upload['path'];
        }
    }

    if (empty($errors)) {
        $update = $pdo->prepare('UPDATE products SET category_id = :category_id, name = :name, sku = :sku, description = :description, price = :price, stock = :stock, image = :image, updated_at = NOW() WHERE id = :id');
        $update->execute([
            ':category_id' => $categoryId,
            ':name' => $name,
            ':sku' => $sku,
            ':description' => $description,
            ':price' => $price,
            ':stock' => $stock,
            ':image' => $imagePath,
            ':id' => $productId,
        ]);
        set_flash('success', 'Product updated successfully.');
        redirect(BASE_URL . '/admin/products/index.php');
    }
}
?>
<?php include __DIR__ . '/../header.php'; ?>
<div class="mx-auto max-w-3xl rounded-3xl bg-white p-8 shadow-sm">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Edit product</p>
            <h1 class="text-3xl font-semibold text-slate-900">Update product details</h1>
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
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <span class="text-sm font-medium text-slate-700">Current image</span>
                <div class="mt-2 rounded-3xl border border-slate-200 bg-slate-50 p-4">
                    <img src="<?php echo !empty($product['image']) ? UPLOAD_URL . escape($product['image']) : BASE_URL . '/assets/images/default-product.svg'; ?>" alt="Current product image" class="h-40 w-full object-cover rounded-3xl" />
                </div>
            </div>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Replace image</span>
                <input type="file" name="image" accept="image/*" class="mt-2 block w-full text-sm text-slate-700" />
            </label>
        </div>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Save changes</button>
    </form>
</div>
<?php include __DIR__ . '/../footer.php'; ?>