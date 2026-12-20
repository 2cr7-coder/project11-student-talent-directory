<?php
/**
 * @file login.php
 * @author Ismail Walid
 * @part Admin sign-in form and the password check.
 *
 * login.php
 * ---------------------------------------------------------------------------
 * The admin sign-in screen. It is the only page that does not call
 * require_login(), because it is where the session starts.
 *
 * Flow: GET shows the form -> POST checks the email + password against the
 * admins table with password_verify() -> success stores the admin in the
 * session and redirects to the dashboard.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';

// Already signed in? Go straight to the dashboard.
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$email  = 'admin@northbridge.edu';   // prefilled for the classroom demo
$notice = '';

// A flash message can arrive here, e.g. "Please sign in to open the admin area."
$pendingFlashes = flashes();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email    = post('email');
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors['form'] = 'Enter both your email and your password.';
    } elseif (attempt_login($email, $password)) {
        flash('success', 'Welcome back, ' . current_admin()['full_name'] . '.');
        redirect('index.php');
    } else {
        // Same message for a wrong email and a wrong password: do not tell an
        // attacker which one of the two was correct.
        $errors['form'] = 'Those details do not match an admin account.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign in &middot; Northbridge Talent Directory</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23c75b12'/%3E%3Ctext x='16' y='23' font-family='Inter,Arial,sans-serif' font-size='19' font-weight='700' fill='%23fff' text-anchor='middle'%3EN%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">

<main class="login-wrap">
    <!-- Left panel: the navy branding side, hidden on small screens -->
    <section class="login-brand" aria-label="About this portal">
        <div>
            <span class="brand-mark brand-mark-lg" aria-hidden="true">N</span>
            <h1 class="login-brand-title">Student Talent Directory</h1>
            <p class="login-brand-text">
                Every student's talent, skills and club memberships in one place.
            </p>
            <ul class="login-points">
                <li>Add and edit student profiles</li>
                <li>Approve talent submissions</li>
                <li>Search and filter the whole directory</li>
            </ul>
        </div>
        <p class="login-brand-foot">Northbridge Academy &middot; CET214 Project 11</p>
    </section>

    <!-- Right panel: the actual login form (Bootstrap form controls) -->
    <section class="login-form-side">
        <div class="login-card">
            <h2 class="h4 mb-1">Admin sign in</h2>
            <p class="text-muted mb-4">Use your academy administrator account.</p>

            <?php foreach ($pendingFlashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?>" role="alert">
                    <?= e($flash['message']) ?>
                </div>
            <?php endforeach; ?>

            <?php if (isset($errors['form'])): ?>
                <div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input type="email" class="form-control form-control-lg" id="email" name="email"
                           value="<?= e($email) ?>" autocomplete="username" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control form-control-lg" id="password" name="password"
                           autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100">Sign in</button>
            </form>

            <div class="demo-hint mt-4">
                <strong>Demo account</strong><br>
                admin@northbridge.edu &nbsp;/&nbsp; demo1234
            </div>
        </div>
    </section>
</main>

</body>
</html>
