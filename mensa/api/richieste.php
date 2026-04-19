<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if(empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Azione non specificata']);
    exit;
}

// RICHIESTA RAZIONI K
if($action == 'richiedi_k') {
    $cf_list = $data['cf_list'] ?? [];
    $data_richiesta = $data['data_richiesta'] ?? date('Y-m-d');
    
    if(empty($cf_list)) {
        echo json_encode(['success' => false, 'message' => 'Seleziona almeno una persona']);
        exit;
    }
    
    $inserite = 0;
    $duplicati = 0;
    
    foreach($cf_list as $cf) {
        $check = $db->querySingle("SELECT COUNT(*) FROM richieste_razione_k WHERE codice_fiscale = '$cf' AND data_richiesta = '$data_richiesta' AND stato IN ('in_attesa', 'validato')");
        if($check == 0) {
            $stmt = $db->prepare("INSERT INTO richieste_razione_k (codice_fiscale, data_richiesta, stato) VALUES (:cf, :data, 'in_attesa')");
            $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
            $stmt->bindValue(':data', $data_richiesta, SQLITE3_TEXT);
            $stmt->execute();
            $inserite++;
        } else {
            $duplicati++;
        }
    }
    
    if($inserite > 0) {
        logAudit($db, 'RICHIESTA_K', "Richiesta $inserite razioni K per $data_richiesta");
        echo json_encode(['success' => true, 'message' => "✅ Richiesta inviata al Contante per $inserite persone. $duplicati già presenti."]);
    } else {
        echo json_encode(['success' => false, 'message' => '❌ Nessuna richiesta aggiunta. Tutte già presenti.']);
    }
    exit;
}

// RICHIESTA SACCHETTI
if($action == 'richiedi_sacchetti') {
    $cf_list = $data['cf_list'] ?? [];
    $tipi_pasto = $data['tipi_pasto'] ?? [];
    $data_richiesta = $data['data_richiesta'] ?? date('Y-m-d');
    
    if(empty($cf_list) || empty($tipi_pasto)) {
        echo json_encode(['success' => false, 'message' => 'Seleziona almeno una persona e un tipo di pasto']);
        exit;
    }
    
    $inserite = 0;
    $duplicati = 0;
    
    foreach($cf_list as $cf) {
        foreach($tipi_pasto as $tipo) {
            $check = $db->querySingle("SELECT COUNT(*) FROM richieste_sacchetti WHERE codice_fiscale = '$cf' AND data_richiesta = '$data_richiesta' AND tipo_pasto = '$tipo' AND stato IN ('in_attesa', 'validato')");
            if($check == 0) {
                $stmt = $db->prepare("INSERT INTO richieste_sacchetti (codice_fiscale, data_richiesta, tipo_pasto, quantita) VALUES (:cf, :data, :tipo, 1)");
                $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
                $stmt->bindValue(':data', $data_richiesta, SQLITE3_TEXT);
                $stmt->bindValue(':tipo', $tipo, SQLITE3_TEXT);
                $stmt->execute();
                $inserite++;
            } else {
                $duplicati++;
            }
        }
    }
    
    if($inserite > 0) {
        logAudit($db, 'RICHIESTA_SACCHETTI', "Richiesti $inserite sacchetti per $data_richiesta");
        echo json_encode(['success' => true, 'message' => "✅ Richiesta inviata al Contante per $inserite pasti. $duplicati già presenti."]);
    } else {
        echo json_encode(['success' => false, 'message' => '❌ Nessuna richiesta aggiunta. Tutte già presenti.']);
    }
    exit;
}

// VERIFICA RITIRI PRONTI (per banner notifica)
if($action == 'verifica_ritiri_pronti') {
    $uo_id = intval($data['uo_id'] ?? 0);
    
    // Sacchetti pronti per il ritiro (stato = 'pronto')
    $sql_sacchetti = "SELECT COUNT(*) FROM richieste_sacchetti rs 
                      JOIN personale p ON rs.codice_fiscale = p.codice_fiscale 
                      WHERE rs.stato = 'pronto'";
    if($uo_id > 0) {
        $sql_sacchetti .= " AND p.uo_id = $uo_id";
    }
    $sacchetti_pronti = $db->querySingle($sql_sacchetti);
    
    // Razioni K pronte per il ritiro
    $sql_k = "SELECT COUNT(*) FROM richieste_razione_k rk 
              JOIN personale p ON rk.codice_fiscale = p.codice_fiscale 
              WHERE rk.stato = 'pronto'";
    if($uo_id > 0) {
        $sql_k .= " AND p.uo_id = $uo_id";
    }
    $k_pronte = $db->querySingle($sql_k);
    
    echo json_encode([
        'success' => true,
        'sacchetti_pronti' => $sacchetti_pronti,
        'k_pronte' => $k_pronte
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Azione non valida']);
?>