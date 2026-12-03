<?php
// Top of every page. Set $pageTitle before including this file.
// Set $authLayout = true on the login and sign-up pages.
//
// The manifest, theme colour and touch icon let a phone or computer install Teamsync as an app (#68).
// crossorigin="use-credentials": the free host answers a request without its cookie with a check page
// instead of the file, and browsers fetch the manifest without cookies unless told to send them.
//
// Light or dark mode (#84): data-theme holds the choice from the top bar's button (includes/theme.php);
// without one, the device's setting decides. style.css?v=... loads the new style sheet after an update.
require_once __DIR__ . '/theme.php';
$pageTitle  = $pageTitle ?? 'Teamsync';
$authLayout = $authLayout ?? false;
$theme      = theme_choice();
?>
<!DOCTYPE html>
<html lang="en"<?= $theme ? ' data-theme="' . e($theme) . '"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="<?= $theme ?? 'light dark' ?>">
    <meta name="description" content="Teamsync is a task board for student teams: plan, assign and track your team project, with email reminders and fair contribution reports.">
    <title><?= e($pageTitle) ?> · Teamsync</title>
    <link rel="icon" href="favicon.ico">
    <link rel="manifest" href="manifest.json" crossorigin="use-credentials">
    <meta name="theme-color" content="#16213A">
    <link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-title" content="Teamsync">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= asset_version('assets/css/style.css') ?>">
</head>
<body class="<?= $authLayout ? 'auth-page' : 'app-page' ?>">
<?php if (!$authLayout && is_logged_in()): ?>
<header class="topbar">
    <a class="brand" href="dashboard.php">
        <svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true"><rect x="2" y="4" width="6" height="20" rx="2" fill="#9AA3B5"/><rect x="11" y="4" width="6" height="14" rx="2" fill="#F08A3C"/><rect x="20" y="4" width="6" height="9" rx="2" fill="#2F5BEA"/></svg>
        <span>Teamsync</span>
    </a>
    <div class="topbar-user">
        <form method="post" action="theme.php" class="theme-form" data-theme-form>
            <?= csrf_field() ?>
            <input type="hidden" name="theme" value="<?= $theme === 'dark' ? 'light' : 'dark' ?>">
            <input type="hidden" name="back" value="<?= e(current_page()) ?>">
            <button type="submit" class="btn btn-ghost theme-toggle" aria-label="<?= e(theme_button_label($theme)) ?>" title="<?= e(theme_button_label($theme)) ?>">
                <svg class="theme-moon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/></svg>
                <svg class="theme-sun" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
        </form>
        <span class="user-name"><?= e($_SESSION['name']) ?> <small><?= e(role_label($_SESSION['role'])) ?></small></span>
        <form method="post" action="logout.php">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-ghost">Log out</button>
        </form>
    </div>
</header>
<?php endif; ?>
