<?php
// backup.php - Utility per backup del database SQLite
require_once 'config.php';

if($_SERVER['PHP_AUTH_USER'] != 'admin' || $_SERVER['PHP_AUTH_PW'] != 'admin') {
    header('WWW-Authenticate: Basic realm="Backup"');
    header('HTTP/1.0 401 Unauthorized');
    exit;
}

$backup_file = __DIR__ . '/backups/mensa_' . date('Ymd_His') . '.db';
if(!is_dir(__DIR__ . '/backups')) mkdir(__DIR__ . '/backups');

copy($db_file, $backup_file);

// Esporta anche in SQL
$export_sql = __DIR__ . '/backups/mensa_' . date('Ymd_His') . '.sql';
$conn->backup($conn, $export_sql);

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($backup_file) . '"');
readfile($backup_file);
?>