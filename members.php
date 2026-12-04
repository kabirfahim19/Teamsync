<?php
// Members of a project (#93), opened from "4 members" on the board.
// The leader can remove a member (their tasks become unassigned) and delete the whole project after typing
// its title. A member can leave. Professors see the list only. Every change is checked here, on the server.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/projects.php';
require_once __DIR__ . '/includes/tasks.php';   // initials()
require_login();

$projectId   = (int) ($_GET['project'] ?? 0);
$userId      = (int) $_SESSION['user_id'];
$isProfessor = $_SESSION['role'] === 'professor';
$project     = get_project($pdo, $projectId);

if (!$project || (!$isProfessor && !is_project_member($pdo, $projectId, $userId))) {
    http_response_code(403);
    exit('Only members of this project and professors can see its members.');
}

$leaderId = (int) $project['leader_id'];
$isLeader = $userId === $leaderId;
$selfUrl  = 'members.php?project=' . $projectId;
$error    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if ($isProfessor) {
        http_response_code(403);
        exit('Professors have read-only access.');
    }
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'remove') {
        $memberId = (int) ($_POST['user_id'] ?? 0);
        if (!$isLeader) {
            http_response_code(403);
            exit('Only the team leader can remove members.');
        }
        if ($memberId === $leaderId || !is_project_member($pdo, $projectId, $memberId)) {
            http_response_code(400);
            exit('That person cannot be removed.');
        }
        remove_member($pdo, $projectId, $memberId);
        header('Location: ' . $selfUrl . '&msg=removed');
        exit;
    }

    if ($action === 'leave') {
        if ($isLeader) {
            http_response_code(400);
            exit('The leader cannot leave the project. Delete the project instead.');
        }
        remove_member($pdo, $projectId, $userId);
        header('Location: dashboard.php?msg=left');
        exit;
    }

    if ($action === 'delete') {
        if (!$isLeader) {
            http_response_code(403);
            exit('Only the team leader can delete the project.');
        }
        if (delete_title_matches((string) ($_POST['confirm_title'] ?? ''), $project['title'])) {
            delete_project($pdo, $projectId);
            header('Location: dashboard.php?msg=deleted');
            exit;
        }
        $error = 'Type the project title exactly as it is shown to delete the project.';
    } else {
        http_response_code(400);
        exit('Unknown action.');
    }
}

$members  = get_project_members($pdo, $projectId);
$open     = open_task_counts($pdo, $projectId);
$removed  = ($_GET['msg'] ?? '') === 'removed';

$pageTitle = 'Members · ' . $project['title'];
require __DIR__ . '/includes/header.php';
?>
<main class="container narrow">
    <p class="eyebrow"><a href="board.php?project=<?= $projectId ?>">← Back to <?= e($project['title']) ?> board</a></p>
    <h1>Members</h1>
    <p class="muted"><?= e($project['title']) ?> · <?= count($members) ?> <?= count($members) === 1 ? 'member' : 'members' ?></p>

    <?php if ($removed): ?>
        <p class="alert alert-success" role="status">The member was removed. Their tasks are now unassigned.</p>
    <?php endif; ?>

    <section class="card">
        <ul class="member-list">
            <?php foreach ($members as $m): $id = (int) $m['user_id']; $count = $open[$id] ?? 0; ?>
                <li>
                    <span class="avatar avatar-<?= $id % 4 ?>" aria-hidden="true"><?= e(initials($m['name'])) ?></span>
                    <span class="member-name">
                        <span><b><?= e($m['name']) ?></b><?= $id === $leaderId ? ' <span class="tag">Leader</span>' : '' ?><?= $id === $userId ? ' <span class="muted">(you)</span>' : '' ?></span>
                        <span class="muted small"><?= $count ?> unfinished <?= $count === 1 ? 'task' : 'tasks' ?></span>
                    </span>
                    <?php if ($isLeader && $id !== $leaderId): ?>
                        <form method="post" action="<?= e($selfUrl) ?>"
                              data-confirm="<?= e('Remove ' . $m['name'] . ' from the project? Their tasks in it become unassigned' . ($count ? ' (' . $count . ' unfinished)' : '') . '.') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="user_id" value="<?= $id ?>">
                            <button type="submit" class="btn btn-danger btn-inline">Remove</button>
                        </form>
                    <?php elseif (!$isLeader && !$isProfessor && $id === $userId): ?>
                        <form method="post" action="<?= e($selfUrl) ?>" data-confirm="<?= e('Leave ' . $project['title'] . '? Your tasks in it become unassigned.') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="leave">
                            <button type="submit" class="btn btn-danger btn-inline">Leave project</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($isProfessor): ?>
            <p class="muted small">Read-only view.</p>
        <?php elseif (!$isLeader): ?>
            <p class="muted small">Only the team leader can remove members. New members join with the invite code or the QR code.</p>
        <?php endif; ?>
    </section>

    <?php if ($isLeader): ?>
        <section class="card danger-card" aria-labelledby="delete-heading">
            <h2 id="delete-heading">Delete this project</h2>
            <p>This deletes the board, every task, comment, hand-in and its history, for everyone. It cannot be undone. The accounts stay.</p>
            <?php if ($error): ?>
                <p class="alert alert-error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>
            <form class="stack-form" method="post" action="<?= e($selfUrl) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <label for="confirm_title">Type the project title, <b><?= e($project['title']) ?></b>, to confirm</label>
                <input id="confirm_title" name="confirm_title" type="text" autocomplete="off" required>
                <div class="form-actions">
                    <button type="submit" class="btn btn-danger btn-inline">Delete project</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
