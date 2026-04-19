<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$cf = strtoupper(trim($data['codice_fiscale'] ?? ''));
$valutazione = intval($data['valutazione'] ?? 0);
$commento = trim($data['commento'] ?? '');
$tempo_permanenza = intval($data['tempo_permanenza'] ?? 0);
$oggi = date('Y-m-d');
$ora = date('H:i:s');

if(empty($cf) || $valutazione < 1 || $valutazione > 3) {
    echo json_encode(['success' => false, 'message' => 'Dati non validi']);
    exit;
}

// Aggiorna accesso con uscita
$db->exec("UPDATE accessi_mensa SET data_uscita = '$oggi', ora_uscita = '$ora', tempo_permanenza_minuti = $tempo_permanenza WHERE codice_fiscale = '$cf' AND data_ingresso = '$oggi' AND data_uscita IS NULL");

// Crea tabella valutazioni se non esiste
$db->exec("CREATE TABLE IF NOT EXISTS valutazioni_servizio (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    codice_fiscale TEXT NOT NULL,
    valutazione INTEGER,
    commento TEXT,
    data_valutazione TEXT,
    ora_valutazione TEXT,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
)");

// Salva valutazione
$stmt = $db->prepare("INSERT INTO valutazioni_servizio (codice_fiscale, valutazione, commento, data_valutazione, ora_valutazione) VALUES (:cf, :val, :com, :data, :ora)");
$stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
$stmt->bindValue(':val', $valutazione, SQLITE3_INTEGER);
$stmt->bindValue(':com', $commento, SQLITE3_TEXT);
$stmt->bindValue(':data', $oggi, SQLITE3_TEXT);
$stmt->bindValue(':ora', $ora, SQLITE3_TEXT);
$stmt->execute();

echo json_encode(['success' => true]);
?>