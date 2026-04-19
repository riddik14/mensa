<?php
// api/consuma.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db_config.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$cf = strtoupper(trim($data['codice_fiscale'] ?? ''));
$tipo_pasto = $data['tipo_pasto'] ?? null;
$codice_abilitante = strtoupper(trim($data['codice_abilitante'] ?? ''));
$override_attivato = $data['override_attivato'] ?? false;
$oggi = date('Y-m-d');
$ora_corrente = date('H:i');

if(empty($cf)) {
    echo json_encode(['success' => false, 'message' => 'Codice fiscale non valido']);
    exit;
}

// Se non viene specificato il tipo pasto, lo determina automaticamente in base all'orario
if(empty($tipo_pasto)) {
    if($ora_corrente >= '06:30' && $ora_corrente <= '07:30') {
        $tipo_pasto = 'colazione';
    } elseif($ora_corrente >= '11:30' && $ora_corrente <= '14:00') {
        $tipo_pasto = 'pranzo';
    } elseif($ora_corrente >= '18:30' && $ora_corrente <= '20:00') {
        $tipo_pasto = 'cena';
    } else {
        echo json_encode(['success' => false, 'message' => 'Nessun pasto in corso in questo momento']);
        exit;
    }
}

// Verifica se la data è stata confermata dal contante
$confermato = $db->querySingle("SELECT confermato FROM conferme_mensa WHERE data_riferimento = '$oggi'");
if($confermato != 1) {
    echo json_encode(['success' => false, 'message' => 'Attesa conferma del Contante per la giornata odierna']);
    exit;
}

// Verifica orario per il pasto specifico
$orario = $db->querySingle("SELECT ora_inizio, ora_fine FROM config_orari WHERE tipo_pasto = '$tipo_pasto' AND attivo = 1", true);
if(!$orario) {
    $orari_default = ['colazione' => ['06:30', '07:30'], 'pranzo' => ['11:30', '14:00'], 'cena' => ['18:30', '20:00']];
    $orario = ['ora_inizio' => $orari_default[$tipo_pasto][0], 'ora_fine' => $orari_default[$tipo_pasto][1]];
}

if($ora_corrente < $orario['ora_inizio'] || $ora_corrente > $orario['ora_fine']) {
    echo json_encode(['success' => false, 'message' => "Orario non valido per $tipo_pasto. Orario consentito: {$orario['ora_inizio']} - {$orario['ora_fine']}"]);
    exit;
}

// Recupera personale
$personale = null;
$stmt = $db->prepare("SELECT p.*, u.nome as uo_nome FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.codice_fiscale = :cf AND p.attivo = 1");
$stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
$result = $stmt->execute();
$personale = $result->fetchArray(SQLITE3_ASSOC);

if(!$personale) {
    $stmt = $db->prepare("SELECT * FROM personale_esterno WHERE codice_fiscale = :cf AND attivo = 1");
    $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
    $result = $stmt->execute();
    $esterno = $result->fetchArray(SQLITE3_ASSOC);
    if($esterno) {
        $personale = [
            'codice_fiscale' => $esterno['codice_fiscale'],
            'cognome' => $esterno['cognome'],
            'nome' => $esterno['nome'],
            'grado' => 'Esterno',
            'uo_nome' => $esterno['reparto'] ?? 'N/D'
        ];
    }
}

if(!$personale) {
    echo json_encode(['success' => false, 'message' => 'Personale non trovato']);
    exit;
}

// Verifica se esiste un override attivo in sessione
$override_attivo_db = false;
if(!$override_attivato) {
    session_start();
    $override_key = "override_{$cf}_{$oggi}_{$tipo_pasto}";
    $override_attivo_db = isset($_SESSION[$override_key]) && $_SESSION[$override_key] === true;
}

// Verifica prenotazione
$check = $db->prepare("SELECT id FROM prenotazioni WHERE codice_fiscale = :cf AND data_prenotazione = :data AND tipo_pasto = :tipo AND stato = 'prenotato'");
$check->bindValue(':cf', $cf, SQLITE3_TEXT);
$check->bindValue(':data', $oggi, SQLITE3_TEXT);
$check->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
$prenotazione = $check->execute()->fetchArray(SQLITE3_ASSOC);

$is_prenotato = !empty($prenotazione);

// CASO 1: OPERATORE ATTIVA OVERRIDE
if($override_attivato && !empty($codice_abilitante)) {
    $codice_valido = $db->querySingle("SELECT COUNT(*) FROM codici_abilitanti WHERE codice = '$codice_abilitante' AND attivo = 1 AND (scadenza IS NULL OR scadenza >= date('now'))");
    if($codice_valido > 0) {
        session_start();
        $override_key = "override_{$cf}_{$oggi}_{$tipo_pasto}";
        $_SESSION[$override_key] = true;
        echo json_encode([
            'success' => true, 
            'override_attivato' => true,
            'message' => "✅ Override attivato per {$personale['cognome']} {$personale['nome']}. Ora può scannerizzare il QR per consumare.",
            'personale' => $personale
        ]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => '❌ Codice abilitante non valido o scaduto']);
        exit;
    }
}

// CASO 2: UTENTE PRENOTATO -> CONSUMA
if($is_prenotato) {
    // Verifica se già consumato oggi
    $checkCons = $db->prepare("SELECT id FROM consumazioni WHERE codice_fiscale = :cf AND data_consumazione = :data AND tipo_pasto = :tipo");
    $checkCons->bindValue(':cf', $cf, SQLITE3_TEXT);
    $checkCons->bindValue(':data', $oggi, SQLITE3_TEXT);
    $checkCons->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
    if($checkCons->execute()->fetchArray(SQLITE3_ASSOC)) {
        echo json_encode(['success' => false, 'message' => 'Pasto già consumato oggi', 'personale' => $personale]);
        exit;
    }
    
    // Registra consumazione
    $stmt = $db->prepare("INSERT INTO consumazioni (codice_fiscale, data_consumazione, tipo_pasto, ora_consumazione, operatore) VALUES (:cf, :data, :tipo, :ora, 'scan_pubblico')");
    $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
    $stmt->bindValue(':data', $oggi, SQLITE3_TEXT);
    $stmt->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
    $stmt->bindValue(':ora', $ora_corrente, SQLITE3_TEXT);
    $stmt->execute();
    
    // Aggiorna stato prenotazione
    $update = $db->prepare("UPDATE prenotazioni SET stato = 'consumato' WHERE id = :id");
    $update->bindValue(':id', $prenotazione['id'], SQLITE3_INTEGER);
    $update->execute();
    
    // Registra ingresso in mensa
    $db->exec("INSERT INTO accessi_mensa (codice_fiscale, data_ingresso, ora_ingresso, tipo_pasto, ha_consumato) VALUES ('$cf', '$oggi', '$ora_corrente', '$tipo_pasto', 1)");
    
    logAudit($db, 'CONSUMAZIONE', "$cf ha consumato $tipo_pasto (prenotato)");
    
    echo json_encode([
        'success' => true, 
        'message' => "✅ BUON APPETITO, {$personale['cognome']} {$personale['nome']}!",
        'prenotato' => true,
        'personale' => $personale
    ]);
    exit;
}

// CASO 3: UTENTE NON PRENOTATO MA HA OVERRIDE ATTIVO
if($override_attivo_db) {
    // Verifica se già consumato
    $checkCons = $db->prepare("SELECT id FROM consumazioni WHERE codice_fiscale = :cf AND data_consumazione = :data AND tipo_pasto = :tipo");
    $checkCons->bindValue(':cf', $cf, SQLITE3_TEXT);
    $checkCons->bindValue(':data', $oggi, SQLITE3_TEXT);
    $checkCons->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
    if($checkCons->execute()->fetchArray(SQLITE3_ASSOC)) {
        session_start();
        $override_key = "override_{$cf}_{$oggi}_{$tipo_pasto}";
        unset($_SESSION[$override_key]);
        echo json_encode(['success' => false, 'message' => 'Pasto già consumato oggi', 'personale' => $personale]);
        exit;
    }
    
    // Registra consumazione (senza prenotazione ma con override)
    $stmt = $db->prepare("INSERT INTO consumazioni (codice_fiscale, data_consumazione, tipo_pasto, ora_consumazione, operatore) VALUES (:cf, :data, :tipo, :ora, 'scan_pubblico_override')");
    $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
    $stmt->bindValue(':data', $oggi, SQLITE3_TEXT);
    $stmt->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
    $stmt->bindValue(':ora', $ora_corrente, SQLITE3_TEXT);
    $stmt->execute();
    
    // Registra in consumazioni senza prenotazione
    $stmt2 = $db->prepare("INSERT INTO consumazioni_senza_prenotazione (codice_fiscale, data_consumazione, tipo_pasto, ora_consumazione, operatore, codice_abilitante, note) VALUES (:cf, :data, :tipo, :ora, 'override_mensa', 'OVERRIDE_MENSA', 'Consumazione con override operatore')");
    $stmt2->bindValue(':cf', $cf, SQLITE3_TEXT);
    $stmt2->bindValue(':data', $oggi, SQLITE3_TEXT);
    $stmt2->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
    $stmt2->bindValue(':ora', $ora_corrente, SQLITE3_TEXT);
    $stmt2->execute();
    
    // Registra ingresso
    $db->exec("INSERT INTO accessi_mensa (codice_fiscale, data_ingresso, ora_ingresso, tipo_pasto, ha_consumato) VALUES ('$cf', '$oggi', '$ora_corrente', '$tipo_pasto', 1)");
    
    logAudit($db, 'CONSUMAZIONE_OVERRIDE', "$cf ha consumato $tipo_pasto con override operatore");
    
    session_start();
    $override_key = "override_{$cf}_{$oggi}_{$tipo_pasto}";
    unset($_SESSION[$override_key]);
    
    echo json_encode([
        'success' => true, 
        'message' => "⚠️ CONSUMAZIONE AUTORIZZATA DALL'OPERATORE\n\n✅ BUON APPETITO, {$personale['cognome']} {$personale['nome']}!",
        'prenotato' => false,
        'override_usato' => true,
        'personale' => $personale
    ]);
    exit;
}

// CASO 4: UTENTE NON PRENOTATO E SENZA OVERRIDE
echo json_encode([
    'success' => false,
    'richiede_override' => true,
    'message' => "⚠️ NESSUNA PRENOTAZIONE TROVATA per {$personale['cognome']} {$personale['nome']}\n\nPer consumare, chiedere all'operatore di attivare l'override con il codice abilitante.",
    'personale' => $personale,
    'cf' => $cf
]);
?>