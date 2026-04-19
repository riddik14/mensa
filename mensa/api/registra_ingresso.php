<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$cf = strtoupper(trim($data['codice_fiscale'] ?? ''));
$tipo_pasto = $data['tipo_pasto'] ?? '';
$oggi = date('Y-m-d');
$ora = date('H:i:s');

if(empty($cf)) {
    echo json_encode(['success' => false, 'message' => 'Codice fiscale non valido']);
    exit;
}

// Verifica se esiste già un ingresso oggi senza uscita
$esistente = $db->querySingle("SELECT id FROM accessi_mensa WHERE codice_fiscale = '$cf' AND data_ingresso = '$oggi' AND data_uscita IS NULL");
if($esistente) {
    echo json_encode(['success' => true, 'message' => 'Ingresso già registrato']);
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

$stmt = $db->prepare("INSERT INTO accessi_mensa (codice_fiscale, data_ingresso, ora_ingresso, tipo_pasto) VALUES (:cf, :data, :ora, :tipo)");
$stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
$stmt->bindValue(':data', $oggi, SQLITE3_TEXT);
$stmt->bindValue(':ora', $ora, SQLITE3_TEXT);
$stmt->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
$stmt->execute();

echo json_encode(['success' => true]);
?>