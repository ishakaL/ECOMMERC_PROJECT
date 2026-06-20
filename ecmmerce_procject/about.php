<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="rounded-3xl bg-white p-8 shadow-sm sm:p-10">
    <p class="text-sm uppercase tracking-[0.32em] text-slate-500">About Us</p>
    <h1 class="mt-4 text-4xl font-semibold text-slate-900">A modern e-commerce platform built for growth.</h1>
    <p class="mt-6 max-w-3xl text-slate-600 leading-7">Our template is designed around performance, security, and user experience. Everything is built using clean PHP architecture, PDO prepared statements, Tailwind-based responsiveness, and modular components that can adapt to any retail business.</p>
    <div class="mt-10 grid gap-6 md:grid-cols-2">
        <div class="rounded-3xl border border-slate-200 bg-slate-50 p-6">
            <h2 class="text-xl font-semibold text-slate-900">Secure by design</h2>
            <p class="mt-3 text-slate-600">We use hashed credentials, CSRF tokens, input validation and hardened session cookies for customer and admin flows.</p>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-slate-50 p-6">
            <h2 class="text-xl font-semibold text-slate-900">Built for scale</h2>
            <p class="mt-3 text-slate-600">The architecture supports inventory tracking, product category management, order history, and clean admin workflows.</p>
        </div>
    </div>
</section>
<section class="mt-10 grid gap-6 lg:grid-cols-3">
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">Responsive UI</h3>
        <p class="mt-3 text-slate-600">Mobile-first layouts with Tailwind ensure the storefront works on phones, tablets, laptops, and desktops.</p>
    </div>
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">Admin control</h3>
        <p class="mt-3 text-slate-600">Manage products, categories, inventory, orders, and site settings from a centralized admin dashboard.</p>
    </div>
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">Fast checkout</h3>
        <p class="mt-3 text-slate-600">A lean cart and checkout experience reduces friction and captures orders with order summary validation.</p>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>