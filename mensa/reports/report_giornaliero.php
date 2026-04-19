<?php
require_once '../db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'mensa'])) {
    header("Location: ../login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');

$data = $_GET['data'] ?? date('Y-m-d');

// Recupera intestazioni dinamiche
$intestazioni = [];
$intestazioni_db = $db->query("SELECT * FROM config_intestazione");
while($row = $intestazioni_db->fetchArray(SQLITE3_ASSOC)) {
    $intestazioni[$row['chiave']] = $row['valore'];
}

// Recupera tariffe
$tariffe = [];
$prezzi_db = $db->query("SELECT * FROM config_prezzi");
while($row = $prezzi_db->fetchArray(SQLITE3_ASSOC)) {
    $tariffe[$row['tipo_razione']] = $row['prezzo_base'] * (1 + ($row['percentuale_maggiorazione'] ?? 0) / 100);
}

// Funzioni locali
function getPrenotazioniGiornaliereDettaglioReport($db, $data) {
    $result = $db->query("
        SELECT p.cognome, p.nome, p.grado, p.codice_fiscale, 
               pr.tipo_pasto, pr.tipo_razione, pr.stato, u.nome as uo_nome
        FROM prenotazioni pr
        JOIN personale p ON pr.codice_fiscale = p.codice_fiscale
        LEFT JOIN unita_organizzative u ON p.uo_id = u.id
        WHERE pr.data_prenotazione = '$data' AND pr.stato = 'prenotato'
        ORDER BY p.cognome
    ");
    $prenotazioni = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) $prenotazioni[] = $row;
    return $prenotazioni;
}

function getStatisticheProduzioneReport($db, $data) {
    $result = $db->querySingle("
        SELECT 
            COUNT(CASE WHEN tipo_pasto = 'colazione' AND tipo_razione = 'normale' THEN 1 END) as colazione_normale,
            COUNT(CASE WHEN tipo_pasto = 'colazione' AND tipo_razione = 'pesante' THEN 1 END) as colazione_pesante,
            COUNT(CASE WHEN tipo_pasto = 'colazione' AND tipo_razione = 'sacchetto' THEN 1 END) as colazione_sacchetto,
            COUNT(CASE WHEN tipo_pasto = 'pranzo' AND tipo_razione = 'normale' THEN 1 END) as pranzo_normale,
            COUNT(CASE WHEN tipo_pasto = 'pranzo' AND tipo_razione = 'pesante' THEN 1 END) as pranzo_pesante,
            COUNT(CASE WHEN tipo_pasto = 'pranzo' AND tipo_razione = 'sacchetto' THEN 1 END) as pranzo_sacchetto,
            COUNT(CASE WHEN tipo_pasto = 'cena' AND tipo_razione = 'normale' THEN 1 END) as cena_normale,
            COUNT(CASE WHEN tipo_pasto = 'cena' AND tipo_razione = 'pesante' THEN 1 END) as cena_pesante,
            COUNT(CASE WHEN tipo_pasto = 'cena' AND tipo_razione = 'sacchetto' THEN 1 END) as cena_sacchetto,
            COUNT(DISTINCT gruppo_razione_k) as razioni_k
        FROM prenotazioni 
        WHERE data_prenotazione = '$data' AND stato = 'prenotato'
    ", true);
    return $result ?: [
        'colazione_normale' => 0, 'colazione_pesante' => 0, 'colazione_sacchetto' => 0,
        'pranzo_normale' => 0, 'pranzo_pesante' => 0, 'pranzo_sacchetto' => 0,
        'cena_normale' => 0, 'cena_pesante' => 0, 'cena_sacchetto' => 0,
        'razioni_k' => 0
    ];
}

$prenotazioni = getPrenotazioniGiornaliereDettaglioReport($db, $data);
$stats = getStatisticheProduzioneReport($db, $data);

// Calcolo economico giornaliero
$totali_economici = ['normale' => 0, 'pesante' => 0, 'sacchetto' => 0, 'razione_k' => 0];
foreach($prenotazioni as $p) {
    $tipo = $p['tipo_razione'];
    if(isset($totali_economici[$tipo])) $totali_economici[$tipo]++;
}
$totale_giorno = ($totali_economici['normale'] * ($tariffe['normale'] ?? 0)) +
                 ($totali_economici['pesante'] * ($tariffe['pesante'] ?? 0)) +
                 ($totali_economici['sacchetto'] * ($tariffe['sacchetto'] ?? 0)) +
                 ($totali_economici['razione_k'] * ($tariffe['razione_k'] ?? 0));

$orari = [
    'colazione' => '06:30 - 07:30',
    'pranzo' => '11:30 - 14:00',
    'cena' => '18:30 - 20:00'
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Report Giornaliero Mensa - <?php echo date('d/m/Y', strtotime($data)); ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #8B0000; padding-bottom: 15px; }
        .header h1 { color: #8B0000; font-size: 18pt; margin-bottom: 5px; }
        .header h2 { font-size: 14pt; font-weight: normal; margin-bottom: 5px; }
        .header p { font-size: 10pt; color: #555; }
        h1 { color: #8B0000; border-bottom: 2px solid #8B0000; padding-bottom: 10px; }
        .stats { display: flex; gap: 20px; margin: 20px 0; flex-wrap: wrap; }
        .stat-card { background: #f5f5f5; padding: 15px; border-radius: 10px; text-align: center; min-width: 120px; }
        .stat-number { font-size: 28px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #f0f0f0; }
        .footer { margin-top: 30px; font-size: 12px; text-align: center; color: #666; border-top: 1px solid #ddd; padding-top: 15px; }
        .text-right { text-align: right; }
        .total-row { background: #f9f9f9; font-weight: bold; }
        .signature { margin-top: 40px; display: flex; justify-content: space-between; }
        .signature div { text-align: center; width: 45%; }
        .signature hr { margin-top: 30px; width: 80%; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <button onclick="window.print()" style="margin-bottom:20px;padding:10px20px;background:#8B0000;color:white;border:none;border-radius:5px;cursor:pointer">🖨️ Stampa / PDF</button>
    <a href="../mensa.php" style="margin-left:10px;padding:10px20px;background:#666;color:white;text-decoration:none;border-radius:5px">← Torna</a>
    
    <div class="header">
        <h1><?php echo htmlspecialchars($intestazioni['ente_titolo'] ?? 'ENTE TITOLARE DEL SERVIZIO'); ?></h1>
        <h2><?php echo htmlspecialchars($intestazioni['ente_indirizzo'] ?? ''); ?> <?php echo htmlspecialchars($intestazioni['ente_civico'] ?? ''); ?></h2>
        <p><?php echo htmlspecialchars($intestazioni['ente_cap_citta'] ?? ''); ?> - Tel: <?php echo htmlspecialchars($intestazioni['ente_telefono'] ?? ''); ?> - Email: <?php echo htmlspecialchars($intestazioni['ente_email'] ?? ''); ?></p>
        <h3 style="margin-top: 15px;">REPORT GIORNALIERO VETTOVAGLIAMENTO</h3>
        <p><strong>Data:</strong> <?php echo date('d/m/Y', strtotime($data)); ?></p>
        <p><strong>Luogo di emissione:</strong> <?php echo htmlspecialchars($intestazioni['luogo_emissione'] ?? 'Roma'); ?>, <?php echo date('d/m/Y'); ?></p>
    </div>
    
    <div class="stats">
        <div class="stat-card"><div class="stat-number"><?php echo $stats['colazione_normale'] + $stats['colazione_pesante']; ?></div><div>☕ Colazione</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $stats['pranzo_normale'] + $stats['pranzo_pesante']; ?></div><div>🍝 Pranzo</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $stats['cena_normale'] + $stats['cena_pesante']; ?></div><div>🍲 Cena</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $stats['colazione_sacchetto'] + $stats['pranzo_sacchetto'] + $stats['cena_sacchetto']; ?></div><div>🎒 Sacchetti</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $stats['razioni_k']; ?></div><div>📦 Razione K</div></div>
    </div>
    
    <h3>💰 RIEPILOGO ECONOMICO GIORNALIERO</h3>
    <table style="width: 60%; margin: 20px auto;">
        <thead><tr><th>Tipo Razione</th><th>Quantità</th><th>Tariffa (€)</th><th>Totale (€)</th></tr></thead>
        <tbody>
            <tr><td>Razione Normale</td><td class="text-right"><?php echo $totali_economici['normale']; ?></td><td class="text-right"><?php echo number_format($tariffe['normale'] ?? 0, 2, ',', ''); ?></td><td class="text-right"><?php echo number_format($totali_economici['normale'] * ($tariffe['normale'] ?? 0), 2, ',', ''); ?></td></tr>
            <tr><td>Razione Pesante</td><td class="text-right"><?php echo $totali_economici['pesante']; ?></td><td class="text-right"><?php echo number_format($tariffe['pesante'] ?? 0, 2, ',', ''); ?></td><td class="text-right"><?php echo number_format($totali_economici['pesante'] * ($tariffe['pesante'] ?? 0), 2, ',', ''); ?></td></tr>
            <tr><td>Sacchetto Viveri</td><td class="text-right"><?php echo $totali_economici['sacchetto']; ?></td><td class="text-right"><?php echo number_format($tariffe['sacchetto'] ?? 0, 2, ',', ''); ?></td><td class="text-right"><?php echo number_format($totali_economici['sacchetto'] * ($tariffe['sacchetto'] ?? 0), 2, ',', ''); ?></td></tr>
            <tr><td>Razione K</td><td class="text-right"><?php echo $totali_economici['razione_k']; ?></td><td class="text-right"><?php echo number_format($tariffe['razione_k'] ?? 0, 2, ',', ''); ?></td><td class="text-right"><?php echo number_format($totali_economici['razione_k'] * ($tariffe['razione_k'] ?? 0), 2, ',', ''); ?></td></tr>
            <tr class="total-row"><td colspan="3" class="text-right"><strong>TOTALE</strong></td><td class="text-right"><strong><?php echo number_format($totale_giorno, 2, ',', ''); ?> €</strong></td></tr>
        </tbody>
    </table>
    
    <h2>Elenco Personale Prenotato</h2>
    <table><thead><tr><th>Cognome</th><th>Nome</th><th>Grado</th><th>Reparto</th><th>Tipo Pasto</th><th>Tipo Razione</th><th>Stato</th></tr></thead>
    <tbody><?php foreach($prenotazioni as $p): ?><tr><td><?php echo htmlspecialchars($p['cognome']); ?></td><td><?php echo htmlspecialchars($p['nome']); ?></td><td><?php echo htmlspecialchars($p['grado']); ?></td><td><?php echo htmlspecialchars($p['uo_nome'] ?? '-'); ?></td><td><?php echo $p['tipo_pasto']; ?></td><td><?php echo $p['tipo_razione']; ?></td><td><?php echo $p['stato']; ?></td></tr><?php endforeach; ?></tbody>
    </table>
    
    <div class="signature">
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_mensa'] ?? 'Il Responsabile della Mensa'); ?></p></div>
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_commissario'] ?? 'Il Commissario'); ?></p></div>
    </div>
    
    <div class="footer">
        <p>Documento generato dal Sistema Mensa Piemonte Cavalleria</p>
        <p>Conforme al D.P.R. 90/2010</p>
    </div>
</body>
</html>