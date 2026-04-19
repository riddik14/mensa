<?php
require_once '../db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'mensa'])) {
    header("Location: ../login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');

$mese = $_GET['mese'] ?? date('Y-m');
$start_date = $mese . '-01';
$end_date = date('Y-m-t', strtotime($start_date));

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

// Funzione per ottenere consumazioni del periodo
function getConsumazioniPeriodoReport($db, $start_date, $end_date) {
    $result = $db->query("
        SELECT c.*, p.cognome, p.nome, p.grado, u.nome as uo_nome
        FROM consumazioni c
        JOIN personale p ON c.codice_fiscale = p.codice_fiscale
        LEFT JOIN unita_organizzative u ON p.uo_id = u.id
        WHERE c.data_consumazione BETWEEN '$start_date' AND '$end_date'
        ORDER BY c.data_consumazione, c.ora_consumazione
    ");
    $consumazioni = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $consumazioni[] = $row;
    }
    return $consumazioni;
}

$consumazioni = getConsumazioniPeriodoReport($db, $start_date, $end_date);

// Statistiche mensili con calcolo importi
$stats_mese = [
    'normale' => ['quantita' => 0, 'importo' => 0],
    'pesante' => ['quantita' => 0, 'importo' => 0],
    'sacchetto' => ['quantita' => 0, 'importo' => 0],
    'razione_k' => ['quantita' => 0, 'importo' => 0]
];

foreach($consumazioni as $c) {
    $tipo = $c['tipo_razione'];
    if(isset($stats_mese[$tipo])) {
        $stats_mese[$tipo]['quantita']++;
        $stats_mese[$tipo]['importo'] += ($tariffe[$tipo] ?? 0);
    }
}

$totale_mensile = array_sum(array_column($stats_mese, 'importo'));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Report Mensile - <?php echo date('F Y', strtotime($mese)); ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #8B0000; padding-bottom: 15px; }
        .header h1 { color: #8B0000; font-size: 18pt; }
        .header h2 { font-size: 14pt; font-weight: normal; }
        .header p { font-size: 10pt; color: #555; }
        .stats { display: flex; gap: 20px; margin: 20px 0; flex-wrap: wrap; }
        .stat-card { background: #f5f5f5; padding: 15px; border-radius: 10px; text-align: center; min-width: 150px; }
        .stat-number { font-size: 28px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f0f0f0; }
        .text-right { text-align: right; }
        .total-row { background: #f9f9f9; font-weight: bold; }
        .signature { margin-top: 40px; display: flex; justify-content: space-between; }
        .signature div { text-align: center; width: 45%; }
        .signature hr { margin-top: 30px; width: 80%; }
        .footer { margin-top: 30px; text-align: center; font-size: 9pt; color: #666; border-top: 1px solid #ddd; padding-top: 15px; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <button onclick="window.print()" style="margin-bottom:20px;padding:10px20px;background:#8B0000;color:white;border:none;border-radius:5px;cursor:pointer">🖨️ Stampa</button>
    <a href="../mensa.php" style="margin-left:10px;padding:10px20px;background:#666;color:white;text-decoration:none;border-radius:5px">← Torna</a>
    
    <div class="header">
        <h1><?php echo htmlspecialchars($intestazioni['ente_titolo'] ?? 'ENTE TITOLARE DEL SERVIZIO'); ?></h1>
        <h2><?php echo htmlspecialchars($intestazioni['ente_indirizzo'] ?? ''); ?> <?php echo htmlspecialchars($intestazioni['ente_civico'] ?? ''); ?></h2>
        <p><?php echo htmlspecialchars($intestazioni['ente_cap_citta'] ?? ''); ?></p>
        <h3 style="margin-top: 15px;">REPORT MENSILE VETTOVAGLIAMENTO</h3>
        <p><strong>Mese:</strong> <?php echo date('F Y', strtotime($mese)); ?></p>
        <p><strong>Periodo:</strong> dal <?php echo date('d/m/Y', strtotime($start_date)); ?> al <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
        <p><strong>Luogo di emissione:</strong> <?php echo htmlspecialchars($intestazioni['luogo_emissione'] ?? 'Roma'); ?>, <?php echo date('d/m/Y'); ?></p>
    </div>
    
    <div class="stats">
        <div class="stat-card"><div class="stat-number"><?php echo $stats_mese['normale']['quantita']; ?></div><div>🍽️ Razioni Normali</div><div class="text-right mt-2"><?php echo number_format($stats_mese['normale']['importo'], 2, ',', ''); ?> €</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $stats_mese['pesante']['quantita']; ?></div><div>💪 Razioni Pesanti</div><div class="text-right mt-2"><?php echo number_format($stats_mese['pesante']['importo'], 2, ',', ''); ?> €</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $stats_mese['sacchetto']['quantita']; ?></div><div>🎒 Sacchetti</div><div class="text-right mt-2"><?php echo number_format($stats_mese['sacchetto']['importo'], 2, ',', ''); ?> €</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $stats_mese['razione_k']['quantita']; ?></div><div>📦 Razioni K</div><div class="text-right mt-2"><?php echo number_format($stats_mese['razione_k']['importo'], 2, ',', ''); ?> €</div></div>
    </div>
    
    <h3>💰 RIEPILOGO ECONOMICO MENSILE</h3>
    <table style="width: 70%; margin: 20px auto;">
        <thead><tr><th>Tipo Razione</th><th>Quantità</th><th>Tariffa Media (€)</th><th>Totale (€)</th></tr></thead>
        <tbody>
            <tr><td>Razione Normale</td><td class="text-right"><?php echo $stats_mese['normale']['quantita']; ?></td><td class="text-right"><?php echo number_format($tariffe['normale'] ?? 0, 2, ',', ''); ?></td><td class="text-right"><?php echo number_format($stats_mese['normale']['importo'], 2, ',', ''); ?></td></tr>
            <tr><td>Razione Pesante</td><td class="text-right"><?php echo $stats_mese['pesante']['quantita']; ?></td><td class="text-right"><?php echo number_format($tariffe['pesante'] ?? 0, 2, ',', ''); ?></td><td class="text-right"><?php echo number_format($stats_mese['pesante']['importo'], 2, ',', ''); ?></td></tr>
            <tr><td>Sacchetto Viveri</td><td class="text-right"><?php echo $stats_mese['sacchetto']['quantita']; ?></td><td class="text-right"><?php echo number_format($tariffe['sacchetto'] ?? 0, 2, ',', ''); ?></td><td class="text-right"><?php echo number_format($stats_mese['sacchetto']['importo'], 2, ',', ''); ?></td></tr>
            <tr><td>Razione K</td><td class="text-right"><?php echo $stats_mese['razione_k']['quantita']; ?></td><td class="text-right"><?php echo number_format($tariffe['razione_k'] ?? 0, 2, ',', ''); ?></td><td class="text-right"><?php echo number_format($stats_mese['razione_k']['importo'], 2, ',', ''); ?></td></tr>
            <tr class="total-row"><td colspan="3" class="text-right"><strong>TOTALE GENERALE</strong></td><td class="text-right"><strong><?php echo number_format($totale_mensile, 2, ',', ''); ?> €</strong></td></tr>
        </tbody>
    </table>
    
    <h2>Dettaglio Consumazioni</h2>
    <div style="overflow-x: auto;">
        <table>
            <thead><tr><th>Data</th><th>Cognome</th><th>Nome</th><th>Grado</th><th>Reparto</th><th>Tipo</th><th>Ora</th><th>Importo (€)</th></tr></thead>
            <tbody>
                <?php foreach($consumazioni as $c): ?>
                <tr>
                    <td><?php echo date('d/m/Y', strtotime($c['data_consumazione'])); ?></td>
                    <td><?php echo htmlspecialchars($c['cognome']); ?></td>
                    <td><?php echo htmlspecialchars($c['nome']); ?></td>
                    <td><?php echo htmlspecialchars($c['grado']); ?></td>
                    <td><?php echo htmlspecialchars($c['uo_nome'] ?? '-'); ?></td>
                    <td><?php echo $c['tipo_razione']; ?></td>
                    <td><?php echo $c['ora_consumazione']; ?></td>
                    <td class="text-right"><?php echo number_format($tariffe[$c['tipo_razione']] ?? 0, 2, ',', ''); ?> €</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="signature">
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_mensa'] ?? 'Il Responsabile della Mensa'); ?></p></div>
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_commissario'] ?? 'Il Commissario'); ?></p></div>
    </div>
    
    <div class="footer">
        <p>Documento informatico ai sensi del D.P.R. 90/2010</p>
        <p>Generato dal Sistema Mensa Piemonte Cavalleria il <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
</body>
</html>