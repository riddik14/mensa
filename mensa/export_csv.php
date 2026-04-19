<?php
require_once 'config.php';

$data_inizio = $_GET['data_inizio'] ?? date('Y-m-01');
$data_fine = $_GET['data_fine'] ?? date('Y-m-t');

$results = $conn->query("
    SELECT 
        data_prenotazione as data,
        COUNT(CASE WHEN stato='prenotato' THEN 1 END) as prenotati,
        COUNT(CASE WHEN stato='consumato' THEN 1 END) as consumati
    FROM prenotazioni 
    WHERE data_prenotazione BETWEEN '$data_inizio' AND '$data_fine'
    GROUP BY data_prenotazione
    ORDER BY data
");

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="report_mensa_' . date('Ymd') . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Data', 'Prenotati', 'Consumati', 'Differenza', 'Percentuale Consumo']);

while($row = $results->fetchArray(SQLITE3_ASSOC)) {
    $diff = $row['prenotati'] - $row['consumati'];
    $perc = $row['prenotati'] > 0 ? round(($row['consumati'] / $row['prenotati']) * 100, 1) : 0;
    fputcsv($output, [$row['data'], $row['prenotati'], $row['consumati'], $diff, $perc . '%']);
}

fclose($output);
?>