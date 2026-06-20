<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$settings = get_all_settings($pdo);
$errors = [];
$businessName = $settings['business_name'] ?? '';
$phone = $settings['phone'] ?? '';
$email = $settings['email'] ?? '';
$address = $settings['address'] ?? '';
$themeColor = $settings['theme_color'] ?? '#0f172a';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid settings update.';
    }

    $businessName = sanitize_text($_POST['business_name'] ?? '');
    $phone = sanitize_text($_POST['phone'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $address = sanitize_text($_POST['address'] ?? '');
    $themeColor = sanitize_text($_POST['theme_color'] ?? '#0f172a');

    if ($businessName === '') {
        $errors[] = 'Business name is required.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    $logoPath = $settings['logo'] ?? null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = upload_image($_FILES['logo']);
        if (!empty($upload['error'])) {
            $errors[] = $upload['error'];
        } else {
            $logoPath = $upload['path'];
        }
    }

    if (empty($errors)) {
        $params = [
            ['business_name', $businessName],
            ['phone', $phone],
            ['email', $email],
            ['address', $address],
            ['theme_color', $themeColor],
            ['logo', $logoPath],
        ];
        foreach ($params as [$key, $value]) {
            $stmt = $pdo->prepare('REPLACE INTO settings (`key`, value) VALUES (:key, :value)');
            $stmt->execute([':key' => $key, ':value' => $value]);
        }
        set_flash('success', 'Website settings updated successfully.');
        redirect(BASE_URL . '/admin/settings.php');
    }
}
?>
<?php include __DIR__ . '/header.php'; ?>
<div class="mx-auto max-w-3xl rounded-3xl bg-white p-8 shadow-sm">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Settings</p>
            <h1 class="text-3xl font-semibold text-slate-900">Website configuration</h1>
        </div>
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
            <span class="text-sm font-medium text-slate-700">Business name</span>
            <input type="text" name="business_name" value="<?php echo escape($businessName); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3" required>
        </label>
        <div class="grid gap-6 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Phone</span>
                <input type="text" name="phone" value="<?php echo escape($phone); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3">
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Email</span>
                <input type="email" name="email" value="<?php echo escape($email); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3">
            </label>
        </div>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Address</span>
            <textarea name="address" rows="3" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3"><?php echo escape($address); ?></textarea>
        </label>
        <div class="grid gap-6 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Theme color</span>
                <input type="color" name="theme_color" value="<?php echo escape($themeColor); ?>" class="mt-2 h-12 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3">
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Logo upload</span>
                <input type="file" name="logo" accept="image/*" class="mt-2 block w-full text-sm text-slate-700" />
                <?php if (!empty($settings['logo'])): ?>
                    <div class="mt-4 rounded-3xl border border-slate-200 bg-slate-50 p-4">
                        <img src="<?php echo UPLOAD_URL . escape($settings['logo']); ?>" alt="Current logo" class="h-20 object-contain" />
                    </div>
                <?php endif; ?>
            </label>
        </div>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Save settings</button>
    </form>
</div>
<?php include __DIR__ . '/footer.php'; ?>