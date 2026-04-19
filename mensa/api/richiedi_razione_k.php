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
$cf_list = $data['cf_list'] ?? [];
$data_richiesta = $data['data_richiesta'] ?? date('Y-m-d');

if(empty($cf_list)) {
    echo json_encode(['success' => false, 'message' => 'Nessun personale selezionato']);
    exit;
}

$inserite = 0;
foreach($cf_list as $cf) {
    $check = $db->querySingle("SELECT COUNT(*) FROM richieste_razione_k WHERE codice_fiscale = '$cf' AND data_richiesta = '$data_richiesta' AND stato IN ('in_attesa', 'validato')");
    if($check == 0) {
        $stmt = $db->prepare("INSERT INTO richieste_razione_k (codice_fiscale, data_richiesta, stato) VALUES (:cf, :data, 'in_attesa')");
        $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
        $stmt->bindValue(':data', $data_richiesta, SQLITE3_TEXT);
        $stmt->execute();
        $inserite++;
    }
}

logAudit($db, 'RICHIESTA_K', "Richiesta Razione K per $inserite persone");
echo json_encode(['success' => true, 'message' => "Richiesta Razione K inviata per $inserite persone"]);
?>