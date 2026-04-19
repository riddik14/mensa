<?php
require_once '../db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'contante'])) {
    header("Location: ../login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');

$data_report = $_GET['data'] ?? date('Y-m-d');
$format = $_GET['format'] ?? 'html';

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

// Funzione per statistiche complete
function getStatisticheCompleteReport($db, $data, $tariffe) {
    $categorie = ['Ufficiali', 'Sottufficiali', 'Graduati', 'Truppa'];
    $stats_categorie = [];
    
    foreach($categorie as $cat) {
        $totale_personale = $db->querySingle("SELECT COUNT(*) FROM personale WHERE categoria = '$cat' AND attivo = 1");
        $pasti = [];
        foreach(['colazione', 'pranzo', 'cena'] as $tipo_pasto) {
            $normale = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale WHERE p.categoria = '$cat' AND pr.data_prenotazione = '$data' AND pr.tipo_pasto = '$tipo_pasto' AND pr.tipo_razione = 'normale' AND pr.stato = 'prenotato'");
            $pesante = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale WHERE p.categoria = '$cat' AND pr.data_prenotazione = '$data' AND pr.tipo_pasto = '$tipo_pasto' AND pr.tipo_razione = 'pesante' AND pr.stato = 'prenotato'");
            $sacchetto = $db->querySingle("SELECT COUNT(*) FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale WHERE p.categoria = '$cat' AND pr.data_prenotazione = '$data' AND pr.tipo_razione = 'sacchetto' AND pr.stato = 'prenotato'");
            
            $pasti[$tipo_pasto] = [
                'normale' => $normale,
                'pesante' => $pesante,
                'sacchetto' => $sacchetto,
                'totale' => $normale + $pesante + $sacchetto
            ];
        }
        $stats_categorie[$cat] = [
            'totale_personale' => $totale_personale,
            'pasti' => $pasti,
            'totale_pasti' => $pasti['colazione']['totale'] + $pasti['pranzo']['totale'] + $pasti['cena']['totale']
        ];
    }
    
    $totale_esterni = $db->querySingle("SELECT COUNT(*) FROM personale_esterno WHERE attivo = 1");
    $totali_generali = [
        'personale_totale' => $db->querySingle("SELECT COUNT(*) FROM personale WHERE attivo = 1"),
        'personale_esterno_totale' => $totale_esterni,
        'prenotati_totali' => $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND stato = 'prenotato'"),
        'colazione_totale' => $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_pasto = 'colazione' AND stato = 'prenotato'"),
        'pranzo_totale' => $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_pasto = 'pranzo' AND stato = 'prenotato'"),
        'cena_totale' => $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_pasto = 'cena' AND stato = 'prenotato'"),
        'normali' => $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'normale' AND stato = 'prenotato'"),
        'pesanti' => $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'pesante' AND stato = 'prenotato'"),
        'sacchetti' => $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'sacchetto' AND stato = 'prenotato'"),
        'razioni_k' => $db->querySingle("SELECT COUNT(DISTINCT gruppo_razione_k) FROM prenotazioni WHERE data_prenotazione = '$data' AND gruppo_razione_k IS NOT NULL AND stato = 'prenotato'"),
        'importo_totale' => 
            ($db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'normale' AND stato = 'prenotato'") * ($tariffe['normale'] ?? 0)) +
            ($db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'pesante' AND stato = 'prenotato'") * ($tariffe['pesante'] ?? 0)) +
            ($db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE data_prenotazione = '$data' AND tipo_razione = 'sacchetto' AND stato = 'prenotato'") * ($tariffe['sacchetto'] ?? 0)) +
            ($db->querySingle("SELECT COUNT(DISTINCT gruppo_razione_k) FROM prenotazioni WHERE data_prenotazione = '$data' AND gruppo_razione_k IS NOT NULL AND stato = 'prenotato'") * ($tariffe['razione_k'] ?? 0))
    ];
    
    return [
        'categorie' => $stats_categorie,
        'totali' => $totali_generali,
        'tariffe' => $tariffe,
        'data' => $data
    ];
}

$stats = getStatisticheCompleteReport($db, $data_report, $tariffe);
$data_formattata = date('d/m/Y', strtotime($data_report));

// Dettaglio prenotazioni
$dettaglio_prenotazioni = $db->query("
    SELECT p.cognome, p.nome, p.grado, p.categoria, u.nome as uo_nome, 
           pr.tipo_pasto, pr.tipo_razione, pr.stato,
           CASE WHEN pe.id IS NOT NULL THEN 'Esterno' ELSE 'Forza' END as tipo_personale
    FROM prenotazioni pr
    JOIN personale p ON pr.codice_fiscale = p.codice_fiscale
    LEFT JOIN unita_organizzative u ON p.uo_id = u.id
    LEFT JOIN personale_esterno pe ON pr.codice_fiscale = pe.codice_fiscale
    WHERE pr.data_prenotazione = '$data_report' AND pr.stato = 'prenotato'
    ORDER BY pr.tipo_pasto, p.categoria, p.cognome
");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Report Situazione Mensa - <?php echo $data_formattata; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10pt; line-height: 1.4; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #8B0000; padding-bottom: 15px; }
        .header h1 { color: #8B0000; font-size: 18pt; }
        .header p { font-size: 10pt; color: #555; }
        .badge { display: inline-block; background: #8B0000; color: white; padding: 3px 10px; border-radius: 5px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 9pt; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: center; }
        th { background-color: #8B0000; color: white; }
        .subth { background-color: #a0522d; }
        .section-title { background: #f0f0f0; padding: 8px; margin: 20px 0 10px; font-weight: bold; border-left: 4px solid #8B0000; }
        .total-row { background: #f9f9f9; font-weight: bold; }
        .footer { margin-top: 30px; text-align: center; font-size: 8pt; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        .signature { margin-top: 40px; display: flex; justify-content: space-between; }
        .signature div { text-align: center; width: 45%; }
        .signature hr { margin-top: 30px; width: 80%; }
        .text-right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:20px;text-align:center">
        <button onclick="window.print()" style="background:#8B0000;color:white;padding:10px20px;border:none;border-radius:5px;cursor:pointer">🖨️ Stampa</button>
        <a href="../contante.php" style="margin-left:10px;padding:10px20px;background:#666;color:white;text-decoration:none;border-radius:5px">← Torna</a>
        <input type="date" id="dataSelector" value="<?php echo $data_report; ?>" style="margin-left:10px;padding:8px;border-radius:5px;border:1px solid #ccc">
        <button onclick="cambiaData()" style="background:#8B0000;color:white;padding:8px15px;border:none;border-radius:5px">Vai</button>
    </div>
    
    <div class="header">
        <h1><?php echo htmlspecialchars($intestazioni['ente_titolo'] ?? 'ENTE TITOLARE DEL SERVIZIO'); ?></h1>
        <p><?php echo htmlspecialchars($intestazioni['ente_indirizzo'] ?? ''); ?> <?php echo htmlspecialchars($intestazioni['ente_civico'] ?? ''); ?> - <?php echo htmlspecialchars($intestazioni['ente_cap_citta'] ?? ''); ?></p>
        <div class="badge">SITUAZIONE GIORNALIERA VETTOVAGLIAMENTO</div>
        <p><strong>Data:</strong> <?php echo $data_formattata; ?></p>
        <p><strong>Luogo di emissione:</strong> <?php echo htmlspecialchars($intestazioni['luogo_emissione'] ?? 'Roma'); ?>, <?php echo date('d/m/Y'); ?></p>
        <p><strong>Documento ai sensi del D.P.R. 90/2010</strong></p>
    </div>
    
    <!-- SEZIONE 1: RIEPILOGO GENERALE -->
    <div class="section-title">📊 1. RIEPILOGO GENERALE GIORNALIERO</div>
    <table style="width: 80%; margin: 0 auto;">
        <thead><tr><th>Descrizione</th><th>Quantità</th><th>Importo (€)</th></tr></thead>
        <tbody>
            <tr><td class="text-left">Personale in Forza Totale</td><td class="text-right"><strong><?php echo $stats['totali']['personale_totale']; ?></strong></td><td class="text-right">-</td></tr>
            <tr><td class="text-left">Personale Esterno Totale</td><td class="text-right"><strong><?php echo $stats['totali']['personale_esterno_totale']; ?></strong></td><td class="text-right">-</td></tr>
            <tr><td class="text-left"><strong>Prenotazioni Totali</strong></td><td class="text-right"><strong><?php echo $stats['totali']['prenotati_totali']; ?></strong></td><td class="text-right"><strong><?php echo number_format($stats['totali']['importo_totale'], 2, ',', ''); ?> €</strong></td></tr>
            <tr><td class="text-left">☕ Colazione</td><td class="text-right"><?php echo $stats['totali']['colazione_totale']; ?></td><td class="text-right">-</td></tr>
            <tr><td class="text-left">🍝 Pranzo</td><td class="text-right"><?php echo $stats['totali']['pranzo_totale']; ?></td><td class="text-right">-</td></tr>
            <tr><td class="text-left">🍲 Cena</td><td class="text-right"><?php echo $stats['totali']['cena_totale']; ?></td><td class="text-right">-</td></tr>
            <tr><td class="text-left">🍽️ Razioni Normali</td><td class="text-right"><?php echo $stats['totali']['normali']; ?></td><td class="text-right"><?php echo number_format($stats['totali']['normali'] * ($stats['tariffe']['normale'] ?? 0), 2, ',', ''); ?> €</td></tr>
            <tr><td class="text-left">💪 Razioni Pesanti</td><td class="text-right"><?php echo $stats['totali']['pesanti']; ?></td><td class="text-right"><?php echo number_format($stats['totali']['pesanti'] * ($stats['tariffe']['pesante'] ?? 0), 2, ',', ''); ?> €</td></tr>
            <tr><td class="text-left">🎒 Sacchetti Viveri</td><td class="text-right"><?php echo $stats['totali']['sacchetti']; ?></td><td class="text-right"><?php echo number_format($stats['totali']['sacchetti'] * ($stats['tariffe']['sacchetto'] ?? 0), 2, ',', ''); ?> €</td></tr>
            <tr><td class="text-left">📦 Razioni K</td><td class="text-right"><?php echo $stats['totali']['razioni_k']; ?></td><td class="text-right"><?php echo number_format($stats['totali']['razioni_k'] * ($stats['tariffe']['razione_k'] ?? 0), 2, ',', ''); ?> €</td></tr>
        </tbody>
    </table>
    
    <!-- SEZIONE 2: RIPARTIZIONE PER CATEGORIA -->
    <div class="section-title">📋 2. RIPARTIZIONE PER CATEGORIA</div>
    <?php foreach($stats['categorie'] as $categoria => $data_cat): ?>
    <h3><?php echo $categoria; ?> (Personale: <?php echo $data_cat['totale_personale']; ?> unità)</h3>
    <table><thead><tr><th>Tipo Pasto</th><th>Normale</th><th>Pesante</th><th>Sacchetto</th><th>Totale</th></tr></thead>
    <tbody><?php foreach(['colazione','pranzo','cena'] as $tipo): $p = $data_cat['pasti'][$tipo]; ?>
    <tr><td><strong><?php echo ucfirst($tipo); ?></strong></td><td><?php echo $p['normale']; ?></td><td><?php echo $p['pesante']; ?></td><td><?php echo $p['sacchetto']; ?></td><td><strong><?php echo $p['totale']; ?></strong></td></tr>
    <?php endforeach; ?></tbody></table>
    <?php endforeach; ?>
    
    <!-- SEZIONE 3: DETTAGLIO PRENOTAZIONI -->
    <div class="section-title">📜 3. DETTAGLIO PRENOTAZIONI</div>
    <div style="overflow-x: auto;"><table><thead><tr><th>Cognome</th><th>Nome</th><th>Grado</th><th>Categoria</th><th>Reparto</th><th>Tipo</th><th>Pasto</th><th>Razione</th></tr></thead>
    <tbody><?php while($p = $dettaglio_prenotazioni->fetchArray(SQLITE3_ASSOC)): ?>
    <tr><td><?php echo htmlspecialchars($p['cognome']); ?></td><td><?php echo htmlspecialchars($p['nome']); ?></td><td><?php echo htmlspecialchars($p['grado']); ?></td><td><?php echo $p['categoria']; ?></td><td><?php echo htmlspecialchars($p['uo_nome']??'-'); ?></td><td><?php echo $p['tipo_personale']; ?></td><td><?php echo $p['tipo_pasto']; ?></td><td><?php echo $p['tipo_razione']; ?></td></tr>
    <?php endwhile; ?></tbody></table></div>
    
    <div class="signature">
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_contabile'] ?? 'Il Responsabile Amministrativo'); ?></p></div>
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_commissario'] ?? 'Il Commissario'); ?></p></div>
    </div>
    
    <div class="footer">
        <p>Documento ai sensi del D.P.R. 90/2010</p>
        <p>Generato il <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <script>
        function cambiaData() { window.location.href = '?data=' + document.getElementById('dataSelector').value; }
    </script>
</body>
</html>