<?php
// Light or dark mode (#84). Without a choice the device's own setting decides (prefers-color-scheme in
// assets/css/style.css). The button in the top bar keeps a choice in the "theme" cookie for a year, and
// header.php puts it on <html data-theme="...">, so a page comes in the chosen colors at once.
// With JavaScript, assets/js/app.js switches without a reload and sets the same cookie; without it the button
// posts to theme.php. The cookie holds only "light" or "dark", so it is not HttpOnly.

const THEMES       = ['light', 'dark'];
const THEME_COOKIE = 'theme';
const THEME_DAYS   = 365;

// The chosen mode, or null when the device's setting decides.
function theme_choice(): ?string
{
    $theme = $_COOKIE[THEME_COOKIE] ?? null;
    return in_array($theme, THEMES, true) ? $theme : null;
}

function theme_cookie_options(bool $https): array
{
    return [
        'expires'  => time() + THEME_DAYS * 86400,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => false,   // app.js sets it too
        'samesite' => 'Lax',
    ];
}

// The words on the button: what it switches to.
function theme_button_label(?string $theme): string
{
    return $theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
}

// A number that changes when the file changes: style.css?v=..., so browsers load the new copy after an update.
function asset_version(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    return is_file($file) ? (string) filemtime($file) : '0';
}
