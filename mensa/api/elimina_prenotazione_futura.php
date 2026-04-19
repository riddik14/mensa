<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_start();

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'segreteria'])) {
    echo json_encode(['success' => false, 'message' => 'Accesso non autorizzato']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$cf = $data['codice_fiscale'] ?? '';
$data_prenotazione = $data['data_prenotazione'] ?? '';

if(empty($cf) || empty($data_prenotazione)) {
    echo json_encode(['success' => false, 'message' => 'Dati incompleti']);
    exit;
}

// Verifica che la data sia futura
$oggi = date('Y-m-d');
if($data_prenotazione <= $oggi) {
    echo json_encode(['success' => false, 'message' => 'Non puoi eliminare prenotazioni per oggi o giorni passati']);
    exit;
}

// Elimina tutte le prenotazioni per quel CF in quella data
$db->exec("DELETE FROM prenotazioni WHERE codice_fiscale = '$cf' AND data_prenotazione = '$data_prenotazione'");

logAudit($db, 'ELIMINAZIONE_PRENOTAZIONE_FUTURA', "$cf ha eliminato prenotazioni per $data_prenotazione");
echo json_encode(['success' => true, 'message' => "Prenotazioni per il $data_prenotazione eliminate"]);
?>