<?php
// Light or dark mode (#84) when the browser runs no scripts. The button in the top bar posts here, the
// choice is kept in the "theme" cookie (includes/theme.php), and the same page opens again.
// Usually assets/js/app.js switches at once and the button never comes here.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/theme.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}
check_csrf();

$theme = (string) ($_POST['theme'] ?? '');
if (in_array($theme, THEMES, true)) {
    setcookie(THEME_COOKIE, $theme, theme_cookie_options(request_is_https()));
}

$back = (string) ($_POST['back'] ?? '');
header('Location: ' . (is_safe_return_page($back) ? $back : 'dashboard.php'));
exit;
