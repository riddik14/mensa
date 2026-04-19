<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db_config.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$cf = strtoupper(trim($data['codice_fiscale'] ?? ''));
$giorni = $data['giorni'] ?? [];
$tipo_pasto = $data['tipo_pasto'] ?? 'pranzo';

if(empty($cf) || empty($giorni)) {
    echo json_encode(['success' => false, 'message' => 'Dati incompleti']);
    exit;
}

$inseriti = 0;
$errori = 0;
$oggi = date('Y-m-d');
$ora_corrente = date('H:i');
$orario_limite = '09:00';

foreach($giorni as $giorno) {
    // Controllo orario limite solo per oggi
    if($giorno == $oggi && $ora_corrente > $orario_limite) {
        $errori++;
        continue;
    }
    
    // Verifica se esiste già
    $check = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE codice_fiscale = '$cf' AND data_prenotazione = '$giorno' AND tipo_pasto = '$tipo_pasto'");
    if($check == 0) {
        $db->exec("INSERT INTO prenotazioni (codice_fiscale, data_prenotazione, tipo_pasto, tipo_razione, prenotato_da) 
                   VALUES ('$cf', '$giorno', '$tipo_pasto', 'normale', 'utente')");
        $inseriti++;
    } else {
        $errori++;
    }
}

if($inseriti > 0) {
    echo json_encode(['success' => true, 'message' => "$inseriti prenotazioni effettuate"]);
} else {
    $msg = 'Nessuna prenotazione effettuata';
    if($ora_corrente > $orario_limite && in_array($oggi, $giorni)) {
        $msg = 'Orario scaduto (dopo le 09:00) per prenotare oggi';
    }
    echo json_encode(['success' => false, 'message' => $msg]);
}
?>