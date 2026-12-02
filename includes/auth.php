<?php
// Shared code for every page: session, database connection, login checks and helpers.
// Put this at the top of each page:  require_once __DIR__ . '/includes/auth.php';

date_default_timezone_set('Asia/Seoul');   // deadlines use Korean time

require_once __DIR__ . '/security_headers.php';
send_security_headers();  // what the browser may load, and no framing by other sites

require_once __DIR__ . '/session.php';
start_secure_session();   // HttpOnly, Secure (on https) and SameSite=Lax session cookie

$configFile = __DIR__ . '/../config/db.php';
if (!file_exists($configFile)) {
    exit('Setup needed: copy config/db.example.php and rename the copy to config/db.php');
}
require_once $configFile;   // gives us $pdo

// The account behind this session must still exist, with the same role. If it was deleted (importing the
// demo data again does that) or its role changed, this browser is logged out and sees the login page.
if (isset($_SESSION['user_id'])
    && !session_account_is_current($pdo, (int) $_SESSION['user_id'], (string) ($_SESSION['role'] ?? ''))) {
    forget_login();
}

// ---------- Login and roles ----------

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

// Send the visitor to the login page if they are not logged in. The page they wanted opens after the login.
function require_login(): void
{
    if (!is_logged_in()) {
        remember_return_page();
        header('Location: index.php');
        exit;
    }
}

// Allow only some roles, e.g. require_role(['professor']).
function require_role(array $roles): void
{
    require_login();
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to open this page.');
    }
}

function role_label(string $role): string
{
    $labels = ['leader' => 'Team Leader', 'member' => 'Team Member', 'professor' => 'Professor'];
    return $labels[$role] ?? $role;
}

// ---------- Security helpers ----------

// Escape text before printing it in HTML (stops XSS).
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// This session's CSRF token (made once per session).
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// A hidden form field with this session's CSRF token.
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Stop the request if the form's CSRF token is missing or wrong.
function check_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(400);
        exit('Your session expired. Go back, reload the page and try again.');
    }
}
