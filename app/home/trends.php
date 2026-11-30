<?php
// Progress Trends. See Q4–Q5 in db/queries/kushaal.sql.
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

function trends_param(string $name, string $default = ''): string
{
    $value = $_GET[$name] ?? $default;
    return is_string($value) ? $value : $default;
}

function trends_date_is_valid(string $value): bool
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) === 1
        && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

function trends_rate($fraction): string
{
    return $fraction === null ? '—' : round(100 * (float) $fraction) . '%';
}

$userId = require_login();
$pdo = db();
$today = new DateTimeImmutable((string) $pdo->query('SELECT CURRENT_DATE')->fetchColumn());
$ranges = ['4' => 'Last 4 weeks', '12' => 'Last 12 weeks', '26' => 'Last 26 weeks', '52' => 'Last 52 weeks', 'custom' => 'Custom dates'];
$range = trends_param('range', '12');
$range = isset($ranges[$range]) ? $range : '12';
$end = $today->format('Y-m-d');
$days = $range === 'custom' ? 83 : ((int) $range * 7) - 1;
$start = $today->modify("-{$days} days")->format('Y-m-d');

$dateError = null;
if ($range === 'custom') {
    $start = trends_param('from', $start);
    $end = trends_param('to', $end);
    if (!trends_date_is_valid($start) || !trends_date_is_valid($end)) {
        $dateError = 'Enter a valid start and end date.';
    } elseif ($start > $end) {
        $dateError = 'The end date must be on or after the start date.';
    }
}

$styles = ['' => 'All styles', 'boulder' => 'Boulder', 'sport' => 'Sport', 'trad' => 'Trad'];
$style = trends_param('style', 'boulder');
$style = isset($styles[$style]) ? $style : 'boulder';

$locations = $pdo->query('SELECT LocationID, Name, City, State FROM LOCATION ORDER BY Name, LocationID')->fetchAll();
$location = filter_var(trends_param('location'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!in_array($location, array_map('intval', array_column($locations, 'LocationID')), true)) {
    $location = null;
}

$tags = $pdo->query('SELECT TagID, TagName FROM TAG ORDER BY TagName')->fetchAll();
$requestedTags = $_GET['tags'] ?? [];
$requestedTags = is_array($requestedTags) ? $requestedTags : [];
$selectedTags = [];
foreach ($tags as $tag) {
    $tagId = (int) $tag['TagID'];
    if (in_array((string) $tagId, $requestedTags, true)) {
        $selectedTags[$tagId] = $tag['TagName'];
    }
}
$tagFilter = $selectedTags ? implode(',', array_keys($selectedTags)) : null;
$tagSummary = match (count($selectedTags)) {
    0 => 'All tags',
    1 => reset($selectedTags),
    default => count($selectedTags) . ' tags selected',
};

$scales = ['BestVScale' => 'V-scale', 'BestYDS' => 'YDS', 'BestFrenchGrade' => 'French'];
$stats = null;
$feeling = [];
$series = array_fill_keys(array_keys($scales), []);

if ($dateError === null) {
    $statement = $pdo->prepare(<<<'SQL'
        WITH filtered_attempts AS (
            SELECT a.AttemptID, s.SessionDate, s.Feeling, p.Style,
                   a.Outcome IN ('flash', 'send') AS IsSend,
                   g.VScale, g.YDS, g.FrenchGrade
            FROM `SESSION` s
            JOIN ATTEMPT a ON a.SessionID = s.SessionID
            JOIN PROBLEM p ON p.ProblemID = a.ProblemID
            JOIN GRADE g ON g.GradeID = p.GradeID
            WHERE s.UserID = ?
              AND s.SessionDate BETWEEN ? AND ?
              AND (? IS NULL OR p.Style = ?)
              AND (? IS NULL OR s.LocationID = ?)
              AND (? IS NULL OR EXISTS (
                  SELECT 1
                  FROM PROBLEM_TAG pt
                  WHERE pt.ProblemID = p.ProblemID
                    AND FIND_IN_SET(pt.TagID, ?) > 0
              ))
        ),
        grade_labels AS (
            SELECT SessionDate, 'VScale' AS ScaleName, VScale AS GradeLabel, SUBSTRING(VScale, 2) AS GradeKey
            FROM filtered_attempts WHERE IsSend = 1 AND Style = 'boulder' AND VScale IS NOT NULL
            UNION ALL
            SELECT SessionDate, 'YDS', YDS, SUBSTRING(YDS, 3)
            FROM filtered_attempts WHERE IsSend = 1 AND Style IN ('sport', 'trad') AND YDS IS NOT NULL
            UNION ALL
            SELECT SessionDate, 'French', FrenchGrade, FrenchGrade
            FROM filtered_attempts WHERE IsSend = 1 AND Style IN ('sport', 'trad') AND FrenchGrade IS NOT NULL
        ),
        grade_scopes AS (
            SELECT CAST(NULL AS DATE) AS ChartDate, ScaleName, GradeLabel, GradeKey FROM grade_labels
            UNION ALL
            SELECT SessionDate, ScaleName, GradeLabel, GradeKey FROM grade_labels
        ),
        ranked_grades AS (
            SELECT ChartDate, ScaleName, GradeLabel,
                   ROW_NUMBER() OVER (
                       PARTITION BY ChartDate, ScaleName
                       ORDER BY CAST(NULLIF(REGEXP_SUBSTR(GradeKey, '^[0-9]+'), '') AS UNSIGNED) DESC,
                                GradeKey DESC
                   ) AS GradeRank
            FROM grade_scopes
        ),
        best_grades AS (
            SELECT ChartDate,
                   MAX(CASE WHEN ScaleName = 'VScale' THEN GradeLabel END) AS BestVScale,
                   MAX(CASE WHEN ScaleName = 'YDS' THEN GradeLabel END) AS BestYDS,
                   MAX(CASE WHEN ScaleName = 'French' THEN GradeLabel END) AS BestFrenchGrade
            FROM ranked_grades
            WHERE GradeRank = 1
            GROUP BY ChartDate
        ),
        summary AS (
            SELECT COUNT(*) AS Attempts, AVG(IsSend) AS SendRate FROM filtered_attempts
        ),
        feeling_scores AS (
            SELECT 1 AS Feeling UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
        ),
        progress_results AS (
            SELECT 'summary' AS ResultType, CAST(NULL AS DATE) AS SessionDate, NULL AS Feeling,
                   s.Attempts, s.SendRate, g.BestVScale, g.BestYDS, g.BestFrenchGrade
            FROM summary s
            LEFT JOIN best_grades g ON g.ChartDate IS NULL
            UNION ALL
            SELECT 'date', ChartDate, NULL, NULL, NULL, BestVScale, BestYDS, BestFrenchGrade
            FROM best_grades WHERE ChartDate IS NOT NULL
            UNION ALL
            SELECT 'feeling', NULL, f.Feeling, COUNT(a.AttemptID), AVG(a.IsSend), NULL, NULL, NULL
            FROM feeling_scores f
            LEFT JOIN filtered_attempts a ON a.Feeling = f.Feeling
            GROUP BY f.Feeling
        )
        SELECT ResultType, SessionDate, Feeling, Attempts, SendRate, BestVScale, BestYDS, BestFrenchGrade
        FROM progress_results
        ORDER BY FIELD(ResultType, 'summary', 'date', 'feeling'), SessionDate, Feeling
        SQL);
    $styleFilter = $style === '' ? null : $style;
    $statement->execute([$userId, $start, $end, $styleFilter, $styleFilter, $location, $location, $tagFilter, $tagFilter]);

    foreach ($statement as $row) {
        switch ($row['ResultType']) {
            case 'summary':
                $stats = $row;
                break;
            case 'date':
                foreach (array_keys($scales) as $column) {
                    if ($row[$column] !== null) {
                        $series[$column][] = ['date' => $row['SessionDate'], 'grade' => $row[$column]];
                    }
                }
                break;
            case 'feeling':
                $feeling[] = $row;
                break;
        }
    }
}

$series = array_filter($series);
page_start('Progress trends', 'more');
?>
<link rel="stylesheet" href="<?= e(url('home/home.css')) ?>">
<link rel="stylesheet" href="<?= e(url('home/trends.css')) ?>">
<div class="home-dashboard trends">
    <p>See how your climbing is changing.</p>

    <form method="get" action="<?= e(url('home/trends.php')) ?>" class="trend-filters">
        <label>Time range
            <select name="range" id="trend-range">
<?php foreach ($ranges as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= (string) $value === $range ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
        </label>
        <label>Climbing style
            <select name="style">
<?php foreach ($styles as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $value === $style ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
        </label>
        <label>Location
            <select name="location">
                <option value="">All locations</option>
<?php foreach ($locations as $option): ?>
                <option value="<?= (int) $option['LocationID'] ?>"<?= (int) $option['LocationID'] === $location ? ' selected' : '' ?>><?= e($option['Name']) ?><?= $option['City'] ? ' · ' . e($option['City']) : '' ?></option>
<?php endforeach; ?>
            </select>
        </label>
        <div class="trend-tag-picker">
            <span>Characteristic</span>
            <details>
                <summary aria-label="Characteristic tags, <?= e($tagSummary) ?>"><?= e($tagSummary) ?></summary>
                <div class="trend-tag-options">
<?php foreach ($tags as $tag): ?>
                    <label><input type="checkbox" name="tags[]" value="<?= (int) $tag['TagID'] ?>"<?= isset($selectedTags[(int) $tag['TagID']]) ? ' checked' : '' ?>> <?= e($tag['TagName']) ?></label>
<?php endforeach; ?>
<?php if (!$tags): ?>
                    <p>No tags available.</p>
<?php endif; ?>
                </div>
            </details>
        </div>
        <div class="trend-custom-dates" id="trend-custom-dates">
            <label>From <input type="date" name="from" value="<?= e($start) ?>"></label>
            <label>To <input type="date" name="to" value="<?= e($end) ?>"></label>
        </div>
        <button type="submit">Apply filters</button>
    </form>

<?php if ($dateError !== null): ?>
    <?php form_error($dateError); ?>
<?php else: ?>
    <dl class="home-metrics" aria-label="Filtered climbing statistics">
        <div class="home-panel">
            <dt>Attempts</dt>
            <dd><?= (int) $stats['Attempts'] ?></dd>
        </div>
        <div class="home-panel">
            <dt>Send rate</dt>
            <dd><?= e(trends_rate($stats['SendRate'])) ?></dd>
        </div>
        <div class="home-panel">
            <dt>Best sent</dt>
            <dd class="home-grades">
<?php if ($series): ?>
<?php foreach ($series as $column => $points): ?>
                <span class="home-grade">
                    <strong><?= e($stats[$column]) ?></strong>
                    <small><?= e($scales[$column]) ?></small>
                </span>
<?php endforeach; ?>
<?php else: ?>
                <span aria-label="No sends in this range">—</span>
<?php endif; ?>
            </dd>
        </div>
    </dl>

    <section aria-labelledby="trend-chart-title">
        <h2 id="trend-chart-title">Highest grade sent</h2>
<?php if (!$series): ?>
        <p class="home-panel home-detail"><?= $stats['Attempts'] ? 'No flashes or sends match these filters.' : 'No attempts match these filters.' ?></p>
<?php endif; ?>
<?php foreach ($series as $column => $points): ?>
<?php
        $grades = array_values(array_unique(array_column($points, 'grade')));
        usort($grades, 'strnatcasecmp');
        if ($column === 'BestVScale' && preg_match('/^V([0-9]|1[0-9]|2[0-5])$/D', (string) end($grades), $match)) {
            $vGrades = array_map(static fn (int $number): string => 'V' . $number, range(0, (int) $match[1]));
            if (!array_diff($grades, $vGrades)) {
                $grades = $vGrades;
            }
        }
        $chartData = json_encode(['dates' => [$start, $end], 'grades' => $grades, 'points' => $points], JSON_THROW_ON_ERROR);
?>
        <figure class="trend-chart">
            <figcaption class="home-caption">Flash + send · <?= e($scales[$column]) ?></figcaption>
            <canvas hidden aria-hidden="true" data-trend-chart="<?= e($chartData) ?>"></canvas>
            <details>
                <summary>View <?= e($scales[$column]) ?> chart data</summary>
                <table class="data">
                    <thead><tr><th scope="col">Date</th><th scope="col">Best sent</th></tr></thead>
                    <tbody>
<?php foreach ($points as $point): ?>
                        <tr><td><?= e((new DateTimeImmutable($point['date']))->format('M j, Y')) ?></td><td><?= e($point['grade']) ?></td></tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        </figure>
<?php endforeach; ?>
    </section>

    <section aria-labelledby="trend-feeling-title">
        <h2 id="trend-feeling-title">Feeling &amp; performance</h2>
        <dl class="trend-feeling">
<?php foreach ($feeling as $row): ?>
            <div>
                <dt><?= (int) $row['Feeling'] ?> / 5</dt>
                <dd><?= e(trends_rate($row['SendRate'])) ?></dd>
                <dd><small><?= (int) $row['Attempts'] ?> <?= (int) $row['Attempts'] === 1 ? 'try' : 'tries' ?></small></dd>
            </div>
<?php endforeach; ?>
        </dl>
        <p class="home-caption trend-rate-note">1 = worst, 5 = best. Rate = (flash + send) / all attempts.</p>
    </section>
<?php endif; ?>
</div>
<script src="<?= e(url('home/trends.js')) ?>" defer></script>
<?php page_end(); ?>
