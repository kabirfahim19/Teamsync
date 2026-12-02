<?php
// Email reminders before a task's due date (FR-19).
//
// Free hosting has no scheduled jobs (cron), so there is no clock that sends the emails.
// Instead, the dashboard calls api/send_reminders.php in the background each time someone opens it.
// Each call sends at most a few emails: tasks due today or tomorrow that are not done and got no reminder yet.
// A task is "claimed" (reminder_sent_at is set) before its email goes out, so it is never sent twice.

require_once __DIR__ . '/mail.php';

// Unfinished tasks due today or tomorrow that still need a reminder, with the assignee's name and email.
function get_reminders_due(PDO $pdo, int $limit): array
{
    $today    = (new DateTime('today'))->format('Y-m-d');
    $tomorrow = (new DateTime('tomorrow'))->format('Y-m-d');
    $stmt = $pdo->prepare(
        "SELECT t.task_id, t.title, t.due_date, t.priority, p.project_id, p.title AS project_title,
                u.name AS assignee_name, u.email AS assignee_email
         FROM tasks t
         JOIN projects p ON p.project_id = t.project_id
         JOIN users u ON u.user_id = t.assignee_id
         JOIN project_members pm ON pm.project_id = t.project_id AND pm.user_id = t.assignee_id
         WHERE t.status NOT IN ('review', 'done') AND t.reminder_sent_at IS NULL
           AND t.due_date IS NOT NULL AND t.due_date BETWEEN ? AND ?
         ORDER BY t.due_date, t.task_id
         LIMIT " . max(1, $limit)
    );
    $stmt->execute([$today, $tomorrow]);
    return $stmt->fetchAll();
}

// Mark the task as reminded. Returns false if another request already did, so only one email goes out.
function claim_reminder(PDO $pdo, int $taskId): bool
{
    $stmt = $pdo->prepare('UPDATE tasks SET reminder_sent_at = ? WHERE task_id = ? AND reminder_sent_at IS NULL');
    $stmt->execute([date('Y-m-d H:i:s'), $taskId]);
    return $stmt->rowCount() === 1;
}

// Undo the claim when the email could not be sent, so the next call tries again.
function release_reminder(PDO $pdo, int $taskId): void
{
    $stmt = $pdo->prepare('UPDATE tasks SET reminder_sent_at = NULL WHERE task_id = ?');
    $stmt->execute([$taskId]);
}

// Subject, HTML body and plain-text body of one reminder.
function reminder_email(array $task, string $siteUrl): array
{
    $when     = strtolower(due_label($task['due_date']));          // "due today" / "due tomorrow"
    $date     = (new DateTime($task['due_date']))->format('l, M j');
    $priority = TASK_PRIORITIES[$task['priority']] ?? $task['priority'];
    $link     = rtrim($siteUrl, '/') . '/board.php?project=' . (int) $task['project_id'];

    $subject = 'Reminder: "' . $task['title'] . '" is ' . $when;
    $text = "Hello {$task['assignee_name']},\n\n"
          . "Your task \"{$task['title']}\" in the project \"{$task['project_title']}\" is {$when} ({$date}).\n"
          . "Priority: {$priority}\n\n"
          . "Open the board: {$link}\n\n"
          . "You get this email once per task. Move the task to Done when it is finished.\n"
          . "- Teamsync";
    $html = '<p>Hello ' . e($task['assignee_name']) . ',</p>'
          . '<p>Your task <b>' . e($task['title']) . '</b> in the project <b>' . e($task['project_title']) . '</b> is '
          . e($when) . ' (' . e($date) . ').<br>Priority: ' . e($priority) . '</p>'
          . '<p><a href="' . e($link) . '">Open the board</a></p>'
          . '<p style="color:#4A5468">You get this email once per task. Move the task to Done when it is finished.<br>Teamsync</p>';

    return [$subject, $html, $text];
}

// What happened to a task's reminder email, for the task page (FR-19): when it was emailed, or why there is none (yet).
// $task needs status, due_date, assignee_id, assignee_email and reminder_sent_at (get_task_details()).
function reminder_status(array $task): string
{
    if (!empty($task['reminder_sent_at'])) {
        if (is_undeliverable((string) ($task['assignee_email'] ?? ''))) {
            return 'None: the assignee has a demo address';
        }
        return 'Emailed ' . (new DateTime($task['reminder_sent_at']))->format('M j, g:i A');
    }
    if (in_array($task['status'], TASK_HANDED_IN, true)) {
        return 'None needed: handed in';
    }
    if (empty($task['due_date'])) {
        return 'None: the task has no due date';
    }
    if (empty($task['assignee_id'])) {
        return 'None: nobody is assigned';
    }
    if ($task['due_date'] < (new DateTime('today'))->format('Y-m-d')) {
        return 'None: the due date has passed';
    }
    if (mail_settings() === null) {
        return 'None: email is not set up on this site';
    }
    return 'Not sent yet: it goes out when the task is due today or tomorrow';
}

// Send up to $limit reminders. Returns ['enabled' => bool, 'sent' => n, 'skipped' => n, 'failed' => n].
function send_due_reminders(PDO $pdo, string $siteUrl, int $limit = 5): array
{
    $result = ['enabled' => mail_settings() !== null, 'sent' => 0, 'skipped' => 0, 'failed' => 0];
    if (!$result['enabled']) {
        return $result;   // email not set up: reminders are off, nothing else changes
    }

    foreach (get_reminders_due($pdo, $limit) as $task) {
        if (!claim_reminder($pdo, (int) $task['task_id'])) {
            continue;   // another request is sending this one
        }
        if (is_undeliverable($task['assignee_email'])) {
            $result['skipped']++;
            continue;   // demo accounts: mark as done, send nothing
        }

        [$subject, $html, $text] = reminder_email($task, $siteUrl);
        if (send_email($task['assignee_email'], $task['assignee_name'], $subject, $html, $text)) {
            $result['sent']++;
        } else {
            release_reminder($pdo, (int) $task['task_id']);
            $result['failed']++;
            break;   // the mail server is not answering: stop and try again on the next visit
        }
    }
    return $result;
}
