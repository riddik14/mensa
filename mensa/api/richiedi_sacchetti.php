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
$tipi_pasto = $data['tipi_pasto'] ?? [];

if(empty($cf_list) || empty($tipi_pasto)) {
    echo json_encode(['success' => false, 'message' => 'Nessun personale o tipo pasto selezionato']);
    exit;
}

$inserite = 0;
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
        }
    }
}

logAudit($db, 'RICHIESTA_SACCHETTI', "Richiesta sacchetti per $inserite pasti");
echo json_encode(['success' => true, 'message' => "Richiesta sacchetti inviata per $inserite pasti"]);
?>