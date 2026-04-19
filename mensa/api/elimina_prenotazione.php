<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db_config.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$cf = strtoupper(trim($data['codice_fiscale'] ?? ''));
$prenotazione_id = intval($data['prenotazione_id'] ?? 0);

if(empty($cf) || !$prenotazione_id) {
    echo json_encode(['success' => false, 'message' => 'Dati incompleti']);
    exit;
}

// Verifica che la prenotazione esista e appartenga all'utente
$pren = $db->querySingle("SELECT data_prenotazione FROM prenotazioni WHERE id = $prenotazione_id AND codice_fiscale = '$cf'", true);
if(!$pren) {
    echo json_encode(['success' => false, 'message' => 'Prenotazione non trovata']);
    exit;
}

// Controlla che sia futura
$oggi = date('Y-m-d');
if($pren['data_prenotazione'] <= $oggi) {
    echo json_encode(['success' => false, 'message' => 'Non puoi eliminare una prenotazione passata']);
    exit;
}

$db->exec("DELETE FROM prenotazioni WHERE id = $prenotazione_id");
echo json_encode(['success' => true, 'message' => 'Prenotazione eliminata']);
?>