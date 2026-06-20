<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$name = '';
$email = '';
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'The form submission could not be validated.';
    }

    $name = sanitize_text($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $subject = sanitize_text($_POST['subject'] ?? '');
    $message = sanitize_text($_POST['message'] ?? '');

    if ($name === '') {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($subject === '') {
        $errors[] = 'Please provide a subject.';
    }
    if ($message === '') {
        $errors[] = 'Please provide a message.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (:name, :email, :subject, :message, NOW())');
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':subject' => $subject,
            ':message' => $message,
        ]);
        set_flash('success', 'Your message has been sent. We will contact you shortly.');
        redirect(BASE_URL . '/contact.php');
    }
}
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="rounded-3xl bg-white p-8 shadow-sm sm:p-10">
    <p class="text-sm uppercase tracking-[0.32em] text-slate-500">Contact</p>
    <h1 class="mt-3 text-4xl font-semibold text-slate-900">We’re here to help.</h1>
    <p class="mt-4 max-w-3xl text-slate-600">Send a message and our support team will connect you with a solution.</p>
    <?php if (!empty($errors)): ?>
        <div class="mt-6 rounded-3xl bg-rose-50 p-5 text-sm text-rose-700">
            <strong class="font-semibold">Please correct these issues:</strong>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo escape($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form action="<?php echo BASE_URL; ?>/contact.php" method="post" class="mt-8 grid gap-6">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <div class="grid gap-6 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Name</span>
                <input type="text" name="name" value="<?php echo escape($name); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Email</span>
                <input type="email" name="email" value="<?php echo escape($email); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
            </label>
        </div>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Subject</span>
            <input type="text" name="subject" value="<?php echo escape($subject); ?>" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required>
        </label>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Message</span>
            <textarea name="message" rows="6" class="mt-2 w-full rounded-3xl border border-slate-200 bg-slate-50 px-4 py-3 focus:border-slate-400 focus:outline-none" required><?php echo escape($message); ?></textarea>
        </label>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">Send Message</button>
    </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>