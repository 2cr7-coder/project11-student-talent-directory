<?php
/**
 * @file includes/header.php
 * @author Abdelrahman Atia
 * @part Opens the HTML document, loads the assets and prints the navbar and breadcrumbs.
 *
 * includes/header.php
 * ---------------------------------------------------------------------------
 * Opens the HTML document, loads Bootstrap + Tailwind + our own CSS, and
 * prints the navbar. Every admin page includes this file first and
 * includes/footer.php last, so the layout only exists in one place.
 *
 * A page sets these two variables before including it:
 *   $pageTitle - shown in the browser tab
 *   $activeNav - 'dashboard' | 'add' | 'skills' | 'clubs' (highlights the menu)
 * ---------------------------------------------------------------------------
 */

$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? '';
$admin     = current_admin();

/** Print an icon from the sprite defined below. */
function icon(string $name, string $class = 'icon'): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($name) . '"></use></svg>';
}

/** Initials for the avatar circle: "Amira Hassan" -> "AH". */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

    return mb_strtoupper($first . $last);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; Northbridge Talent Directory</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23c75b12'/%3E%3Ctext x='16' y='23' font-family='Inter,Arial,sans-serif' font-size='19' font-weight='700' fill='%23fff' text-anchor='middle'%3EN%3C/text%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5: grid, navbar, tables, forms, modals, badges, alerts -->
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">

    <!-- Tailwind CSS: utility classes for the profile cards and skill tags (profile.php).
         This is the Play CDN build saved locally so the project also works offline.
         preflight is off so Tailwind does not reset Bootstrap's own components. -->
    <script src="assets/vendor/tailwind.min.js"></script>
    <script>tailwind.config = { corePlugins: { preflight: false } };</script>

    <!-- Our own theme: colours and small tweaks on top of Bootstrap -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Icon sprite: defined once, used everywhere with <use href="#i-name"> -->
<svg width="0" height="0" class="position-absolute" aria-hidden="true" focusable="false"><defs>
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8M5 10v10h14V10"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0114 0M16 4.5a3.5 3.5 0 010 7M22 20a7 7 0 00-4-6.3"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="i-star" viewBox="0 0 24 24"><path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.2 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/></symbol>
    <symbol id="i-tag" viewBox="0 0 24 24"><path d="M3 12V4h8l9 9-8 8z"/><circle cx="7.5" cy="7.5" r="1.2"/></symbol>
    <symbol id="i-flag" viewBox="0 0 24 24"><path d="M5 21V4M5 4h11l-1.5 4L16 12H5"/></symbol>
    <symbol id="i-out" viewBox="0 0 24 24"><path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></symbol>
    <symbol id="i-trash" viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></symbol>
    <symbol id="i-pencil" viewBox="0 0 24 24"><path d="M4 20h4L20 8l-4-4L4 16z"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></symbol>
</defs></svg>

<a class="visually-hidden-focusable skip-link" href="#main-content">Skip to main content</a>

<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
    <div class="container-xxl">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <span class="brand-mark" aria-hidden="true">N</span>
            <span class="d-flex flex-column lh-1">
                <span class="brand-title">Northbridge Academy</span>
                <small class="brand-sub">Student Talent Directory</small>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?= $activeNav === 'dashboard' ? ' active' : '' ?>" href="index.php"
                       <?= $activeNav === 'dashboard' ? 'aria-current="page"' : '' ?>>
                        <?= icon('home') ?> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $activeNav === 'add' ? ' active' : '' ?>" href="add.php"
                       <?= $activeNav === 'add' ? 'aria-current="page"' : '' ?>>
                        <?= icon('plus') ?> Add student
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $activeNav === 'skills' ? ' active' : '' ?>" href="skills.php"
                       <?= $activeNav === 'skills' ? 'aria-current="page"' : '' ?>>
                        <?= icon('tag') ?> Skills
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $activeNav === 'clubs' ? ' active' : '' ?>" href="clubs.php"
                       <?= $activeNav === 'clubs' ? 'aria-current="page"' : '' ?>>
                        <?= icon('flag') ?> Clubs
                    </a>
                </li>
            </ul>

            <?php if ($admin): ?>
                <div class="d-flex align-items-center gap-3 ms-lg-4 admin-chip">
                    <span class="avatar-sm" aria-hidden="true"><?= e(initials($admin['full_name'])) ?></span>
                    <span class="d-none d-lg-flex flex-column lh-1">
                        <span class="admin-name"><?= e($admin['full_name']) ?></span>
                        <small class="admin-role">Administrator</small>
                    </span>
                    <!-- Signing out changes state, so it is a POST form with a CSRF token, not a link -->
                    <form method="post" action="logout.php" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1">
                            <?= icon('out') ?> Sign out
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main id="main-content" class="container-xxl py-4">
    <?php foreach (flashes() as $flash): ?>
        <?php
        // Bootstrap colour names for the kinds of flash message we use.
        $map = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
        $cls = $map[$flash['type']] ?? 'info';
        ?>
        <div class="alert alert-<?= $cls ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endforeach; ?>
