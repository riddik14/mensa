<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$ora = date('H:i');

// Se non esiste la tabella config_orari_mensa, usa orari default
$orari = $db->query("SELECT tipo_pasto, ora_inizio, ora_fine FROM config_orari_mensa WHERE attivo = 1");
if(!$orari) {
    // Default orari
    $default_orari = [
        ['colazione', '06:30', '07:30'],
        ['pranzo', '11:30', '14:00'],
        ['cena', '18:30', '20:00']
    ];
    foreach($default_orari as $o) {
        if($ora >= $o[1] && $ora <= $o[2]) {
            echo json_encode(['pasto' => $o[0], 'orario_inizio' => $o[1], 'orario_fine' => $o[2]]);
            exit;
        }
    }
    echo json_encode(['pasto' => null]);
    exit;
}

while($o = $orari->fetchArray(SQLITE3_ASSOC)) {
    if($ora >= $o['ora_inizio'] && $ora <= $o['ora_fine']) {
        echo json_encode([
            'pasto' => $o['tipo_pasto'],
            'orario_inizio' => $o['ora_inizio'],
            'orario_fine' => $o['ora_fine']
        ]);
        exit;
    }
}

echo json_encode(['pasto' => null]);
?>