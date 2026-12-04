<?php
// Functions for projects. Used by create_project.php (and later by the join page).

// Make a new invite code like "TS-7K2Q" that no other project uses.
// Letters that look alike (O/0, I/1) are left out so codes are easy to read aloud.
function generate_invite_code(PDO $pdo): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $check = $pdo->prepare('SELECT 1 FROM projects WHERE invite_code = ?');

    for ($try = 0; $try < 20; $try++) {
        $code = 'TS-';
        for ($i = 0; $i < 4; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $check->execute([$code]);
        if (!$check->fetch()) {
            return $code;   // nobody has this code yet
        }
    }
    throw new RuntimeException('Could not make a unique invite code. Try again.');
}

// Clean up what the user typed: " ts kkk7 " or "tskkk7" both become "TS-KKK7".
// Returns null if it cannot be a valid invite code.
function normalize_invite_code(string $input): ?string
{
    $code = strtoupper(preg_replace('/[\s-]+/', '', $input));
    if (!preg_match('/^TS[A-Z0-9]{4}$/', $code)) {
        return null;
    }
    return 'TS-' . substr($code, 2);
}

// Find a project by its invite code. Returns the project row or null.
function find_project_by_code(PDO $pdo, string $code): ?array
{
    $stmt = $pdo->prepare('SELECT project_id, title, invite_code, leader_id FROM projects WHERE invite_code = ?');
    $stmt->execute([$code]);
    $project = $stmt->fetch();
    return $project ?: null;
}

function get_project(PDO $pdo, int $projectId): ?array
{
    $stmt = $pdo->prepare('SELECT project_id, title, invite_code, leader_id FROM projects WHERE project_id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();
    return $project ?: null;
}

// Everyone in a project (for the "Assign to" list), leader first.
function get_project_members(PDO $pdo, int $projectId): array
{
    $stmt = $pdo->prepare(
        'SELECT u.user_id, u.name
         FROM project_members pm
         JOIN users u ON u.user_id = pm.user_id
         JOIN projects p ON p.project_id = pm.project_id
         WHERE pm.project_id = ?
         ORDER BY u.user_id = p.leader_id DESC, u.name'
    );
    $stmt->execute([$projectId]);
    return $stmt->fetchAll();
}

function is_project_member(PDO $pdo, int $projectId, int $userId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $userId]);
    return (bool) $stmt->fetch();
}

// Add a user to a project. Returns false if they were already a member.
function join_project(PDO $pdo, int $projectId, int $userId): bool
{
    if (is_project_member($pdo, $projectId, $userId)) {
        return false;
    }
    $stmt = $pdo->prepare('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)');
    $stmt->execute([$projectId, $userId]);
    return true;
}

// Create a project and add the leader as its first member.
// Both inserts happen in one transaction: either both are saved or neither is.
// Returns ['project_id' => ..., 'invite_code' => ...].
function create_project(PDO $pdo, string $title, int $leaderId): array
{
    $pdo->beginTransaction();
    try {
        $code = generate_invite_code($pdo);

        $stmt = $pdo->prepare('INSERT INTO projects (title, invite_code, leader_id) VALUES (?, ?, ?)');
        $stmt->execute([$title, $code, $leaderId]);
        $projectId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)');
        $stmt->execute([$projectId, $leaderId]);

        $pdo->commit();
        return ['project_id' => $projectId, 'invite_code' => $code];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// The members page (#93): the leader removes a member, a member leaves, the leader deletes the project.

// Take a member out of a project. Their tasks in it become unassigned, so the board and the report still
// count every task; the history keeps their name. Both happen together or not at all.
// Returns the ids of the tasks that were theirs, so the removal can be undone (restore_member()).
function remove_member(PDO $pdo, int $projectId, int $userId): array
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT task_id FROM tasks WHERE project_id = ? AND assignee_id = ? ORDER BY task_id');
        $stmt->execute([$projectId, $userId]);
        $taskIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $pdo->prepare('UPDATE tasks SET assignee_id = NULL WHERE project_id = ? AND assignee_id = ?')->execute([$projectId, $userId]);
        $pdo->prepare('DELETE FROM project_members WHERE project_id = ? AND user_id = ?')->execute([$projectId, $userId]);
        $pdo->commit();
        return $taskIds;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Undo a removal (#95): the member is back in the project, and their old tasks are theirs again. A task that
// was deleted, or that the leader gave to someone else in the meantime, is left as it is.
// Returns how many tasks were given back.
const UNDO_REMOVE_SECONDS = 600;   // the Undo button stays for 10 minutes

function restore_member(PDO $pdo, int $projectId, int $userId, array $taskIds): int
{
    $pdo->beginTransaction();
    try {
        join_project($pdo, $projectId, $userId);
        $back = 0;
        $stmt = $pdo->prepare('UPDATE tasks SET assignee_id = ? WHERE task_id = ? AND project_id = ? AND assignee_id IS NULL');
        foreach ($taskIds as $taskId) {
            $stmt->execute([$userId, (int) $taskId, $projectId]);
            $back += $stmt->rowCount();
        }
        $pdo->commit();
        return $back;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Delete a project with everything in it: its members, tasks, comments, history and hand-ins go with it
// (ON DELETE CASCADE in database/schema.sql). The accounts stay.
function delete_project(PDO $pdo, int $projectId): void
{
    $pdo->prepare('DELETE FROM projects WHERE project_id = ?')->execute([$projectId]);
}

// The leader confirms a delete by typing the project's title (letter case and spaces around it do not count).
function delete_title_matches(string $typed, string $title): bool
{
    return $typed !== '' && mb_strtolower(trim($typed)) === mb_strtolower(trim($title));
}

// How many unfinished tasks each member has in the project: [user_id => count]
function open_task_counts(PDO $pdo, int $projectId): array
{
    $stmt = $pdo->prepare(
        "SELECT assignee_id, COUNT(*) AS open FROM tasks
         WHERE project_id = ? AND assignee_id IS NOT NULL AND status <> 'done'
         GROUP BY assignee_id"
    );
    $stmt->execute([$projectId]);
    $counts = [];
    foreach ($stmt->fetchAll() as $row) {
        $counts[(int) $row['assignee_id']] = (int) $row['open'];
    }
    return $counts;
}
