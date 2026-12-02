<?php
// Inviting people to a project with a link and a QR code (#75).
// The link opens the join page with the invite code filled in. The QR code holds the link, so a phone
// camera opens it. The QR code is drawn here on the server, as SVG: no script and no outside service.

require_once __DIR__ . '/../lib/qrcode/qrcode.php';

// The join link of a project, e.g. https://teamsync-du.fwh.is/join_project.php?code=TS-K7QM
function invite_link(string $siteUrl, string $inviteCode): string
{
    return rtrim($siteUrl, '/') . '/join_project.php?code=' . rawurlencode($inviteCode);
}

// The QR code of $text as an SVG picture: black squares on white, with the 4-square quiet zone around
// it that QR readers need. Error correction M: still readable when 15% of it is hard to see.
function qr_svg(string $text, string $label): string
{
    $qr     = QRCode::getMinimumQRCode($text, QR_ERROR_CORRECT_LEVEL_M);
    $count  = $qr->getModuleCount();
    $margin = 4;
    $size   = $count + 2 * $margin;

    $path = '';
    for ($row = 0; $row < $count; $row++) {
        for ($col = 0; $col < $count; $col++) {
            if ($qr->isDark($row, $col)) {
                $path .= 'M' . ($col + $margin) . ' ' . ($row + $margin) . 'h1v1h-1z';
            }
        }
    }
    $label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    return '<svg xmlns="http://www.w3.org/2000/svg" class="qr" viewBox="0 0 ' . $size . ' ' . $size . '"'
         . ' role="img" aria-label="' . $label . '" shape-rendering="crispEdges">'
         . '<rect width="' . $size . '" height="' . $size . '" fill="#fff"/>'
         . '<path d="' . $path . '" fill="#000"/></svg>';
}

// The project an invite code from a link belongs to, or null. "ts k7qm" works too.
function invited_project(PDO $pdo, string $codeInput): ?array
{
    $code = normalize_invite_code($codeInput);
    return $code ? find_project_by_code($pdo, $code) : null;
}
