<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
$settings = get_all_settings($pdo);
$businessName = $settings['business_name'] ?? 'Ecommerce Shop';

// CART FIX START
// Calculate current cart item count (sum of quantities) for badge display.
$cartItemsForHeader = get_cart_items($pdo);
$cartCount = array_sum(array_column($cartItemsForHeader, 'quantity')) ?: 0;
// CART FIX END
$logoUrl = $settings['logo'] ? UPLOAD_URL . $settings['logo'] : BASE_URL . '/assets/images/default-logo.svg';
$themeColor = $settings['theme_color'] ?? 'bg-slate-900';
$navItems = [
    ['label' => 'Home', 'url' => BASE_URL . '/index.php'],
    ['label' => 'Shop', 'url' => BASE_URL . '/products.php'],
    ['label' => 'About', 'url' => BASE_URL . '/about.php'],
    ['label' => 'Contact', 'url' => BASE_URL . '/contact.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($businessName); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/styles.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
<header class="border-b border-slate-200 bg-white shadow-sm">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
        <a href="<?php echo BASE_URL; ?>/index.php" class="flex items-center gap-3">
            <img src="<?php echo escape($logoUrl); ?>" alt="Logo" class="h-10 w-10 rounded-lg object-cover" />
            <div>
                <p class="text-lg font-semibold text-slate-900"><?php echo escape($businessName); ?></p>
                <p class="text-sm text-slate-500">Fast, secure online shopping</p>
            </div>
        </a>
        <nav class="hidden items-center gap-6 md:flex">
            <?php foreach ($navItems as $item): ?>
                <a href="<?php echo escape($item['url']); ?>" class="text-sm font-medium text-slate-700 hover:text-slate-900"><?php echo escape($item['label']); ?></a>
            <?php endforeach; ?>
            <!-- Cart icon and count (visible to guests and users) -->
            <a href="<?php echo BASE_URL; ?>/cart.php" class="text-sm font-medium text-slate-700 hover:text-slate-900 flex items-center gap-2">
                <span class="text-lg">🛒</span>
                <span id="cartCount" class="inline-block rounded-full bg-rose-600 px-2 py-0.5 text-xs font-semibold text-white"><?php echo (int)$cartCount; ?></span>
            </a>

            <?php if (is_user_logged_in()): ?>
                <a href="<?php echo BASE_URL; ?>/logout.php" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Logout</a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/login.php" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Login</a>
            <?php endif; ?>
        </nav>
        <button id="menuToggle" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-700 hover:bg-slate-50 md:hidden">
            Menu
        </button>
    </div>
    <div id="mobileMenu" class="hidden border-t border-slate-200 bg-white px-4 py-4 md:hidden">
        <div class="space-y-3">
            <?php foreach ($navItems as $item): ?>
                <a href="<?php echo escape($item['url']); ?>" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"><?php echo escape($item['label']); ?></a>
            <?php endforeach; ?>
            <a href="<?php echo BASE_URL; ?>/cart.php" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Cart</a>
            <?php if (is_user_logged_in()): ?>
                <a href="<?php echo BASE_URL; ?>/logout.php" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Logout</a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/login.php" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Login</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
<?php display_flash(); ?>
