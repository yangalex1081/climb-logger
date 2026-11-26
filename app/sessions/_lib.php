<?php
// Climb Logger -- shared code for the Sessions pages. Owner: Chenyue.
//
// Every query here is limited to the signed-in climber ($userId), so one
// climber can never read or change another climber's sessions, even by
// typing someone else's ID into the address bar.

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

const OUTCOMES = [
    'flash' => 'Flash',     // sent on the first try
    'send' => 'Send',       // sent after earlier tries
    'fall' => 'Fall',       // came off
    'project' => 'Project', // working moves, not a real go
];

const FEELINGS = [1 => 'Rough', 2 => 'Meh', 3 => 'Okay', 4 => 'Good', 5 => 'Great'];

/** A positive whole number from a query string or form, or null. */
function int_param($value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : (int) $id;
}

/** Stop with a 404 page. Used when an ID is missing or not this climber's. */
function not_found(string $what = 'session'): void
{
    http_response_code(404);
    page_start('Not found', 'sessions');
    echo '<p>That ' . e($what) . ' does not exist, or it is not yours.</p>';
    echo '<p><a class="button secondary" href="' . e(url('sessions/')) . '">Back to Sessions</a></p>';
    page_end();
    exit;
}

/** One of this climber's sessions with its location, or a 404. */
function load_session(int $userId, ?int $sessionId): array
{
    if ($sessionId === null) {
        not_found();
    }
    $st = db()->prepare(
        'SELECT s.SessionID, s.UserID, s.LocationID, s.SessionDate, s.Feeling, s.SessionNotes,
                l.Name AS LocationName, l.LocationType, l.City
         FROM `SESSION` AS s
         JOIN LOCATION AS l ON l.LocationID = s.LocationID
         WHERE s.SessionID = ? AND s.UserID = ?'
    );
    $st->execute([$sessionId, $userId]);
    $row = $st->fetch();
    if (!$row) {
        not_found();
    }
    return $row;
}

/** One of this climber's attempts with its problem and session, or a 404. */
function load_attempt(int $userId, ?int $attemptId): array
{
    if ($attemptId === null) {
        not_found('attempt');
    }
    $st = db()->prepare(
        'SELECT a.AttemptID, a.SessionID, a.ProblemID, a.AttemptNumber, a.Outcome, a.AttemptNotes,
                p.Name AS ProblemName, p.Style, s.SessionDate, l.Name AS LocationName,
                ' . grade_sql() . ' AS Grade
         FROM ATTEMPT AS a
         JOIN `SESSION` AS s ON s.SessionID = a.SessionID
         JOIN PROBLEM AS p ON p.ProblemID = a.ProblemID
         JOIN GRADE AS g ON g.GradeID = p.GradeID
         JOIN LOCATION AS l ON l.LocationID = s.LocationID
         WHERE a.AttemptID = ? AND s.UserID = ?'
    );
    $st->execute([$attemptId, $userId]);
    $row = $st->fetch();
    if (!$row) {
        not_found('attempt');
    }
    return $row;
}

/** Boulders show the V-scale; sport and trad show YDS, else French (rule 13). */
function grade_sql(): string
{
    return "CASE WHEN p.Style = 'boulder' THEN g.VScale ELSE COALESCE(g.YDS, g.FrenchGrade) END";
}

/**
 * Problems a climber can log at this location on this date (rules 8 and 15):
 * at the session's location, and not taken down before the session date.
 * NextNumber is the AttemptNumber the next try would get (rule 9); for a
 * session that does not exist yet ($sessionId null) it is always 1.
 */
function problem_choices(int $locationId, string $sessionDate, ?int $sessionId): array
{
    $st = db()->prepare(
        'SELECT p.ProblemID, p.Name, p.Style, p.Colour, ' . grade_sql() . ' AS Grade,
                COALESCE((SELECT MAX(a.AttemptNumber) FROM ATTEMPT AS a
                          WHERE a.SessionID = ? AND a.ProblemID = p.ProblemID), 0) + 1 AS NextNumber
         FROM PROBLEM AS p
         JOIN GRADE AS g ON g.GradeID = p.GradeID
         WHERE p.LocationID = ?
           AND (p.RemovedDate IS NULL OR p.RemovedDate >= ?)
         ORDER BY p.Style, g.GradeID, p.Name'
    );
    $st->execute([$sessionId ?? 0, $locationId, $sessionDate]);
    return $st->fetchAll();
}

/** Every location, for the New Session picker and the History filter. */
function all_locations(): array
{
    return db()->query(
        'SELECT LocationID, Name, LocationType, City FROM LOCATION ORDER BY Name'
    )->fetchAll();
}

/** "●●●○○" with a text label for screen readers. */
function feeling_dots(int $feeling): string
{
    $feeling = max(1, min(5, $feeling));
    return '<span class="dots" aria-label="Feeling ' . $feeling . ' of 5" title="'
        . e(FEELINGS[$feeling]) . '">'
        . str_repeat('●', $feeling) . '<span class="off">' . str_repeat('●', 5 - $feeling) . '</span></span>';
}

function outcome_badge(string $outcome): string
{
    return '<span class="badge badge-' . e($outcome) . '">' . e(OUTCOMES[$outcome] ?? $outcome) . '</span>';
}

/** "Sat 7 Nov 2026" */
function nice_date(string $ymd): string
{
    $d = DateTime::createFromFormat('Y-m-d', $ymd);
    return $d ? $d->format('D j M Y') : $ymd;
}

/** The message under one form field, if that field has an error. */
function field_error(array $errors, string $field): void
{
    if (isset($errors[$field])) {
        echo '<span class="field-error" role="alert">' . e($errors[$field]) . '</span>';
    }
}

/** Page CSS for the Sessions screens, printed right after page_start(). */
function sessions_css(): void
{
    echo '<link rel="stylesheet" href="' . e(url('sessions/sessions.css')) . '">';
}
