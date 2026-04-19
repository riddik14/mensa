<?php
require_once '../db_config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$cf = strtoupper(trim($data['codice_fiscale'] ?? ''));
$valutazione = intval($data['valutazione'] ?? 0);
$commento = trim($data['commento'] ?? '');
$oggi = date('Y-m-d');
$ora = date('H:i:s');

if(empty($cf) || $valutazione < 1 || $valutazione > 3) {
    echo json_encode(['success' => false, 'message' => 'Dati non validi']);
    exit;
}

$stmt = $db->prepare("INSERT INTO valutazioni_servizio (codice_fiscale, valutazione, commento, data_valutazione, ora_valutazione) VALUES (:cf, :val, :com, :data, :ora)");
$stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
$stmt->bindValue(':val', $valutazione, SQLITE3_INTEGER);
$stmt->bindValue(':com', $commento, SQLITE3_TEXT);
$stmt->bindValue(':data', $oggi, SQLITE3_TEXT);
$stmt->bindValue(':ora', $ora, SQLITE3_TEXT);
$stmt->execute();

logAudit($db, 'VALUTAZIONE_SERVIZIO', "$cf ha valutato $valutazione/3");

echo json_encode(['success' => true]);
?>