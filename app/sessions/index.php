<?php
// Session History -- Owner: Chenyue.
//
// Lists the signed-in climber's sessions with counts worked out from their
// ATTEMPT rows (nothing is stored twice). Filter by location and date range,
// sort newest or oldest first, and download the same list as a CSV file
// (index.php?...&format=csv uses exactly the filters on screen).
require_once __DIR__ . '/_lib.php';
$userId = require_login();

$locationId = int_param($_GET['location'] ?? null);
$from = (string) ($_GET['from'] ?? '');
$to = (string) ($_GET['to'] ?? '');
$sort = ($_GET['sort'] ?? 'newest') === 'oldest' ? 'oldest' : 'newest';
$from = is_valid_date($from) ? $from : '';
$to = is_valid_date($to) ? $to : '';

// Filters become WHERE clauses with ? placeholders; values never enter the SQL.
$where = ['s.UserID = ?'];
$params = [$userId];
if ($locationId !== null) {
    $where[] = 's.LocationID = ?';
    $params[] = $locationId;
}
if ($from !== '') {
    $where[] = 's.SessionDate >= ?';
    $params[] = $from;
}
if ($to !== '') {
    $where[] = 's.SessionDate <= ?';
    $params[] = $to;
}
// The sort direction is picked from two fixed strings, never from user input.
$order = $sort === 'oldest' ? 'ASC' : 'DESC';

$st = db()->prepare(
    "SELECT s.SessionID, s.SessionDate, s.Feeling, s.SessionNotes,
            l.Name AS LocationName, l.LocationType,
            COUNT(a.AttemptID) AS Attempts,
            COALESCE(SUM(a.Outcome IN ('flash', 'send')), 0) AS Sends,
            COUNT(DISTINCT a.ProblemID) AS Problems
     FROM `SESSION` AS s
     JOIN LOCATION AS l ON l.LocationID = s.LocationID
     LEFT JOIN ATTEMPT AS a ON a.SessionID = s.SessionID
     WHERE " . implode(' AND ', $where) . "
     GROUP BY s.SessionID, s.SessionDate, s.Feeling, s.SessionNotes, l.Name, l.LocationType
     ORDER BY s.SessionDate $order, s.SessionID $order"
);
$st->execute($params);
$sessions = $st->fetchAll();

// ---------------------------------------------------------------- CSV export
if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="climb-sessions-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads the file as UTF-8
    fputcsv($out, ['SessionID', 'Date', 'Location', 'LocationType', 'Feeling', 'Attempts', 'Sends', 'Problems', 'Notes']);
    foreach ($sessions as $s) {
        fputcsv($out, array_map('csv_safe', [
            $s['SessionID'], $s['SessionDate'], $s['LocationName'], $s['LocationType'],
            $s['Feeling'], $s['Attempts'], $s['Sends'], $s['Problems'], (string) $s['SessionNotes'],
        ]));
    }
    fclose($out);
    exit;
}

/** Stop a spreadsheet from running text that starts with = + - @ as a formula. */
function csv_safe($value): string
{
    $value = (string) $value;
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

$filtered = $locationId !== null || $from !== '' || $to !== '';
$query = array_filter(['location' => $locationId, 'from' => $from, 'to' => $to, 'sort' => $sort]);
$csvUrl = url('sessions/index.php?' . http_build_query($query + ['format' => 'csv']));

page_start('Sessions', 'sessions');
sessions_css();
?>
<p><a class="button" href="<?= e(url('sessions/new.php')) ?>">+ New session</a></p>

<form method="get" class="card filters" data-autosubmit>
    <label>Location
        <select name="location">
            <option value="">All locations</option>
<?php foreach (all_locations() as $loc): ?>
            <option value="<?= (int) $loc['LocationID'] ?>"<?= $loc['LocationID'] == $locationId ? ' selected' : '' ?>><?= e($loc['Name']) ?></option>
<?php endforeach; ?>
        </select>
    </label>
    <div class="row">
        <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
    </div>
    <label>Sort
        <select name="sort">
            <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest first</option>
            <option value="oldest"<?= $sort === 'oldest' ? ' selected' : '' ?>>Oldest first</option>
        </select>
    </label>
    <div class="actions">
        <button type="submit" class="secondary">Apply</button>
<?php if ($filtered): ?>
        <a href="<?= e(url('sessions/')) ?>">Clear filters</a>
<?php endif; ?>
    </div>
</form>

<?php if ($sessions): ?>
<p class="summary muted">
    <?= count($sessions) ?> session<?= count($sessions) === 1 ? '' : 's' ?>
    · <a href="<?= e($csvUrl) ?>" download>Download CSV</a>
</p>
<ul class="list sessions">
<?php foreach ($sessions as $s): ?>
    <li>
        <a href="<?= e(url('sessions/detail.php?id=' . (int) $s['SessionID'])) ?>">
            <span class="line1">
                <strong><?= e(nice_date($s['SessionDate'])) ?></strong>
                <?= feeling_dots((int) $s['Feeling']) ?>
            </span>
            <span class="line2"><?= e($s['LocationName']) ?> <span class="muted">· <?= e($s['LocationType']) ?></span></span>
            <span class="line3 muted">
                <?= (int) $s['Attempts'] ?> attempt<?= (int) $s['Attempts'] === 1 ? '' : 's' ?>
                · <?= (int) $s['Sends'] ?> send<?= (int) $s['Sends'] === 1 ? '' : 's' ?>
                · <?= (int) $s['Problems'] ?> problem<?= (int) $s['Problems'] === 1 ? '' : 's' ?>
            </span>
        </a>
    </li>
<?php endforeach; ?>
</ul>
<?php elseif ($filtered): ?>
<div class="card center">
    <p>No sessions match these filters.</p>
    <p><a href="<?= e(url('sessions/')) ?>">Show all sessions</a></p>
</div>
<?php else: ?>
<div class="card center">
    <p><strong>No sessions yet.</strong></p>
    <p class="muted">Log your first session and its first attempt.</p>
    <p><a class="button" href="<?= e(url('sessions/new.php')) ?>">Log your first session</a></p>
</div>
<?php endif; ?>
<script src="<?= e(url('sessions/sessions.js')) ?>"></script>
<?php page_end(); ?>
