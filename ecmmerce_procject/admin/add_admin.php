<?php
// add_admin.php
// Secure admin account creation page for the admin panel.

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];
$fullName = '';
$email = '';
$phone = '';

// Discover which columns exist in the `admins` table so this script works
// with both older and newer schemas (password_hash vs password, full_name, phone).
try {
    $colsStmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'admins'");
    $colsStmt->execute([':db' => DB_NAME]);
    $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
} catch (PDOException $e) {
    // If we can't read schema, fallback to sensible defaults.
    error_log('Unable to read admins table schema: ' . $e->getMessage());
    $cols = [];
}

$hasFullName = in_array('full_name', $cols, true);
$hasPhone = in_array('phone', $cols, true);
$hasPasswordHash = in_array('password_hash', $cols, true);
$hasPassword = in_array('password', $cols, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token to prevent cross-site request forgery.
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    // Sanitize inputs. Only read fields that are present in the form/UI.
    if ($hasFullName) {
        $fullName = sanitize_text($_POST['full_name'] ?? '');
        if ($fullName === '') {
            $errors[] = 'Full name is required.';
        }
    }

    $email = sanitize_email($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if ($hasPhone) {
        $phone = sanitize_text($_POST['phone'] ?? '');
        if ($phone === '') {
            $errors[] = 'Phone number is required.';
        }
    }

    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (empty($errors)) {
        try {
            // Prevent duplicate admin emails using a prepared SELECT statement.
            $check = $pdo->prepare('SELECT id FROM admins WHERE email = :email LIMIT 1');
            $check->execute([':email' => $email]);

            if ($check->fetch()) {
                $errors[] = 'An admin account with this email already exists.';
            } else {
                // Hash the password using PHP's built-in secure hashing function.
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Build INSERT dynamically based on available columns to avoid
                // breaking when the DB schema differs from the form.
                $insertFields = [];
                $placeholders = [];
                $params = [];

                if ($hasFullName) {
                    $insertFields[] = 'full_name';
                    $placeholders[] = ':full_name';
                    $params[':full_name'] = $fullName;
                }

                $insertFields[] = 'email';
                $placeholders[] = ':email';
                $params[':email'] = $email;

                if ($hasPhone) {
                    $insertFields[] = 'phone';
                    $placeholders[] = ':phone';
                    $params[':phone'] = $phone;
                }

                // Use the correct password column name if available.
                if ($hasPasswordHash) {
                    $insertFields[] = 'password_hash';
                    $placeholders[] = ':password_hash';
                    $params[':password_hash'] = $hashedPassword;
                } elseif ($hasPassword) {
                    $insertFields[] = 'password';
                    $placeholders[] = ':password';
                    $params[':password'] = $hashedPassword;
                } else {
                    // No known password column found; abort.
                    throw new PDOException('No password column present in admins table');
                }

                // created_at default may be handled by DB; include if necessary.
                if (in_array('created_at', $cols, true)) {
                    $insertFields[] = 'created_at';
                    $placeholders[] = 'NOW()';
                }

                $sql = 'INSERT INTO admins (' . implode(', ', $insertFields) . ') VALUES (' . implode(', ', $placeholders) . ')';
                $insert = $pdo->prepare($sql);
                $insert->execute($params);

                // Redirect to the admin login page after successful creation.
                set_flash('success', 'New admin account created successfully. Please log in.');
                redirect(BASE_URL . '/admin/login.php');
            }
        } catch (PDOException $e) {
            // Log the exception in production, but show a generic error message to users.
            error_log('Admin creation failed: ' . $e->getMessage());
            $errors[] = 'Unable to create admin account at this time. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Admin | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/styles.css">
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="w-full max-w-3xl rounded-3xl bg-white p-8 shadow-xl ring-1 ring-slate-200 sm:p-10">
            <div class="mb-8 space-y-2 text-center">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-500">Secure Admin Registration</p>
                <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Create a new administrator</h1>
                <p class="mx-auto max-w-2xl text-sm text-slate-600">Use this page to add a new admin account with strong validation and secure password storage.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="mb-6 rounded-3xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-800">
                    <strong class="block font-semibold">Please fix the following:</strong>
                    <ul class="mt-3 space-y-2 list-disc pl-5">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo escape($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?php echo escape($_SERVER['PHP_SELF']); ?>" method="post" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                <?php if ($hasFullName || $hasPhone): ?>
                    <div class="grid gap-6 sm:grid-cols-2">
                        <?php if ($hasFullName): ?>
                            <label class="block">
                                <span class="text-sm font-medium text-slate-700">Full Name</span>
                                <input type="text" name="full_name" value="<?php echo escape($fullName); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white" required>
                            </label>
                        <?php endif; ?>

                        <?php if ($hasPhone): ?>
                            <label class="block">
                                <span class="text-sm font-medium text-slate-700">Phone Number</span>
                                <input type="tel" name="phone" value="<?php echo escape($phone); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white" required>
                            </label>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Email Address</span>
                    <input type="email" name="email" value="<?php echo escape($email); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white" required>
                </label>

                <div class="grid gap-6 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Password</span>
                        <input type="password" name="password" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white" required>
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Confirm Password</span>
                        <input type="password" name="confirm_password" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white" required>
                    </label>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <a href="<?php echo BASE_URL; ?>/admin/login.php" class="text-sm font-semibold text-slate-700 hover:text-slate-900">Back to admin login</a>
                    <button type="submit" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Create Admin Account</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
