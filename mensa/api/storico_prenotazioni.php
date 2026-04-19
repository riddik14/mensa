<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db_config.php';

$cf = $_GET['cf'] ?? '';

if(empty($cf)) {
    echo json_encode(['success' => false, 'message' => 'Codice fiscale non fornito']);
    exit;
}

$oggi = date('Y-m-d');

$result = $db->query("SELECT * FROM prenotazioni WHERE codice_fiscale = '$cf' AND data_prenotazione >= '$oggi' ORDER BY data_prenotazione");

$prenotazioni = [];
while($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $prenotazioni[] = $row;
}

echo json_encode(['success' => true, 'prenotazioni' => $prenotazioni]);
?>