<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db_config.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);
$cf = strtoupper(trim($data['codice_fiscale'] ?? ''));

if(empty($cf)) {
    echo json_encode(['success' => false, 'message' => 'Codice fiscale non valido']);
    exit;
}

$personale = $db->querySingle("SELECT p.*, u.nome as uo_nome 
                               FROM personale p 
                               LEFT JOIN unita_organizzative u ON p.uo_id = u.id 
                               WHERE p.codice_fiscale = '$cf' AND p.attivo = 1", true);

if($personale) {
    echo json_encode([
        'success' => true,
        'personale' => [
            'codice_fiscale' => $personale['codice_fiscale'],
            'cognome' => $personale['cognome'],
            'nome' => $personale['nome'],
            'grado' => $personale['grado'],
            'categoria' => $personale['categoria'],
            'uo_nome' => $personale['uo_nome'] ?? 'Reparto'
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Personale non trovato']);
}
?>