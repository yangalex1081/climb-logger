<?php
// Produce the host's private SQL file without putting passwords in Git/output.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this file from the terminal.');
}
$output = __DIR__ . '/grants.local.sql';
if (file_exists($output)) {
    fwrite(STDERR, "grants.local.sql already exists; reuse it. Move it aside yourself if rotating passwords.\n");
    exit(1);
}
$sql = file_get_contents(__DIR__ . '/grants.sql');
if ($sql === false) exit(1);
foreach (['APP', 'ALEX', 'CHENYUE', 'PEIJIE', 'KUSHAAL'] as $name) {
    $sql = str_replace('{{' . $name . '_PASSWORD}}', "'" . bin2hex(random_bytes(18)) . "'", $sql);
}
if (file_put_contents($output, $sql, LOCK_EX) === false) {
    fwrite(STDERR, "Could not write the private SQL file.\n");
    exit(1);
}
chmod($output, 0600);
echo "Created db/security/grants.local.sql with five different passwords.\n";
echo "Import it as an administrator. Keep this file private and never commit it.\n";
echo "Set APP_DB_USER=climb_app and APP_DB_PASSWORD in the host's .env from that private file.\n";
echo "Keep DB_USER and DB_PASSWORD for the administrator's reset script.\n";
