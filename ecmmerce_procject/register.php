<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$name = '';
$email = '';
$password = '';
$passwordConfirm = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid registration submission.';
    }

    $name = sanitize_text($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($name === '') {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with that email address already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, created_at, updated_at) VALUES (:name, :email, :password_hash, NOW(), NOW())');
            $insert->execute([':name' => $name, ':email' => $email, ':password_hash' => $hash]);
            set_flash('success', 'Your account has been created. Please log in.');
            redirect(BASE_URL . '/login.php');
        }
    }
}
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="mx-auto max-w-2xl rounded-3xl bg-white p-8 shadow-sm sm:p-10">
    <h1 class="text-4xl font-semibold text-slate-900">Create your account</h1>
    <p class="mt-3 text-slate-600">Register for faster checkout and order tracking.</p>
    <?php if (!empty($errors)): ?>
        <div class="mt-6 rounded-3xl bg-rose-50 p-5 text-sm text-rose-700">
            <ul class="list-disc space-y-1 pl-5">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo escape($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form action="<?php echo BASE_URL; ?>/register.php" method="post" class="mt-8 space-y-5">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Full name</span>
            <input type="text" name="name" value="<?php echo escape($name); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
        </label>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Email address</span>
            <input type="email" name="email" value="<?php echo escape($email); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
        </label>
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Password</span>
                <input type="password" name="password" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Confirm password</span>
                <input type="password" name="password_confirm" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
            </label>
        </div>
        <button type="submit" class="w-full rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Register</button>
        <p class="text-center text-sm text-slate-600">Already have an account? <a href="<?php echo BASE_URL; ?>/login.php" class="font-semibold text-slate-900 hover:text-slate-700">Sign in</a></p>
    </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>