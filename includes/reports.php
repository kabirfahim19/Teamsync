<?php
// Contribution report: how many tasks each member has done, is doing and has left. Used by report.php
// All teams: one row per project for the professor (professor.php). Both are also downloaded as CSV (#86).

require_once __DIR__ . '/activity.php';   // last_activity()

// Returns:
// [
//   'members'    => [['user_id', 'name', 'done', 'review', 'in_progress', 'todo', 'total'], ...]  (most done first)
//   'unassigned' => ['done', 'review', 'in_progress', 'todo', 'total']
//   'totals'     => ['done', 'review', 'in_progress', 'todo', 'total']
// ]
function get_contribution(PDO $pdo, int $projectId): array
{
    $stmt = $pdo->prepare(
        "SELECT u.user_id, u.name,
                SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END)        AS done,
                SUM(CASE WHEN t.status = 'review' THEN 1 ELSE 0 END)      AS review,
                SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN t.status = 'todo' THEN 1 ELSE 0 END)        AS todo
         FROM project_members pm
         JOIN users u ON u.user_id = pm.user_id
         LEFT JOIN tasks t ON t.assignee_id = u.user_id AND t.project_id = pm.project_id
         WHERE pm.project_id = ?
         GROUP BY u.user_id, u.name"
    );
    $stmt->execute([$projectId]);

    $members = [];
    foreach ($stmt->fetchAll() as $row) {
        $members[] = count_row($row) + ['user_id' => (int) $row['user_id'], 'name' => $row['name']];
    }
    // Most finished tasks first, then by name
    usort($members, fn($a, $b) => [$b['done'], $a['name']] <=> [$a['done'], $b['name']]);

    $stmt = $pdo->prepare(
        "SELECT SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END)        AS done,
                SUM(CASE WHEN status = 'review' THEN 1 ELSE 0 END)      AS review,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN status = 'todo' THEN 1 ELSE 0 END)        AS todo
         FROM tasks
         WHERE project_id = ? AND assignee_id IS NULL"
    );
    $stmt->execute([$projectId]);
    $unassigned = count_row($stmt->fetch() ?: []);

    $totals = ['done' => 0, 'review' => 0, 'in_progress' => 0, 'todo' => 0, 'total' => 0];
    foreach (array_merge($members, [$unassigned]) as $row) {
        foreach ($totals as $key => $value) {
            $totals[$key] += $row[$key];
        }
    }

    return ['members' => $members, 'unassigned' => $unassigned, 'totals' => $totals];
}

// SUM() can come back as a string or NULL: turn the four counts into whole numbers and add a total.
function count_row(array $row): array
{
    $done       = (int) ($row['done'] ?? 0);
    $review     = (int) ($row['review'] ?? 0);
    $inProgress = (int) ($row['in_progress'] ?? 0);
    $todo       = (int) ($row['todo'] ?? 0);
    return ['done' => $done, 'review' => $review, 'in_progress' => $inProgress, 'todo' => $todo,
            'total' => $done + $review + $inProgress + $todo];
}

// A part as a whole percentage of a total (0 when the total is 0).
function percent(int $part, int $total): int
{
    return $total > 0 ? (int) round($part / $total * 100) : 0;
}

// One row per project for the professor, teams furthest behind first:
// project_id, title, leader_name, members, total, done, overdue (not handed in, due before today), progress, last
function get_all_teams(PDO $pdo, ?string $today = null): array
{
    $stmt = $pdo->prepare(
        "SELECT p.project_id, p.title, u.name AS leader_name,
                (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.project_id) AS members,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id) AS total,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id AND t.status = 'done') AS done,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id AND t.status NOT IN ('review', 'done')
                    AND t.due_date IS NOT NULL AND t.due_date < ?) AS overdue
         FROM projects p
         JOIN users u ON u.user_id = p.leader_id"
    );
    $stmt->execute([$today ?? date('Y-m-d')]);

    $teams = [];
    foreach ($stmt->fetchAll() as $row) {
        $row['project_id'] = (int) $row['project_id'];
        $row['members']    = (int) $row['members'];
        $row['total']      = (int) $row['total'];
        $row['done']       = (int) $row['done'];
        $row['overdue']    = (int) $row['overdue'];
        $row['progress']   = percent($row['done'], $row['total']);
        $row['last']       = last_activity($pdo, $row['project_id']);
        $teams[] = $row;
    }
    usort($teams, fn($a, $b) => [$a['progress'], -$a['overdue'], $a['title']] <=> [$b['progress'], -$b['overdue'], $b['title']]);
    return $teams;
}
