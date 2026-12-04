<?php
// Teamsync automated tests (issue #35).
//
// Run them from the Teamsync folder:
//   php tests/run.php
//   Mac XAMPP: /Applications/XAMPP/xamppfiles/bin/php tests/run.php
//
// Each test checks one rule of the app and names its requirement (FR) and test case (TC) from the SRS.
// Database tests get a new, empty SQLite database in memory, so your MySQL data is never touched
// and XAMPP does not need to be running. GitHub runs this file on every push (.github/workflows/tests.yml).
// The pages themselves (forms, HTTP 403 answers, drag and drop) are still checked by hand with the SRS test cases.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);   // never run from a browser
    exit;
}

date_default_timezone_set('Asia/Seoul');   // same as includes/auth.php
error_reporting(E_ALL);
ini_set('display_errors', '1');

// A PHP warning or notice inside a test makes that test fail.
set_error_handler(function (int $level, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $level)) {
        return false;   // the warning was silenced with @
    }
    throw new ErrorException($message, 0, $level, $file, $line);
});

define('APP_DIR', dirname(__DIR__));

// e() lives in includes/auth.php, but auth.php also starts a session and connects to MySQL,
// so the tests use this copy of it instead of loading auth.php.
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Email settings, as in config/db.php. Email is off unless a test turns it on.
$MAIL_HOST = $MAIL_USER = $MAIL_PASS = $SITE_URL = '';
$MAIL_PORT = 587;
$MAIL_SECURE = 'tls';
$MAIL_FROM_NAME = 'Teamsync';

require_once APP_DIR . '/includes/projects.php';
require_once APP_DIR . '/includes/tasks.php';
require_once APP_DIR . '/includes/reports.php';
require_once APP_DIR . '/includes/mail.php';
require_once APP_DIR . '/includes/reminders.php';
require_once APP_DIR . '/includes/password_resets.php';
require_once APP_DIR . '/includes/login_guard.php';
require_once APP_DIR . '/includes/comments.php';
require_once APP_DIR . '/includes/session.php';
require_once APP_DIR . '/includes/security_headers.php';
require_once APP_DIR . '/includes/invite.php';
require_once APP_DIR . '/includes/burndown.php';
require_once APP_DIR . '/includes/activity.php';
require_once APP_DIR . '/includes/theme.php';
require_once APP_DIR . '/includes/export.php';


// ======================================================================
// A small test runner
// ======================================================================

final class TestFailure extends Exception {}

$results = ['passed' => 0, 'failed' => 0, 'skipped' => 0];
$hasSqlite = extension_loaded('pdo_sqlite');

function group(string $title): void
{
    echo "\n" . $title . "\n";
}

function test(string $name, callable $body): void
{
    global $results;
    $serverBefore = $_SERVER;
    try {
        $body();
        $results['passed']++;
        echo "  PASS  $name\n";
    } catch (Throwable $ex) {
        $results['failed']++;
        $where = $ex instanceof TestFailure
            ? ''
            : ' (' . get_class($ex) . ' in ' . basename($ex->getFile()) . ' line ' . $ex->getLine() . ')';
        echo "  FAIL  $name\n        " . $ex->getMessage() . $where . "\n";
    } finally {
        mail_off();                 // tests that turn email on never leak into the next test
        $_SERVER = $serverBefore;
    }
}

// A test that needs a database: it gets a new, empty one.
function db_test(string $name, callable $body): void
{
    global $hasSqlite, $results;
    if (!$hasSqlite) {
        $results['skipped']++;
        echo "  SKIP  $name (PHP has no pdo_sqlite)\n";
        return;
    }
    test($name, fn() => $body(fresh_db()));
}

function check(bool $condition, string $message = 'expected true, got false'): void
{
    if (!$condition) {
        throw new TestFailure($message);
    }
}

function check_same($expected, $actual, string $label = ''): void
{
    if ($expected !== $actual) {
        throw new TestFailure(($label !== '' ? "$label: " : '') . 'expected ' . show($expected) . ', got ' . show($actual));
    }
}

function show($value): string
{
    return is_array($value)
        ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : var_export($value, true);
}


// ======================================================================
// Helpers for the tests
// ======================================================================

function fresh_db(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(file_get_contents(__DIR__ . '/sqlite_schema.sql'));
    return $pdo;
}

function add_user(PDO $pdo, string $name, string $email, string $role = 'member', string $password = 'demo1234'): int
{
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);   // low cost: the tests stay fast
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, $hash, $role]);
    return (int) $pdo->lastInsertId();
}

function add_task(PDO $pdo, int $projectId, ?int $assigneeId, string $title, string $status = 'todo',
                  ?string $due = null, string $priority = 'medium'): int
{
    $stmt = $pdo->prepare('INSERT INTO tasks (project_id, assignee_id, title, status, priority, due_date) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$projectId, $assigneeId, $title, $status, $priority, $due]);
    return (int) $pdo->lastInsertId();
}

// A project with a leader and two members, made the same way the app makes it.
function make_team(PDO $pdo): array
{
    $leader  = add_user($pdo, 'Yuna Park', 'yuna@demo.test', 'leader');
    $alex    = add_user($pdo, 'Alex Kim', 'alex@demo.test');
    $minji   = add_user($pdo, 'Minji Lee', 'minji@demo.test');
    $project = create_project($pdo, 'Campus Cafe Order App', $leader);
    join_project($pdo, $project['project_id'], $alex);
    join_project($pdo, $project['project_id'], $minji);
    return ['pid' => $project['project_id'], 'code' => $project['invite_code'],
            'leader' => $leader, 'alex' => $alex, 'minji' => $minji];
}

// A date counted from today, e.g. day(1) is tomorrow: "2026-11-16"
function day(int $offset): string
{
    return (new DateTime('today'))->modify(($offset >= 0 ? '+' : '') . $offset . ' days')->format('Y-m-d');
}

function minutes_ago(int $minutes): string
{
    return (new DateTime("-$minutes minutes"))->format('Y-m-d H:i:s');
}

function value(PDO $pdo, string $sql, array $params = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function titles(array $rows): array
{
    return array_column($rows, 'title');
}

function mail_on(array $settings = []): void
{
    $settings += ['host' => 'smtp.example.test', 'port' => 587, 'secure' => 'tls',
                  'user' => 'teamsync.bot@example.test', 'pass' => 'app-password'];
    $GLOBALS['MAIL_HOST']   = $settings['host'];
    $GLOBALS['MAIL_PORT']   = $settings['port'];
    $GLOBALS['MAIL_SECURE'] = $settings['secure'];
    $GLOBALS['MAIL_USER']   = $settings['user'];
    $GLOBALS['MAIL_PASS']   = $settings['pass'];
}

function mail_off(): void
{
    $GLOBALS['MAIL_HOST'] = $GLOBALS['MAIL_USER'] = $GLOBALS['MAIL_PASS'] = $GLOBALS['SITE_URL'] = '';
    $GLOBALS['MAIL_PORT'] = 587;
    $GLOBALS['MAIL_SECURE'] = 'tls';
}

// Table name => column names, read from a CREATE TABLE file (one column per line).
function schema_columns(string $sql): array
{
    $tables  = [];
    $current = null;
    foreach (preg_split('/\R/', $sql) as $line) {
        $line = trim(preg_replace('/--.*$/', '', $line));
        if (preg_match('/^CREATE TABLE (?:IF NOT EXISTS )?(\w+)/i', $line, $m)) {
            $current = strtolower($m[1]);
            $tables[$current] = [];
        } elseif ($current !== null && str_starts_with($line, ')')) {
            $current = null;
        } elseif ($current !== null && preg_match('/^(\w+)\s/', $line, $m)
                  && !in_array(strtoupper($m[1]), ['PRIMARY', 'FOREIGN', 'INDEX', 'UNIQUE', 'KEY', 'CONSTRAINT'], true)) {
            $tables[$current][] = strtolower($m[1]);
        }
    }
    ksort($tables);
    return $tables;
}


// ======================================================================
// The tests
// ======================================================================

echo 'Teamsync automated tests (PHP ' . PHP_VERSION . ")\n";
if (!$hasSqlite) {
    echo "Note: this PHP has no pdo_sqlite, so the database tests are skipped.\n";
}


group('Projects and invite codes (FR-05 to FR-09)');

db_test('TC-05  a new project gets a code like TS-K7QM, without look-alike letters (O, 0, I, 1)', function (PDO $pdo) {
    $leader  = add_user($pdo, 'Yuna Park', 'yuna@demo.test', 'leader');
    $project = create_project($pdo, 'Campus Cafe Order App', $leader);
    check((bool) preg_match('/^TS-[A-HJ-NP-Z2-9]{4}$/', $project['invite_code']), 'bad code ' . $project['invite_code']);
    check_same($project['invite_code'], value($pdo, 'SELECT invite_code FROM projects WHERE project_id = ?', [$project['project_id']]));
});

db_test('TC-05  2,000 generated codes are all different and all easy to read', function (PDO $pdo) {
    $leader = add_user($pdo, 'Yuna Park', 'yuna@demo.test', 'leader');
    $insert = $pdo->prepare('INSERT INTO projects (title, invite_code, leader_id) VALUES (?, ?, ?)');
    $codes  = [];
    for ($i = 0; $i < 2000; $i++) {
        $code = generate_invite_code($pdo);
        $insert->execute(["Project $i", $code, $leader]);
        $codes[] = $code;
    }
    check_same(2000, count(array_unique($codes)), 'different codes');
    $hard = preg_grep('/^TS-[A-HJ-NP-Z2-9]{4}$/', $codes, PREG_GREP_INVERT);
    check($hard === [], 'codes with O, 0, I or 1: ' . implode(', ', array_slice($hard, 0, 5)));
});

db_test('TC-06  after creating a project, the leader is its first member', function (PDO $pdo) {
    $team = make_team($pdo);
    check(is_project_member($pdo, $team['pid'], $team['leader']), 'leader is not a member');
    $names = array_column(get_project_members($pdo, $team['pid']), 'name');
    check_same(['Yuna Park', 'Alex Kim', 'Minji Lee'], $names, 'members (leader first, then by name)');
});

db_test('FR-06  if saving a project fails, no half-made project is left', function (PDO $pdo) {
    try {
        create_project($pdo, 'Broken', 999);   // user 999 does not exist
        throw new TestFailure('create_project should have failed');
    } catch (PDOException $ex) {
        // expected
    }
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM projects'), 'projects left');
    check(!$pdo->inTransaction(), 'the transaction was not closed');
});

test('TC-07  joining with "ts kkk7" (lower case, space) finds the code TS-KKK7', function () {
    check_same('TS-KKK7', normalize_invite_code('ts kkk7'));
    check_same('TS-KKK7', normalize_invite_code('tskkk7'));
    check_same('TS-K7QM', normalize_invite_code('  TS-K7QM  '));
    check_same('TS-K7QM', normalize_invite_code('ts - k7 qm'));
});

test('TC-08  a code that cannot be right is refused', function () {
    foreach (['', 'TS-K7Q', 'TS-K7QMX', 'AB-K7QM', 'TS-K7Q!', 'K7QM'] as $bad) {
        check_same(null, normalize_invite_code($bad), "code '$bad'");
    }
});

db_test('TC-08  an unknown code finds no project, and joining twice is refused', function (PDO $pdo) {
    $team = make_team($pdo);
    check_same(null, find_project_by_code($pdo, 'TS-ZZZZ'), 'unknown code');
    check_same($team['pid'], (int) find_project_by_code($pdo, $team['code'])['project_id'], 'right code');
    check_same(false, join_project($pdo, $team['pid'], $team['alex']), 'second join');
    check_same(1, (int) value($pdo, 'SELECT COUNT(*) FROM project_members WHERE user_id = ?', [$team['alex']]), 'member rows');
});

db_test('TC-09  after joining, the user is a member of the project', function (PDO $pdo) {
    $team = make_team($pdo);
    $newcomer = add_user($pdo, 'Jun Choi', 'jun@demo.test');
    check(!is_project_member($pdo, $team['pid'], $newcomer), 'member before joining');
    check_same(true, join_project($pdo, $team['pid'], $newcomer), 'first join');
    check(is_project_member($pdo, $team['pid'], $newcomer), 'not a member after joining');
});


group('Tasks and the board (FR-10 to FR-15)');

db_test('TC-10  the board has four columns with the right tasks, high priority first', function (PDO $pdo) {
    $team = make_team($pdo);
    add_task($pdo, $team['pid'], $team['alex'], 'Low, tomorrow', 'todo', day(1), 'low');
    add_task($pdo, $team['pid'], $team['alex'], 'High, no date', 'todo', null, 'high');
    add_task($pdo, $team['pid'], $team['alex'], 'High, tomorrow', 'todo', day(1), 'high');
    add_task($pdo, $team['pid'], $team['minji'], 'Medium, today', 'todo', day(0), 'medium');
    add_task($pdo, $team['pid'], $team['minji'], 'Doing', 'in_progress', null);
    add_task($pdo, $team['pid'], $team['minji'], 'Handed in', 'review', null);
    add_task($pdo, $team['pid'], null, 'Finished', 'done', null);
    $columns = get_tasks_by_status($pdo, $team['pid']);
    check_same(['todo', 'in_progress', 'review', 'done'], array_keys($columns), 'columns');
    check_same(['High, tomorrow', 'High, no date', 'Medium, today', 'Low, tomorrow'], titles($columns['todo']), 'To Do order');
    check_same(['Doing'], titles($columns['in_progress']), 'In Progress');
    check_same(['Handed in'], titles($columns['review']), 'Review');
    check_same(['Finished'], titles($columns['done']), 'Done');
});

db_test('FR-10  an empty project still shows all four columns', function (PDO $pdo) {
    $team = make_team($pdo);
    check_same(['todo' => [], 'in_progress' => [], 'review' => [], 'done' => []], get_tasks_by_status($pdo, $team['pid']));
});

test('TC-11  a task past its due date is overdue, unless it is handed in or done', function () {
    check_same(true, is_overdue(['status' => 'todo', 'due_date' => day(-1)]), 'yesterday, To Do');
    check_same(true, is_overdue(['status' => 'in_progress', 'due_date' => day(-5)]), '5 days ago, In Progress');
    check_same(false, is_overdue(['status' => 'done', 'due_date' => day(-1)]), 'yesterday, Done');
    check_same(false, is_overdue(['status' => 'review', 'due_date' => day(-1)]), 'yesterday, handed in to Review');
    check_same(false, is_overdue(['status' => 'todo', 'due_date' => day(0)]), 'today');
    check_same(false, is_overdue(['status' => 'todo', 'due_date' => null]), 'no due date');
});

test('TC-11  due labels: "Due today", "Due tomorrow", "Overdue · Nov 12", "Due Nov 20"', function () {
    check_same('Due today', due_label(day(0)));
    check_same('Due tomorrow', due_label(day(1)));
    check_same('Overdue · ' . (new DateTime(day(-3)))->format('M j'), due_label(day(-3)));
    check_same('Due ' . (new DateTime(day(5)))->format('M j'), due_label(day(5)));
});

test('TC-12  1 of 4 tasks done shows 25%', function () {
    check_same(25, percent(1, 4));
    check_same(67, percent(2, 3), '2 of 3');
    check_same(100, percent(4, 4), '4 of 4');
    check_same(0, percent(0, 0), 'no tasks');
});

test('TC-13  an empty or too long title is refused', function () {
    check_same(['Enter a task title.'], validate_task_input([], [])[1], 'no title');
    check_same(['Enter a task title.'], validate_task_input(['title' => '   '], [])[1], 'only spaces');
    check_same(['The title can be at most 100 characters.'], validate_task_input(['title' => str_repeat('a', 101)], [])[1], '101 letters');
    check_same([], validate_task_input(['title' => str_repeat('a', 100)], [])[1], '100 letters');
    check_same([], validate_task_input(['title' => str_repeat('가', 100)], [])[1], '100 Korean letters');
});

test('TC-13  only a member can be assigned; priority and date must be valid', function () {
    $members = [7, '8'];   // ids can come from the database as numbers or as text
    check_same([], validate_task_input(['title' => 'A', 'assignee_id' => '8'], $members)[1], 'member 8');
    check_same(['Choose a member of this project.'], validate_task_input(['title' => 'A', 'assignee_id' => '9'], $members)[1], 'not a member');
    check_same(['Choose a priority.'], validate_task_input(['title' => 'A', 'priority' => 'urgent'], $members)[1], 'priority');
    check_same(['Enter a valid due date.'], validate_task_input(['title' => 'A', 'due_date' => '2026-02-30'], $members)[1], 'Feb 30');
    check_same(['Enter a valid due date.'], validate_task_input(['title' => 'A', 'due_date' => '16/11/2026'], $members)[1], 'wrong format');
});

test('TC-13  a valid form gives clean data', function () {
    [$data, $errors] = validate_task_input(
        ['title' => '  Write report  ', 'assignee_id' => '3', 'priority' => 'high', 'due_date' => '2026-11-20'], [3]
    );
    check_same([], $errors, 'errors');
    check_same(['title' => 'Write report', 'assignee_id' => 3, 'priority' => 'high', 'due_date' => '2026-11-20'], $data);

    [$data] = validate_task_input(['title' => 'Plan', 'assignee_id' => '', 'due_date' => ''], [3]);
    check_same(['title' => 'Plan', 'assignee_id' => null, 'priority' => 'medium', 'due_date' => null], $data, 'empty fields');
});

db_test('TC-13  a new task starts in To Do', function (PDO $pdo) {
    $team = make_team($pdo);
    $id   = create_task($pdo, $team['pid'], ['title' => 'Draw ER diagram', 'assignee_id' => $team['alex'], 'priority' => 'high', 'due_date' => day(3)]);
    $task = get_task($pdo, $id);
    check_same('todo', $task['status'], 'status');
    check_same('Draw ER diagram', $task['title'], 'title');
    check_same($team['alex'], (int) $task['assignee_id'], 'assignee');
});

db_test('TC-14  edits are saved and a deleted task is gone', function (PDO $pdo) {
    $team = make_team($pdo);
    $id   = add_task($pdo, $team['pid'], $team['alex'], 'Old title', 'in_progress', day(2), 'low');
    update_task($pdo, $id, ['title' => 'New title', 'assignee_id' => $team['minji'], 'priority' => 'high', 'due_date' => day(4)]);
    $task = get_task($pdo, $id);
    check_same('New title', $task['title'], 'title');
    check_same($team['minji'], (int) $task['assignee_id'], 'assignee');
    check_same('high', $task['priority'], 'priority');
    check_same(day(4), $task['due_date'], 'due date');
    check_same('in_progress', $task['status'], 'editing does not move the task');

    delete_task($pdo, $id);
    check_same(null, get_task($pdo, $id), 'after delete');
});

test('TC-15  only the assignee or the leader may move a task', function () {
    $leader = 1;
    check_same(true, can_move_task(['assignee_id' => 5], 5, $leader), 'assignee');
    check_same(true, can_move_task(['assignee_id' => '5'], 5, $leader), 'assignee id as text (MySQL)');
    check_same(true, can_move_task(['assignee_id' => 5], 1, $leader), 'leader');
    check_same(false, can_move_task(['assignee_id' => 5], 7, $leader), 'another member');
    check_same(false, can_move_task(['assignee_id' => null], 7, $leader), 'unassigned, member');
    check_same(true, can_move_task(['assignee_id' => null], 1, $leader), 'unassigned, leader');
});

test('FR-15  each column shows only the moves that make sense', function () {
    check_same([['in_progress', 'Start →']], task_moves('todo', false), 'member, To Do');
    check_same([['todo', '← Back'], ['review', 'Review →']], task_moves('in_progress', false), 'member, In Progress');
    check_same([['in_progress', '← Back']], task_moves('review', false), 'member, Review');
    check_same([], task_moves('done', false), 'member, Done');
    check_same([['in_progress', 'Start →']], task_moves('todo', true), 'leader, To Do');
    check_same([['todo', '← Back'], ['done', 'Done →']], task_moves('in_progress', true), 'leader, In Progress');
    check_same([['in_progress', '← Send back'], ['done', 'Approve →']], task_moves('review', true), 'leader, Review');
    check_same([['in_progress', '← Reopen']], task_moves('done', true), 'leader, Done');
    check_same([], task_moves('lost', true), 'unknown status');
});

test('FR-10  avatar initials: "Kabir Md Fahim" becomes "KM"', function () {
    check_same('KM', initials('Kabir Md Fahim'));
    check_same('M', initials('minji'));
    check_same('KL', initials('  kim   lee '));
    check_same('?', initials(''));
    check_same('?', initials(null));
});


group('Due soon and email reminders (FR-18, FR-19)');

db_test('TC-18  my unfinished tasks due within 2 days are listed, overdue first', function (PDO $pdo) {
    $team = make_team($pdo);
    add_task($pdo, $team['pid'], $team['alex'], 'Tomorrow', 'in_progress', day(1));
    add_task($pdo, $team['pid'], $team['alex'], 'In 2 days', 'todo', day(2));
    add_task($pdo, $team['pid'], $team['alex'], 'Overdue', 'todo', day(-3));
    add_task($pdo, $team['pid'], $team['alex'], 'Today', 'todo', day(0), 'high');
    add_task($pdo, $team['pid'], $team['alex'], 'In 3 days', 'todo', day(3));
    add_task($pdo, $team['pid'], $team['alex'], 'Done already', 'done', day(1));
    add_task($pdo, $team['pid'], $team['alex'], 'Handed in', 'review', day(-1));
    add_task($pdo, $team['pid'], $team['alex'], 'No date', 'todo', null);
    add_task($pdo, $team['pid'], $team['minji'], 'Someone else', 'todo', day(1));
    check_same(['Overdue', 'Today', 'Tomorrow', 'In 2 days'], titles(get_due_soon($pdo, $team['alex'])));
});

db_test('FR-19  reminders are for unfinished tasks due today or tomorrow that got none yet', function (PDO $pdo) {
    $team = make_team($pdo);
    $outsider = add_user($pdo, 'Left Team', 'left@demo.test');   // assigned once, no longer a member
    add_task($pdo, $team['pid'], $team['minji'], 'Tomorrow', 'in_progress', day(1));
    add_task($pdo, $team['pid'], $team['alex'], 'Today', 'todo', day(0));
    add_task($pdo, $team['pid'], $team['alex'], 'Done', 'done', day(1));
    add_task($pdo, $team['pid'], $team['alex'], 'Handed in', 'review', day(1));
    add_task($pdo, $team['pid'], $team['alex'], 'In 2 days', 'todo', day(2));
    add_task($pdo, $team['pid'], $team['alex'], 'Overdue', 'todo', day(-1));
    add_task($pdo, $team['pid'], null, 'Unassigned', 'todo', day(1));
    add_task($pdo, $team['pid'], $outsider, 'Not a member', 'todo', day(1));
    $sent = add_task($pdo, $team['pid'], $team['alex'], 'Already reminded', 'todo', day(1));
    $pdo->exec("UPDATE tasks SET reminder_sent_at = '2026-01-01 09:00:00' WHERE task_id = $sent");

    $due = get_reminders_due($pdo, 10);
    check_same(['Today', 'Tomorrow'], titles($due), 'tasks');
    check_same('minji@demo.test', $due[1]['assignee_email'], 'email of the assignee');
    check_same('Campus Cafe Order App', $due[1]['project_title'], 'project');
});

db_test('TC-19  a reminder can be claimed only once, so nobody gets it twice', function (PDO $pdo) {
    $team = make_team($pdo);
    $id = add_task($pdo, $team['pid'], $team['alex'], 'Slides', 'todo', day(1));
    check_same(true, claim_reminder($pdo, $id), 'first claim');
    check_same(false, claim_reminder($pdo, $id), 'second claim');
    check_same([], get_reminders_due($pdo, 10), 'still due');
    release_reminder($pdo, $id);
    check_same(['Slides'], titles(get_reminders_due($pdo, 10)), 'after release');
});

db_test('FR-19  a new due date or a new assignee gets a new reminder, other edits do not', function (PDO $pdo) {
    $team = make_team($pdo);
    $id = add_task($pdo, $team['pid'], $team['alex'], 'Slides', 'todo', day(1), 'medium');
    $edit = fn(array $changes) => update_task($pdo, $id, $changes + [
        'title' => 'Slides', 'assignee_id' => $team['alex'], 'priority' => 'medium', 'due_date' => day(1)]);
    $sentAt = fn() => value($pdo, 'SELECT reminder_sent_at FROM tasks WHERE task_id = ?', [$id]);

    claim_reminder($pdo, $id);
    $edit(['title' => 'Final slides', 'priority' => 'high']);
    check($sentAt() !== null, 'title or priority change cleared the reminder');

    $edit(['due_date' => day(0)]);
    check_same(null, $sentAt(), 'after a new due date');

    claim_reminder($pdo, $id);
    $edit(['due_date' => day(0), 'assignee_id' => $team['minji']]);
    check_same(null, $sentAt(), 'after a new assignee');
});

db_test('FR-19  with email turned off, nothing is sent and nothing changes', function (PDO $pdo) {
    $team = make_team($pdo);
    add_task($pdo, $team['pid'], $team['alex'], 'Slides', 'todo', day(1));
    check_same(['enabled' => false, 'sent' => 0, 'skipped' => 0, 'failed' => 0], send_due_reminders($pdo, 'http://localhost/Teamsync'));
    check_same(['Slides'], titles(get_reminders_due($pdo, 10)), 'still waiting for its reminder');
});

db_test('FR-19  demo accounts (.test emails) are marked as reminded without sending', function (PDO $pdo) {
    $team = make_team($pdo);
    add_task($pdo, $team['pid'], $team['alex'], 'Slides', 'todo', day(1));
    add_task($pdo, $team['pid'], $team['minji'], 'Report', 'todo', day(0));
    mail_on();
    check_same(['enabled' => true, 'sent' => 0, 'skipped' => 2, 'failed' => 0], send_due_reminders($pdo, 'http://localhost/Teamsync'), 'first visit');
    check_same(['enabled' => true, 'sent' => 0, 'skipped' => 0, 'failed' => 0], send_due_reminders($pdo, 'http://localhost/Teamsync'), 'second visit');
});

db_test('FR-19  when the mail server does not answer, the reminder is tried again later', function (PDO $pdo) {
    $team = make_team($pdo);
    $real = add_user($pdo, 'Real Student', 'real.student@gmail.com');
    join_project($pdo, $team['pid'], $real);
    $first  = add_task($pdo, $team['pid'], $real, 'Slides', 'todo', day(0));
    $second = add_task($pdo, $team['pid'], $real, 'Report', 'todo', day(1));
    mail_on(['host' => '127.0.0.1', 'port' => 1, 'secure' => '']);   // nothing listens on port 1

    $log = tempnam(sys_get_temp_dir(), 'teamsync-test');
    $oldLog = ini_set('error_log', $log);   // keep the "email failed" log line out of the test output
    try {
        $result = send_due_reminders($pdo, 'http://localhost/Teamsync');
    } finally {
        ini_set('error_log', (string) $oldLog);
        $logged = (string) file_get_contents($log);
        unlink($log);
    }
    check_same(['enabled' => true, 'sent' => 0, 'skipped' => 0, 'failed' => 1], $result, 'result');
    check(str_contains($logged, 'real.student@gmail.com'), 'the failure was not logged');
    check_same([$first, $second], array_map('intval', array_column(get_reminders_due($pdo, 10), 'task_id')), 'both still waiting');
});

db_test('FR-19  the task page says when the reminder was emailed, or why there is none yet', function (PDO $pdo) {
    $team = make_team($pdo);
    $real = add_user($pdo, 'Real Student', 'real.student@gmail.com');
    join_project($pdo, $team['pid'], $real);
    $status = fn(int $id) => reminder_status(get_task_details($pdo, $id));

    mail_on();
    $waiting = add_task($pdo, $team['pid'], $real, 'Slides', 'todo', day(3));
    check_same('Not sent yet: it goes out when the task is due today or tomorrow', $status($waiting), 'waiting');

    $sent = add_task($pdo, $team['pid'], $real, 'Report', 'in_progress', day(1));
    $pdo->exec("UPDATE tasks SET reminder_sent_at = '2026-11-28 01:02:00' WHERE task_id = $sent");
    check_same('Emailed Nov 28, 1:02 AM', $status($sent), 'emailed');
    move_task($pdo, $sent, 'in_progress', 'review', $real, ['link' => 'https://example.com/pr/1', 'note' => '']);
    check_same('Emailed Nov 28, 1:02 AM', $status($sent), 'still shown after the hand-in');

    $demo = add_task($pdo, $team['pid'], $team['alex'], 'Poster', 'todo', day(1));
    $pdo->exec("UPDATE tasks SET reminder_sent_at = '2026-11-28 01:02:00' WHERE task_id = $demo");
    check_same('None: the assignee has a demo address', $status($demo), 'demo account: skipped, not emailed');

    check_same('None needed: handed in', $status(add_task($pdo, $team['pid'], $real, 'Done', 'done', day(1))), 'done');
    check_same('None: the task has no due date', $status(add_task($pdo, $team['pid'], $real, 'Someday', 'todo', null)), 'no date');
    check_same('None: nobody is assigned', $status(add_task($pdo, $team['pid'], null, 'Open', 'todo', day(1))), 'unassigned');
    check_same('None: the due date has passed', $status(add_task($pdo, $team['pid'], $real, 'Late', 'todo', day(-2))), 'overdue');

    mail_off();
    check_same('None: email is not set up on this site', $status($waiting), 'email off');
});

test('FR-19  the reminder email names the task, the project and the board link', function () {
    [$subject, $html, $text] = reminder_email([
        'title' => 'Write report', 'due_date' => day(1), 'priority' => 'high', 'project_id' => 3,
        'project_title' => 'Bus Arrival Bot', 'assignee_name' => 'Alex <Kim>',
    ], 'https://teamsync-du.fwh.is/');
    check_same('Reminder: "Write report" is due tomorrow', $subject, 'subject');
    check(str_contains($text, 'Priority: High'), 'priority missing');
    check(str_contains($text, 'https://teamsync-du.fwh.is/board.php?project=3'), 'board link missing');
    check(str_contains($html, 'Alex &lt;Kim&gt;') && !str_contains($html, '<Kim>'), 'name is not escaped in the HTML');
});


group('Contribution report (FR-20)');

db_test('TC-20  per-member counts match the board, most done first', function (PDO $pdo) {
    $team = make_team($pdo);
    foreach (['done', 'done', 'in_progress'] as $status) {
        add_task($pdo, $team['pid'], $team['alex'], "Alex $status", $status);
    }
    foreach (['done', 'todo', 'todo', 'review'] as $status) {
        add_task($pdo, $team['pid'], $team['minji'], "Minji $status", $status);
    }
    add_task($pdo, $team['pid'], null, 'Nobody todo', 'todo');
    add_task($pdo, $team['pid'], null, 'Nobody done', 'done');
    // A task in another project must not count here.
    $other = create_project($pdo, 'Library Seat Finder', $team['alex']);
    add_task($pdo, $other['project_id'], $team['alex'], 'Other project', 'done');

    $report = get_contribution($pdo, $team['pid']);
    $rows = array_map(fn($m) => [$m['name'], $m['done'], $m['review'], $m['in_progress'], $m['todo'], $m['total']], $report['members']);
    check_same([['Alex Kim', 2, 0, 1, 0, 3], ['Minji Lee', 1, 1, 0, 2, 4], ['Yuna Park', 0, 0, 0, 0, 0]], $rows, 'members');
    check_same(['done' => 1, 'review' => 0, 'in_progress' => 0, 'todo' => 1, 'total' => 2], $report['unassigned'], 'unassigned');
    check_same(['done' => 4, 'review' => 1, 'in_progress' => 1, 'todo' => 3, 'total' => 9], $report['totals'], 'totals');
    check_same(44, percent($report['totals']['done'], $report['totals']['total']), 'progress: a task in Review is not done yet');
});

test('FR-20  counts from the database become whole numbers', function () {
    check_same(['done' => 2, 'review' => 1, 'in_progress' => 0, 'todo' => 1, 'total' => 4],
               count_row(['done' => '2', 'review' => '1', 'in_progress' => null, 'todo' => '1']));
    check_same(['done' => 0, 'review' => 0, 'in_progress' => 0, 'todo' => 0, 'total' => 0], count_row([]));
});


group('Password reset (FR-26)');

db_test('FR-26  a reset link has a long random token, and only its hash is stored', function (PDO $pdo) {
    $user  = add_user($pdo, 'Alex Kim', 'alex@demo.test');
    $token = create_reset_token($pdo, $user);
    check((bool) preg_match('/^[0-9a-f]{64}$/', $token), 'token is not 64 hex letters');
    check_same(hash('sha256', $token), value($pdo, 'SELECT token_hash FROM password_resets WHERE user_id = ?', [$user]), 'stored hash');
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM password_resets WHERE token_hash = ?', [$token]), 'the token itself is stored');
    check_same('alex@demo.test', find_valid_reset($pdo, $token)['email'], 'link finds the user');
});

db_test('FR-26  a link works for 1 hour', function (PDO $pdo) {
    $user  = add_user($pdo, 'Alex Kim', 'alex@demo.test');
    $token = create_reset_token($pdo, $user);
    $row   = $pdo->query('SELECT created_at, expires_at FROM password_resets')->fetch();
    check_same(3600, strtotime($row['expires_at']) - strtotime($row['created_at']), 'seconds');
    $pdo->exec("UPDATE password_resets SET expires_at = '" . minutes_ago(1) . "'");
    check_same(null, find_valid_reset($pdo, $token), 'expired link');
});

db_test('FR-26  a wrong or made-up token is refused', function (PDO $pdo) {
    $user = add_user($pdo, 'Alex Kim', 'alex@demo.test');
    create_reset_token($pdo, $user);
    foreach (['', 'abc', str_repeat('g', 64), bin2hex(random_bytes(32)), "' OR 1=1 --"] as $bad) {
        check_same(null, find_valid_reset($pdo, $bad), "token '$bad'");
    }
});

db_test('FR-26  a new link makes the older link stop working', function (PDO $pdo) {
    $user = add_user($pdo, 'Alex Kim', 'alex@demo.test');
    $old  = create_reset_token($pdo, $user);
    $new  = create_reset_token($pdo, $user);
    check_same(null, find_valid_reset($pdo, $old), 'old link');
    check(find_valid_reset($pdo, $new) !== null, 'new link does not work');
});

db_test('FR-26  the new password works and the link cannot be used again', function (PDO $pdo) {
    $user  = add_user($pdo, 'Alex Kim', 'alex@demo.test', 'member', 'demo1234');
    $token = create_reset_token($pdo, $user);
    reset_password($pdo, find_valid_reset($pdo, $token), 'new-password-42');
    $hash = value($pdo, 'SELECT password_hash FROM users WHERE user_id = ?', [$user]);
    check(password_verify('new-password-42', $hash), 'new password does not work');
    check(!password_verify('demo1234', $hash), 'old password still works');
    check_same(null, find_valid_reset($pdo, $token), 'used link');
});

db_test('FR-26  at most one email per account every 2 minutes', function (PDO $pdo) {
    $user = add_user($pdo, 'Alex Kim', 'alex@demo.test');
    check_same(false, reset_requested_recently($pdo, $user), 'before any link');
    create_reset_token($pdo, $user);
    check_same(true, reset_requested_recently($pdo, $user), 'just after a link');
    $pdo->exec("UPDATE password_resets SET created_at = '" . minutes_ago(3) . "'");
    check_same(false, reset_requested_recently($pdo, $user), '3 minutes later');
});

db_test('FR-26  an unknown email finds no account', function (PDO $pdo) {
    add_user($pdo, 'Alex Kim', 'alex@demo.test');
    check_same(null, find_user_by_email($pdo, 'nobody@demo.test'));
    check_same('Alex Kim', find_user_by_email($pdo, 'alex@demo.test')['name']);
});

test('FR-26  the reset email has the link and escapes the name', function () {
    [$subject, $html, $text] = reset_email('Kim <b>', 'https://teamsync-du.fwh.is/reset_password.php?token=abc');
    check_same('Reset your Teamsync password', $subject, 'subject');
    check(str_contains($text, 'https://teamsync-du.fwh.is/reset_password.php?token=abc'), 'link missing in text');
    check(str_contains($html, 'Kim &lt;b&gt;'), 'name is not escaped in the HTML');
});


group('Login protection (FR-27)');

// Wrong-password tries for $email, $minutesAgo each.
function fails_at(PDO $pdo, string $email, array $minutesAgo): void
{
    $stmt = $pdo->prepare('INSERT INTO login_attempts (email, attempted_at) VALUES (?, ?)');
    foreach ($minutesAgo as $m) {
        $stmt->execute([$email, minutes_ago($m)]);
    }
}

db_test('FR-27  4 wrong passwords still allow logging in, the 5th blocks it for 15 minutes', function (PDO $pdo) {
    for ($i = 0; $i < 4; $i++) {
        record_failed_login($pdo, 'alex@demo.test');
    }
    check_same(0, login_wait_minutes($pdo, 'alex@demo.test'), 'after 4');
    record_failed_login($pdo, 'alex@demo.test');
    check_same(15, login_wait_minutes($pdo, 'alex@demo.test'), 'after 5');
});

db_test('FR-27  the block is per email and ignores upper/lower case', function (PDO $pdo) {
    fails_at($pdo, 'alex@demo.test', [0, 0, 0, 0, 0]);
    check_same(15, login_wait_minutes($pdo, 'ALEX@Demo.Test'), 'same email, other case');
    check_same(15, login_wait_minutes($pdo, '  alex@demo.test '), 'with spaces');
    check_same(0, login_wait_minutes($pdo, 'minji@demo.test'), 'another email');
    record_failed_login($pdo, 'Minji@DEMO.test');
    check_same('minji@demo.test', value($pdo, "SELECT email FROM login_attempts WHERE email LIKE 'minji%'"), 'stored email');
});

db_test('FR-27  the block ends 15 minutes after the last try', function (PDO $pdo) {
    fails_at($pdo, 'alex@demo.test', [14, 13, 12, 11, 10]);
    check_same(5, login_wait_minutes($pdo, 'alex@demo.test'), 'last try 10 minutes ago');
    $pdo->exec('DELETE FROM login_attempts');
    fails_at($pdo, 'alex@demo.test', [20, 19, 18, 17, 16]);
    check_same(0, login_wait_minutes($pdo, 'alex@demo.test'), 'last try 16 minutes ago');
});

db_test('FR-27  5 tries spread over more than 15 minutes do not block', function (PDO $pdo) {
    fails_at($pdo, 'alex@demo.test', [20, 15, 10, 5, 0]);
    check_same(0, login_wait_minutes($pdo, 'alex@demo.test'));
});

db_test('FR-27  a correct login or a new password clears the count', function (PDO $pdo) {
    fails_at($pdo, 'alex@demo.test', [0, 0, 0, 0, 0]);
    clear_failed_logins($pdo, 'Alex@Demo.test');
    check_same(0, login_wait_minutes($pdo, 'alex@demo.test'), 'after clearing');
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM login_attempts'), 'rows left');
});

db_test('FR-27  an email with no account is blocked the same way (it does not show who has one)', function (PDO $pdo) {
    add_user($pdo, 'Alex Kim', 'alex@demo.test');
    fails_at($pdo, 'alex@demo.test', [0, 0, 0, 0, 0]);
    fails_at($pdo, 'ghost@demo.test', [0, 0, 0, 0, 0]);
    check_same(login_wait_minutes($pdo, 'alex@demo.test'), login_wait_minutes($pdo, 'ghost@demo.test'));
});

db_test('FR-27  tries older than a day are deleted', function (PDO $pdo) {
    fails_at($pdo, 'old@demo.test', [60 * 24 + 5]);
    record_failed_login($pdo, 'alex@demo.test');
    check_same(0, (int) value($pdo, "SELECT COUNT(*) FROM login_attempts WHERE email = 'old@demo.test'"), 'old rows');
    check_same(1, (int) value($pdo, "SELECT COUNT(*) FROM login_attempts WHERE email = 'alex@demo.test'"), 'new row');
});


group('Task comments (FR-28)');

test('FR-28  an empty or too long comment is refused', function () {
    check_same(['Write a comment first.'], validate_comment('')[1], 'empty');
    check_same(['Write a comment first.'], validate_comment("  \n\t ")[1], 'only spaces');
    check_same(['A comment can be at most 1000 characters.'], validate_comment(str_repeat('a', 1001))[1], '1001 letters');
    check_same([], validate_comment(str_repeat('a', 1000))[1], '1000 letters');
    check_same([], validate_comment(str_repeat('가', 1000))[1], '1000 Korean letters');
});

test('FR-28  a comment is trimmed and keeps its line breaks', function () {
    check_same(["First line\nSecond line", []], validate_comment("  First line\r\nSecond line \n"));
    check_same(['<b>Hi</b> & bye', []], validate_comment('<b>Hi</b> & bye'), 'stored as typed, escaped only when shown');
});

db_test('FR-28  comments are listed oldest first with their author', function (PDO $pdo) {
    $team = make_team($pdo);
    $task = add_task($pdo, $team['pid'], $team['alex'], 'Slides', 'todo', day(1));
    $first = add_comment($pdo, $task, $team['alex'], 'I started the slides.');
    $pdo->exec("UPDATE task_comments SET created_at = '" . minutes_ago(30) . "' WHERE comment_id = $first");
    add_comment($pdo, $task, $team['leader'], 'Great, thanks!');
    $other = add_task($pdo, $team['pid'], $team['minji'], 'Report', 'todo');
    add_comment($pdo, $other, $team['minji'], 'Not on the slides task.');

    $comments = get_comments($pdo, $task);
    check_same(['I started the slides.', 'Great, thanks!'], array_column($comments, 'body'), 'comments');
    check_same(['Alex Kim', 'Yuna Park'], array_column($comments, 'author_name'), 'authors');
});

db_test('FR-28  each card on the board shows its number of comments', function (PDO $pdo) {
    $team  = make_team($pdo);
    $busy  = add_task($pdo, $team['pid'], $team['alex'], 'Busy task', 'in_progress');
    $quiet = add_task($pdo, $team['pid'], $team['alex'], 'Quiet task', 'in_progress');
    add_comment($pdo, $busy, $team['alex'], 'One');
    add_comment($pdo, $busy, $team['minji'], 'Two');
    $counts = array_column(get_tasks_by_status($pdo, $team['pid'])['in_progress'], 'comment_count', 'title');
    check_same(2, (int) $counts['Busy task'], 'busy task');
    check_same(0, (int) $counts['Quiet task'], 'quiet task');
});

test('FR-28  only the author or the team leader may delete a comment', function () {
    $leader  = 1;
    $comment = ['user_id' => 5];
    check_same(true, can_delete_comment($comment, 5, $leader), 'author');
    check_same(true, can_delete_comment(['user_id' => '5'], 5, $leader), 'author id as text (MySQL)');
    check_same(true, can_delete_comment($comment, 1, $leader), 'leader');
    check_same(false, can_delete_comment($comment, 7, $leader), 'another member');
});

db_test('FR-28  a deleted comment is gone, and deleting a task deletes its comments', function (PDO $pdo) {
    $team = make_team($pdo);
    $task = add_task($pdo, $team['pid'], $team['alex'], 'Slides');
    $keep = add_comment($pdo, $task, $team['alex'], 'Keep me');
    $gone = add_comment($pdo, $task, $team['minji'], 'Delete me');
    delete_comment($pdo, $gone);
    check_same(null, get_comment($pdo, $gone), 'deleted comment');
    check_same('Keep me', get_comment($pdo, $keep)['body'], 'other comment');

    delete_task($pdo, $task);
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM task_comments'), 'comments after deleting the task');
});

test('FR-28  comment times read "Today, 4:05 PM", "Yesterday, 9:30 AM" or "Nov 12, 2:15 PM"', function () {
    check_same('Today, 4:05 PM', comment_time(day(0) . ' 16:05:00'));
    check_same('Yesterday, 9:30 AM', comment_time(day(-1) . ' 09:30:00'));
    $older = day(-3) . ' 14:15:00';
    check_same((new DateTime($older))->format('M j') . ', 2:15 PM', comment_time($older));
});

db_test('FR-28  the task page gets the task with its assignee', function (PDO $pdo) {
    $team = make_team($pdo);
    $mine = add_task($pdo, $team['pid'], $team['minji'], 'Draw UML', 'in_progress', day(3), 'high');
    $free = add_task($pdo, $team['pid'], null, 'Nobody yet');
    $task = get_task_details($pdo, $mine);
    check_same(['Draw UML', 'in_progress', 'high', day(3), 'Minji Lee'],
               [$task['title'], $task['status'], $task['priority'], $task['due_date'], $task['assignee_name']]);
    check_same(null, get_task_details($pdo, $free)['assignee_name'], 'unassigned');
    check_same(null, get_task_details($pdo, 999), 'missing task');
});


group('Leader approval: the Review column (FR-30)');

test('FR-30  a member moves their own task between To Do, In Progress and Review, never into or out of Done', function () {
    $task = fn(string $status) => ['assignee_id' => 7, 'status' => $status];
    check_same(true, can_move_task_to($task('in_progress'), 7, 1, 'review'), 'hand in');
    check_same(true, can_move_task_to($task('review'), 7, 1, 'in_progress'), 'take it back');
    check_same(true, can_move_task_to($task('todo'), 7, 1, 'review'), 'straight to Review');
    check_same(false, can_move_task_to($task('in_progress'), 7, 1, 'done'), 'into Done');
    check_same(false, can_move_task_to($task('review'), 7, 1, 'done'), 'approve own task');
    check_same(false, can_move_task_to($task('done'), 7, 1, 'in_progress'), 'out of Done');
    check_same(false, can_move_task_to($task('in_progress'), 8, 1, 'review'), "another member's task");
    check_same(false, can_move_task_to($task('todo'), 7, 1, 'todo'), 'same column');
});

test('FR-30  the leader may move any task to any other column, Review to Done included', function () {
    foreach (array_keys(TASK_STATUSES) as $from) {
        foreach (array_keys(TASK_STATUSES) as $to) {
            check_same($from !== $to, can_move_task_to(['assignee_id' => 7, 'status' => $from], 1, 1, $to), "$from to $to");
        }
    }
});

test('FR-30  every button on a card leads to a column the user may drop the card in', function () {
    foreach ([true, false] as $isLeader) {
        foreach (array_keys(TASK_STATUSES) as $status) {
            foreach (task_moves($status, $isLeader) as [$to]) {
                check(in_array($to, task_drop_targets($status, $isLeader), true),
                      ($isLeader ? 'leader' : 'member') . ": button from $status to $to is not allowed");
            }
        }
    }
});

db_test('FR-30  a task in Review is handed in: not late, not in "Due soon", no reminder', function (PDO $pdo) {
    $team = make_team($pdo);
    add_task($pdo, $team['pid'], $team['alex'], 'Handed in late', 'review', day(-2));
    add_task($pdo, $team['pid'], $team['alex'], 'Handed in early', 'review', day(1));
    add_task($pdo, $team['pid'], $team['alex'], 'Still working', 'in_progress', day(1));
    check_same(false, is_overdue(['status' => 'review', 'due_date' => day(-2)]), 'not overdue');
    check_same(['Still working'], titles(get_due_soon($pdo, $team['alex'])), 'due soon');
    check_same(['Still working'], titles(get_reminders_due($pdo, 10)), 'reminders');
});

db_test('FR-30  the leader sees the tasks waiting for approval, only in projects they lead', function (PDO $pdo) {
    $team = make_team($pdo);
    add_task($pdo, $team['pid'], $team['minji'], 'Menu page layout', 'review');
    add_task($pdo, $team['pid'], $team['alex'], 'Login page', 'in_progress');
    $otherLeader = add_user($pdo, 'Hyunwoo Lim', 'hyunwoo@demo.test', 'leader');
    $other = create_project($pdo, 'Bus Arrival Bot', $otherLeader);
    add_task($pdo, $other['project_id'], $otherLeader, 'Other team', 'review');
    $waiting = get_waiting_for_review($pdo, $team['leader']);
    check_same(['Menu page layout'], titles($waiting), 'tasks');
    check_same('Minji Lee', $waiting[0]['assignee_name'], 'who handed it in');
    check_same([], get_waiting_for_review($pdo, $team['minji']), 'a member leads nothing');
});

test('FR-30  the move API checks the column as well as the person', function () {
    $api = file_get_contents(APP_DIR . '/api/update_task.php');
    check(str_contains($api, 'can_move_task_to($task, $userId'), 'api/update_task.php must call can_move_task_to()');
    check(strpos($api, 'can_move_task_to(') < strpos($api, 'move_task($pdo'), 'the check must come before the move');
});


group('Task history (FR-29)');

db_test('FR-29  adding a task and every move are written into its history, oldest first', function (PDO $pdo) {
    $t = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['minji'], 'Menu page layout');
    add_task_event($pdo, $id, $t['leader'], null, 'todo');
    move_task($pdo, $id, 'todo', 'in_progress', $t['minji']);
    move_task($pdo, $id, 'in_progress', 'done', $t['leader']);
    check_same('done', value($pdo, 'SELECT status FROM tasks WHERE task_id = ?', [$id]), 'the task itself moved');
    check_same([
        'Yuna Park added the task',
        'Minji Lee moved it from To Do to In Progress',
        'Yuna Park moved it from In Progress to Done',
    ], array_map('task_event_text', get_task_events($pdo, $id)));
});

db_test('FR-29  each line has the time it happened (Korean time, from PHP)', function (PDO $pdo) {
    $t = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['minji'], 'Menu page layout');
    $before = date('Y-m-d H:i:s');
    move_task($pdo, $id, 'todo', 'in_progress', $t['minji']);
    $at = get_task_events($pdo, $id)[0]['created_at'];
    check($at >= $before && $at <= date('Y-m-d H:i:s'), "time $at is not now");
    check(str_starts_with(comment_time($at), 'Today, '), 'shown as "Today, …"');
});

db_test('FR-29  a deleted account\'s lines stay in the history, without its name', function (PDO $pdo) {
    $t = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['minji'], 'Menu page layout', 'in_progress');
    move_task($pdo, $id, 'in_progress', 'done', $t['minji']);
    $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$t['minji']]);
    check_same(['A deleted account moved it from In Progress to Done'], array_map('task_event_text', get_task_events($pdo, $id)));
});

db_test('FR-29  deleting a task deletes its history', function (PDO $pdo) {
    $t = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['minji'], 'Menu page layout');
    move_task($pdo, $id, 'todo', 'in_progress', $t['minji']);
    delete_task($pdo, $id);
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM task_events WHERE task_id = ?', [$id]));
});

test('FR-29  every move goes through move_task(), so no move is missing from the history', function () {
    $bad = [];
    foreach (app_pages() + ['includes/projects.php' => APP_DIR . '/includes/projects.php', 'includes/reports.php' => APP_DIR . '/includes/reports.php'] as $relative => $path) {
        if (preg_match('/UPDATE\s+tasks\s+SET\s+status/i', file_get_contents($path))) {
            $bad[] = $relative;
        }
    }
    check($bad === [], 'changes a status without writing the history: ' . implode(', ', $bad));
    check(str_contains(file_get_contents(APP_DIR . '/api/update_task.php'), 'move_task('), 'api/update_task.php must use move_task()');
    check((bool) preg_match('/\$newId = create_task\(.*\n\s*add_task_event\(\$pdo, \$newId/', file_get_contents(APP_DIR . '/task_form.php')),
          'task_form.php must write "added the task" into the history');
});


group('Hand-in with a link to the work (FR-31)');

test('FR-31  a hand-in needs a web link; the note is optional', function () {
    $error = fn(string $link, string $note = '') => validate_handin($link, $note)[2];
    check_same(['Add a link to your work, for example a pull request or a Google Drive file.'], $error('  '), 'no link');
    $notWeb = ['The link must be a web address that starts with https:// or http://.'];
    check_same($notWeb, $error('github.com/team/app/pull/3'), 'no https://');
    check_same($notWeb, $error('ftp://files.example.com/report.pdf'), 'ftp');
    check_same($notWeb, $error('java' . 'script:alert(1)'), 'a script address');
    check_same($notWeb, $error('https://exa mple.com'), 'a space inside');
    check_same(['The link can be at most 500 characters.'], $error('https://example.com/' . str_repeat('a', 481)), '501 characters');
    check_same([], $error('https://example.com/' . str_repeat('a', 480)), '500 characters');
    check_same(['The note can be at most 400 characters.'], $error('https://example.com', str_repeat('가', 401)), 'long note');
    check_same(['https://github.com/team/app/pull/3', "Cart done\nand tested", []],
               validate_handin(' https://github.com/team/app/pull/3 ', " Cart done\r\nand tested "), 'trimmed');
    check_same([], $error('http://drive.google.com/file/d/abc/view?usp=sharing'), 'http and a query');
});

test('FR-31  the hand-in comment has the note (or "Ready for review.") and the link', function () {
    check_same("Cart done.\nWork: https://example.com/pull/3", handin_comment('https://example.com/pull/3', 'Cart done.'));
    check_same("Ready for review.\nWork: https://example.com/pull/3", handin_comment('https://example.com/pull/3', ''));
    $longest = handin_comment('https://example.com/' . str_repeat('a', 480), str_repeat('a', 400));
    check_same([], validate_comment($longest)[1], 'the longest hand-in still fits in one comment');
});

db_test('FR-31  moving a task to Review with a link saves the move, the history, the comment and the link together', function (PDO $pdo) {
    $t  = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['minji'], 'Menu page layout', 'in_progress');
    move_task($pdo, $id, 'in_progress', 'review', $t['minji'], ['link' => 'https://example.com/pull/7', 'note' => 'Menu page done.']);
    check_same('review', value($pdo, 'SELECT status FROM tasks WHERE task_id = ?', [$id]), 'status');
    check_same(['Minji Lee moved it from In Progress to Review'], array_map('task_event_text', get_task_events($pdo, $id)), 'history');
    $comments = get_comments($pdo, $id);
    check_same(["Menu page done.\nWork: https://example.com/pull/7"], array_column($comments, 'body'), 'comment');
    check_same('Minji Lee', $comments[0]['author_name'], 'comment author');
    check_same('https://example.com/pull/7', get_waiting_for_review($pdo, $t['leader'])[0]['handin_link'], 'link for the leader');
});

db_test('FR-31  if the link cannot be saved, the task does not move either', function (PDO $pdo) {
    $t  = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['minji'], 'Menu page layout', 'in_progress');
    $pdo->exec('DROP TABLE task_handins');   // saving the link fails
    try {
        move_task($pdo, $id, 'in_progress', 'review', $t['minji'], ['link' => 'https://example.com/pull/7', 'note' => '']);
        check(false, 'move_task() should have failed');
    } catch (PDOException $ex) {
        // expected
    }
    check_same('in_progress', value($pdo, 'SELECT status FROM tasks WHERE task_id = ?', [$id]), 'status');
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM task_events'), 'history lines');
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM task_comments'), 'comments');
});

db_test('FR-31  the leader\'s list shows the newest link; a task handed in without one shows none', function (PDO $pdo) {
    $t     = make_team($pdo);
    $menu  = add_task($pdo, $t['pid'], $t['minji'], 'Menu page layout', 'in_progress');
    $login = add_task($pdo, $t['pid'], $t['alex'], 'Login page', 'review');   // in Review from before FR-31
    move_task($pdo, $menu, 'in_progress', 'review', $t['minji'], ['link' => 'https://example.com/first', 'note' => '']);
    move_task($pdo, $menu, 'review', 'in_progress', $t['leader']);   // sent back
    move_task($pdo, $menu, 'in_progress', 'review', $t['minji'], ['link' => 'https://example.com/second', 'note' => 'Fixed it.']);
    $links = array_column(get_waiting_for_review($pdo, $t['leader']), 'handin_link', 'title');
    check_same(['Menu page layout' => 'https://example.com/second', 'Login page' => null], $links);
    check_same(2, (int) value($pdo, 'SELECT COUNT(*) FROM task_comments WHERE task_id = ?', [$menu]), 'one comment per hand-in');
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM task_comments WHERE task_id = ?', [$login]), 'no comment without a hand-in');
});

db_test('FR-31  deleting a task deletes its links; a deleted account\'s link stays', function (PDO $pdo) {
    $t    = make_team($pdo);
    $menu = add_task($pdo, $t['pid'], $t['minji'], 'Menu page layout', 'in_progress');
    $cart = add_task($pdo, $t['pid'], $t['alex'], 'Order cart', 'in_progress');
    add_handin($pdo, $menu, $t['minji'], 'https://example.com/menu');
    add_handin($pdo, $cart, $t['alex'], 'https://example.com/cart');
    delete_task($pdo, $menu);
    check_same(0, (int) value($pdo, 'SELECT COUNT(*) FROM task_handins WHERE task_id = ?', [$menu]), 'links of the deleted task');
    $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$t['alex']]);
    check_same([null], array_map(fn($v) => $v === null ? null : (int) $v,
               $pdo->query('SELECT user_id FROM task_handins')->fetchAll(PDO::FETCH_COLUMN)), 'link of a deleted account');
});

test('FR-31  the move API asks for the link before a task goes to Review', function () {
    $api = file_get_contents(APP_DIR . '/api/update_task.php');
    check(str_contains($api, "\$status === 'review'") && str_contains($api, 'validate_handin('), 'api/update_task.php must check the link');
    check(strpos($api, 'validate_handin(') < strpos($api, 'move_task($pdo'), 'the check must come before the move');
    check(strpos($api, 'can_move_task_to(') < strpos($api, 'validate_handin('), 'who may move it is checked first');
});

test('FR-31  links in comments are clickable, open in a new tab, and everything else stays escaped', function () {
    check_same('See <a href="https://example.com/pull/3" target="_blank" rel="noopener noreferrer nofollow">https://example.com/pull/3</a>.',
               comment_html('See https://example.com/pull/3.'), 'full stop after the link');
    check_same('&lt;b&gt;Hi&lt;/b&gt; &amp; bye', comment_html('<b>Hi</b> & bye'), 'HTML is escaped');
    check_same('(<a href="https://example.com/a?x=1&amp;y=2" target="_blank" rel="noopener noreferrer nofollow">https://example.com/a?x=1&amp;y=2</a>)',
               comment_html('(https://example.com/a?x=1&y=2)'), 'brackets and & in a link');
    check_same('<a href="https://example.com/a" target="_blank" rel="noopener noreferrer nofollow">https://example.com/a</a>에서 봐',
               comment_html('https://example.com/a에서 봐'), 'Korean right after a link');
    check(!str_contains(comment_html('java' . 'script:alert(1) and ftp://example.com'), '<a '), 'only http and https become links');
    check(!str_contains(comment_html('https://"onmouseover="alert(1)'), 'onmouseover="'), 'a quote cannot leave the link');
    check_same("Line 1\n<a href=\"https://example.com\" target=\"_blank\" rel=\"noopener noreferrer nofollow\">https://example.com</a>",
               comment_html("Line 1\nhttps://example.com"), 'line breaks stay');
    check(str_contains(file_get_contents(APP_DIR . '/task.php'), "comment_html(\$c['body'])"), 'task.php must show comments with comment_html()');
});

test('FR-31  the list shows where a link goes before it is opened', function () {
    check_same('github.com', link_host('https://www.github.com/team/app/pull/3'));
    check_same('drive.google.com', link_host('https://drive.google.com/file/d/abc/view'));
});


group('Login session cookie (#48)');

test('#48  the session cookie is HttpOnly and SameSite=Lax', function () {
    $options = session_cookie_options(false);
    check_same(true, $options['httponly'], 'HttpOnly');
    check_same('Lax', $options['samesite'], 'SameSite');
    check_same(0, $options['lifetime'], 'ends when the browser closes');
});

test('#48  the cookie is Secure on https only (XAMPP uses http)', function () {
    check_same(true, session_cookie_options(true)['secure'], 'https');
    check_same(false, session_cookie_options(false)['secure'], 'http');
});

test('#48  https is recognised directly and behind the host\'s proxy', function () {
    unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']);
    check_same(false, request_is_https(), 'plain http');
    $_SERVER['HTTPS'] = 'on';
    check_same(true, request_is_https(), 'HTTPS=on');
    $_SERVER['HTTPS'] = 'off';
    check_same(false, request_is_https(), 'HTTPS=off (IIS)');
    unset($_SERVER['HTTPS']);
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
    check_same(true, request_is_https(), 'X-Forwarded-Proto: https');
});

test('#48  no page starts a session without these settings', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_DIR, FilesystemIterator::SKIP_DOTS));
    $bad = [];
    foreach ($files as $file) {
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(APP_DIR) + 1));
        if ($file->getExtension() !== 'php' || preg_match('#^(lib|tests|\.git)/#', $relative) || $relative === 'includes/session.php') {
            continue;
        }
        if (preg_match('/\bsession_start\s*\(/', file_get_contents($file->getPathname()))) {
            $bad[] = $relative;
        }
    }
    check($bad === [], 'session_start() called directly in: ' . implode(', ', $bad));
});


group('Deleted or changed accounts (#56)');

db_test('#56  a session counts only while its account exists with the same role', function (PDO $pdo) {
    $alex = add_user($pdo, 'Alex Kim', 'alex@demo.test', 'leader');
    check_same(true, session_account_is_current($pdo, $alex, 'leader'), 'account as it was at login');
    check_same(false, session_account_is_current($pdo, $alex, 'member'), 'role changed since login');
    check_same(false, session_account_is_current($pdo, 9999, 'leader'), 'no such account');
});

db_test('#56  importing the demo data again logs out a browser still logged in as an old demo account', function (PDO $pdo) {
    $old = add_user($pdo, 'Alex Kim', 'alex@demo.test', 'leader');
    $pdo->exec("DELETE FROM users WHERE email LIKE '%@demo.test'");   // what demo_data.sql does first
    $new = add_user($pdo, 'Alex Kim', 'alex@demo.test', 'leader');    // same person, new id
    check($new !== $old, 'the new demo account should get a new id');
    check_same(false, session_account_is_current($pdo, $old, 'leader'), 'old session');
    check_same(true, session_account_is_current($pdo, $new, 'leader'), 'after logging in again');
});

test('#56  logging out this way empties the session (the page then shows the login form)', function () {
    $_SESSION = ['user_id' => 7, 'name' => 'Alex Kim', 'role' => 'leader', 'csrf_token' => 'old'];
    forget_login();
    check_same([], $_SESSION);
});

test('#56  every page checks the account right after connecting to the database', function () {
    $auth = file_get_contents(APP_DIR . '/includes/auth.php');
    $connect = strpos($auth, 'require_once $configFile;');
    $check = strpos($auth, 'session_account_is_current($pdo');
    check($connect !== false && $check !== false, 'includes/auth.php must call session_account_is_current()');
    check($check > $connect, 'the check needs $pdo, so it must come after config/db.php is loaded');
    check(str_contains(substr($auth, $check, 200), 'forget_login()'), 'a session whose account is gone must be logged out');
});


group('Security headers (#50)');

// The Content-Security-Policy as ['script-src' => ["'self'"], ...]
function csp_directives(): array
{
    $directives = [];
    foreach (explode(';', security_headers()['Content-Security-Policy']) as $part) {
        $words = preg_split('/\s+/', trim($part));
        $directives[array_shift($words)] = $words;
    }
    return $directives;
}

// The pages and API files a browser can open: the .php files in the main folder and in api/
function app_pages(): array
{
    $pages = [];
    foreach (array_merge(glob(APP_DIR . '/*.php'), glob(APP_DIR . '/api/*.php')) as $path) {
        $pages[str_replace('\\', '/', substr($path, strlen(APP_DIR) + 1))] = $path;
    }
    return $pages;
}

test('#50  no other site may show Teamsync inside a frame (clickjacking)', function () {
    check_same(["'none'"], csp_directives()['frame-ancestors'] ?? null, 'frame-ancestors');
    check_same('DENY', security_headers()['X-Frame-Options'], 'X-Frame-Options');
});

test('#50  scripts run only from our own files: no inline scripts, no eval()', function () {
    $csp = csp_directives();
    check_same(["'self'"], $csp['default-src'] ?? null, 'default-src');
    check_same(["'self'"], $csp['script-src'] ?? null, 'script-src');
    check_same(["'none'"], $csp['object-src'] ?? null, 'object-src');
    check_same(["'self'"], $csp['form-action'] ?? null, 'form-action');
    check_same(["'self'"], $csp['base-uri'] ?? null, 'base-uri');
    foreach ($csp as $directive => $sources) {
        check(!in_array("'unsafe-eval'", $sources, true), "$directive allows eval()");
        if ($directive !== 'style-src-attr') {   // only style="width: N%" attributes are allowed inline
            check(!in_array("'unsafe-inline'", $sources, true), "$directive allows inline code");
        }
    }
});

test('#50  files keep the type the server gives, and other sites never get our page addresses', function () {
    $headers = security_headers();
    check_same('nosniff', $headers['X-Content-Type-Options'], 'X-Content-Type-Options');
    check_same('same-origin', $headers['Referrer-Policy'], 'Referrer-Policy (a reset link stays private)');
});

test('#50  every outside file the pages load is allowed by the policy (Google Fonts)', function () {
    $csp = csp_directives();
    $found = 0;
    foreach (app_pages() + ['includes/header.php' => APP_DIR . '/includes/header.php', 'includes/footer.php' => APP_DIR . '/includes/footer.php'] as $relative => $path) {
        $html = file_get_contents($path);
        preg_match_all('/<link\b[^>]*\brel="stylesheet"[^>]*\bhref="(https?:\/\/[^\/"]+)/i', $html, $styles);
        preg_match_all('/<script\b[^>]*\bsrc="(https?:\/\/[^\/"]+)/i', $html, $scripts);
        foreach ($styles[1] as $origin) {
            $found++;
            check(in_array($origin, $csp['style-src'], true), "$relative loads a style sheet from $origin");
            if ($origin === 'https://fonts.googleapis.com') {
                check(in_array('https://fonts.gstatic.com', $csp['font-src'], true), 'the Google Fonts files come from https://fonts.gstatic.com');
            }
        }
        foreach ($scripts[1] as $origin) {
            check(in_array($origin, $csp['script-src'], true), "$relative loads a script from $origin");
        }
    }
    check($found >= 1, 'the Google Fonts link in includes/header.php was not found');
});

test('#50  no page has inline <script> code or onclick="..." handlers (the policy would block them)', function () {
    $files = app_pages();
    foreach (glob(APP_DIR . '/includes/*.php') as $path) {
        $files['includes/' . basename($path)] = $path;
    }
    $bad = [];
    foreach ($files as $relative => $path) {
        $code = file_get_contents($path);
        if (preg_match('/<script\b(?![^>]*\bsrc=)/i', $code)) {
            $bad[] = "$relative: <script> without src";
        }
        if (preg_match('/<[a-z][^<>]*\son[a-z]+\s*=\s*["\']/i', $code)) {
            $bad[] = "$relative: an on...=\"\" handler";
        }
        if (stripos($code, 'javascript:') !== false) {
            $bad[] = "$relative: a javascript: link";
        }
    }
    check(count($files) >= 25, 'only ' . count($files) . ' files checked');
    check($bad === [], implode('; ', $bad) . ' (put the code in assets/js/app.js instead)');
});

test('#50  every page and API file loads includes/auth.php first, so every answer has these headers', function () {
    $bad = [];
    foreach (app_pages() as $relative => $path) {
        $code = file_get_contents($path);
        preg_match('/\brequire(?:_once)?\b([^;]+);/', $code, $first);
        if (!str_starts_with($code, '<?php') || !$first || !str_contains($first[1], '/includes/auth.php')) {
            $bad[] = $relative;
        }
    }
    check(count(app_pages()) >= 15, 'only ' . count(app_pages()) . ' pages found');
    check($bad === [], 'does not start by loading includes/auth.php: ' . implode(', ', $bad));
    $auth = file_get_contents(APP_DIR . '/includes/auth.php');
    $sends = strpos($auth, 'send_security_headers();');
    check($sends !== false && $sends < strpos($auth, 'start_secure_session();'), 'auth.php must send the headers before it starts the session');
});

test('#50  a page really sends them (asks PHP\'s own web server for index.php)', function () {
    $probe = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    check((bool) $probe, "no free port: $error");
    $port = (int) substr(strrchr(stream_socket_get_name($probe, false), ':'), 1);
    fclose($probe);

    $null   = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', APP_DIR],
                        [['file', $null, 'r'], ['file', $null, 'w'], ['file', $null, 'w']], $pipes);
    check(is_resource($server), 'could not start php -S');
    try {
        $socket   = false;
        $deadline = microtime(true) + 5;
        while (!$socket && microtime(true) < $deadline) {
            $socket = @fsockopen('127.0.0.1', $port, $errno, $error, 1);
            if (!$socket) {
                usleep(100000);
            }
        }
        check((bool) $socket, "PHP's web server did not answer on port $port");
        stream_set_timeout($socket, 5);
        fwrite($socket, "GET /index.php HTTP/1.0\r\nHost: 127.0.0.1:$port\r\n\r\n");
        $response = (string) stream_get_contents($socket);
        fclose($socket);
    } finally {
        proc_terminate($server);
        proc_close($server);
    }

    $head = substr($response, 0, (int) strpos($response, "\r\n\r\n") + 2);
    check($head !== '', 'no answer from index.php');
    foreach (security_headers() as $name => $value) {
        check(stripos($head, "\r\n$name: $value\r\n") !== false, "index.php did not send $name");
    }
});


group('Email settings (FR-19, FR-26)');

test('FR-19  demo emails (.test, .example, .invalid, .localhost) are never mailed', function () {
    foreach (['alex@demo.test', 'PROF@DEMO.TEST', 'a@site.example', 'b@x.invalid', 'c@pc.localhost'] as $email) {
        check_same(true, is_undeliverable($email), $email);
    }
    foreach (['real.student@gmail.com', 'kim@office.du.ac.kr', 'test@testing.com'] as $email) {
        check_same(false, is_undeliverable($email), $email);
    }
});

test('FR-19  email is off until the Gmail address and App Password are set', function () {
    check_same(null, mail_settings(), 'empty settings');
    mail_on(['port' => '587']);
    $settings = mail_settings();
    check_same(587, $settings['port'], 'port');
    check_same('Teamsync', $settings['from_name'], 'sender name');
    $GLOBALS['MAIL_PASS'] = '';
    check_same(null, mail_settings(), 'without a password');
});

test('FR-26  links in emails use $SITE_URL, or the address of the running site', function () {
    $GLOBALS['SITE_URL'] = 'https://teamsync-du.fwh.is/';
    check_same('https://teamsync-du.fwh.is', site_url(1), 'with $SITE_URL');
    $GLOBALS['SITE_URL'] = '';
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_SERVER['SCRIPT_NAME'] = '/Teamsync/api/send_reminders.php';
    unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']);
    check_same('http://localhost/Teamsync', site_url(1), 'api file on XAMPP');
    $_SERVER['SCRIPT_NAME'] = '/Teamsync/forgot_password.php';
    check_same('http://localhost/Teamsync', site_url(0), 'page on XAMPP');
    $_SERVER['HTTP_HOST'] = 'teamsync-du.fwh.is';
    $_SERVER['SCRIPT_NAME'] = '/forgot_password.php';
    $_SERVER['HTTPS'] = 'on';
    check_same('https://teamsync-du.fwh.is', site_url(0), 'page at the top of an https site');
});


group('Install Teamsync as an app (#68)');

// manifest.json as an array
function app_manifest(): array
{
    $manifest = json_decode((string) file_get_contents(APP_DIR . '/manifest.json'), true);
    check(is_array($manifest), 'manifest.json is not valid JSON');
    return $manifest;
}

// The files sw.js keeps for the offline page: const OFFLINE_FILES = [OFFLINE_PAGE, 'a', 'b'];
function offline_files(): array
{
    $sw = file_get_contents(APP_DIR . '/sw.js');
    check((bool) preg_match("/const OFFLINE_PAGE = '([^']+)';/", $sw, $page), 'OFFLINE_PAGE not found in sw.js');
    check((bool) preg_match('/const OFFLINE_FILES = \[([^\]]*)\];/', $sw, $list), 'OFFLINE_FILES not found in sw.js');
    preg_match_all("/'([^']+)'/", $list[1], $files);
    return array_merge(str_contains($list[1], 'OFFLINE_PAGE') ? [$page[1]] : [], $files[1]);
}

test('#68  the manifest names the app, opens the dashboard and runs without the browser bar', function () {
    $manifest = app_manifest();
    check_same('Teamsync', $manifest['name'] ?? null, 'name');
    check_same('Teamsync', $manifest['short_name'] ?? null, 'short_name (the name under the icon)');
    check_same('standalone', $manifest['display'] ?? null, 'display');
    check_same('./', $manifest['scope'] ?? null, 'scope (relative, so XAMPP\'s /Teamsync/ works too)');
    $start = $manifest['start_url'] ?? '';
    check(!str_starts_with($start, '/') && is_file(APP_DIR . '/' . strtok($start, '?')), "start_url \"$start\" is not a page of the app");
    $header = file_get_contents(APP_DIR . '/includes/header.php');
    check(str_contains($header, '<meta name="theme-color" content="' . ($manifest['theme_color'] ?? '') . '">'), 'theme_color differs from the theme-color in includes/header.php');
});

test('#68  every icon exists with the size the manifest says, with a 192, a 512 and a maskable one', function () {
    $kinds = [];
    foreach (app_manifest()['icons'] ?? [] as $icon) {
        $path = APP_DIR . '/' . $icon['src'];
        check(is_file($path), "{$icon['src']} is missing");
        $size = getimagesize($path);
        check($size !== false && $size[2] === IMAGETYPE_PNG, "{$icon['src']} is not a PNG");
        check_same($icon['sizes'], $size[0] . 'x' . $size[1], $icon['src']);
        $kinds[] = ($icon['purpose'] ?? 'any') . ' ' . $icon['sizes'];
    }
    foreach (['any 192x192', 'any 512x512', 'maskable 512x512'] as $kind) {
        check(in_array($kind, $kinds, true), "no $kind icon");
    }
});

test('#68  every page links the manifest (with the host\'s cookie) and the iPhone icon', function () {
    $header = file_get_contents(APP_DIR . '/includes/header.php');
    check(str_contains($header, '<link rel="manifest" href="manifest.json" crossorigin="use-credentials">'), 'the manifest link is missing or has no crossorigin="use-credentials"');
    check((bool) preg_match('/<link rel="apple-touch-icon" href="([^"]+)">/', $header, $m), 'no apple-touch-icon');
    $size = getimagesize(APP_DIR . '/' . $m[1]);
    check($size !== false && $size[0] === 180 && $size[1] === 180, $m[1] . ' must be 180 x 180');
});

test('#68  the service worker never keeps pages or API answers, only the offline page and its files', function () {
    $sw = file_get_contents(APP_DIR . '/sw.js');
    check(str_contains($sw, "request.method !== 'GET'"), 'sw.js must leave forms and moves (POST) to the browser');
    check(substr_count($sw, '.addAll(OFFLINE_FILES)') === 1 && !str_contains($sw, '.put('), 'sw.js may only store OFFLINE_FILES');
    check(str_contains($sw, 'fetch(request).catch('), 'pages must come from the server first');
    foreach (offline_files() as $file) {
        check(is_file(APP_DIR . '/' . $file), "$file in OFFLINE_FILES does not exist");
        check(!str_ends_with($file, '.php') && !str_starts_with($file, 'api/'), "$file must not be stored on the phone");
    }
});

test('#68  the offline page works offline: every file it loads is kept by the service worker', function () {
    $html = file_get_contents(APP_DIR . '/offline.html');
    preg_match_all('/<(?:link|script|img)\b[^>]*\b(?:href|src)="([^"]+)"/i', $html, $loads);
    check(count($loads[1]) >= 2, 'could not read what offline.html loads');
    $kept = offline_files();
    check(in_array('offline.html', $kept, true), 'offline.html is not kept by sw.js');
    foreach ($loads[1] as $file) {
        check(in_array($file, $kept, true), "offline.html loads $file, but sw.js does not keep it");
    }
    check(!preg_match('/<script\b(?![^>]*\bsrc=)/i', $html) && !preg_match('/\son[a-z]+\s*=/i', $html), 'offline.html must not have inline scripts');
});

test('#68  app.js registers the service worker, and the install button starts hidden', function () {
    check(str_contains(file_get_contents(APP_DIR . '/assets/js/app.js'), "navigator.serviceWorker.register('sw.js')"), 'app.js does not register sw.js');
    check((bool) preg_match('/<button\b[^>]*\bdata-install-app\b[^>]*\bhidden\b/', file_get_contents(APP_DIR . '/dashboard.php')), 'the dashboard\'s "Install the app" button must start hidden');
    check(str_contains(file_get_contents(APP_DIR . '/assets/css/style.css'), '.btn[hidden] { display: none; }'), '.btn would show a hidden button');
});

test('#68  tools/online-zip.sh packs the manifest, the service worker and the offline page', function () {
    preg_match('/^APP_FILES="(.+)"$/m', file_get_contents(APP_DIR . '/tools/online-zip.sh'), $m);
    $packed = preg_split('/\s+/', $m[1] ?? '');
    foreach (['manifest.json', 'sw.js', 'offline.html', 'assets'] as $file) {
        check(in_array($file, $packed, true), "$file is not in APP_FILES");
    }
});


group('Invite link and QR code (#75)');

test('#75  the invite link opens the join page with the code', function () {
    check_same('https://teamsync-du.fwh.is/join_project.php?code=TS-K7QM', invite_link('https://teamsync-du.fwh.is/', 'TS-K7QM'));
    check_same('http://localhost/Teamsync/join_project.php?code=TS-K7QM', invite_link('http://localhost/Teamsync', 'TS-K7QM'));
});

test('#75  the QR code is an SVG of black squares on white, with the quiet zone around it', function () {
    $link = 'https://teamsync-du.fwh.is/join_project.php?code=TS-K7QM';
    $svg  = qr_svg($link, 'QR code of <the link>');
    $qr   = QRCode::getMinimumQRCode($link, QR_ERROR_CORRECT_LEVEL_M);
    $count = $qr->getModuleCount();
    $dark = 0;
    for ($row = 0; $row < $count; $row++) {
        for ($col = 0; $col < $count; $col++) {
            $dark += $qr->isDark($row, $col) ? 1 : 0;
        }
    }
    check($count >= 21 && ($count - 17) % 4 === 0, "$count is not a QR code size");
    check(str_contains($svg, 'viewBox="0 0 ' . ($count + 8) . ' ' . ($count + 8) . '"'), 'the 4-square quiet zone is missing');
    check_same($dark, substr_count($svg, 'h1v1h-1z'), 'dark squares');
    check(str_contains($svg, 'M4 4h1v1h-1z'), 'the top-left finder pattern does not start at the corner');
    check(str_contains($svg, 'aria-label="QR code of &lt;the link&gt;"'), 'the label is not escaped');
    check(!preg_match('/<script|\son[a-z]+=/i', $svg), 'the SVG must not hold a script');
});

db_test('#75  a code from a link finds its project, written in any form', function (PDO $pdo) {
    $team = make_team($pdo);
    check_same('Campus Cafe Order App', invited_project($pdo, strtolower(str_replace('-', ' ', $team['code'])))['title'] ?? null, 'found');
    check_same(null, invited_project($pdo, 'TS-ZZZZ'), 'unknown code');
    check_same(null, invited_project($pdo, '<script>'), 'not a code');
});

test('#75  after logging in, the visitor lands on the page they asked for, never on another site', function () {
    foreach (['join_project.php?code=TS-K7QM', 'board.php?project=3', 'task.php?id=12'] as $page) {
        check(is_safe_return_page($page), "$page should be allowed");
    }
    foreach (['https://evil.example/a.php', '//evil.example/a.php', '../config/db.php', 'api/update_task.php',
              'join_project.php?code=<script>', 'index.php', 'logout.php', 'register.php?x=1', ''] as $page) {
        check(!is_safe_return_page($page), "$page must not be allowed");
    }

    $_SESSION = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/Teamsync/join_project.php?code=TS-K7QM';
    remember_return_page();
    check(return_page_is_invite(), 'an invite link should be recognised');
    check_same('join_project.php?code=TS-K7QM', take_return_page(), 'first login');
    check_same('dashboard.php', take_return_page(), 'used once, then the dashboard');

    $_SERVER['REQUEST_URI'] = '//evil.example/x.php?a=1';
    remember_return_page();
    check_same('x.php?a=1', $_SESSION['return_to'] ?? 'nothing', 'only the page name of this site is kept');

    $_SESSION = ['return_to' => 'https://evil.example/'];
    check_same('dashboard.php', take_return_page(), 'a bad page from the session is ignored');

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/Teamsync/join_project.php?code=TS-K7QM';
    remember_return_page();
    check_same([], $_SESSION, 'a form post is not kept');
    $_SESSION = [];
});

test('#75  the invite page is only for members of the project, and the board links to it', function () {
    $page = file_get_contents(APP_DIR . '/invite.php');
    check(str_contains($page, "require_role(['leader', 'member']);"), 'professors must not open the invite page');
    check(str_contains($page, 'is_project_member('), 'only members of the project may see its QR code');
    $board = file_get_contents(APP_DIR . '/board.php');
    check((bool) preg_match('/<\?php else: \?>\s*<span>Invite code.*?invite\.php\?project=/s', $board), 'the board should link to the QR code next to the invite code, not for professors');
});


group('Live board (#77)');

db_test('#77  the board version changes when anything on the board changes, and only then', function (PDO $pdo) {
    $team = make_team($pdo);
    $pid  = $team['pid'];
    $v    = fn() => board_version($pdo, $pid);

    $start = $v();
    check_same(16, strlen($start), 'a short fingerprint');
    check_same($start, $v(), 'nothing changed');

    $task = add_task($pdo, $pid, $team['minji'], 'Login page', 'todo', day(3));
    $added = $v();
    check($added !== $start, 'a new task must change the version');

    move_task($pdo, $task, 'todo', 'in_progress', $team['minji']);
    $moved = $v();
    check($moved !== $added, 'a move must change the version');

    $pdo->prepare('UPDATE tasks SET title = ? WHERE task_id = ?')->execute(['Login and sign-up page', $task]);
    $edited = $v();
    check($edited !== $moved, 'an edit must change the version');

    add_comment($pdo, $task, $team['alex'], 'Looks good');
    $commented = $v();
    check($commented !== $edited, 'a comment must change the version (the card shows the count)');

    join_project($pdo, $pid, add_user($pdo, 'New Member', 'new.member@demo.test'));
    $joined = $v();
    check($joined !== $commented, 'a new member must change the version');

    $otherLeader = add_user($pdo, 'Other Leader', 'other.leader@demo.test', 'leader');
    $other = create_project($pdo, 'Another team', $otherLeader);
    add_task($pdo, $other['project_id'], $otherLeader, 'Their task', 'todo', null);
    check_same($joined, $v(), 'another project must not change this version');
});

test('#77  only logged-in members (and professors, read-only) get a board version, never a stored one', function () {
    $api = file_get_contents(APP_DIR . '/api/board_version.php');
    check(str_contains($api, "answer(401,"), 'logged-out visitors must get 401');
    check(str_contains($api, "answer(403,") && str_contains($api, 'is_project_member('), 'only members of the project');
    check(str_contains($api, "header('Cache-Control: no-store');"), 'the answer must never come from a cache');
    check(!str_contains($api, '$_POST'), 'reading the version changes nothing');
});

test('#77  the board carries its version, and app.js pauses while the tab is hidden or a move is saved', function () {
    $board = file_get_contents(APP_DIR . '/board.php');
    check(str_contains($board, 'data-version="<?= e(board_version($pdo, $projectId)) ?>"'), 'board.php must print its version');
    $js = file_get_contents(APP_DIR . '/assets/js/app.js');
    check(str_contains($js, "fetch(`api/board_version.php?project="), 'app.js must ask for the version');
    check(str_contains($js, 'document.hidden'), 'polling must pause in a hidden tab');
    check(str_contains($js, 'boardBusy++') && str_contains($js, 'boardIsBusy(board)'), 'no redraw in the middle of a move');
    check((bool) preg_match('/const LIVE_BOARD_SECONDS = (\d+);/', $js, $m) && (int) $m[1] >= 3, 'ask at most every 3 seconds, the free host counts every request');
});


group('Burndown chart (#80)');

// A task event on a given day, as the history stores it.
function add_event_on(PDO $pdo, int $taskId, ?string $from, string $to, string $day): void
{
    $pdo->prepare('INSERT INTO task_events (task_id, user_id, from_status, to_status, created_at) VALUES (?, NULL, ?, ?, ?)')
        ->execute([$taskId, $from, $to, $day . ' 12:00:00']);
}

db_test('#80  open tasks per day come from the task history, and the ideal line falls to 0 on the last due date', function (PDO $pdo) {
    $team  = make_team($pdo);
    $pid   = $team['pid'];
    $today = '2026-12-03';
    $a = add_task($pdo, $pid, $team['alex'], 'A', 'done', '2026-12-01');
    $b = add_task($pdo, $pid, $team['minji'], 'B', 'in_progress', '2026-12-05');
    $c = add_task($pdo, $pid, $team['minji'], 'C', 'todo', null);
    add_event_on($pdo, $a, null, 'todo', '2026-11-29');
    add_event_on($pdo, $b, null, 'todo', '2026-11-29');
    add_event_on($pdo, $a, 'todo', 'done', '2026-12-01');
    add_event_on($pdo, $b, 'todo', 'done', '2026-12-01');
    add_event_on($pdo, $b, 'done', 'in_progress', '2026-12-02');   // reopened: open again
    add_event_on($pdo, $c, null, 'todo', '2026-12-02');            // added later: more work

    $data = burndown_data($pdo, $pid, $today);
    check_same('2026-11-29', $data['start'], 'the first day = the oldest history');
    check_same('2026-12-05', $data['end'], 'the ideal line ends on the last due date of an open task');
    check_same(['2026-11-29', '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05'], $data['dates']);
    check_same([2, 2, 0, 2, 2], $data['remaining'], 'open tasks at the end of Nov 29 .. Dec 3');
    check_same(2.0, (float) $data['ideal'][0], 'the ideal line starts at the first day');
    check_same(0.0, (float) end($data['ideal']), 'and reaches 0 on the end date');
    check_same('2 tasks open today; the ideal line reaches 0 on Dec 5, so the team is 1 task behind.', burndown_summary($data));
});

db_test('#80  tasks without history count as they are now; no history at all = no chart', function (PDO $pdo) {
    $team = make_team($pdo);
    $pid  = $team['pid'];
    check_same(null, burndown_data($pdo, $pid, '2026-12-03'), 'no tasks');
    add_task($pdo, $pid, $team['alex'], 'Old and done', 'done', null);
    add_task($pdo, $pid, $team['alex'], 'Old and open', 'todo', null);
    check_same(null, burndown_data($pdo, $pid, '2026-12-03'), 'no history yet');

    $new = add_task($pdo, $pid, $team['minji'], 'New', 'todo', null);
    add_event_on($pdo, $new, null, 'todo', '2026-12-02');
    $data = burndown_data($pdo, $pid, '2026-12-03');
    check_same([2, 2], $data['remaining'], 'the old open task and the new one; the old done task never counts');
    check_same('2026-12-03', $data['end'], 'no due dates ahead: the ideal line ends today');
});

db_test('#80  the chart shows at most the last 60 days, and only this project', function (PDO $pdo) {
    $team = make_team($pdo);
    $task = add_task($pdo, $team['pid'], $team['alex'], 'Long ago', 'todo', null);
    add_event_on($pdo, $task, null, 'todo', '2026-06-01');
    $otherLeader = add_user($pdo, 'Other Leader', 'other.leader@demo.test', 'leader');
    $other = create_project($pdo, 'Another team', $otherLeader);
    $theirs = add_task($pdo, $other['project_id'], $otherLeader, 'Theirs', 'todo', null);
    add_event_on($pdo, $theirs, null, 'todo', '2026-12-01');

    $data = burndown_data($pdo, $team['pid'], '2026-12-03');
    check_same('2026-10-05', $data['start'], '60 days up to Dec 3');
    check_same(60, count($data['remaining']));
    check_same([1], array_values(array_unique($data['remaining'])), 'the other project is not counted');
});

test('#80  the chart is an SVG with both lines, a summary for screen readers and no script', function () {
    $data = ['start' => '2026-11-29', 'end' => '2026-12-05', 'today' => '2026-12-03',
             'dates' => ['2026-11-29', '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05'],
             'remaining' => [2, 2, 0, 2, 2], 'ideal' => [2.0, 1.67, 1.33, 1.0, 0.67, 0.33, 0.0]];
    $svg = burndown_svg($data);
    check(str_starts_with($svg, '<svg') && str_ends_with($svg, '</svg>'), 'not an SVG');
    check(str_contains($svg, 'aria-label="Burndown chart. 2 tasks open today; the ideal line reaches 0 on Dec 5, so the team is 1 task behind."'), 'the summary is missing');
    check((bool) preg_match('/class="bd-actual" points="([^"]+)"/', $svg, $m) && count(explode(' ', $m[1])) === 5, 'one point per day up to today');
    check((bool) preg_match('/class="bd-ideal" points="([^"]+)"/', $svg, $m) && count(explode(' ', $m[1])) === 7, 'the ideal line runs to the end date');
    check(str_contains($svg, '>Today</text>'), 'today is marked when the ideal line goes on after it');
    check(!preg_match('/<script|\son[a-z]+=/i', $svg), 'no script in the chart');
    check(str_contains(file_get_contents(APP_DIR . '/report.php'), 'burndown_svg($burndown)'), 'the report must show the chart');
});


group('Activity feed (#82)');

// Moves the newest row of each table back in time, as if it had been saved $minutes ago.
function happened_ago(PDO $pdo, int $minutes, array $tables = ['task_events']): void
{
    $ids = ['task_events' => 'event_id', 'task_comments' => 'comment_id', 'task_handins' => 'handin_id'];
    foreach ($tables as $table) {
        $pdo->prepare("UPDATE $table SET created_at = ? WHERE {$ids[$table]} = (SELECT MAX({$ids[$table]}) FROM $table)")
            ->execute([minutes_ago($minutes)]);
    }
}

// The sentences of the feed as plain text, newest first
function feed_texts(array $items): array
{
    return array_map(fn(array $item) => html_entity_decode(strip_tags(activity_html($item))), $items);
}

db_test('#82  the feed shows adds, moves, comments, hand-ins and approvals, newest first, one line per hand-in', function (PDO $pdo) {
    $t  = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['alex'], 'Menu page');
    add_task_event($pdo, $id, $t['leader'], null, 'todo');
    happened_ago($pdo, 60);
    move_task($pdo, $id, 'todo', 'in_progress', $t['alex']);
    happened_ago($pdo, 50);
    add_comment($pdo, $id, $t['minji'], "Looks good,\n\nadd the prices too");
    happened_ago($pdo, 40, ['task_comments']);
    move_task($pdo, $id, 'in_progress', 'review', $t['alex'], ['link' => 'https://www.github.com/team/app/pull/3', 'note' => 'Menu done']);
    happened_ago($pdo, 30, ['task_events', 'task_comments', 'task_handins']);
    move_task($pdo, $id, 'review', 'done', $t['leader']);
    happened_ago($pdo, 10);

    $feed = get_activity($pdo, $t['pid']);
    check_same(['approved', 'handed_in', 'comment', 'moved', 'added'], array_column($feed['items'], 'kind'), 'kinds');
    check_same([
        'Yuna Park approved Menu page',
        'Alex Kim handed in Menu page for review · github.com',
        'Minji Lee commented on Menu page',
        'Alex Kim moved Menu page from To Do to In Progress',
        'Yuna Park added Menu page',
    ], feed_texts($feed['items']), 'sentences');
    check_same('Menu done', $feed['items'][1]['text'], 'the hand-in note goes with the hand-in');
    check_same('Looks good, add the prices too', activity_excerpt($feed['items'][2]['text']), 'the comment on one line');
    check(str_contains(activity_html($feed['items'][1]), 'href="https://www.github.com/team/app/pull/3" rel="noopener noreferrer nofollow"'), 'the link to the work');
    check(str_contains(activity_html($feed['items'][2]), 'href="task.php?id=' . $id . '#comments"'), 'a comment opens the comments of the task');
    check_same(false, $feed['more'], 'nothing older');
});

db_test('#82  one person\'s activity, only this project, and "Show older activity" when there is more', function (PDO $pdo) {
    $t     = make_team($pdo);
    $other = create_project($pdo, 'Library Seat Finder', add_user($pdo, 'Other Leader', 'other@demo.test', 'leader'));
    $mine  = add_task($pdo, $t['pid'], $t['alex'], 'Login page');
    $theirs = add_task($pdo, $other['project_id'], null, 'Seat map');
    add_task_event($pdo, $theirs, $t['leader'], null, 'todo');
    add_task_event($pdo, $mine, $t['leader'], null, 'todo');
    happened_ago($pdo, 9);
    foreach ([8 => ['todo', 'in_progress'], 7 => ['in_progress', 'todo'], 6 => ['todo', 'in_progress']] as $ago => [$from, $to]) {
        move_task($pdo, $mine, $from, $to, $t['alex']);
        happened_ago($pdo, $ago);
    }
    add_comment($pdo, $mine, $t['minji'], 'Need help?');

    $all = get_activity($pdo, $t['pid']);
    check_same(5, count($all['items']), 'the task of the other project is not in this feed');
    check(!in_array('Seat map', array_column($all['items'], 'task'), true), 'other project');
    $alex = get_activity($pdo, $t['pid'], ACTIVITY_PAGE, $t['alex']);
    check_same([$t['alex']], array_values(array_unique(array_column($alex['items'], 'user_id'))), 'only Alex');
    check_same(3, count($alex['items']), 'Alex moved the task three times');
    $page = get_activity($pdo, $t['pid'], 2);
    check_same(['comment', 'moved'], array_column($page['items'], 'kind'), 'the newest two');
    check_same(true, $page['more'], 'older items exist');
});

db_test('#82  sent back, a deleted account, a hand-in without a note, and names are escaped', function (PDO $pdo) {
    $t  = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['alex'], '<b>Cart</b> & checkout');
    $pdo->prepare('INSERT INTO task_events (task_id, user_id, from_status, to_status, created_at) VALUES (?, NULL, NULL, ?, ?)')
        ->execute([$id, 'todo', minutes_ago(30)]);
    move_task($pdo, $id, 'todo', 'review', $t['alex'], ['link' => 'https://drive.google.com/file/d/abc', 'note' => '']);
    happened_ago($pdo, 20, ['task_events', 'task_comments', 'task_handins']);
    move_task($pdo, $id, 'review', 'in_progress', $t['leader']);

    $items = get_activity($pdo, $t['pid'])['items'];
    check_same([
        'Yuna Park sent <b>Cart</b> & checkout back to In Progress',
        'Alex Kim handed in <b>Cart</b> & checkout for review · drive.google.com',
        'A deleted account added <b>Cart</b> & checkout',
    ], feed_texts($items));
    check_same(null, $items[1]['text'], 'no note: the default "Ready for review." is not shown');
    check(str_contains(activity_html($items[0]), '&lt;b&gt;Cart&lt;/b&gt; &amp; checkout'), 'the task title is escaped');
    check(str_contains(activity_icon('approved'), '<svg') && !preg_match('/<script|\son[a-z]+=/i', activity_icon('comment')), 'icons are plain SVG');
});

db_test('#82  counts of the last 7 days, and when the team was last active', function (PDO $pdo) {
    $t  = make_team($pdo);
    check_same(null, last_activity($pdo, $t['pid']), 'no activity yet');
    $id = add_task($pdo, $t['pid'], $t['alex'], 'Order history');
    move_task($pdo, $id, 'todo', 'in_progress', $t['alex']);
    happened_ago($pdo, 60 * 24 * 10);   // 10 days ago: outside the week
    move_task($pdo, $id, 'in_progress', 'review', $t['alex'], ['link' => 'https://github.com/team/app/pull/9', 'note' => 'Done']);
    happened_ago($pdo, 120, ['task_events', 'task_comments', 'task_handins']);
    move_task($pdo, $id, 'review', 'done', $t['leader']);
    happened_ago($pdo, 90);
    add_comment($pdo, $id, $t['minji'], 'Nice work');
    happened_ago($pdo, 30, ['task_comments']);

    $since = (new DateTime('today'))->modify('-' . (ACTIVITY_DAYS - 1) . ' days')->format('Y-m-d 00:00:00');
    check_same(['moves' => 2, 'handins' => 1, 'approvals' => 1, 'comments' => 1], activity_counts($pdo, $t['pid'], $since), 'the team');
    check_same(['moves' => 1, 'handins' => 1, 'approvals' => 0, 'comments' => 0], activity_counts($pdo, $t['pid'], $since, $t['alex']), 'Alex');
    check_same(minutes_ago(30), last_activity($pdo, $t['pid']), 'the newest comment');
});

test('#82  days and times read the way people say them', function () {
    check_same('Today', activity_day_label('2026-12-03', '2026-12-03'));
    check_same('Yesterday', activity_day_label('2026-12-02', '2026-12-03'));
    check_same('Tuesday, Dec 1', activity_day_label('2026-12-01', '2026-12-03'));
    check_same('Dec 30, 2025', activity_day_label('2025-12-30', '2026-01-02'));
    $now = '2026-12-03 15:00:00';
    check_same('just now', time_ago('2026-12-03 14:59:30', $now));
    check_same('1 minute ago', time_ago('2026-12-03 14:59:00', $now));
    check_same('3 hours ago', time_ago('2026-12-03 11:30:00', $now));
    check_same('1 day ago', time_ago('2026-12-02 10:00:00', $now));
    check_same('12 days ago', time_ago('2026-11-21 15:00:00', $now));
    check_same('on Oct 24', time_ago('2026-10-24 15:00:00', $now));
    check_same('abc…', activity_excerpt("abc d", 4));
});

test('#82  the activity page lets in members and professors only, and the board and professor page link to it', function () {
    $page = file_get_contents(APP_DIR . '/activity.php');
    check(str_contains($page, 'require_login();') && str_contains($page, '(!$isProfessor && !is_project_member($pdo, $projectId, $userId))'), 'the same check as the board');
    check(str_contains(file_get_contents(APP_DIR . '/board.php'), 'href="activity.php?project='), 'the board links to the activity');
    $professor = file_get_contents(APP_DIR . '/professor.php');
    check(str_contains($professor, 'get_all_teams($pdo)') && str_contains($professor, "time_ago(\$t['last'])") && str_contains($professor, 'href="activity.php?project='), 'the professor sees each team\'s last activity');
});


group('CSV export (#86)');

test('#86  values are written the CSV way, and a spreadsheet never runs one as a formula', function () {
    check_same('plain', csv_cell('plain'));
    check_same('"Kim, Alex"', csv_cell('Kim, Alex'), 'a comma is quoted');
    check_same('"say ""hi"""', csv_cell('say "hi"'), 'quotes are doubled');
    check_same("\"two\nlines\"", csv_cell("two\nlines"), 'a line break stays inside the cell');
    check_same('7', csv_cell(7));
    check_same('', csv_cell(null));
    foreach (['=1+1', '+82 10', '-cmd', '@SUM(A1)', "\tx"] as $formula) {
        check_same("'", csv_cell($formula)[0] === '"' ? csv_cell($formula)[1] : csv_cell($formula)[0], "$formula must start with '");
    }
    check_same('"\'=HYPERLINK(""http://x.test"",""click"")"', csv_cell('=HYPERLINK("http://x.test","click")'));
    $text = csv_text(['Name', 'Done'], [['김민지', 3], ['Alex', 0]]);
    check(str_starts_with($text, "\xEF\xBB\xBF"), 'UTF-8 byte order mark, so Excel shows Korean letters');
    check_same("Name,Done\r\n김민지,3\r\nAlex,0\r\n", substr($text, 3), 'lines end with CRLF');
});

test('#86  file names say the project, what is in it and the day', function () {
    check_same('teamsync-campus-cafe-order-app-members-2026-12-03.csv', csv_filename('Campus Cafe Order App', 'members', '2026-12-03'));
    check_same('teamsync-teamsync-se-fall-2026-tasks-2026-12-03.csv', csv_filename('Teamsync (SE Fall 2026)', 'tasks', '2026-12-03'));
    check_same('teamsync-project-tasks-2026-12-03.csv', csv_filename('캡스톤 프로젝트', 'tasks', '2026-12-03'), 'no Latin letters');
    $long = csv_filename(str_repeat('Very long name ', 10), 'members', '2026-12-03');
    check(strlen($long) < 90 && !str_contains($long, '--') && preg_match('/^[a-z0-9.-]+$/', $long), $long);
});

db_test('#86  the members file: the report numbers, and what each person did on the board', function (PDO $pdo) {
    $t  = make_team($pdo);
    $a  = add_task($pdo, $t['pid'], $t['alex'], 'Login page', 'in_progress');
    move_task($pdo, $a, 'in_progress', 'review', $t['alex'], ['link' => 'https://github.com/team/app/pull/1', 'note' => '']);
    move_task($pdo, $a, 'review', 'done', $t['leader']);
    add_task($pdo, $t['pid'], $t['alex'], 'Menu page', 'in_progress');
    add_task($pdo, $t['pid'], $t['minji'], 'Cart', 'todo');
    add_task($pdo, $t['pid'], null, 'Logo', 'todo');
    add_comment($pdo, $a, $t['minji'], 'Nice');

    [$header, $rows] = members_csv($pdo, get_project($pdo, $t['pid']));
    check_same(['Member', 'Role', 'Done', 'Waiting for approval', 'In progress', 'To do', 'Total', 'Share of done work (%)',
                'Hand-ins', 'Approvals', 'Comments', 'Last active'], $header);
    check_same(['Alex Kim', 'Member', 1, 0, 1, 0, 2, 100, 1, 0, 0], array_slice($rows[0], 0, 11), 'Alex: most done first');
    check_same(date('Y-m-d'), substr((string) $rows[0][11], 0, 10), 'Alex was active today');
    $byName = array_column($rows, null, 0);
    check_same(['Leader', 0, 1], [$byName['Yuna Park'][1], $byName['Yuna Park'][8], $byName['Yuna Park'][9]], 'the leader approved one');
    check_same(1, $byName['Minji Lee'][10], 'Minji commented once');
    check_same(['Unassigned', null, 0, 0, 0, 1, 1], array_slice($byName['Unassigned'], 0, 7));
    check_same(['All tasks', null, 1, 0, 1, 2, 4, 100], array_slice(end($rows), 0, 8));
});

db_test('#86  the tasks file: every task with its column, dates, comments and hand-in link', function (PDO $pdo) {
    $t    = make_team($pdo);
    $done = add_task($pdo, $t['pid'], $t['alex'], 'Login page', 'in_progress', day(3), 'high');
    add_task_event($pdo, $done, $t['leader'], null, 'in_progress');
    move_task($pdo, $done, 'in_progress', 'review', $t['alex'], ['link' => 'https://github.com/team/app/pull/1', 'note' => 'Done']);
    move_task($pdo, $done, 'review', 'done', $t['leader']);
    $late = add_task($pdo, $t['pid'], null, '=cmd|"/c calc"!A1', 'todo', day(-2), 'low');

    [$header, $rows] = tasks_csv($pdo, get_project($pdo, $t['pid']));
    check_same(['Task', 'Title', 'Column', 'Priority', 'Assigned to', 'Due date', 'Overdue', 'Added on', 'Finished on', 'Comments', 'Hand-in link'], $header);
    check_same(['#' . $done, 'Login page', 'Done', 'High', 'Alex Kim', day(3), 'No', day(0), day(0), 1, 'https://github.com/team/app/pull/1'], $rows[0]);
    check_same(['#' . $late, '=cmd|"/c calc"!A1', 'To Do', 'Low', 'Unassigned', day(-2), 'Yes', null, null, 0, null], $rows[1]);
    check(str_contains(csv_text($header, $rows), "\"'=cmd|\"\"/c calc\"\"!A1\""), 'the formula-like title is text in the file');
});

db_test('#86  the professor\'s file has the same teams, in the same order, as the All teams page', function (PDO $pdo) {
    $t = make_team($pdo);
    add_task($pdo, $t['pid'], $t['alex'], 'Login page', 'done');
    add_task($pdo, $t['pid'], $t['alex'], 'Menu page', 'todo', day(-1));
    $other = create_project($pdo, 'Library Seat Finder', add_user($pdo, 'Other Leader', 'other@demo.test', 'leader'));

    [$header, $rows] = teams_csv($pdo);
    check_same(['Project', 'Leader', 'Members', 'Tasks', 'Done', 'Progress (%)', 'Overdue tasks', 'Last activity'], $header);
    check_same([['Library Seat Finder', 'Other Leader', 1, 0, 0, 0, 0, null],
                ['Campus Cafe Order App', 'Yuna Park', 3, 2, 1, 50, 1, null]], $rows, 'furthest behind first');
    check_same(array_column(get_all_teams($pdo), 'title'), array_column($rows, 0));
});

test('#86  downloads check who is asking, like the pages, and are not kept by browsers', function () {
    $page = file_get_contents(APP_DIR . '/export.php');
    check(str_contains($page, 'require_login();'), 'log in first');
    check(str_contains($page, "if (\$type === 'teams') {\n    if (!\$isProfessor) {"), 'all teams: professors only');
    check(str_contains($page, '(!$isProfessor && !is_project_member($pdo, $projectId, $userId))'), 'a project: its members and professors');
    check(str_contains($page, "header('Content-Disposition: attachment; filename=\"' . \$filename . '\"');") && str_contains($page, "header('Cache-Control: no-store, private');"), 'a download that is not kept');
    check(str_contains(file_get_contents(APP_DIR . '/report.php'), 'href="export.php?project=<?= $projectId ?>&amp;type=members"'), 'the report links to the members file');
    check(str_contains(file_get_contents(APP_DIR . '/professor.php'), 'href="export.php?type=teams"'), 'the professor page links to the teams file');
});


group('Light and dark mode (#84)');

// The color variables of style.css: ['light' => [...], 'device' => [...], 'chosen' => [...]]
function theme_blocks(): array
{
    $css   = file_get_contents(APP_DIR . '/assets/css/style.css');
    $vars  = function (string $block): array {
        preg_match_all('/(--[\w-]+)\s*:\s*([^;]+);/', $block, $m);
        return array_combine($m[1], array_map('trim', $m[2]));
    };
    preg_match('/^:root \{(.*?)^\}/ms', $css, $light);
    preg_match('/@media \(prefers-color-scheme: dark\) \{\s*:root:not\(\[data-theme="light"\]\) \{(.*?)\}\s*\}/s', $css, $device);
    preg_match('/^:root\[data-theme="dark"\] \{(.*?)^\}/ms', $css, $chosen);
    return ['light' => $vars($light[1] ?? ''), 'device' => $vars($device[1] ?? ''), 'chosen' => $vars($chosen[1] ?? '')];
}

// WCAG contrast of two #RRGGBB colors, e.g. 4.5 for normal text
function contrast(string $a, string $b): float
{
    $luminance = function (string $hex): float {
        $sum = 0;
        foreach ([0.2126, 0.7152, 0.0722] as $i => $weight) {
            $c = hexdec(substr(ltrim($hex, '#'), $i * 2, 2)) / 255;
            $sum += $weight * ($c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
        }
        return $sum;
    };
    [$hi, $lo] = [max($luminance($a), $luminance($b)), min($luminance($a), $luminance($b))];
    return ($hi + 0.05) / ($lo + 0.05);
}

test('#84  dark mode changes only color variables, the same way for the device setting and for the button', function () {
    $blocks = theme_blocks();
    check(count($blocks['light']) >= 25, 'could not read the light colors in style.css');
    check(count($blocks['device']) >= 15, 'no dark colors under @media (prefers-color-scheme: dark) with :root:not([data-theme="light"])');
    check_same($blocks['device'], $blocks['chosen'], 'the dark colors for the device setting and for data-theme="dark"');
    check_same([], array_diff(array_keys($blocks['chosen']), array_keys($blocks['light'])), 'dark variables without a light value');
});

test('#84  text stays readable in both modes: at least 4.5 : 1 against its background (WCAG AA)', function () {
    $blocks = theme_blocks();
    $pairs  = [['--navy', '--paper'], ['--navy', '--card'], ['--navy', '--paper-2'], ['--text-soft', '--paper'],
               ['--text-soft', '--card'], ['--text-soft', '--paper-2'], ['--blue-dark', '--paper'], ['--blue-dark', '--card'],
               ['--blue-dark', '--success-bg'], ['--on-accent', '--blue'], ['--on-accent', '--blue-hover'],
               ['--error-text', '--error-bg'], ['--error-text', '--card'], ['--success-text', '--success-bg'],
               ['--review-text', '--review-bg'], ['--moved-text', '--moved-bg'], ['--on-bar', '--bar'], ['--text-on-navy', '--bar']];
    foreach (['light' => $blocks['light'], 'dark' => array_merge($blocks['light'], $blocks['chosen'])] as $mode => $colors) {
        foreach ($pairs as [$text, $background]) {
            $ratio = contrast($colors[$text] ?? '#000000', $colors[$background] ?? '#000000');
            check($ratio >= 4.5, sprintf('%s mode: %s on %s is only %.2f : 1', $mode, $text, $background, $ratio));
        }
    }
});

test('#84  the choice is "light" or "dark" from the theme cookie, kept for a year on the whole site', function () {
    $saved = $_COOKIE;
    try {
        $_COOKIE = [];
        check_same(null, theme_choice(), 'no cookie: the device decides');
        foreach (['dark' => 'dark', 'light' => 'light', 'blue' => null, '"><script>' => null] as $value => $expected) {
            $_COOKIE = ['theme' => $value];
            check_same($expected, theme_choice(), $value);
        }
        $_COOKIE = ['theme' => ['dark']];
        check_same(null, theme_choice(), 'not a string');
    } finally {
        $_COOKIE = $saved;
    }
    $options = theme_cookie_options(true);
    check_same(['/', 'Lax', true, false], [$options['path'], $options['samesite'], $options['secure'], $options['httponly']], 'path, SameSite, Secure, HttpOnly');
    check(abs($options['expires'] - (time() + 365 * 86400)) < 5, 'kept for a year');
    check_same(false, theme_cookie_options(false)['secure'], 'Secure only on https');
    check_same('Switch to light mode', theme_button_label('dark'));
    check_same('Switch to dark mode', theme_button_label(null));
});

test('#84  every page comes in the chosen mode at once: <html data-theme> from the cookie', function () {
    $render = function (array $cookie): string {
        $saved = $_COOKIE;
        $_COOKIE = $cookie;
        $authLayout = true;   // the login page: no top bar, so no session is needed
        $pageTitle  = 'Log in';
        ob_start();
        try {
            include APP_DIR . '/includes/header.php';
        } finally {
            $html = ob_get_clean();
            $_COOKIE = $saved;
        }
        return $html;
    };
    $dark = $render(['theme' => 'dark']);
    check(str_contains($dark, '<html lang="en" data-theme="dark">'), 'the dark choice is not on <html>');
    check(str_contains($dark, '<meta name="color-scheme" content="dark">'), 'form fields and scroll bars must be dark too');
    $device = $render([]);
    check(str_contains($device, '<html lang="en">') && str_contains($device, 'content="light dark"'), 'no choice: the device decides');
    check(!str_contains($render(['theme' => '"><b>x</b>']), '<b>x'), 'a strange cookie value must not get into the page');
    check((bool) preg_match('#href="assets/css/style\.css\?v=\d+"#', $device), 'style.css?v=... so browsers load the new style sheet after an update');
});

test('#84  the button switches with JavaScript, and posts to theme.php without it', function () {
    $header = file_get_contents(APP_DIR . '/includes/header.php');
    check(str_contains($header, '<form method="post" action="theme.php" class="theme-form" data-theme-form>') && str_contains($header, 'csrf_field()'), 'the button\'s form');
    $js = file_get_contents(APP_DIR . '/assets/js/app.js');
    check(str_contains($js, 'initThemeToggle();') && str_contains($js, 'root.dataset.theme = theme;') && str_contains($js, 'document.cookie = `theme=${theme}; path=/;'), 'app.js must switch at once and keep the choice');
    $page = file_get_contents(APP_DIR . '/theme.php');
    check(str_contains($page, 'check_csrf();') && str_contains($page, 'in_array($theme, THEMES, true)') && str_contains($page, 'is_safe_return_page($back)'),
          'theme.php must check the form, accept only light or dark, and go back only to a page of the app');
});


group('A form sent twice adds one task (#91)');

db_test('#91  the same new task sent again within a minute is found, so it is not added twice', function (PDO $pdo) {
    $t    = make_team($pdo);
    $data = ['title' => 'Login page', 'assignee_id' => $t['alex'], 'priority' => 'high', 'due_date' => day(3)];
    check_same(null, recent_duplicate_task($pdo, $t['pid'], $t['leader'], $data), 'nothing added yet');
    $id = create_task($pdo, $t['pid'], $data);
    add_task_event($pdo, $id, $t['leader'], null, 'todo');
    check_same($id, recent_duplicate_task($pdo, $t['pid'], $t['leader'], $data), 'sent twice');
    check_same(null, recent_duplicate_task($pdo, $t['pid'], $t['leader'], ['title' => 'Menu page'] + $data), 'another title is a new task');
    check_same(null, recent_duplicate_task($pdo, $t['pid'], $t['leader'], ['due_date' => day(4)] + $data), 'another due date is a new task');
    check_same(null, recent_duplicate_task($pdo, $t['pid'], $t['alex'], $data), 'added by someone else');
    check_same(null, recent_duplicate_task($pdo, $t['pid'], $t['leader'], $data, date('Y-m-d H:i:s', time() + DUPLICATE_SECONDS + 1)), 'more than a minute later, on purpose');

    $loose = ['title' => 'Logo', 'assignee_id' => null, 'priority' => 'low', 'due_date' => null];
    $id2 = create_task($pdo, $t['pid'], $loose);
    add_task_event($pdo, $id2, $t['leader'], null, 'todo');
    check_same($id2, recent_duplicate_task($pdo, $t['pid'], $t['leader'], $loose), 'no assignee and no due date');
});

test('#91  the add form checks for a duplicate, and the browser sends a form only once', function () {
    $form = file_get_contents(APP_DIR . '/task_form.php');
    check(preg_match('/if \(!recent_duplicate_task\(.*\)\) \{.*?create_task\(/s', $form) === 1, 'task_form.php must check before create_task()');
    $js = file_get_contents(APP_DIR . '/assets/js/app.js');
    check(str_contains($js, 'initSubmitOnce();') && str_contains($js, "if (form.dataset.sending) {\n            event.preventDefault();"), 'app.js must stop a second submit');
    check(str_contains($js, "window.addEventListener('pageshow'"), 'the Back button must turn the buttons on again');
});


group('Three fixes from the code check (#93)');

test('#93  a due date in words, and a past date as a likely typo with the day and month swapped', function () {
    check_same('Friday, Jun 12, 2026', due_date_words('2026-06-12'));
    check_same('2026-12-06', swapped_day_month('2026-06-12'), '06/12 meant as 6 December');
    check_same('2026-11-02', swapped_day_month('2026-02-11'));
    check_same(null, swapped_day_month('2026-06-13'), 'there is no 13th month');
    check_same(null, swapped_day_month('2026-06-06'), 'swapping changes nothing');
    check_same(true, due_date_needs_confirmation('2026-06-12', null, '2026-12-05'), 'a new task due in the past');
    check_same(false, due_date_needs_confirmation('2026-06-12', '2026-06-12', '2026-12-05'), 'an old due date kept as it was');
    check_same(true, due_date_needs_confirmation('2026-11-30', '2026-12-20', '2026-12-05'), 'changed to a past date');
    check_same(false, due_date_needs_confirmation('2026-12-05', null, '2026-12-05'), 'today is fine');
    check_same(false, due_date_needs_confirmation(null, null, '2026-12-05'), 'no due date');
    check_same('The due date, Friday, Jun 12, 2026, is in the past. Did you mean Sunday, Dec 6, 2026? Change the date, or tick the box if the task really was due then.',
               past_due_date_message('2026-06-12', '2026-12-05'));
    check(!str_contains(past_due_date_message('2026-03-02', '2026-12-05'), 'Did you mean'), 'no suggestion when the swapped date is in the past too');
    $form = file_get_contents(APP_DIR . '/task_form.php');
    check(str_contains($form, "empty(\$_POST['past_ok']) && due_date_needs_confirmation(") && str_contains($form, 'name="past_ok"'), 'the form must ask before saving a past due date');
    check(str_contains(file_get_contents(APP_DIR . '/assets/js/app.js'), 'initDueDateWords();'), 'the date in words while typing');
});

db_test('#93  removing a member unassigns their tasks in that project only', function (PDO $pdo) {
    $t     = make_team($pdo);
    $other = create_project($pdo, 'Library Seat Finder', add_user($pdo, 'Other Leader', 'other@demo.test', 'leader'));
    join_project($pdo, $other['project_id'], $t['alex']);
    $mine   = add_task($pdo, $t['pid'], $t['alex'], 'Login page', 'in_progress');
    $done   = add_task($pdo, $t['pid'], $t['alex'], 'Menu page', 'done');
    $theirs = add_task($pdo, $other['project_id'], $t['alex'], 'Seat map');
    add_task($pdo, $t['pid'], $t['minji'], 'Cart');
    check_same([$t['alex'] => 1, $t['minji'] => 1], open_task_counts($pdo, $t['pid']), 'unfinished tasks per member');

    remove_member($pdo, $t['pid'], $t['alex']);
    check_same(false, is_project_member($pdo, $t['pid'], $t['alex']), 'no longer a member');
    check_same([null, null], [get_task($pdo, $mine)['assignee_id'], get_task($pdo, $done)['assignee_id']], 'their tasks are unassigned');
    check_same($t['alex'], (int) get_task($pdo, $theirs)['assignee_id'], 'the other project keeps them');
    check_same(true, is_project_member($pdo, $other['project_id'], $t['alex']), 'and their membership there');
    $report = get_contribution($pdo, $t['pid']);
    check_same(3, $report['totals']['total'], 'the report still counts every task');
});

db_test('#93  deleting a project takes its tasks, comments, history and hand-ins with it, and nothing else', function (PDO $pdo) {
    $t     = make_team($pdo);
    $other = create_project($pdo, 'Library Seat Finder', add_user($pdo, 'Other Leader', 'other@demo.test', 'leader'));
    $id = add_task($pdo, $t['pid'], $t['alex'], 'Login page', 'in_progress');
    add_task_event($pdo, $id, $t['leader'], null, 'todo');
    move_task($pdo, $id, 'in_progress', 'review', $t['alex'], ['link' => 'https://github.com/team/app/pull/1', 'note' => '']);
    add_comment($pdo, $id, $t['minji'], 'Nice');
    $keep = add_task($pdo, $other['project_id'], null, 'Seat map');

    delete_project($pdo, $t['pid']);
    $count = fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();
    check_same(null, get_project($pdo, $t['pid']), 'project gone');
    check_same([0, 0, 0, 0], [$count("SELECT COUNT(*) FROM project_members WHERE project_id = {$t['pid']}"),
        $count("SELECT COUNT(*) FROM task_events WHERE task_id = $id"), $count("SELECT COUNT(*) FROM task_comments WHERE task_id = $id"),
        $count("SELECT COUNT(*) FROM task_handins WHERE task_id = $id")], 'members, history, comments, hand-ins');
    check_same(null, get_task($pdo, $id), 'task gone');
    check(get_task($pdo, $keep) !== null && get_project($pdo, $other['project_id']) !== null, 'the other project stays');
    check_same(4, $count('SELECT COUNT(*) FROM users'), 'every account stays');
});

test('#93  the members page: only the leader removes and deletes, the leader cannot leave, professors only read', function () {
    check_same(true, delete_title_matches('  campus cafe order app ', 'Campus Cafe Order App'));
    check_same(false, delete_title_matches('Campus Cafe', 'Campus Cafe Order App'));
    check_same(false, delete_title_matches('', ''));
    $page = file_get_contents(APP_DIR . '/members.php');
    foreach ([
        'the page needs membership or the professor role' => '(!$isProfessor && !is_project_member($pdo, $projectId, $userId))',
        'every change checks the CSRF token' => "if (\$_SERVER['REQUEST_METHOD'] === 'POST') {\n    check_csrf();\n    if (\$isProfessor) {",
        'only the leader removes' => "exit('Only the team leader can remove members.');",
        'the leader is never removed' => 'if ($memberId === $leaderId || !is_project_member($pdo, $projectId, $memberId)) {',
        'the leader cannot leave' => "exit('The leader cannot leave the project. Delete the project instead.');",
        'only the leader deletes, after typing the title' => "delete_title_matches((string) (\$_POST['confirm_title'] ?? ''), \$project['title'])",
        'removing asks first' => 'data-confirm="<?= e(\'Remove \'',
    ] as $what => $code) {
        check(str_contains($page, $code), $what);
    }
    check(str_contains(file_get_contents(APP_DIR . '/board.php'), 'href="members.php?project='), 'the board links to the members page');
});

db_test('#93  two people moving the same card at once: the second move is refused and writes nothing', function (PDO $pdo) {
    $t  = make_team($pdo);
    $id = add_task($pdo, $t['pid'], $t['alex'], 'Login page', 'in_progress');
    check_same(true, move_task($pdo, $id, 'in_progress', 'review', $t['alex'], ['link' => 'https://github.com/team/app/pull/1', 'note' => '']), 'the first one wins');
    // The leader read the card while it was still In Progress, and now moves it to Done
    check_same(false, move_task($pdo, $id, 'in_progress', 'done', $t['leader']), 'the second one, from a column the task has left');
    check_same('review', get_task($pdo, $id)['status']);
    $events = $pdo->query("SELECT from_status, to_status FROM task_events WHERE task_id = $id")->fetchAll(PDO::FETCH_NUM);
    check_same([['in_progress', 'review']], $events, 'the history has only the real move');
    check_same(1, (int) $pdo->query("SELECT COUNT(*) FROM task_handins WHERE task_id = $id")->fetchColumn(), 'one hand-in');
    check_same(false, move_task($pdo, $id, 'in_progress', 'review', $t['alex'], ['link' => 'https://github.com/team/app/pull/2', 'note' => '']), 'a second hand-in from an old board');
    check_same(1, (int) $pdo->query("SELECT COUNT(*) FROM task_comments WHERE task_id = $id")->fetchColumn(), 'its comment was not saved either');
    $api = file_get_contents(APP_DIR . '/api/update_task.php');
    check(str_contains($api, "reply(409, 'Someone else just moved this task"), 'the board is told with HTTP 409');
});


group('Undo a removed member (#95)');

db_test('#95  undo brings the member back with their tasks, but not a task given to someone else meanwhile', function (PDO $pdo) {
    $t = make_team($pdo);
    $a = add_task($pdo, $t['pid'], $t['alex'], 'Login page', 'in_progress');
    $b = add_task($pdo, $t['pid'], $t['alex'], 'Menu page', 'done');
    $c = add_task($pdo, $t['pid'], $t['alex'], 'Cart');
    $d = add_task($pdo, $t['pid'], $t['minji'], 'Logo');

    check_same([$a, $b, $c], remove_member($pdo, $t['pid'], $t['alex']), 'the tasks that were theirs');
    $pdo->prepare('UPDATE tasks SET assignee_id = ? WHERE task_id = ?')->execute([$t['minji'], $c]);   // the leader gave one away
    delete_task($pdo, $b);                                                                               // and deleted one

    check_same(1, restore_member($pdo, $t['pid'], $t['alex'], [$a, $b, $c]), 'one task given back');
    check_same(true, is_project_member($pdo, $t['pid'], $t['alex']), 'a member again');
    check_same($t['alex'], (int) get_task($pdo, $a)['assignee_id'], 'their task is theirs again');
    check_same($t['minji'], (int) get_task($pdo, $c)['assignee_id'], 'the task given to Minji stays with her');
    check_same($t['minji'], (int) get_task($pdo, $d)['assignee_id'], 'other tasks are untouched');
    check_same(0, restore_member($pdo, $t['pid'], $t['alex'], [$a]), 'a second undo changes nothing');
});

test('#95  only the leader undoes, once, within 10 minutes, and only in the same project', function () {
    check_same(600, UNDO_REMOVE_SECONDS);
    $page = file_get_contents(APP_DIR . '/members.php');
    check(str_contains($page, "unset(\$_SESSION['undo_remove']);   // an undo works once"), 'once');
    check(substr_count($page, "if (!\$isLeader || !\$undo || (int) \$undo['project_id'] !== \$projectId || \$undo['until'] < time()) {") === 2,
          'the leader, this project and the time are checked both when the button is shown and when it is used');
    check(str_contains($page, "'task_ids' => \$taskIds, 'until' => time() + UNDO_REMOVE_SECONDS"), 'what to give back is kept with a time limit');
});


group('Project files');

test('tests/sqlite_schema.sql has the same tables and columns as database/schema.sql', function () {
    $mysql  = schema_columns(file_get_contents(APP_DIR . '/database/schema.sql'));
    $sqlite = schema_columns(file_get_contents(__DIR__ . '/sqlite_schema.sql'));
    check(count($mysql) >= 6, 'could not read database/schema.sql');
    check_same($mysql, $sqlite);
});

test('database/online.sql = schema.sql + demo_data.sql, without CREATE DATABASE or USE', function () {
    $online = file_get_contents(APP_DIR . '/database/online.sql');
    check_same(schema_columns(file_get_contents(APP_DIR . '/database/schema.sql')), schema_columns($online), 'tables');
    check(!preg_match('/^\\s*(CREATE\\s+DATABASE|USE)\\b/mi', $online), 'online.sql must not create or select a database');
    $demo = file_get_contents(APP_DIR . '/database/demo_data.sql');
    $demoBody = substr($demo, strpos($demo, '-- 1. Remove old demo data'));
    check(str_contains($online, $demoBody), 'the demo data differs from database/demo_data.sql');
});

test('the demo data uses the Korean date, so it can be imported at any time of day', function () {
    foreach (['database/demo_data.sql', 'database/online.sql'] as $file) {
        $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(APP_DIR . '/' . $file));   // without comments
        check(!preg_match('/\b(CURDATE|NOW|SYSDATE)\s*\(|\bCURRENT_DATE\b/i', $sql), "$file uses the database clock");
        $set = strpos($sql, 'SET @today = DATE(UTC_TIMESTAMP() + INTERVAL 9 HOUR);');
        check($set !== false, "$file does not set @today to the Korean date");
        check($set < strpos($sql, '@today -'), "$file uses @today before it is set");
    }
});

// "includes/auth.php" for a file inside the app folder, written with / on every system
function app_relative_path(string $path): string
{
    $clean = function (string $p): string {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $p)) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '.' && $part !== '') {
                $parts[] = $part;
            }
        }
        return implode('/', $parts);
    };
    return substr($clean($path), strlen($clean(APP_DIR)) + 1);
}

test('tools/online-zip.sh packs every file the pages load (a missing file breaks the live site)', function () {
    $script = file_get_contents(APP_DIR . '/tools/online-zip.sh');
    check((bool) preg_match('/^APP_FILES="(.+)"$/m', $script, $m), 'APP_FILES not found in tools/online-zip.sh');
    $packed = preg_split('/\s+/', trim(preg_replace('/\$\([^)]*\)/', 'ROOT_PHP', $m[1])));
    check(str_contains($m[1], "git ls-files '*.php' | grep -v /"), 'the zip must take every .php file of the main folder');

    $files = app_pages();
    foreach (glob(APP_DIR . '/includes/*.php') as $path) {
        $files['includes/' . basename($path)] = $path;
    }
    $needed = [];
    foreach ($files as $relative => $path) {
        $code = file_get_contents($path);
        preg_match_all("/\\brequire(?:_once)?\\s+__DIR__\\s*\\.\\s*'([^']+)'/", $code, $requires);
        foreach ($requires[1] as $target) {
            $needed[app_relative_path(dirname($path) . $target)] = $relative;
        }
        preg_match_all('/\b(?:href|src)="([\w.\/-]+)["#?]/', $code, $links);   // files of this site the browser loads or opens
        foreach ($links[1] as $target) {
            $needed[$target] = $relative;
        }
    }
    check(isset($needed['assets/css/style.css'], $needed['includes/auth.php']), 'could not read what the pages load');

    $missing = [];
    foreach ($needed as $target => $usedBy) {
        $top = explode('/', $target)[0];
        $inZip = ($top === $target && str_ends_with($top, '.php')) ? in_array('ROOT_PHP', $packed, true) : in_array($top, $packed, true);
        if ($top !== 'config' && !$inZip) {   // config/db.php stays on the server
            $missing[] = "$target (used by $usedBy)";
        }
    }
    check($missing === [], 'not in the zip: ' . implode(', ', $missing) . '. Add it to APP_FILES in tools/online-zip.sh');
});

test('every page has a short description, which Google shows under the title in search results', function () {
    $header = file_get_contents(APP_DIR . '/includes/header.php');
    check((bool) preg_match('/<meta name="description" content="([^"<]+)">/', $header, $m), 'no <meta name="description"> in includes/header.php');
    $length = mb_strlen($m[1]);
    check($length >= 50 && $length <= 160, "the description has $length characters; Google shows about 50 to 160");
    check(str_contains($m[1], 'Teamsync'), 'the description should name Teamsync');
});

test('every PHP file of the app has no syntax errors', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_DIR, FilesystemIterator::SKIP_DOTS));
    $checked = 0;
    $bad = [];
    foreach ($files as $file) {
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(APP_DIR) + 1));
        if ($file->getExtension() !== 'php' || preg_match('#^(lib|\.git)/#', $relative)) {
            continue;   // PHPMailer is not our code
        }
        $output = [];
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $output, $code);
        $checked++;
        if ($code !== 0) {
            $bad[] = $relative;
        }
    }
    check($checked >= 15, "only $checked PHP files found");
    check($bad === [], 'syntax errors in: ' . implode(', ', $bad));
});


// ======================================================================

echo "\n" . str_repeat('-', 60) . "\n";
printf("%d passed, %d failed%s\n", $results['passed'], $results['failed'],
       $results['skipped'] ? ", {$results['skipped']} skipped" : '');
exit($results['failed'] > 0 ? 1 : 0);
