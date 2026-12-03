<?php
// Activity feed of one project (#82): who added, moved, handed in, approved and commented on which task,
// newest first, grouped by day. ?member=ID shows one person's activity; ?limit=N shows more.
// Project members and professors can open it, like the board and the report.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/projects.php';
require_once __DIR__ . '/includes/tasks.php';
require_once __DIR__ . '/includes/activity.php';
require_login();

$projectId   = (int) ($_GET['project'] ?? 0);
$userId      = (int) $_SESSION['user_id'];
$isProfessor = $_SESSION['role'] === 'professor';
$project     = get_project($pdo, $projectId);

if (!$project || (!$isProfessor && !is_project_member($pdo, $projectId, $userId))) {
    http_response_code(403);
    exit('Only members of this project and professors can see its activity.');
}

$members  = get_project_members($pdo, $projectId);
$memberId = (int) ($_GET['member'] ?? 0);
$person   = null;
foreach ($members as $m) {
    if ((int) $m['user_id'] === $memberId) {
        $person = $m;
    }
}
$filterId = $person ? (int) $person['user_id'] : null;

$limit    = max(ACTIVITY_PAGE, min(ACTIVITY_MAX, (int) ($_GET['limit'] ?? ACTIVITY_PAGE)));
$activity = get_activity($pdo, $projectId, $limit, $filterId);
$days     = activity_by_day($activity['items']);
$since    = (new DateTime('today'))->modify('-' . (ACTIVITY_DAYS - 1) . ' days')->format('Y-m-d 00:00:00');
$counts   = activity_counts($pdo, $projectId, $since, $filterId);

// A link to this page with other settings, e.g. another person
$pageLink = function (?int $member, int $limit = ACTIVITY_PAGE) use ($projectId): string {
    return 'activity.php?project=' . $projectId . ($member ? '&member=' . $member : '') . ($limit > ACTIVITY_PAGE ? '&limit=' . $limit : '');
};

$pageTitle = 'Activity · ' . $project['title'];
require __DIR__ . '/includes/header.php';
?>
<main class="container activity-page">
    <p class="eyebrow">
        <?php if ($isProfessor): ?>
            <a href="professor.php">← All teams</a>
        <?php else: ?>
            <a href="board.php?project=<?= $projectId ?>">← Back to <?= e($project['title']) ?> board</a>
        <?php endif; ?>
    </p>
    <h1>Activity</h1>
    <p class="muted"><?= e($project['title']) ?> · everything the team did on the board, newest first</p>

    <nav class="activity-people" aria-label="Show the activity of">
        <a href="<?= e($pageLink(null)) ?>"<?= $person ? '' : ' aria-current="page"' ?>>Everyone</a>
        <?php foreach ($members as $m): ?>
            <a href="<?= e($pageLink((int) $m['user_id'])) ?>"<?= $person && (int) $m['user_id'] === $filterId ? ' aria-current="page"' : '' ?>>
                <span class="avatar avatar-<?= (int) $m['user_id'] % 4 ?>" aria-hidden="true"><?= e(initials($m['name'])) ?></span><?= e($m['name']) ?><?= (int) $m['user_id'] === (int) $project['leader_id'] ? ' <small>Leader</small>' : '' ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <h2 class="activity-week">Last <?= ACTIVITY_DAYS ?> days<?= $person ? ' · ' . e($person['name']) : '' ?></h2>
    <div class="stats activity-stats">
        <div class="stat"><span class="stat-label">Moves</span><span class="stat-value"><?= $counts['moves'] ?></span></div>
        <div class="stat"><span class="stat-label">Hand-ins</span><span class="stat-value"><?= $counts['handins'] ?></span></div>
        <div class="stat"><span class="stat-label">Approvals</span><span class="stat-value stat-blue"><?= $counts['approvals'] ?></span></div>
        <div class="stat"><span class="stat-label">Comments</span><span class="stat-value"><?= $counts['comments'] ?></span></div>
    </div>

    <section class="card activity" aria-label="Activity">
        <?php if (!$days): ?>
            <p class="muted">
                <?= $person ? e($person['name']) . ' has not' : 'Nobody has' ?> added, moved or commented on a task yet.
                Everything done on the board shows up here.
            </p>
        <?php else: ?>
            <?php foreach ($days as $day => $items): ?>
                <h3 class="activity-day"><?= e(activity_day_label($day)) ?></h3>
                <ol class="activity-list">
                    <?php foreach ($items as $item): ?>
                        <li class="activity-item">
                            <?= activity_icon($item['kind']) ?>
                            <div class="activity-body">
                                <p class="activity-text"><?= activity_html($item) ?></p>
                                <?php if ($item['text'] !== null && $item['text'] !== ''): ?>
                                    <p class="activity-quote"><?= e(activity_excerpt($item['text'])) ?></p>
                                <?php endif; ?>
                            </div>
                            <time class="activity-time" datetime="<?= e(date('c', strtotime($item['at']))) ?>"><?= e(date('g:i A', strtotime($item['at']))) ?></time>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endforeach; ?>
            <?php if ($activity['more'] && $limit < ACTIVITY_MAX): ?>
                <p class="activity-more"><a href="<?= e($pageLink($filterId, $limit + ACTIVITY_PAGE)) ?>">Show older activity</a></p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
