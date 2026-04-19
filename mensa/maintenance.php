<?php
// maintenance.php - Manutenzione database SQLite
require_once 'config.php';

echo "<h1>Manutenzione Database Mensa</h1>";

// VACUUM - Compatta il database
echo "<h3>Compattazione database...</h3>";
$conn->exec('VACUUM');
echo "Database compattato!<br>";

// Analizza performance
echo "<h3>Analisi indici...</h3>";
$conn->exec('ANALYZE');
echo "Indici analizzati!<br>";

// Mostra dimensioni
$size = filesize($db_file);
echo "<h3>Dimensioni database: " . round($size/1024, 2) . " KB</h3>";

// Statistiche
$result = $conn->query("SELECT COUNT(*) as tot FROM personale");
$row = $result->fetchArray(SQLITE3_ASSOC);
echo "<p>Personale registrato: {$row['tot']}</p>";

$result = $conn->query("SELECT COUNT(*) as tot FROM prenotazioni WHERE stato='prenotato'");
$row = $result->fetchArray(SQLITE3_ASSOC);
echo "<p>Prenotazioni attive: {$row['tot']}</p>";

echo "<hr>";
echo "<a href='index.php'>Torna al portale</a>";
?>