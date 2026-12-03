<?php
// Burndown chart of a project (#80): how many tasks were still open at the end of each day, against an
// ideal line that falls evenly to zero on the last due date. A Scrum team reads it at a glance: above the
// ideal line = behind, below it = ahead. It is built from the task history (task_events, FR-29), so it
// needs no new table. A task made before the history existed counts from the first day, as it is now.
// report.php shows it; the chart is SVG drawn here on the server, so it needs no script.

const BURNDOWN_MAX_DAYS   = 60;   // the chart shows at most the last 60 days
const BURNDOWN_AHEAD_DAYS = 30;   // and the ideal line at most 30 days ahead

function next_day(string $day): string
{
    return (new DateTime($day))->modify('+1 day')->format('Y-m-d');
}

// The numbers of the chart, or null when the project has no tasks or no history yet:
// dates (first day .. end), remaining (open tasks at the end of each day up to today) and
// ideal (the straight line from the first day's open tasks down to 0 on the end date).
function burndown_data(PDO $pdo, int $projectId, ?string $today = null): ?array
{
    $today = $today ?? date('Y-m-d');

    $stmt = $pdo->prepare('SELECT task_id, status, due_date FROM tasks WHERE project_id = ?');
    $stmt->execute([$projectId]);
    $tasks = $stmt->fetchAll();
    if (!$tasks) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT e.task_id, e.from_status, e.to_status, e.created_at
         FROM task_events e
         JOIN tasks t ON t.task_id = e.task_id
         WHERE t.project_id = ?
         ORDER BY e.created_at, e.event_id'
    );
    $stmt->execute([$projectId]);
    $history = [];
    foreach ($stmt->fetchAll() as $ev) {
        $history[(int) $ev['task_id']][] = [substr($ev['created_at'], 0, 10), $ev['from_status'], $ev['to_status']];
    }
    if (!$history) {
        return null;
    }

    $oldest = (new DateTime($today))->modify('-' . (BURNDOWN_MAX_DAYS - 1) . ' days')->format('Y-m-d');
    $start  = min($today, max($oldest, min(array_map(fn(array $list) => $list[0][0], $history))));

    // The ideal line ends on the last due date of an unfinished task, or today when all are past.
    $end = $today;
    foreach ($tasks as $task) {
        if ($task['status'] !== 'done' && $task['due_date'] && $task['due_date'] > $end) {
            $end = $task['due_date'];
        }
    }
    $end = min($end, (new DateTime($today))->modify('+' . BURNDOWN_AHEAD_DAYS . ' days')->format('Y-m-d'));

    $dates = [];
    for ($day = $start; $day <= $end; $day = next_day($day)) {
        $dates[] = $day;
    }

    $remaining = [];
    foreach ($dates as $day) {
        if ($day > $today) {
            break;
        }
        $open = 0;
        foreach ($tasks as $task) {
            $status = task_status_on($history[(int) $task['task_id']] ?? null, $task['status'], $day);
            if ($status !== null && $status !== 'done') {
                $open++;
            }
        }
        $remaining[] = $open;
    }

    $span  = count($dates) - 1;
    $ideal = [];
    foreach (array_keys($dates) as $i) {
        $ideal[] = $span > 0 ? round($remaining[0] * (1 - $i / $span), 2) : 0.0;
    }

    return ['start' => $start, 'end' => $end, 'today' => $today,
            'dates' => $dates, 'remaining' => $remaining, 'ideal' => $ideal];
}

// A task's column at the end of $day, from its history ([date, from, to] oldest first), or null when the
// task did not exist yet. Before its first move a task stood in that move's "from" column; without any
// history at all (made before the history existed) it counts as it is now.
function task_status_on(?array $history, string $now, string $day): ?string
{
    if (!$history) {
        return $now;
    }
    $status = $history[0][1];   // null when the first event is the task being added
    foreach ($history as [$date, , $to]) {
        if ($date > $day) {
            break;
        }
        $status = $to;
    }
    return $status;
}

// One sentence for the reader: open tasks today and how far from the ideal line.
function burndown_summary(array $data): string
{
    $index = count($data['remaining']) - 1;
    $left  = $data['remaining'][$index];
    $gap   = (int) round($left - $data['ideal'][$index]);
    $end   = (new DateTime($data['end']))->format('M j');
    $line  = $left . ' ' . ($left === 1 ? 'task' : 'tasks') . ' open today; the ideal line reaches 0 on ' . $end;
    if ($left === 0) {
        return 'All tasks are done.';
    }
    if ($gap > 0) {
        return $line . ', so the team is ' . $gap . ' ' . ($gap === 1 ? 'task' : 'tasks') . ' behind.';
    }
    if ($gap < 0) {
        return $line . ', so the team is ' . -$gap . ' ' . ($gap === -1 ? 'task' : 'tasks') . ' ahead.';
    }
    return $line . ', so the team is on track.';
}

// The chart as SVG: the ideal line (dashed), the open tasks per day (blue) and a "Today" mark.
function burndown_svg(array $data): string
{
    $w = 720; $h = 280; $left = 44; $right = 20; $top = 34; $bottom = 40;
    $plotW = $w - $left - $right;
    $plotH = $h - $top - $bottom;
    $span  = max(1, count($data['dates']) - 1);

    $maxValue = max(1, max($data['remaining']), $data['ideal'][0] ?? 0);
    $step = 1;
    foreach ([1, 2, 5, 10, 20, 50, 100] as $candidate) {
        $step = $candidate;
        if (ceil($maxValue / $candidate) <= 5) {
            break;
        }
    }
    $yTop = (int) (ceil($maxValue / $step) * $step);

    $x = fn(int $i): float => round($left + $i / $span * $plotW, 1);
    $y = fn(float $v): float => round($top + $plotH - $v / $yTop * $plotH, 1);

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img"'
         . ' aria-label="' . htmlspecialchars('Burndown chart. ' . burndown_summary($data), ENT_QUOTES, 'UTF-8') . '">';

    // Grid and task counts
    for ($v = 0; $v <= $yTop; $v += $step) {
        $svg .= '<line class="bd-grid" x1="' . $left . '" x2="' . ($w - $right) . '" y1="' . $y($v) . '" y2="' . $y($v) . '"/>';
        $svg .= '<text class="bd-axis" x="' . ($left - 8) . '" y="' . ($y($v) + 4) . '" text-anchor="end">' . $v . '</text>';
    }

    // Dates: about seven along the bottom, always the first and the last
    $every = max(1, (int) ceil(count($data['dates']) / 7));
    foreach ($data['dates'] as $i => $day) {
        $last = $i === count($data['dates']) - 1;
        if ($last || ($i % $every === 0 && $span - $i > $every / 2)) {   // no label too close to the last one
            $svg .= '<text class="bd-axis" x="' . $x($i) . '" y="' . ($h - 14) . '" text-anchor="middle">'
                  . (new DateTime($day))->format('M j') . '</text>';
        }
    }

    // Today, when the ideal line goes on after it
    $todayIndex = count($data['remaining']) - 1;
    if ($todayIndex < $span) {
        $svg .= '<line class="bd-today" x1="' . $x($todayIndex) . '" x2="' . $x($todayIndex) . '" y1="' . $top . '" y2="' . ($top + $plotH) . '"/>';
        $svg .= '<text class="bd-axis" x="' . ($x($todayIndex) + 4) . '" y="' . ($top + 12) . '">Today</text>';
    }

    $points = fn(array $values): string => implode(' ', array_map(fn($v, $i) => $x($i) . ',' . $y((float) $v), $values, array_keys($values)));
    $svg .= '<polyline class="bd-ideal" points="' . $points($data['ideal']) . '"/>';
    $svg .= '<polyline class="bd-actual" points="' . $points($data['remaining']) . '"/>';

    $last = $data['remaining'][$todayIndex];
    $svg .= '<circle class="bd-dot" cx="' . $x($todayIndex) . '" cy="' . $y($last) . '" r="5"/>';
    $labelX = $x($todayIndex) + ($todayIndex > $span * 0.8 ? -10 : 10);
    $svg .= '<text class="bd-label" x="' . $labelX . '" y="' . ($y($last) - 10) . '" text-anchor="' . ($todayIndex > $span * 0.8 ? 'end' : 'start') . '">'
          . $last . ' open</text>';

    // Key
    $svg .= '<line class="bd-actual" x1="' . $left . '" x2="' . ($left + 24) . '" y1="12" y2="12"/>'
          . '<text class="bd-axis" x="' . ($left + 30) . '" y="16">Open tasks</text>'
          . '<line class="bd-ideal" x1="' . ($left + 120) . '" x2="' . ($left + 144) . '" y1="12" y2="12"/>'
          . '<text class="bd-axis" x="' . ($left + 150) . '" y="16">Ideal</text>';

    return $svg . '</svg>';
}
