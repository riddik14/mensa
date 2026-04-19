<?php
require_once '../db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'contante', 'mensa'])) {
    header("Location: ../login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');

$mese = $_GET['mese'] ?? date('Y-m');
$start_date = $mese . '-01';
$end_date = date('Y-m-t', strtotime($start_date));

// Recupera intestazioni
$intestazioni = [];
$intestazioni_db = $db->query("SELECT * FROM config_intestazione");
while($row = $intestazioni_db->fetchArray(SQLITE3_ASSOC)) {
    $intestazioni[$row['chiave']] = $row['valore'];
}

// Statistiche mensili per categoria
$categorie = ['Ufficiali', 'Sottufficiali', 'Graduati', 'Truppa'];
$stats_mensili = [];

foreach($categorie as $cat) {
    $totale = $db->querySingle("SELECT COUNT(*) FROM personale WHERE categoria = '$cat' AND attivo = 1");
    $prenotazioni = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale WHERE p.categoria = '$cat' AND pr.data_prenotazione BETWEEN '$start_date' AND '$end_date' AND pr.stato = 'prenotato'");
    $consumazioni = $db->querySingle("SELECT COUNT(*) FROM consumazioni c JOIN personale p ON c.codice_fiscale = p.codice_fiscale WHERE p.categoria = '$cat' AND c.data_consumazione BETWEEN '$start_date' AND '$end_date'");
    
    $stats_mensili[$cat] = [
        'totale' => $totale,
        'prenotazioni' => $prenotazioni,
        'consumazioni' => $consumazioni
    ];
}

// Statistiche mensili per tipo razione
$normale = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione BETWEEN '$start_date' AND '$end_date' AND tipo_razione = 'normale' AND stato = 'prenotato'");
$pesante = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione BETWEEN '$start_date' AND '$end_date' AND tipo_razione = 'pesante' AND stato = 'prenotato'");
$sacchetto = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione BETWEEN '$start_date' AND '$end_date' AND tipo_razione = 'sacchetto' AND stato = 'prenotato'");
$razione_k = $db->querySingle("SELECT COUNT(DISTINCT gruppo_razione_k) FROM prenotazioni WHERE data_prenotazione BETWEEN '$start_date' AND '$end_date' AND gruppo_razione_k IS NOT NULL AND stato = 'prenotato'");

$razioni_mensili = [
    'normale' => $normale,
    'pesante' => $pesante,
    'sacchetto' => $sacchetto,
    'razione_k' => $razione_k
];

// Consumazioni mensili per turno
$consumazioni_colazione = $db->querySingle("SELECT COUNT(*) FROM consumazioni WHERE data_consumazione BETWEEN '$start_date' AND '$end_date' AND tipo_pasto = 'colazione'");
$consumazioni_pranzo = $db->querySingle("SELECT COUNT(*) FROM consumazioni WHERE data_consumazione BETWEEN '$start_date' AND '$end_date' AND tipo_pasto = 'pranzo'");
$consumazioni_cena = $db->querySingle("SELECT COUNT(*) FROM consumazioni WHERE data_consumazione BETWEEN '$start_date' AND '$end_date' AND tipo_pasto = 'cena'");

$consumazioni_mensili = [
    'colazione' => $consumazioni_colazione,
    'pranzo' => $consumazioni_pranzo,
    'cena' => $consumazioni_cena
];

// Consumazioni SP mensili
$consumazioni_sp_colazione = $db->querySingle("SELECT COUNT(*) FROM consumazioni_senza_prenotazione WHERE data_consumazione BETWEEN '$start_date' AND '$end_date' AND tipo_pasto = 'colazione'");
$consumazioni_sp_pranzo = $db->querySingle("SELECT COUNT(*) FROM consumazioni_senza_prenotazione WHERE data_consumazione BETWEEN '$start_date' AND '$end_date' AND tipo_pasto = 'pranzo'");
$consumazioni_sp_cena = $db->querySingle("SELECT COUNT(*) FROM consumazioni_senza_prenotazione WHERE data_consumazione BETWEEN '$start_date' AND '$end_date' AND tipo_pasto = 'cena'");

$consumazioni_sp_mensili = [
    'colazione' => $consumazioni_sp_colazione,
    'pranzo' => $consumazioni_sp_pranzo,
    'cena' => $consumazioni_sp_cena
];

// Totali
$totale_prenotati = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione BETWEEN '$start_date' AND '$end_date' AND stato = 'prenotato'");
$totale_consumati = $consumazioni_colazione + $consumazioni_pranzo + $consumazioni_cena;
$totale_sp = $consumazioni_sp_colazione + $consumazioni_sp_pranzo + $consumazioni_sp_cena;

// Personale totale
$personale_totale = $db->querySingle("SELECT COUNT(*) FROM personale WHERE attivo = 1");

// Personale esterno
$esterni_totali = $db->querySingle("SELECT COUNT(*) FROM personale_esterno WHERE attivo = 1");
$esterni_prenotati = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale_esterno pe ON pr.codice_fiscale = pe.codice_fiscale WHERE pr.data_prenotazione BETWEEN '$start_date' AND '$end_date' AND pr.stato = 'prenotato'");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Report Numerico Mensile - <?php echo date('F Y', strtotime($mese)); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10pt; padding: 30px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #8B0000; padding-bottom: 15px; }
        .header h1 { color: #8B0000; font-size: 18pt; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
        th { background-color: #8B0000; color: white; }
        .section-title { background: #f0f0f0; padding: 8px; margin: 20px 0 10px; font-weight: bold; border-left: 4px solid #8B0000; }
        .footer { margin-top: 30px; text-align: center; font-size: 8pt; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        .text-right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:20px;text-align:center">
        <button onclick="window.print()" style="background:#8B0000;color:white;padding:10px20px;border:none;border-radius:5px;cursor:pointer">🖨️ Stampa</button>
        <a href="../contante.php" style="margin-left:10px;padding:10px20px;background:#666;color:white;text-decoration:none;border-radius:5px">← Torna</a>
        <input type="month" id="meseSelector" value="<?php echo $mese; ?>" style="margin-left:10px;padding:8px;border-radius:5px;border:1px solid #ccc">
        <button onclick="cambiaMese()" style="background:#8B0000;color:white;padding:8px15px;border:none;border-radius:5px">Vai</button>
    </div>
    
    <div class="header">
        <h1><?php echo htmlspecialchars($intestazioni['ente_titolo'] ?? 'ENTE TITOLARE DEL SERVIZIO'); ?></h1>
        <p><?php echo htmlspecialchars($intestazioni['ente_indirizzo'] ?? ''); ?> - <?php echo htmlspecialchars($intestazioni['ente_cap_citta'] ?? ''); ?></p>
        <h3>REPORT NUMERICO MENSILE VETTOVAGLIAMENTO</h3>
        <p><strong>Mese:</strong> <?php echo date('F Y', strtotime($mese)); ?></p>
        <p><strong>Periodo:</strong> dal <?php echo date('d/m/Y', strtotime($start_date)); ?> al <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
        <p><strong>Luogo di emissione:</strong> <?php echo htmlspecialchars($intestazioni['luogo_emissione'] ?? 'Roma'); ?>, <?php echo date('d/m/Y'); ?></p>
    </div>
    
    <!-- RIEPILOGO GENERALE -->
    <div class="section-title">📊 RIEPILOGO GENERALE</div>
    <table style="width: 60%; margin: 0 auto;">
        <tbody>
            <tr><td class="text-left"><strong>Personale in Forza</strong></td><td class="text-right"><strong><?php echo $personale_totale; ?></strong></td></tr>
            <tr><td class="text-left"><strong>Personale Esterno</strong></td><td class="text-right"><strong><?php echo $esterni_totali; ?></strong></td></tr>
            <tr><td class="text-left"><strong>Totale Prenotazioni</strong></td><td class="text-right"><strong><?php echo $totale_prenotati; ?></strong></td></tr>
            <tr><td class="text-left"><strong>Totale Consumazioni</strong></td><td class="text-right"><strong><?php echo $totale_consumati; ?></strong> (di cui SP: <?php echo $totale_sp; ?>)</strong></td></tr>
        </tbody>
    </table>
    
    <!-- RIPARTIZIONE PER CATEGORIA -->
    <div class="section-title">📋 RIPARTIZIONE PER CATEGORIA</div>
    <table>
        <thead>
            <tr><th>Categoria</th><th>Totale Personale</th><th>Prenotazioni</th><th>Consumazioni</th><th>% Consumo</th></tr>
        </thead>
        <tbody>
            <?php foreach($stats_mensili as $cat => $s): 
                $perc = $s['prenotazioni'] > 0 ? round(($s['consumazioni'] / $s['prenotazioni']) * 100, 1) : 0;
            ?>
            <tr>
                <td><strong><?php echo $cat; ?></strong></td>
                <td><?php echo $s['totale']; ?></td>
                <td><?php echo $s['prenotazioni']; ?></td>
                <td><?php echo $s['consumazioni']; ?></td>
                <td><?php echo $perc; ?>%</strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- RIPARTIZIONE PER TIPO RAZIONE -->
    <div class="section-title">🍽️ RIPARTIZIONE PER TIPO RAZIONE</div>
    <table style="width: 60%; margin: 0 auto;">
        <thead><tr><th>Tipo Razione</th><th>Quantità</th></tr></thead>
        <tbody>
            <tr><td class="text-left">Razione Normale</td><td class="text-right"><?php echo $razioni_mensili['normale']; ?></td></tr>
            <tr><td class="text-left">Razione Pesante</td><td class="text-right"><?php echo $razioni_mensili['pesante']; ?></td></tr>
            <tr><td class="text-left">Sacchetto Viveri</td><td class="text-right"><?php echo $razioni_mensili['sacchetto']; ?></td></tr>
            <tr><td class="text-left">Razione K</td><td class="text-right"><?php echo $razioni_mensili['razione_k']; ?></td></tr>
        </tbody>
    </table>
    
    <!-- CONSUMAZIONI PER TURNO -->
    <div class="section-title">⏰ CONSUMAZIONI PER TURNO</div>
    <table style="width: 80%; margin: 0 auto;">
        <thead><tr><th>Turno</th><th>Consumazioni Totali</th><th>Consumazioni SP</th></tr></thead>
        <tbody>
            <tr><td class="text-left">☕ Colazione</td><td class="text-right"><?php echo $consumazioni_mensili['colazione']; ?></td><td class="text-right"><?php echo $consumazioni_sp_mensili['colazione']; ?></td></tr>
            <tr><td class="text-left">🍝 Pranzo</td><td class="text-right"><?php echo $consumazioni_mensili['pranzo']; ?></td><td class="text-right"><?php echo $consumazioni_sp_mensili['pranzo']; ?></td></tr>
            <tr><td class="text-left">🍲 Cena</td><td class="text-right"><?php echo $consumazioni_mensili['cena']; ?></td><td class="text-right"><?php echo $consumazioni_sp_mensili['cena']; ?></td></tr>
        </tbody>
    </table>
    
    <!-- PERSONALE ESTERNO -->
    <div class="section-title">🔸 PERSONALE ESTERNO</div>
    <table style="width: 60%; margin: 0 auto;">
        <tbody>
            <tr><td class="text-left">Totale Personale Esterno</td><td class="text-right"><?php echo $esterni_totali; ?></td></tr>
            <tr><td class="text-left">Prenotazioni Effettuate</td><td class="text-right"><?php echo $esterni_prenotati; ?></td></tr>
        </tbody>
    </table>
    
    <div class="footer">
        <p>Documento ai sensi del D.P.R. 90/2010</p>
        <p>Generato il <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <script>
        function cambiaMese() {
            window.location.href = '?mese=' + document.getElementById('meseSelector').value;
        }
    </script>
</body>
</html>