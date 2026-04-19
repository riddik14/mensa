<?php
require_once '../db_config.php';

header('Content-Type: application/json');

session_start();

// Solo admin, segreteria e contante possono usare questa API
if(!isset($_SESSION['user_id']) || !in_array($_SESSION['ruolo'], ['admin', 'segreteria', 'contante'])) {
    echo json_encode(['success' => false, 'message' => 'Accesso non autorizzato']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$cf = strtoupper(trim($data['codice_fiscale'] ?? ''));
$giorni = $data['giorni'] ?? [];
$tipo_pasto = $data['tipo_pasto'] ?? 'pranzo';

if(empty($cf) || empty($giorni)) {
    echo json_encode(['success' => false, 'message' => 'Dati incompleti']);
    exit;
}

$personale = getPersonaleConUO($db, $cf);

if(!$personale) {
    echo json_encode(['success' => false, 'message' => 'Personale non trovato']);
    exit;
}

$inseriti = 0;
$errori = 0;
$prenotazioni_effettuate = [];

foreach($giorni as $giorno) {
    try {
        $stmt = $db->prepare("INSERT OR REPLACE INTO prenotazioni (codice_fiscale, data_prenotazione, tipo_pasto, stato) 
                               VALUES (:cf, :data, :tipo, 'prenotato')");
        $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
        $stmt->bindValue(':data', $giorno, SQLITE3_TEXT);
        $stmt->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
        $stmt->execute();
        $inseriti++;
        $prenotazioni_effettuate[] = $giorno;
        logAudit($db, 'PRENOTAZIONE_BYPASS', "Operatore {$_SESSION['username']} ha prenotato per $cf il $giorno ($tipo_pasto) - BYPASS ORARIO");
    } catch(Exception $e) {
        $errori++;
    }
}

if($inseriti > 0) {
    echo json_encode(['success' => true, 'message' => "$inseriti prenotazioni effettuate con bypass orario"]);
} else {
    echo json_encode(['success' => false, 'message' => 'Nessuna prenotazione effettuata']);
}
?>