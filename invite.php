<?php
// A big QR code of a project's invite link, to show on a projector or a phone (#75).
// Whoever scans it opens the join page with the code filled in, logs in or signs up, and taps Join.
// Only members of the project see it; professors cannot invite anyone.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/projects.php';
require_once __DIR__ . '/includes/mail.php';     // site_url()
require_once __DIR__ . '/includes/invite.php';
require_role(['leader', 'member']);

$projectId = (int) ($_GET['project'] ?? 0);
$project   = get_project($pdo, $projectId);
if (!$project) {
    http_response_code(404);
    exit('Project not found.');
}
if (!is_project_member($pdo, $projectId, (int) $_SESSION['user_id'])) {
    http_response_code(403);
    exit('You are not a member of this project.');
}

$link = invite_link(site_url(), $project['invite_code']);

$pageTitle = 'Invite to ' . $project['title'];
require __DIR__ . '/includes/header.php';
?>
<main class="container narrow invite-page">
    <p class="eyebrow"><a href="board.php?project=<?= $projectId ?>">← Back to <?= e($project['title']) ?> board</a></p>
    <h1>Join <?= e($project['title']) ?></h1>
    <p class="muted">Scan with a phone camera, log in or sign up, then tap Join project.</p>

    <div class="card invite-card">
        <?= qr_svg($link, 'QR code of the invite link ' . $link) ?>
        <p class="invite-code-big" aria-label="Invite code"><?= e($project['invite_code']) ?></p>
        <p class="small invite-link"><a href="<?= e($link) ?>"><?= e($link) ?></a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
