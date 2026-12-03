<?php
// CSV download (#86), opened from the buttons on report.php and professor.php:
//   export.php?project=ID&type=members   the contribution report of one project
//   export.php?project=ID&type=tasks     every task of one project
//   export.php?type=teams                all teams (professors only)
// Who may download is checked like the pages themselves: members of the project and professors.
// The files are made by includes/export.php.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/projects.php';
require_once __DIR__ . '/includes/export.php';
require_login();

$type        = (string) ($_GET['type'] ?? '');
$userId      = (int) $_SESSION['user_id'];
$isProfessor = $_SESSION['role'] === 'professor';

if ($type === 'teams') {
    if (!$isProfessor) {
        http_response_code(403);
        exit('Only professors can download all teams.');
    }
    [$header, $rows] = teams_csv($pdo);
    $filename = csv_filename('all teams', 'progress');
} elseif (in_array($type, EXPORT_TYPES, true)) {
    $projectId = (int) ($_GET['project'] ?? 0);
    $project   = get_project($pdo, $projectId);
    if (!$project || (!$isProfessor && !is_project_member($pdo, $projectId, $userId))) {
        http_response_code(403);
        exit('Only members of this project and professors can download its data.');
    }
    [$header, $rows] = $type === 'members' ? members_csv($pdo, $project) : tasks_csv($pdo, $project);
    $filename = csv_filename($project['title'], $type);
} else {
    http_response_code(404);
    exit('Unknown download.');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, private');   // team data: not kept by browsers or proxies
echo csv_text($header, $rows);
