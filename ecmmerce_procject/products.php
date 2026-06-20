<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$search = sanitize_text($_GET['search'] ?? '');
$categoryId = sanitize_int($_GET['category'] ?? 0);
$query = 'SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.stock > 0';
$params = [];

if ($categoryId > 0) {
    $query .= ' AND p.category_id = :category_id';
    $params[':category_id'] = $categoryId;
}
if ($search !== '') {
    $query .= ' AND (p.name LIKE :search_name OR p.description LIKE :search_description)';
    $params[':search_name'] = '%' . $search . '%';
    $params[':search_description'] = '%' . $search . '%';
}
$query .= ' ORDER BY p.created_at DESC';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="rounded-3xl bg-white p-8 shadow-sm sm:p-10">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Shop</p>
            <h1 class="mt-3 text-4xl font-semibold text-slate-900">Browse our inventory</h1>
        </div>
        <form method="get" action="<?php echo BASE_URL; ?>/products.php" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <label class="block w-full sm:w-auto">
                <span class="sr-only">Search</span>
                <input type="text" name="search" value="<?php echo escape($search); ?>" placeholder="Search products" class="w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-slate-400 focus:outline-none sm:w-80">
            </label>
            <label class="block w-full sm:w-auto">
                <select name="category" class="w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-slate-400 focus:outline-none sm:w-56">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo escape($category['id']); ?>" <?php echo $categoryId === $category['id'] ? 'selected' : ''; ?>><?php echo escape($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
        </form>
    </div>
</section>
<section class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    <?php if (empty($products)): ?>
        <div class="rounded-3xl bg-white p-8 shadow-sm text-center text-slate-600">No products match your search.</div>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
            <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <img src="<?php echo !empty($product['image']) ? UPLOAD_URL . escape($product['image']) : BASE_URL . '/assets/images/default-product.svg'; ?>" alt="<?php echo escape($product['name']); ?>" class="h-64 w-full object-cover" />
                <div class="p-6">
                    <p class="text-xs uppercase tracking-[0.28em] text-slate-500"><?php echo escape($product['category_name']); ?></p>
                    <h2 class="mt-3 text-xl font-semibold text-slate-900"><?php echo escape($product['name']); ?></h2>
                    <p class="mt-3 text-sm leading-6 text-slate-600"><?php echo escape(substr($product['description'], 0, 120)); ?>...</p>
                    <div class="mt-6 flex items-center justify-between gap-4">
                        <span class="text-lg font-semibold text-slate-900">₦<?php echo number_format($product['price'], 2); ?></span> <!-- Updated display from USD to NGN -->
                        <div class="flex items-center gap-3">
                            <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo escape($product['id']); ?>" class="rounded-full bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">View</a>

                            <!-- CART FIX START: Add to cart form on product card -->
                            <form class="add-to-cart-form" data-product-id="<?php echo escape($product['id']); ?>" method="post" action="<?php echo BASE_URL; ?>/add_to_cart.php">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="product_id" value="<?php echo escape($product['id']); ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Add to Cart</button>
                            </form>
                            <!-- CART FIX END -->
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>