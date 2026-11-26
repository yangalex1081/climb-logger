<?php
// Peijie Ma: helpers used only by the locations and problems pages.
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$pdo = db();

function loc_h($value): string
{
    return e($value);
}

function loc_value(array $source, string $key, string $default = ''): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : $default;
}

function loc_id($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        http_response_code(400);
        loc_start('Invalid request');
        echo '<p>Please use a valid record link.</p>';
        loc_end();
        exit;
    }
    return $id;
}

function loc_query(string $sql, array $values = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function loc_record(string $sql, array $values): array
{
    $row = loc_query($sql, $values)->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        loc_start('Record not found');
        echo '<p>This record does not exist.</p>';
        loc_end();
        exit;
    }
    return $row;
}

function loc_csrf(): string
{
    return csrf_field();
}

function loc_check_csrf(): void
{
    if (isset($_POST['csrf']) && !is_string($_POST['csrf'])) {
        http_response_code(400);
        exit('This form expired. Go back, reload the page and try again.');
    }
    csrf_check();
}

function loc_database_error(PDOException $error): string
{
    return db_error_message($error);
}

function loc_start(string $title): void
{
    page_start($title, 'problems');
    echo '<style>
    .peijie label{margin:12px 0 4px}
    .peijie button,.peijie .action{margin:10px 8px 8px 0}
    .peijie .action{display:inline-block;padding:10px 16px;min-height:44px;background:var(--accent);color:var(--accent-text);border:1px solid var(--accent);border-radius:8px;text-decoration:none;font-weight:600;text-align:center}
    .peijie .action.danger{background:var(--err-text);border-color:var(--err-text);color:var(--surface)}
    .peijie .record{display:block;padding:14px 16px;margin:10px 0;border:1px solid var(--border);border-radius:var(--radius);background:var(--surface);color:var(--text);text-decoration:none;overflow-wrap:anywhere}
    .peijie .record small{display:block;color:var(--muted)}
    .peijie .success{padding:10px 12px;background:var(--ok-bg);color:var(--ok-text);border-radius:8px}
    .peijie fieldset{margin:16px 0;padding:12px;border:1px solid var(--border);border-radius:8px}
    .peijie .check{display:inline-flex;align-items:center;gap:6px;margin:6px 16px 6px 0;font-weight:400}
    .peijie input[type=checkbox]{width:20px;min-height:20px;height:20px;margin:0}
    .peijie dl,.peijie a,.peijie .flash{overflow-wrap:anywhere}.peijie dt{font-weight:600;margin-top:12px}.peijie dd{margin-left:0}
    </style><div class="peijie">';
}

function loc_end(): void
{
    echo '</div>';
    page_end();
}

function loc_error(string $message): void
{
    form_error($message);
}

function loc_input(string $name, string $label, $value, string $type = 'text', bool $required = false, int $max = 0): void
{
    echo '<label for="' . loc_h($name) . '">' . loc_h($label) . '</label><input id="' . loc_h($name) . '" name="' . loc_h($name) . '" type="' . loc_h($type) . '" value="' . loc_h($value) . '"';
    if ($required) echo ' required';
    if ($max) echo ' maxlength="' . $max . '"';
    echo '>';
}

function loc_select(string $name, string $label, array $options, $value): void
{
    echo '<label for="' . loc_h($name) . '">' . loc_h($label) . '</label><select id="' . loc_h($name) . '" name="' . loc_h($name) . '">';
    foreach ($options as $key => $text) {
        echo '<option value="' . loc_h($key) . '"' . ((string) $key === (string) $value ? ' selected' : '') . '>' . loc_h($text) . '</option>';
    }
    echo '</select>';
}

function loc_grade(array $row): string
{
    return $row['VScale'] ?? implode(' / ', array_filter([$row['YDS'], $row['FrenchGrade']]));
}

function loc_date(string $value): ?string
{
    if ($value === '') return null;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Enter dates as YYYY-MM-DD.');
    }
    return $value;
}
