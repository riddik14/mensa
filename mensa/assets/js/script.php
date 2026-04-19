<?php
require_once '../db_config.php';
require_once '../functions.php';

header('Content-Type: application/json');

$cf = $_GET['cf'] ?? '';

if (empty($cf)) {
    echo json_encode(['success' => false, 'message' => 'Codice fiscale non fornito']);
    exit;
}

$oggi = date('Y-m-d');
$data_max = date('Y-m-d', strtotime('+14 days'));

$stmt = $db->prepare("SELECT * FROM prenotazioni 
                      WHERE codice_fiscale = :cf 
                      AND data_prenotazione >= :oggi
                      AND data_prenotazione <= :max
                      ORDER BY data_prenotazione");
$stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
$stmt->bindValue(':oggi', $oggi, SQLITE3_TEXT);
$stmt->bindValue(':max', $data_max, SQLITE3_TEXT);
$result = $stmt->execute();

$prenotazioni = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $prenotazioni[] = $row;
}

echo json_encode(['success' => true, 'prenotazioni' => $prenotazioni]);
?>