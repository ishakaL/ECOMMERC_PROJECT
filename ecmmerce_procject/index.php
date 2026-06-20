<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$settings = get_all_settings($pdo);
$businessName = $settings['business_name'] ?? 'Ecommerce Shop';
$heroMessage = $settings['hero_message'] ?? 'Premium products for your business';
$productsStmt = $pdo->query('SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.stock > 0 ORDER BY p.created_at DESC LIMIT 6');
$featuredProducts = $productsStmt->fetchAll();
$categoriesStmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
$categories = $categoriesStmt->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="grid gap-10 lg:grid-cols-[1.2fr_0.8fr]">
    <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-700 p-8 text-white shadow-xl sm:p-10">
        <p class="text-sm uppercase tracking-[0.32em] text-slate-300">Trusted online store</p>
        <h1 class="mt-6 text-4xl font-semibold sm:text-5xl"><?php echo escape($heroMessage); ?></h1>
        <p class="mt-6 max-w-2xl text-slate-200">Shop with confidence and enjoy responsive, secure checkout for fashion, electronics, books, pharmacy essentials, and more.</p>
        <div class="mt-8 flex flex-col gap-4 sm:flex-row">
            <a href="<?php echo BASE_URL; ?>/products.php" class="inline-flex items-center justify-center rounded-full bg-white px-6 py-3 text-sm font-semibold text-slate-900 shadow hover:bg-slate-100">Browse Collection</a>
            <a href="<?php echo BASE_URL; ?>/contact.php" class="inline-flex items-center justify-center rounded-full border border-white/20 px-6 py-3 text-sm font-semibold text-white hover:bg-white/10">Contact Sales</a>
        </div>
    </div>
    <div class="grid gap-6">
        <div class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold text-slate-900">Shop by category</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <?php foreach ($categories as $category): ?>
                    <a href="<?php echo BASE_URL; ?>/products.php?category=<?php echo escape($category['id']); ?>" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm font-medium text-slate-700 hover:border-slate-300 hover:bg-slate-100"><?php echo escape($category['name']); ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold text-slate-900">Latest offers</h2>
            <div class="mt-4 space-y-4 text-sm text-slate-600">
                <p>• Fast shipping across all regions.</p>
                <p>• Secure checkout with protected payment details.</p>
                <p>• Low stock alerts for popular products.</p>
            </div>
        </div>
    </div>
</section>
<section class="mt-12">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Featured collection</p>
            <h2 class="mt-2 text-3xl font-semibold text-slate-900">Top picks for your business</h2>
        </div>
        <a href="<?php echo BASE_URL; ?>/products.php" class="text-sm font-medium text-slate-700 hover:text-slate-900">View all products</a>
    </div>
    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($featuredProducts as $product): ?>
            <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <img src="<?php echo !empty($product['image']) ? UPLOAD_URL . escape($product['image']) : BASE_URL . '/assets/images/default-product.svg'; ?>" alt="<?php echo escape($product['name']); ?>" class="h-64 w-full object-cover" />
                <div class="p-6">
                    <p class="text-xs uppercase tracking-[0.28em] text-slate-500"><?php echo escape($product['category_name']); ?></p>
                    <h3 class="mt-3 text-xl font-semibold text-slate-900"><?php echo escape($product['name']); ?></h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600"><?php echo escape(substr($product['description'], 0, 100)); ?>...</p>
                    <div class="mt-4 flex items-center justify-between">
                        <span class="text-lg font-semibold text-slate-900">₦<?php echo number_format($product['price'], 2); ?></span> <!-- Updated display from USD to NGN -->
                        <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo escape($product['id']); ?>" class="text-sm font-semibold text-slate-700 hover:text-slate-900">View</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>