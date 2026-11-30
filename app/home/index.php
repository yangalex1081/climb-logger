<?php
// Home dashboard. See Q1–Q3 in db/queries/kushaal.sql.
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$userId = require_login();
$user = current_user();
$pdo = db();
$today = new DateTimeImmutable((string) $pdo->query('SELECT CURRENT_DATE')->fetchColumn());
$homeStart = $today->modify('-27 days')->format('Y-m-d');
$homeParams = [$userId, $homeStart, $today->format('Y-m-d')];

$statement = $pdo->prepare(<<<'SQL'
    WITH recent_sessions AS (
        SELECT SessionID
        FROM `SESSION`
        WHERE UserID = ? AND SessionDate BETWEEN ? AND ?
    ),
    recent_attempts AS (
        SELECT a.Outcome, a.ProblemID
        FROM recent_sessions s
        JOIN ATTEMPT a ON a.SessionID = s.SessionID
    ),
    successful_grades AS (
        SELECT DISTINCT p.Style, g.VScale, g.YDS, g.FrenchGrade
        FROM recent_attempts a
        JOIN PROBLEM p ON p.ProblemID = a.ProblemID
        JOIN GRADE g ON g.GradeID = p.GradeID
        WHERE a.Outcome IN ('flash', 'send')
    ),
    grade_labels AS (
        SELECT 'VScale' AS ScaleName, VScale AS GradeLabel, SUBSTRING(VScale, 2) AS GradeKey
        FROM successful_grades WHERE Style = 'boulder' AND VScale IS NOT NULL
        UNION ALL
        SELECT 'YDS', YDS, SUBSTRING(YDS, 3)
        FROM successful_grades WHERE Style IN ('sport', 'trad') AND YDS IS NOT NULL
        UNION ALL
        SELECT 'French', FrenchGrade, FrenchGrade
        FROM successful_grades WHERE Style IN ('sport', 'trad') AND FrenchGrade IS NOT NULL
    ),
    ranked_grades AS (
        SELECT ScaleName, GradeLabel,
               ROW_NUMBER() OVER (
                   PARTITION BY ScaleName
                   ORDER BY CAST(NULLIF(REGEXP_SUBSTR(GradeKey, '^[0-9]+'), '') AS UNSIGNED) DESC,
                            GradeKey DESC
               ) AS GradeRank
        FROM grade_labels
    )
    SELECT (SELECT COUNT(*) FROM recent_sessions) AS Sessions,
           (SELECT COUNT(*) FROM recent_attempts) AS Attempts,
           MAX(CASE WHEN ScaleName = 'VScale' THEN GradeLabel END) AS BestVScale,
           MAX(CASE WHEN ScaleName = 'YDS' THEN GradeLabel END) AS BestYDS,
           MAX(CASE WHEN ScaleName = 'French' THEN GradeLabel END) AS BestFrenchGrade
    FROM ranked_grades
    WHERE GradeRank = 1
    SQL);
$statement->execute($homeParams);
$stats = $statement->fetch();

$statement = $pdo->prepare(<<<'SQL'
    SELECT s.SessionID, s.SessionDate, l.Name AS Location, s.Feeling,
           COUNT(a.AttemptID) AS Attempts,
           COALESCE(SUM(a.Outcome IN ('flash', 'send')), 0) AS Sends
    FROM `SESSION` s
    JOIN LOCATION l ON l.LocationID = s.LocationID
    LEFT JOIN ATTEMPT a ON a.SessionID = s.SessionID
    WHERE s.UserID = ? AND s.SessionDate BETWEEN ? AND ?
    GROUP BY s.SessionID, s.SessionDate, l.Name, s.Feeling
    ORDER BY s.SessionDate DESC, s.SessionID DESC
    LIMIT 1
    SQL);
$statement->execute($homeParams);
$recentSession = $statement->fetch();

$statement = $pdo->prepare("SELECT COUNT(*) FROM GOAL WHERE UserID = ? AND Status = 'active'");
$statement->execute([$userId]);
$activeGoals = (int) $statement->fetchColumn();

$statement = $pdo->prepare(<<<'SQL'
    SELECT g.TargetStyle, g.TargetDate, g.CreatedAt,
           CASE WHEN g.TargetStyle = 'boulder' THEN gr.VScale
                ELSE COALESCE(gr.YDS, gr.FrenchGrade) END AS Grade
    FROM GOAL g
    JOIN GRADE gr ON gr.GradeID = g.GradeID
    WHERE g.UserID = ? AND g.Status = 'active'
    ORDER BY g.TargetDate, g.GoalID
    LIMIT 1
    SQL);
$statement->execute([$userId]);
$goal = $statement->fetch();

$bestGrades = array_filter([
    'Boulder' => $stats['BestVScale'],
    'YDS' => $stats['BestYDS'],
    'French' => $stats['BestFrenchGrade'],
], static fn (?string $grade): bool => $grade !== null);

function home_date(string $date): string
{
    return (new DateTimeImmutable($date))->format('M j, Y');
}

page_start('Home', 'home');
?>
<link rel="stylesheet" href="<?= e(url('home/home.css')) ?>">
<div class="home-dashboard">
    <p class="home-greeting">Hi <?= e($user['FirstName']) ?>. Here is your climbing.</p>
    <p class="home-caption">Last 4 weeks</p>

    <dl class="home-metrics" aria-label="Climbing totals for the last four weeks">
        <div class="home-panel">
            <dt>Sessions</dt>
            <dd><?= (int) $stats['Sessions'] ?></dd>
        </div>
        <div class="home-panel">
            <dt>Attempts</dt>
            <dd><?= (int) $stats['Attempts'] ?></dd>
        </div>
        <div class="home-panel">
            <dt>Best sent</dt>
            <dd class="home-grades">
<?php if ($bestGrades): ?>
<?php foreach ($bestGrades as $scale => $grade): ?>
                <span class="home-grade">
                    <strong><?= e($grade) ?></strong>
                    <small><?= e($scale) ?></small>
                </span>
<?php endforeach; ?>
<?php else: ?>
                <span aria-label="No sends yet">—</span>
<?php endif; ?>
            </dd>
        </div>
    </dl>

    <section aria-labelledby="home-recent">
        <h2 id="home-recent">Recent session</h2>
<?php if ($recentSession): ?>
        <a class="home-panel home-detail home-session" href="<?= e(url('sessions/detail.php?id=' . (int) $recentSession['SessionID'])) ?>">
            <strong><?= e($recentSession['Location']) ?> <span aria-hidden="true">|</span> <?= e(home_date($recentSession['SessionDate'])) ?></strong>
            <span>
                <?= (int) $recentSession['Attempts'] ?> attempt<?= (int) $recentSession['Attempts'] === 1 ? '' : 's' ?>
                · <?= (int) $recentSession['Sends'] ?> <?= (int) $recentSession['Sends'] === 1 ? 'flash or send' : 'flashes or sends' ?>
            </span>
            <small>Feeling: <?= (int) $recentSession['Feeling'] ?>/5</small>
        </a>
<?php else: ?>
        <div class="home-panel home-detail">
            <p>No sessions in the last 4 weeks.</p>
            <a href="<?= e(url('sessions/new.php')) ?>">Log a session</a>
        </div>
<?php endif; ?>
    </section>

    <section aria-labelledby="home-goals">
        <h2 id="home-goals">Active goals (<?= $activeGoals ?>)</h2>
        <div class="home-panel home-detail">
<?php if ($goal): ?>
            <strong><?= e($goal['Grade']) ?> <span aria-hidden="true">|</span> <?= e(ucfirst($goal['TargetStyle'])) ?></strong>
            <p>Target: <?= e(home_date($goal['TargetDate'])) ?></p>
            <small>Active · created <?= e(home_date($goal['CreatedAt'])) ?></small>
<?php else: ?>
            <p>No active goals yet.</p>
<?php endif; ?>
        </div>
    </section>

    <div class="home-actions">
        <a class="button" href="<?= e(url('home/trends.php')) ?>">View progress</a>
        <a class="button secondary" href="<?= e(url('goals/')) ?>">View goals</a>
    </div>
</div>
<?php page_end(); ?>
