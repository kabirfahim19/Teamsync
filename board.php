<?php
// Kanban board of one project: To Do, In Progress, Review, Done. Issue #3
// A member hands a finished task in to Review; only the leader moves it to Done (FR-30).
// Each card links to its task page with the comments (FR-28).
// The board updates itself while it is open (#77): data-version below, api/board_version.php, assets/js/app.js.
// The Activity button opens the team's activity feed (#82).
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/projects.php';
require_once __DIR__ . '/includes/tasks.php';
require_login();

$projectId   = (int) ($_GET['project'] ?? 0);
$userId      = (int) $_SESSION['user_id'];
$isProfessor = $_SESSION['role'] === 'professor';

$stmt = $pdo->prepare('SELECT project_id, title, invite_code, leader_id FROM projects WHERE project_id = ?');
$stmt->execute([$projectId]);
$project = $stmt->fetch();

// Members of this project may see its board; professors may see every board, read-only.
if (!$project || (!$isProfessor && !is_project_member($pdo, $projectId, $userId))) {
    http_response_code(403);
    exit('You are not a member of this project.');
}

$leaderId = (int) $project['leader_id'];
$isLeader = $userId === $leaderId;
$columns  = get_tasks_by_status($pdo, $projectId);

$messages = ['added' => 'Task added to To Do.', 'updated' => 'Task saved.', 'deleted' => 'Task deleted.',
             'moved' => 'Someone else just moved that task, so your move was not saved. The board shows where it is now.'];   // #93
$message  = $messages[$_GET['msg'] ?? ''] ?? null;
$messageClass = ($_GET['msg'] ?? '') === 'moved' ? 'alert-info' : 'alert-success';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM project_members WHERE project_id = ?');
$stmt->execute([$projectId]);
$memberCount = (int) $stmt->fetchColumn();

$total    = array_sum(array_map('count', $columns));
$done     = count($columns['done']);
$progress = $total ? (int) round($done / $total * 100) : 0;

$pageTitle = $project['title'] . ' board';
require __DIR__ . '/includes/header.php';
?>
<main class="container wide">
    <p class="eyebrow">
        <?php if ($isProfessor): ?>
            <a href="professor.php">← All teams</a>
        <?php else: ?>
            <a href="dashboard.php">← All projects</a>
        <?php endif; ?>
    </p>

    <div class="page-head">
        <div>
            <h1><?= e($project['title']) ?></h1>
            <p class="muted board-meta">
                <a href="members.php?project=<?= $projectId ?>"><?= $memberCount ?> <?= $memberCount === 1 ? 'member' : 'members' ?></a>
                <?php if ($isProfessor): ?>
                    <span class="readonly-badge">Read-only view</span>
                <?php else: ?>
                    <span>Invite code <span class="code"><?= e($project['invite_code']) ?></span></span>
                    <a href="invite.php?project=<?= $projectId ?>">Show QR code</a>
                <?php endif; ?>
            </p>
            <p class="live-badge" data-live-badge hidden><span class="live-dot" aria-hidden="true"></span>Live: updates by itself</p>
        </div>
        <div class="progress-wrap">
            <div class="progress-label">
                <span class="muted">Progress</span>
                <b id="progress-text"><?= $done ?> of <?= $total ?> tasks · <?= $progress ?>%</b>
            </div>
            <div class="progress" id="progress-bar" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Project progress">
                <div class="progress-fill" id="progress-fill" style="width: <?= $progress ?>%"></div>
            </div>
            <div class="head-actions board-actions">
                <a class="btn btn-secondary btn-inline" href="activity.php?project=<?= $projectId ?>">Activity</a>
                <a class="btn btn-secondary btn-inline" href="report.php?project=<?= $projectId ?>">Contribution report</a>
                <?php if ($isLeader): ?>
                    <a class="btn btn-primary btn-inline" href="task_form.php?project=<?= $projectId ?>">+ Add task</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <p class="alert <?= $messageClass ?>" role="status"><?= e($message) ?></p>
    <?php endif; ?>

    <p id="board-error" class="alert alert-error" role="alert" hidden></p>
    <p id="board-status" class="visually-hidden" role="status" aria-live="polite"></p>
    <?php if (!$isProfessor && $total > 0): ?>
        <p class="muted small drag-hint">
            Drag a card to another column, or use the buttons on it.
            <?php if ($isLeader): ?>
                Tasks in Review wait for you: Approve moves them to Done.
            <?php else: ?>
                Finished a task? Move it to Review with a link to your work; your team leader approves it to Done.
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <div class="board" data-csrf="<?= e(csrf_token()) ?>" data-project="<?= $projectId ?>" data-version="<?= e(board_version($pdo, $projectId)) ?>">
        <?php foreach (TASK_STATUSES as $status => $label): ?>
            <section class="column" data-status="<?= e($status) ?>" aria-label="<?= e($label) ?>">
                <div class="column-head">
                    <h2><span class="dot dot-<?= e($status) ?>"></span><?= e($label) ?></h2>
                    <span class="count"><?= count($columns[$status]) ?></span>
                </div>

                <p class="column-empty" <?= $columns[$status] ? 'hidden' : '' ?>>No tasks here.</p>

                <?php foreach ($columns[$status] as $task): ?>
                    <?php
                    $moves   = can_move_task($task, $userId, $leaderId) ? task_moves($status, $isLeader) : [];
                    $targets = $moves ? task_drop_targets($status, $isLeader) : [];
                    ?>
                    <article class="task-card"
                             data-task-id="<?= (int) $task['task_id'] ?>"
                             data-status="<?= e($status) ?>"
                             data-title="<?= e($task['title']) ?>"
                             data-priority="<?= e($task['priority']) ?>"
                             data-priority-label="<?= e(TASK_PRIORITIES[$task['priority']] ?? $task['priority']) ?>"
                             data-due-label="<?= $task['due_date'] ? e(date('M j', strtotime($task['due_date']))) : '' ?>"
                             data-late="<?= $task['due_date'] && $task['due_date'] < date('Y-m-d') ? '1' : '0' ?>"
                             data-targets="<?= e(implode(' ', $targets)) ?>"
                             <?= $targets ? 'draggable="true"' : '' ?>>
                        <div class="task-top">
                            <?php if ($status === 'done'): ?>
                                <span class="badge badge-done task-badge">Completed</span>
                            <?php elseif ($status === 'review'): ?>
                                <span class="badge badge-review task-badge">Waiting for approval</span>
                            <?php else: ?>
                                <span class="badge badge-<?= e($task['priority']) ?> task-badge"><?= e(TASK_PRIORITIES[$task['priority']] ?? $task['priority']) ?></span>
                            <?php endif; ?>
                            <span class="task-top-right">
                                <?php $comments = (int) $task['comment_count']; ?>
                                <a class="comment-count" href="task.php?id=<?= (int) $task['task_id'] ?>#comments" draggable="false"
                                   aria-label="<?= $comments ?> <?= $comments === 1 ? 'comment' : 'comments' ?> on “<?= e($task['title']) ?>”">
                                    <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.5 3.5h11v7h-6l-3 2.5v-2.5h-2z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg><?= $comments ?>
                                </a>
                                <span class="muted small">#<?= (int) $task['task_id'] ?></span>
                            </span>
                        </div>

                        <h3><a class="task-link" href="task.php?id=<?= (int) $task['task_id'] ?>" draggable="false"><?= e($task['title']) ?></a></h3>

                        <div class="task-meta">
                            <span class="assignee">
                                <span class="avatar avatar-<?= (int) $task['assignee_id'] % 4 ?>" aria-hidden="true"><?= e(initials($task['assignee_name'])) ?></span>
                                <?= e($task['assignee_name'] ?? 'Unassigned') ?>
                            </span>
                            <?php if ($task['due_date']): ?>
                                <span class="task-due <?= is_overdue($task) ? 'overdue' : '' ?>"><?= is_overdue($task) ? 'Overdue · ' : 'Due ' ?><?= e(date('M j', strtotime($task['due_date']))) ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if ($moves || $isLeader): ?>
                            <div class="task-actions">
                                <?php if ($isLeader): ?>
                                    <a class="btn-move" href="task_form.php?task=<?= (int) $task['task_id'] ?>" aria-label="Edit “<?= e($task['title']) ?>”">Edit</a>
                                <?php endif; ?>
                                <?php foreach ($moves as [$to, $buttonLabel]): ?>
                                    <?php if ($to === 'review'): ?>
                                        <?php // Handing in needs a link (FR-31): the hand-in box opens (JavaScript) or the task page's form ?>
                                        <a class="btn-move" href="task.php?id=<?= (int) $task['task_id'] ?>#hand-in" data-handin
                                           aria-label="Hand in “<?= e($task['title']) ?>” for review"><?= e($buttonLabel) ?></a>
                                    <?php else: ?>
                                        <form method="post" action="api/update_task.php">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="task_id" value="<?= (int) $task['task_id'] ?>">
                                            <input type="hidden" name="status" value="<?= e($to) ?>">
                                            <button type="submit" class="btn-move" aria-label="Move “<?= e($task['title']) ?>” to <?= e(TASK_STATUSES[$to]) ?>"><?= e($buttonLabel) ?></button>
                                        </form>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>

    <?php if (!$isProfessor): ?>
        <?php // FR-31: the box that asks for the link when a card goes to Review. JavaScript opens it. ?>
        <dialog id="handin-dialog" class="handin-dialog" aria-labelledby="handin-dialog-title">
            <form class="stack-form" id="handin-form">
                <h2 id="handin-dialog-title">Hand in <span data-handin-title></span></h2>
                <p class="muted small">Give your team leader a link to the work. The leader checks it, then approves the task to Done.</p>
                <p class="alert alert-error" role="alert" data-handin-error hidden></p>
                <label for="handin-link">Link to your work</label>
                <input type="url" id="handin-link" name="link" required maxlength="<?= HANDIN_LINK_MAX ?>"
                       placeholder="https://github.com/you/app/pull/12">
                <span class="muted small">A pull request, a Google Drive file or anything your leader can open.</span>
                <label for="handin-note">What did you finish? <span class="muted">(optional)</span></label>
                <textarea id="handin-note" name="note" rows="3" maxlength="<?= HANDIN_NOTE_MAX ?>"></textarea>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-inline">Move to Review</button>
                    <button type="button" class="btn btn-secondary btn-inline" data-handin-cancel>Cancel</button>
                </div>
                <span class="muted small">The link and your note are posted as a comment on the task.</span>
            </form>
        </dialog>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
