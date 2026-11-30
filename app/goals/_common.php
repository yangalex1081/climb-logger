<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

const GOAL_STYLES = ['boulder' => 'Boulder', 'sport' => 'Sport', 'trad' => 'Trad'];
const GOAL_STATUSES = ['active' => 'Active', 'achieved' => 'Achieved', 'abandoned' => 'Abandoned'];

function goal_text(array $request, string $key, string $default = ''): string
{
    $value = $request[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function goal_id($value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : (int) $id;
}

function goal_check_csrf(): void
{
    if (!is_string($_POST['csrf'] ?? null)) {
        unset($_POST['csrf']);
    }
    csrf_check();
}

function goal_date(string $value): string
{
    return (new DateTimeImmutable($value))->format('M j, Y');
}

function goal_today(PDO $pdo): string
{
    return (string) $pdo->query('SELECT CURRENT_DATE')->fetchColumn();
}

function goal_valid_date(string $value): bool
{
    return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1
        && (int) substr($value, 0, 4) >= 1000
        && is_valid_date($value);
}

function goal_start(string $title): void
{
    page_start($title, 'goals');
    ?>
<link rel="stylesheet" href="<?= e(url('home/home.css')) ?>">
<link rel="stylesheet" href="<?= e(url('goals/goals.css')) ?>">
<div class="home-dashboard goals-screen">
    <?php
}

function goal_end(): void
{
    echo '</div>';
    page_end();
}

function goal_not_found(): void
{
    http_response_code(404);
    goal_start('Goal not found');
    ?>
<p>That goal could not be found.</p>
<p><a href="<?= e(url('goals/')) ?>">Back to Goals</a></p>
    <?php
    goal_end();
    exit;
}

/** Retrieve one goal by ID and owner (Q9). */
function goal_load(PDO $pdo, ?int $id, int $userId): array
{
    if ($id === null) {
        goal_not_found();
    }
    $statement = $pdo->prepare(<<<'SQL'
        SELECT g.GoalID, g.GradeID, g.TargetStyle, g.TargetDate, g.Status, g.AchievedDate, g.CreatedAt,
               CASE WHEN g.TargetStyle = 'boulder' THEN gr.VScale
                    ELSE COALESCE(gr.YDS, gr.FrenchGrade) END AS Grade
        FROM GOAL g
        JOIN GRADE gr ON gr.GradeID = g.GradeID
        WHERE g.GoalID = ? AND g.UserID = ?
        SQL);
    $statement->execute([$id, $userId]);
    $goal = $statement->fetch();
    if ($goal === false) {
        goal_not_found();
    }
    return $goal;
}
