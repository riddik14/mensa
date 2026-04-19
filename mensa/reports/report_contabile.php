<?php
require_once '../db_config.php';
date_default_timezone_set('Europe/Rome');
if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'mensa'])) {
    header("Location: ../login.php");
    exit();
}

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Funzione per ottenere consumazioni del periodo
function getConsumazioniPeriodoContabile($db, $start_date, $end_date) {
    $result = $db->query("
        SELECT c.*, p.cognome, p.nome, p.grado, u.nome as uo_nome
        FROM consumazioni c
        JOIN personale p ON c.codice_fiscale = p.codice_fiscale
        LEFT JOIN unita_organizzative u ON p.uo_id = u.id
        WHERE c.data_consumazione BETWEEN '$start_date' AND '$end_date'
        ORDER BY c.data_consumazione
    ");
    $consumazioni = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $consumazioni[] = $row;
    }
    return $consumazioni;
}

$consumazioni = getConsumazioniPeriodoContabile($db, $start_date, $end_date);

// Riepilogo per tipo razione
$riepilogo = ['normale' => 0, 'pesante' => 0, 'sacchetto' => 0, 'razione_k' => 0];
foreach($consumazioni as $c) {
    $tipo = $c['tipo_razione'];
    if(isset($riepilogo[$tipo])) $riepilogo[$tipo]++;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Documento Contabile - Mensa</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; }
        h1 { color: #8B0000; text-align: center; }
        .header { text-align: center; margin-bottom: 30px; }
        .company { font-size: 12px; color: #666; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; }
        th { background: #f0f0f0; text-align: center; }
        .total { font-weight: bold; background: #f9f9f9; }
        .footer { margin-top: 50px; text-align: center; font-size: 11px; }
        .signature { margin-top: 40px; display: flex; justify-content: space-between; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <button onclick="window.print()" style="margin-bottom:20px;padding:10px 20px;background:#8B0000;color:white;border:none;border-radius:5px">🖨️ Stampa</button>
    <a href="../mensa.php" style="margin-left:10px;padding:10px 20px;background:#666;color:white;text-decoration:none;border-radius:5px">← Torna</a>
    
    <div class="header">
        <h1>REPORT CONTABILE MENSA</h1>
        <h2>2° Reggimento Piemonte Cavalleria</h2>
        <p class="company">Commissariato - Servizio Vettovagliamento</p>
        <p><strong>Periodo:</strong> dal <?php echo date('d/m/Y', strtotime($start_date)); ?> al <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
        <p><strong>Data emissione:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <h3>RIEPILOGO PASTI EROGATI</h3>
    <table>
        <thead>
            <tr><th>Tipo Razione</th><th>Quantità</th><th>Importo Unitario (€)</th><th>Totale (€)</th></tr>
        </thead>
        <tbody>
            <tr><td>Razione Normale</td><td><?php echo $riepilogo['normale']; ?></td><td>5,00</td><td><?php echo $riepilogo['normale'] * 5; ?>,00</td></tr>
            <tr><td>Razione Pesante</td><td><?php echo $riepilogo['pesante']; ?></td><td>7,50</td><td><?php echo number_format($riepilogo['pesante'] * 7.5, 2, ',', ''); ?></td></tr>
            <tr><td>Sacchetto Viveri</td><td><?php echo $riepilogo['sacchetto']; ?></td><td>4,00</td><td><?php echo $riepilogo['sacchetto'] * 4; ?>,00</td></tr>
            <tr><td>Razione K</td><td><?php echo $riepilogo['razione_k']; ?></td><td>12,00</td><td><?php echo $riepilogo['razione_k'] * 12; ?>,00</td></tr>
            <tr class="total"><td colspan="3"><strong>TOTALE</strong></td>
            <td><strong><?php echo number_format(($riepilogo['normale'] * 5) + ($riepilogo['pesante'] * 7.5) + ($riepilogo['sacchetto'] * 4) + ($riepilogo['razione_k'] * 12), 2, ',', ''); ?> €</strong></td>
            </tr>
        </tbody>
    </table>
    
    <h3>DETTAGLIO CONSUMAZIONI</h3>
    <table>
        <thead>
            <tr><th>Data</th><th>Codice Fiscale</th><th>Cognome</th><th>Nome</th><th>Tipo Razione</th></tr>
        </thead>
        <tbody>
            <?php foreach($consumazioni as $c): ?>
            <tr>
                <td><?php echo date('d/m/Y', strtotime($c['data_consumazione'])); ?></td>
                <td><?php echo $c['codice_fiscale']; ?></td>
                <td><?php echo htmlspecialchars($c['cognome']); ?></td>
                <td><?php echo htmlspecialchars($c['nome']); ?></td>
                <td><?php echo $c['tipo_razione']; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($consumazioni)): ?>
            <tr><td colspan="5" style="text-align:center">Nessuna consumazione nel periodo</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div class="signature">
        <div>_________________________<br>Il Responsabile della Mensa</div>
        <div>_________________________<br>Il Commissario</div>
    </div>
    
    <div class="footer">
        <p>Documento contabile valido ai sensi del D.P.R. 90/2010</p>
        <p>Sistema Mensa Piemonte Cavalleria - 2° Reggimento</p>
    </div>
</body>
</html>
