<?php
require_once '../db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'contante', 'mensa'])) {
    header("Location: ../login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');

$data = $_GET['data'] ?? date('Y-m-d');
$data_formattata = date('d/m/Y', strtotime($data));

// Recupera intestazioni dinamiche
$intestazioni = [];
$intestazioni_db = $db->query("SELECT * FROM config_intestazione");
while($row = $intestazioni_db->fetchArray(SQLITE3_ASSOC)) {
    $intestazioni[$row['chiave']] = $row['valore'];
}

// Statistiche per categoria
$categorie = ['Ufficiali', 'Sottufficiali', 'Graduati', 'Truppa'];
$stats_categorie = [];

foreach($categorie as $cat) {
    $totale = $db->querySingle("SELECT COUNT(*) FROM personale WHERE categoria = '$cat' AND attivo = 1");
    $colazione = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale WHERE p.categoria = '$cat' AND pr.data_prenotazione = '$data' AND pr.tipo_pasto = 'colazione' AND pr.stato = 'prenotato'");
    $pranzo = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale WHERE p.categoria = '$cat' AND pr.data_prenotazione = '$data' AND pr.tipo_pasto = 'pranzo' AND pr.stato = 'prenotato'");
    $cena = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale WHERE p.categoria = '$cat' AND pr.data_prenotazione = '$data' AND pr.tipo_pasto = 'cena' AND pr.stato = 'prenotato'");
    
    $stats_categorie[$cat] = [
        'totale' => $totale,
        'colazione' => $colazione,
        'pranzo' => $pranzo,
        'cena' => $cena
    ];
}

// Statistiche per tipo razione
$normale = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'normale' AND stato = 'prenotato'");
$pesante = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'pesante' AND stato = 'prenotato'");
$sacchetto = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'sacchetto' AND stato = 'prenotato'");
$razione_k = $db->querySingle("SELECT COUNT(DISTINCT gruppo_razione_k) FROM prenotazioni WHERE data_prenotazione = '$data' AND gruppo_razione_k IS NOT NULL AND stato = 'prenotato'");

$razioni = [
    'normale' => $normale,
    'pesante' => $pesante,
    'sacchetto' => $sacchetto,
    'razione_k' => $razione_k
];

// Consumazioni effettive
$consumazioni_colazione = $db->querySingle("SELECT COUNT(*) FROM consumazioni WHERE data_consumazione = '$data' AND tipo_pasto = 'colazione'");
$consumazioni_pranzo = $db->querySingle("SELECT COUNT(*) FROM consumazioni WHERE data_consumazione = '$data' AND tipo_pasto = 'pranzo'");
$consumazioni_cena = $db->querySingle("SELECT COUNT(*) FROM consumazioni WHERE data_consumazione = '$data' AND tipo_pasto = 'cena'");

$consumazioni = [
    'colazione' => $consumazioni_colazione,
    'pranzo' => $consumazioni_pranzo,
    'cena' => $consumazioni_cena
];

// Consumazioni senza prenotazione
$consumazioni_sp_colazione = $db->querySingle("SELECT COUNT(*) FROM consumazioni_senza_prenotazione WHERE data_consumazione = '$data' AND tipo_pasto = 'colazione'");
$consumazioni_sp_pranzo = $db->querySingle("SELECT COUNT(*) FROM consumazioni_senza_prenotazione WHERE data_consumazione = '$data' AND tipo_pasto = 'pranzo'");
$consumazioni_sp_cena = $db->querySingle("SELECT COUNT(*) FROM consumazioni_senza_prenotazione WHERE data_consumazione = '$data' AND tipo_pasto = 'cena'");

$consumazioni_sp = [
    'colazione' => $consumazioni_sp_colazione,
    'pranzo' => $consumazioni_sp_pranzo,
    'cena' => $consumazioni_sp_cena
];

// Totali
$totale_prenotati = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND stato = 'prenotato'");
$totale_consumati = $consumazioni_colazione + $consumazioni_pranzo + $consumazioni_cena;
$totale_sp = $consumazioni_sp_colazione + $consumazioni_sp_pranzo + $consumazioni_sp_cena;
$percentuale = $totale_prenotati > 0 ? round(($totale_consumati / $totale_prenotati) * 100, 1) : 0;

// Personale totale
$personale_totale = $db->querySingle("SELECT COUNT(*) FROM personale WHERE attivo = 1");

// Personale esterno
$esterni_totali = $db->querySingle("SELECT COUNT(*) FROM personale_esterno WHERE attivo = 1");
$esterni_prenotati = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale_esterno pe ON pr.codice_fiscale = pe.codice_fiscale WHERE pr.data_prenotazione = '$data' AND pr.stato = 'prenotato'");

// Prenotati per turno
$prenotati_colazione = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_pasto = 'colazione' AND stato = 'prenotato'");
$prenotati_pranzo = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_pasto = 'pranzo' AND stato = 'prenotato'");
$prenotati_cena = $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_pasto = 'cena' AND stato = 'prenotato'");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Report Numerico Giornaliero - <?php echo $data_formattata; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10pt; padding: 30px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #8B0000; padding-bottom: 15px; }
        .header h1 { color: #8B0000; font-size: 18pt; }
        .header p { font-size: 10pt; color: #555; }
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
        <input type="date" id="dataSelector" value="<?php echo $data; ?>" style="margin-left:10px;padding:8px;border-radius:5px;border:1px solid #ccc">
        <button onclick="cambiaData()" style="background:#8B0000;color:white;padding:8px15px;border:none;border-radius:5px">Vai</button>
    </div>
    
    <div class="header">
        <h1><?php echo htmlspecialchars($intestazioni['ente_titolo'] ?? 'ENTE TITOLARE DEL SERVIZIO'); ?></h1>
        <p><?php echo htmlspecialchars($intestazioni['ente_indirizzo'] ?? ''); ?> - <?php echo htmlspecialchars($intestazioni['ente_cap_citta'] ?? ''); ?></p>
        <h3>REPORT NUMERICO GIORNALIERO VETTOVAGLIAMENTO</h3>
        <p><strong>Data:</strong> <?php echo $data_formattata; ?></p>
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
            <tr><td class="text-left"><strong>Percentuale Consumazione</strong></td><td class="text-right"><strong><?php echo $percentuale; ?>%</strong></td></tr>
        </tbody>
    </table>
    
    <!-- RIPARTIZIONE PER CATEGORIA -->
    <div class="section-title">📋 RIPARTIZIONE PER CATEGORIA</div>
    <table>
        <thead>
            <tr><th>Categoria</th><th>Totale Personale</th><th>Colazione</th><th>Pranzo</th><th>Cena</th><th>Totale</th></tr>
        </thead>
        <tbody>
            <?php foreach($stats_categorie as $cat => $s): 
                $totale_cat = $s['colazione'] + $s['pranzo'] + $s['cena'];
            ?>
            <tr>
                <td><strong><?php echo $cat; ?></strong></td>
                <td><?php echo $s['totale']; ?></td>
                <td><?php echo $s['colazione']; ?></td>
                <td><?php echo $s['pranzo']; ?></td>
                <td><?php echo $s['cena']; ?></td>
                <td><strong><?php echo $totale_cat; ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- RIPARTIZIONE PER TIPO RAZIONE -->
    <div class="section-title">🍽️ RIPARTIZIONE PER TIPO RAZIONE</div>
    <table style="width: 60%; margin: 0 auto;">
        <thead><tr><th>Tipo Razione</th><th>Quantità</th></tr></thead>
        <tbody>
            <tr><td class="text-left">Razione Normale</td><td class="text-right"><?php echo $razioni['normale']; ?></td></tr>
            <tr><td class="text-left">Razione Pesante</td><td class="text-right"><?php echo $razioni['pesante']; ?></td></tr>
            <tr><td class="text-left">Sacchetto Viveri</td><td class="text-right"><?php echo $razioni['sacchetto']; ?></td></tr>
            <tr><td class="text-left">Razione K</td><td class="text-right"><?php echo $razioni['razione_k']; ?></td></tr>
        </tbody>
    </table>
    
    <!-- CONSUMAZIONI PER TURNO -->
    <div class="section-title">⏰ CONSUMAZIONI PER TURNO</div>
    <table style="width: 80%; margin: 0 auto;">
        <thead><tr><th>Turno</th><th>Prenotati</th><th>Consumati</th><th>%</th><th>Consumazioni SP</th></tr></thead>
        <tbody>
            <tr><td class="text-left">☕ Colazione</td><td class="text-right"><?php echo $prenotati_colazione; ?></td><td class="text-right"><?php echo $consumazioni['colazione']; ?></td>
            <td class="text-right"><?php echo $prenotati_colazione > 0 ? round(($consumazioni['colazione'] / $prenotati_colazione) * 100, 1) : 0; ?>%</td>
            <td class="text-right"><?php echo $consumazioni_sp['colazione']; ?></td></tr>
            <tr><td class="text-left">🍝 Pranzo</td><td class="text-right"><?php echo $prenotati_pranzo; ?></td><td class="text-right"><?php echo $consumazioni['pranzo']; ?></td>
            <td class="text-right"><?php echo $prenotati_pranzo > 0 ? round(($consumazioni['pranzo'] / $prenotati_pranzo) * 100, 1) : 0; ?>%</td>
            <td class="text-right"><?php echo $consumazioni_sp['pranzo']; ?></td></tr>
            <tr><td class="text-left">🍲 Cena</td><td class="text-right"><?php echo $prenotati_cena; ?></td><td class="text-right"><?php echo $consumazioni['cena']; ?></td>
            <td class="text-right"><?php echo $prenotati_cena > 0 ? round(($consumazioni['cena'] / $prenotati_cena) * 100, 1) : 0; ?>%</td>
            <td class="text-right"><?php echo $consumazioni_sp['cena']; ?></td></tr>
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
        function cambiaData() {
            window.location.href = '?data=' + document.getElementById('dataSelector').value;
        }
    </script>
</body>
</html>