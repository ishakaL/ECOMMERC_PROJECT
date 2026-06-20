<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid admin login request.';
    }

    $email = sanitize_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id, email, password_hash FROM admins WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $errors[] = 'Invalid admin credentials.';
        } else {
            login_admin($admin['id'], $admin['email']);
            set_flash('success', 'Welcome to the admin dashboard.');
            redirect(BASE_URL . '/admin/dashboard/index.php');
        }
    }
}
?>
<?php include __DIR__ . '/header.php'; ?>
<div class="mx-auto max-w-xl rounded-3xl bg-white p-8 shadow-sm">
    <h1 class="text-3xl font-semibold text-slate-900">Admin Login</h1>
    <p class="mt-3 text-slate-600">Secure dashboard access for store management.</p>
    <?php if (!empty($errors)): ?>
        <div class="mt-6 rounded-3xl bg-rose-50 p-5 text-sm text-rose-700">
            <ul class="list-disc space-y-1 pl-5">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo escape($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post" class="mt-8 space-y-5">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Email</span>
            <input type="email" name="email" value="<?php echo escape($email); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
        </label>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Password</span>
            <input type="password" name="password" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
        </label>
        <button type="submit" class="w-full rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Login</button>
    </form>
</div>
<?php include __DIR__ . '/footer.php'; ?>