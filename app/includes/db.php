<?php
// Climb Logger -- the database connection. Owner: Alex.
//
// db() returns one shared PDO connection per request. Always use prepared
// statements -- never put user input into an SQL string:
//
//     $st = db()->prepare('SELECT * FROM `SESSION` WHERE UserID = ? AND SessionID = ?');
//     $st->execute([current_user_id(), $id]);
//     $session = $st->fetch();          // one row, or false
//     $rows = $st->fetchAll();          // every row
//
// Rows come back as ['ColumnName' => value] arrays. Errors throw PDOException.

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );
        $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Real server-side prepared statements, so values never become SQL.
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
