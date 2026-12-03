<?php
// CSV export (#86): the contribution report, the task list and (for the professor) all teams, as files that
// Excel, Numbers and Google Sheets open directly. export.php sends them.
//
// - UTF-8 with a byte order mark, so Excel shows names with Korean letters or accents correctly
// - commas, quotes and line breaks inside a value are quoted the CSV way (RFC 4180), lines end with CRLF
// - a value that starts with = + - @ or a tab gets a ' in front, so a spreadsheet never runs it as a formula
//   (CSV injection: a task called =HYPERLINK(...) stays text)

require_once __DIR__ . '/reports.php';    // get_contribution(), get_all_teams(), percent()
require_once __DIR__ . '/activity.php';   // activity_counts(), last_activity(), tasks.php

const EXPORT_TYPES = ['members', 'tasks'];   // of one project; 'teams' is the professor's

// One value as a CSV cell.
function csv_cell(string|int|float|null $value): string
{
    if ($value === null) {
        return '';
    }
    if (is_int($value) || is_float($value)) {
        return (string) $value;
    }
    if ($value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
        $value = "'" . $value;   // text, not a formula
    }
    return preg_match('/[",\r\n]/', $value) ? '"' . str_replace('"', '""', $value) . '"' : $value;
}

// The whole file: a header line and the rows.
function csv_text(array $header, array $rows): string
{
    $lines = [];
    foreach (array_merge([$header], $rows) as $row) {
        $lines[] = implode(',', array_map('csv_cell', $row));
    }
    return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
}

// "teamsync-campus-cafe-order-app-members-2026-12-03.csv"
function csv_filename(string $title, string $type, ?string $today = null): string
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
    $slug = substr($slug, 0, 40) ?: 'project';
    return 'teamsync-' . rtrim($slug, '-') . '-' . $type . '-' . ($today ?? date('Y-m-d')) . '.csv';
}

// The contribution report, one line per member, then Unassigned and All tasks:
// the four columns, the share of the finished work, and what each person did on the board.
function members_csv(PDO $pdo, array $project): array
{
    $projectId = (int) $project['project_id'];
    $report    = get_contribution($pdo, $projectId);
    $totals    = $report['totals'];
    $header    = ['Member', 'Role', 'Done', 'Waiting for approval', 'In progress', 'To do', 'Total',
                  'Share of done work (%)', 'Hand-ins', 'Approvals', 'Comments', 'Last active'];

    $rows = [];
    foreach ($report['members'] as $m) {
        $did  = activity_counts($pdo, $projectId, '1970-01-01 00:00:00', $m['user_id']);
        $last = last_activity($pdo, $projectId, $m['user_id']);
        $rows[] = [$m['name'], $m['user_id'] === (int) $project['leader_id'] ? 'Leader' : 'Member',
                   $m['done'], $m['review'], $m['in_progress'], $m['todo'], $m['total'],
                   percent($m['done'], $totals['done']), $did['handins'], $did['approvals'], $did['comments'],
                   $last ? date('Y-m-d H:i', strtotime($last)) : null];
    }
    $u = $report['unassigned'];
    if ($u['total'] > 0) {
        $rows[] = ['Unassigned', null, $u['done'], $u['review'], $u['in_progress'], $u['todo'], $u['total'],
                   percent($u['done'], $totals['done']), null, null, null, null];
    }
    $rows[] = ['All tasks', null, $totals['done'], $totals['review'], $totals['in_progress'], $totals['todo'],
               $totals['total'], $totals['done'] > 0 ? 100 : 0, null, null, null, null];

    return [$header, $rows];
}

// Every task of the project, in the order it was added.
function tasks_csv(PDO $pdo, array $project): array
{
    $stmt = $pdo->prepare(
        "SELECT t.task_id, t.title, t.status, t.priority, t.due_date, u.name AS assignee,
                (SELECT MIN(e.created_at) FROM task_events e WHERE e.task_id = t.task_id) AS added_at,
                (SELECT MAX(e.created_at) FROM task_events e WHERE e.task_id = t.task_id AND e.to_status = 'done') AS done_at,
                (SELECT COUNT(*) FROM task_comments c WHERE c.task_id = t.task_id) AS comments,
                (SELECT h.link FROM task_handins h WHERE h.task_id = t.task_id ORDER BY h.created_at DESC, h.handin_id DESC LIMIT 1) AS link
         FROM tasks t
         LEFT JOIN users u ON u.user_id = t.assignee_id
         WHERE t.project_id = ?
         ORDER BY t.task_id"
    );
    $stmt->execute([(int) $project['project_id']]);

    $header = ['Task', 'Title', 'Column', 'Priority', 'Assigned to', 'Due date', 'Overdue', 'Added on',
               'Finished on', 'Comments', 'Hand-in link'];
    $rows = [];
    foreach ($stmt->fetchAll() as $t) {
        $rows[] = ['#' . $t['task_id'], $t['title'], TASK_STATUSES[$t['status']] ?? $t['status'], ucfirst($t['priority']),
                   $t['assignee'] ?? 'Unassigned', $t['due_date'], is_overdue($t) ? 'Yes' : 'No',
                   $t['added_at'] ? substr($t['added_at'], 0, 10) : null,
                   $t['status'] === 'done' && $t['done_at'] ? substr($t['done_at'], 0, 10) : null,
                   (int) $t['comments'], $t['link']];
    }
    return [$header, $rows];
}

// All teams for the professor, as on professor.php: teams furthest behind first.
function teams_csv(PDO $pdo): array
{
    $header = ['Project', 'Leader', 'Members', 'Tasks', 'Done', 'Progress (%)', 'Overdue tasks', 'Last activity'];
    $rows = [];
    foreach (get_all_teams($pdo) as $t) {
        $rows[] = [$t['title'], $t['leader_name'], $t['members'], $t['total'], $t['done'], $t['progress'], $t['overdue'],
                   $t['last'] ? date('Y-m-d H:i', strtotime($t['last'])) : null];
    }
    return [$header, $rows];
}
