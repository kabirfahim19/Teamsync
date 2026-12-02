<?php
// The version of a project's board, for live updates (#77): GET api/board_version.php?project=ID
// board.php asks every few seconds; when the version changed, it fetches the board again and swaps in the
// columns, so a move made on another phone shows up without a reload. Members and professors may ask.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/projects.php';
require_once __DIR__ . '/../includes/tasks.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');   // always the newest answer, never a stored one

function answer(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body);
    exit;
}

if (!is_logged_in()) {
    answer(401, ['message' => 'Please log in first.']);
}
$projectId = (int) ($_GET['project'] ?? 0);
if (!get_project($pdo, $projectId)) {
    answer(404, ['message' => 'Project not found.']);
}
$isProfessor = $_SESSION['role'] === 'professor';
if (!$isProfessor && !is_project_member($pdo, $projectId, (int) $_SESSION['user_id'])) {
    answer(403, ['message' => 'You are not a member of this project.']);
}

answer(200, ['version' => board_version($pdo, $projectId)]);
