<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$cf = $_GET['cf'] ?? '';
$oggi = date('Y-m-d');

if(empty($cf)) {
    echo json_encode(['success' => false, 'message' => 'Codice fiscale non fornito']);
    exit;
}

// Crea la tabella se non esiste
$db->exec("CREATE TABLE IF NOT EXISTS accessi_mensa (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    codice_fiscale TEXT NOT NULL,
    data_ingresso TEXT NOT NULL,
    ora_ingresso TEXT NOT NULL,
    data_uscita TEXT,
    ora_uscita TEXT,
    tempo_permanenza_minuti INTEGER,
    tipo_pasto TEXT,
    ha_consumato INTEGER DEFAULT 0,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
)");

$accesso = $db->querySingle("SELECT * FROM accessi_mensa WHERE codice_fiscale = '$cf' AND data_ingresso = '$oggi' AND data_uscita IS NULL", true);

if($accesso) {
    $ora_ingresso = $accesso['ora_ingresso'];
    $ora_corrente = date('H:i:s');
    
    $ingresso_ts = strtotime($ora_ingresso);
    $uscita_ts = strtotime($ora_corrente);
    $tempo_permanenza = round(($uscita_ts - $ingresso_ts) / 60);
    
    echo json_encode([
        'success' => true,
        'accesso' => $accesso,
        'tempo_permanenza' => $tempo_permanenza,
        'ora_ingresso' => $ora_ingresso
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Nessun accesso attivo']);
}
?>