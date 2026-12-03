<?php
// Professor dashboard: every team's progress on one page, read-only. Issue #10 (US-08, FR-22 to FR-24)
// "Last activity" shows when each team last worked on its board; quiet for over a week is marked (#82).
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/reports.php';
require_once __DIR__ . '/includes/activity.php';
require_role(['professor']);

// One row per project, teams furthest behind first, so the professor sees them at the top.
// Overdue = not handed in and due date before today. "Download all teams (CSV)": export.php (#86).
$teams = get_all_teams($pdo);

$teamCount    = count($teams);
$avgProgress  = $teamCount ? (int) round(array_sum(array_column($teams, 'progress')) / $teamCount) : 0;
$totalOverdue = array_sum(array_column($teams, 'overdue'));
$totalTasks   = array_sum(array_column($teams, 'total'));

$pageTitle = 'All teams';
require __DIR__ . '/includes/header.php';
?>
<main class="container wide">
    <div class="page-head">
        <div>
            <p class="eyebrow">Software Engineering · Fall 2026</p>
            <h1>All teams</h1>
            <p class="muted">Every team's progress on one page. Teams furthest behind are listed first.</p>
        </div>
        <div class="downloads">
            <span class="readonly-badge">
                <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                Read-only access
            </span>
            <a class="btn btn-secondary btn-inline" href="export.php?type=teams"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>All teams (CSV)</a>
        </div>
    </div>

    <div class="stats">
        <div class="stat"><span class="stat-label">Teams</span><span class="stat-value"><?= $teamCount ?></span></div>
        <div class="stat"><span class="stat-label">Average progress</span><span class="stat-value stat-blue"><?= $avgProgress ?>%</span></div>
        <div class="stat"><span class="stat-label">Overdue tasks</span><span class="stat-value <?= $totalOverdue ? 'stat-warn' : '' ?>"><?= $totalOverdue ?></span></div>
        <div class="stat"><span class="stat-label">Tasks in all teams</span><span class="stat-value"><?= $totalTasks ?></span></div>
    </div>

    <section class="card">
        <h2>Team progress</h2>
        <?php if (!$teams): ?>
            <p class="muted">No team has created a project yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Project</th>
                            <th scope="col">Leader</th>
                            <th scope="col" class="num">Members</th>
                            <th scope="col">Progress</th>
                            <th scope="col" class="num">Tasks done</th>
                            <th scope="col">Overdue</th>
                            <th scope="col">Last activity</th>
                            <th scope="col"><span class="visually-hidden">Links</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teams as $t): ?>
                            <tr>
                                <td><b><?= e($t['title']) ?></b></td>
                                <td><?= e($t['leader_name']) ?></td>
                                <td class="num"><?= $t['members'] ?></td>
                                <td>
                                    <span class="mini-progress">
                                        <span class="progress"><span class="progress-fill" style="width: <?= $t['progress'] ?>%"></span></span>
                                        <b><?= $t['progress'] ?>%</b>
                                    </span>
                                </td>
                                <td class="num"><?= $t['done'] ?> / <?= $t['total'] ?></td>
                                <td>
                                    <?php if ($t['overdue']): ?>
                                        <span class="overdue"><?= $t['overdue'] ?> overdue</span>
                                    <?php else: ?>
                                        <span class="muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($t['last'] === null): ?>
                                        <span class="muted">None yet</span>
                                    <?php else: ?>
                                        <time datetime="<?= e(date('c', strtotime($t['last']))) ?>" title="<?= e(date('M j, g:i A', strtotime($t['last']))) ?>"
                                              class="<?= strtotime($t['last']) < strtotime('-' . ACTIVITY_QUIET_DAYS . ' days') ? 'overdue' : '' ?>"><?= e(time_ago($t['last'])) ?></time>
                                    <?php endif; ?>
                                </td>
                                <td class="row-links">
                                    <a href="board.php?project=<?= (int) $t['project_id'] ?>">Board</a>
                                    <a href="activity.php?project=<?= (int) $t['project_id'] ?>">Activity</a>
                                    <a href="report.php?project=<?= (int) $t['project_id'] ?>">Report</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
