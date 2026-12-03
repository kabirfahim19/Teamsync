<?php
// Activity feed of a project (#82): who added, moved, handed in, approved and commented on which task,
// newest first. It is read from the tables the app already fills (task_events, task_comments and
// task_handins), so it needs no new table and goes back to when the history began (FR-29).
// Joining a project is not in the feed: project_members.joined_at comes from the database clock, which on
// the free host is not Korean time, so those times would be wrong.
// activity.php shows the feed; professor.php shows when each team was last active.

require_once __DIR__ . '/tasks.php';   // TASK_STATUSES, link_host()

const ACTIVITY_PAGE = 50;    // items on the first page; "Show older activity" adds as many again
const ACTIVITY_MAX  = 500;
const ACTIVITY_DAYS = 7;     // the counts above the feed cover the last 7 days
const ACTIVITY_QUIET_DAYS = 7;   // the professor's page marks a team with no activity for longer

// A hand-in saves its move to Review, its comment and its link together (move_task()), at most seconds apart.
const HANDIN_MATCH_SECONDS = 120;

// The newest $limit things that happened in a project, newest first, optionally only those of one person.
// Each item: kind (added, moved, handed_in, approved, sent_back, comment), at, user_id, who, task_id, task,
// from, to, link (hand-in), text (the comment, or the hand-in note). 'more' is true when older items exist.
function get_activity(PDO $pdo, int $projectId, int $limit = ACTIVITY_PAGE, ?int $userId = null): array
{
    $limit = max(1, min(ACTIVITY_MAX, $limit));
    $who   = $userId !== null ? ' AND x.user_id = ' . (int) $userId : '';

    $events = $pdo->prepare(
        'SELECT x.event_id AS id, x.task_id, x.user_id, u.name AS who, t.title AS task,
                x.from_status, x.to_status, x.created_at
         FROM task_events x
         JOIN tasks t ON t.task_id = x.task_id
         LEFT JOIN users u ON u.user_id = x.user_id
         WHERE t.project_id = ?' . $who . '
         ORDER BY x.created_at DESC, x.event_id DESC
         LIMIT ' . ($limit + 1)
    );
    $events->execute([$projectId]);
    $events = $events->fetchAll();

    // Twice as many comments: the comment of each hand-in is shown with the hand-in, not on its own.
    $comments = $pdo->prepare(
        'SELECT x.comment_id AS id, x.task_id, x.user_id, u.name AS who, t.title AS task, x.body, x.created_at
         FROM task_comments x
         JOIN tasks t ON t.task_id = x.task_id
         LEFT JOIN users u ON u.user_id = x.user_id
         WHERE t.project_id = ?' . $who . '
         ORDER BY x.created_at DESC, x.comment_id DESC
         LIMIT ' . (2 * $limit + 1)
    );
    $comments->execute([$projectId]);
    $comments = $comments->fetchAll();

    $handins = $pdo->prepare(
        'SELECT x.task_id, x.user_id, x.link, x.created_at
         FROM task_handins x
         JOIN tasks t ON t.task_id = x.task_id
         WHERE t.project_id = ?' . $who . '
         ORDER BY x.created_at DESC, x.handin_id DESC
         LIMIT ' . (2 * $limit + 1)
    );
    $handins->execute([$projectId]);
    $handins = $handins->fetchAll();

    $items = [];
    foreach ($events as $ev) {
        $items[] = [
            'kind' => activity_kind($ev['from_status'], $ev['to_status']),
            'at' => $ev['created_at'], 'user_id' => $ev['user_id'] === null ? null : (int) $ev['user_id'],
            'who' => $ev['who'], 'task_id' => (int) $ev['task_id'], 'task' => $ev['task'],
            'from' => $ev['from_status'], 'to' => $ev['to_status'], 'link' => null, 'text' => null,
            'sort' => [$ev['created_at'], 1, (int) $ev['id']],
        ];
    }
    $byComment = [];
    foreach ($comments as $c) {
        $byComment[] = [
            'kind' => 'comment',
            'at' => $c['created_at'], 'user_id' => $c['user_id'] === null ? null : (int) $c['user_id'],
            'who' => $c['who'], 'task_id' => (int) $c['task_id'], 'task' => $c['task'],
            'from' => null, 'to' => null, 'link' => null, 'text' => $c['body'],
            'sort' => [$c['created_at'], 0, (int) $c['id']],
        ];
    }

    // A hand-in: its link and note go on the move to Review, and its comment is not shown twice.
    foreach ($handins as $h) {
        $same = fn(array $item) => $item['task_id'] === (int) $h['task_id']
            && $item['user_id'] === ($h['user_id'] === null ? null : (int) $h['user_id'])
            && abs(strtotime($item['at']) - strtotime($h['created_at'])) <= HANDIN_MATCH_SECONDS;
        $note = null;
        foreach ($byComment as $i => $c) {
            if ($same($c) && str_ends_with($c['text'], "\nWork: " . $h['link'])) {
                $note = substr($c['text'], 0, -strlen("\nWork: " . $h['link']));
                unset($byComment[$i]);
                break;
            }
        }
        foreach ($items as $i => $ev) {
            if ($ev['kind'] === 'handed_in' && $ev['link'] === null && $same($ev)) {
                $items[$i]['link'] = $h['link'];
                $items[$i]['text'] = $note === 'Ready for review.' ? null : $note;   // the note handin_comment() writes when none was given
                break;
            }
        }
    }

    $items = array_merge($items, array_values($byComment));
    usort($items, fn(array $a, array $b) => $b['sort'] <=> $a['sort']);
    $more = count($items) > $limit || count($events) > $limit || count($comments) > 2 * $limit;
    $items = array_map(function (array $item) {
        unset($item['sort']);
        return $item;
    }, array_slice($items, 0, $limit));

    return ['items' => $items, 'more' => $more];
}

// What a move in the history means for the team.
function activity_kind(?string $from, string $to): string
{
    if ($from === null) {
        return 'added';
    }
    if ($to === 'review') {
        return 'handed_in';
    }
    if ($from === 'review' && $to === 'done') {
        return 'approved';
    }
    if ($from === 'review') {
        return 'sent_back';
    }
    return 'moved';
}

// The sentence of one item as HTML, e.g. <b>Minji Lee</b> approved <a href="task.php?id=7">Menu page</a>
function activity_html(array $item): string
{
    $who  = '<b>' . e($item['who'] ?? 'A deleted account') . '</b>';
    $task = '<a href="task.php?id=' . (int) $item['task_id'] . ($item['kind'] === 'comment' ? '#comments' : '') . '">'
          . e($item['task']) . '</a>';
    $column = fn(?string $status) => '<span class="activity-column">' . e(TASK_STATUSES[$status] ?? (string) $status) . '</span>';

    switch ($item['kind']) {
        case 'added':
            return "$who added $task";
        case 'handed_in':
            $html = "$who handed in $task for review";
            if ($item['link']) {
                $html .= ' · <a class="activity-link" href="' . e($item['link']) . '" rel="noopener noreferrer nofollow" target="_blank">'
                       . e(link_host($item['link']) ?: 'the work') . '</a>';
            }
            return $html;
        case 'approved':
            return "$who approved $task";
        case 'sent_back':
            return "$who sent $task back to " . $column($item['to']);
        case 'comment':
            return "$who commented on $task";
        default:
            return "$who moved $task from " . $column($item['from']) . ' to ' . $column($item['to']);
    }
}

// The first words of a comment or note, on one line.
function activity_excerpt(string $text, int $max = 160): string
{
    $line = trim(preg_replace('/\s+/u', ' ', $text));
    return mb_strlen($line) > $max ? rtrim(mb_substr($line, 0, $max - 1)) . '…' : $line;
}

// The items grouped by day, newest day first: ['2026-12-03' => [...], '2026-12-02' => [...]]
function activity_by_day(array $items): array
{
    $days = [];
    foreach ($items as $item) {
        $days[substr($item['at'], 0, 10)][] = $item;
    }
    return $days;
}

// "Today", "Yesterday", "Monday, Dec 1", or "Dec 1, 2025" in another year
function activity_day_label(string $day, ?string $today = null): string
{
    $today = new DateTime($today ?? date('Y-m-d'));
    $date  = new DateTime($day);
    if ($date->format('Y-m-d') === $today->format('Y-m-d')) {
        return 'Today';
    }
    if ($date->format('Y-m-d') === (clone $today)->modify('-1 day')->format('Y-m-d')) {
        return 'Yesterday';
    }
    return $date->format('Y') === $today->format('Y') ? $date->format('l, M j') : $date->format('M j, Y');
}

// How many moves, hand-ins, approvals and comments a project had since $since (optionally of one person).
function activity_counts(PDO $pdo, int $projectId, string $since, ?int $userId = null): array
{
    $who = $userId !== null ? ' AND x.user_id = ' . (int) $userId : '';
    $stmt = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN x.from_status IS NOT NULL THEN 1 ELSE 0 END) AS moves,
            SUM(CASE WHEN x.to_status = 'review' THEN 1 ELSE 0 END) AS handins,
            SUM(CASE WHEN x.from_status = 'review' AND x.to_status = 'done' THEN 1 ELSE 0 END) AS approvals
         FROM task_events x
         JOIN tasks t ON t.task_id = x.task_id
         WHERE t.project_id = ? AND x.created_at >= ?" . $who
    );
    $stmt->execute([$projectId, $since]);
    $row = $stmt->fetch();

    $count = function (string $table) use ($pdo, $projectId, $since, $who): int {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM $table x JOIN tasks t ON t.task_id = x.task_id
             WHERE t.project_id = ? AND x.created_at >= ?" . $who
        );
        $stmt->execute([$projectId, $since]);
        return (int) $stmt->fetchColumn();
    };
    // Each hand-in also wrote one comment (its note and link), which the feed shows with the hand-in.
    $comments = max(0, $count('task_comments') - $count('task_handins'));

    return ['moves' => (int) $row['moves'], 'handins' => (int) $row['handins'],
            'approvals' => (int) $row['approvals'], 'comments' => $comments];
}

// When anyone (or one person) last added, moved or commented on a task of the project, or null.
function last_activity(PDO $pdo, int $projectId, ?int $userId = null): ?string
{
    $latest = null;
    $who    = $userId !== null ? ' AND x.user_id = ' . (int) $userId : '';
    foreach (['task_events', 'task_comments'] as $table) {
        $stmt = $pdo->prepare("SELECT MAX(x.created_at) FROM $table x JOIN tasks t ON t.task_id = x.task_id WHERE t.project_id = ?" . $who);
        $stmt->execute([$projectId]);
        $at = $stmt->fetchColumn();
        if ($at && ($latest === null || $at > $latest)) {
            $latest = (string) $at;
        }
    }
    return $latest;
}

// "just now", "5 minutes ago", "3 hours ago", "1 day ago", "12 days ago", or "on Oct 2" after a month
function time_ago(string $at, ?string $now = null): string
{
    $seconds = strtotime($now ?? date('Y-m-d H:i:s')) - strtotime($at);
    if ($seconds < 60) {
        return 'just now';
    }
    $plural = fn(int $n, string $unit) => $n . ' ' . $unit . ($n === 1 ? '' : 's') . ' ago';
    if ($seconds < 3600) {
        return $plural(intdiv($seconds, 60), 'minute');
    }
    if ($seconds < 86400) {
        return $plural(intdiv($seconds, 3600), 'hour');
    }
    $days = intdiv($seconds, 86400);
    return $days <= 30 ? $plural($days, 'day') : 'on ' . date('M j', strtotime($at));
}

// The small round icon in front of an item.
function activity_icon(string $kind): string
{
    $paths = [
        'added'     => '<path d="M12 5v14M5 12h14"/>',
        'moved'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'handed_in' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'approved'  => '<path d="M5 13l4 4L19 7"/>',
        'sent_back' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'comment'   => '<path d="M5 6h14v9H10l-4 3v-3H5z"/>',
    ];
    return '<span class="activity-icon activity-' . e($kind) . '" aria-hidden="true">'
         . '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'
         . ($paths[$kind] ?? $paths['moved']) . '</svg></span>';
}
