<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_admin_logged_in() && basename($_SERVER['PHP_SELF']) !== 'login.php') {
    redirect(BASE_URL . '/admin/login.php');
}
$settings = get_all_settings($pdo);
$businessName = $settings['business_name'] ?? 'Ecommerce Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | <?php echo escape($businessName); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/styles.css">
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
<div class="min-h-screen lg:flex">
    <aside class="hidden w-72 shrink-0 border-r border-slate-200 bg-white lg:block">
        <div class="sticky top-0 flex h-screen flex-col justify-between p-8">
            <div>
                <a href="<?php echo BASE_URL; ?>/admin/dashboard/index.php" class="flex items-center gap-3 text-xl font-semibold text-slate-900">
                    <span>Admin Panel</span>
                </a>
                <nav class="mt-10 space-y-2 text-sm text-slate-700">
                    <a href="<?php echo BASE_URL; ?>" class="block rounded-3xl px-4 py-3 hover:bg-slate-100">Home</a>
                    <a href="<?php echo BASE_URL; ?>/admin/dashboard/index.php" class="block rounded-3xl px-4 py-3 hover:bg-slate-100">Dashboard</a>
                    <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="block rounded-3xl px-4 py-3 hover:bg-slate-100">Products</a>
                    <a href="<?php echo BASE_URL; ?>/admin/categories/index.php" class="block rounded-3xl px-4 py-3 hover:bg-slate-100">Categories</a>
                    <a href="<?php echo BASE_URL; ?>/admin/orders/index.php" class="block rounded-3xl px-4 py-3 hover:bg-slate-100">Orders</a>
                    <a href="<?php echo BASE_URL; ?>/admin/settings.php" class="block rounded-3xl px-4 py-3 hover:bg-slate-100">Settings</a>
                </nav>
            </div>
            <div class="space-y-3 text-sm text-slate-500">
                <p>Signed in as <?php echo escape($_SESSION['admin_email'] ?? 'admin'); ?></p>
                <a href="<?php echo BASE_URL; ?>/admin/logout.php" class="inline-flex rounded-full border border-slate-300 px-4 py-2 hover:bg-slate-100">Logout</a>
            </div>
        </div>
    </aside>
    <main class="flex-1 p-6 lg:p-10">
        <?php display_flash(); ?>
