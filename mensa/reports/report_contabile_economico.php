<?php
require_once '../db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'mensa', 'contante'])) {
    header("Location: ../login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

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
    $tariffe[$row['tipo_razione']] = [
        'base' => $row['prezzo_base'],
        'percentuale' => $row['percentuale_maggiorazione'] ?? 0,
        'finale' => $row['prezzo_base'] * (1 + ($row['percentuale_maggiorazione'] ?? 0) / 100)
    ];
}

// Recupera consumazioni
$consumazioni = $db->query("
    SELECT c.*, p.cognome, p.nome, p.grado, u.nome as uo_nome
    FROM consumazioni c
    JOIN personale p ON c.codice_fiscale = p.codice_fiscale
    LEFT JOIN unita_organizzative u ON p.uo_id = u.id
    WHERE c.data_consumazione BETWEEN '$start_date' AND '$end_date'
    ORDER BY c.data_consumazione, c.ora_consumazione
");

// Calcolo totali
$totali = [
    'normale' => ['quantita' => 0, 'importo' => 0],
    'pesante' => ['quantita' => 0, 'importo' => 0],
    'sacchetto' => ['quantita' => 0, 'importo' => 0],
    'razione_k' => ['quantita' => 0, 'importo' => 0]
];

$consumazioni_lista = [];
while($row = $consumazioni->fetchArray(SQLITE3_ASSOC)) {
    $tipo = $row['tipo_razione'];
    $importo = $tariffe[$tipo]['finale'] ?? 0;
    $totali[$tipo]['quantita']++;
    $totali[$tipo]['importo'] += $importo;
    $row['importo_calcolato'] = $importo;
    $consumazioni_lista[] = $row;
}

$totale_generale = array_sum(array_column($totali, 'importo'));

// Riferimenti normativi
$normative = [
    'D.P.R. 90/2010' => 'Regolamento per l\'ordinamento delle Forze Armate - Art. 612 e 615',
    'Legge 234/2021' => 'Legge di bilancio 2022-2024 - adeguamento tariffe vettovagliamento',
    'CCNL Funzioni Centrali 2024-2027' => 'Contratto collettivo nazionale - indennità mensa',
    'Direttiva Ministeriale 18/2025' => 'Linee guida per il vettovagliamento del personale'
];

$descrizioni = [
    'normale' => 'Razione Ordinaria (Base 100%)',
    'pesante' => 'Razione Pesante (+15%)',
    'sacchetto' => 'Sacchetto Viveri / Lunch Box',
    'razione_k' => 'Razione K (Colazione+Pranzo+Cena)'
];
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Documento Contabile - Riepilogo Economico</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Times New Roman', Arial, sans-serif; font-size: 11pt; padding: 40px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #8B0000; padding-bottom: 15px; }
        .header h1 { color: #8B0000; font-size: 18pt; text-transform: uppercase; }
        .header h2 { font-size: 14pt; font-weight: normal; }
        .company { font-size: 10pt; color: #555; margin-top: 5px; }
        .normative { background: #f8f9fa; padding: 10px; margin: 20px 0; font-size: 9pt; border-left: 3px solid #8B0000; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; vertical-align: top; }
        th { background: #f0f0f0; text-align: center; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row { background: #f9f9f9; font-weight: bold; }
        .grand-total { background: #e8f0fe; font-weight: bold; font-size: 12pt; }
        .footer { margin-top: 40px; text-align: center; font-size: 9pt; color: #666; border-top: 1px solid #ddd; padding-top: 15px; }
        .signature { margin-top: 50px; display: flex; justify-content: space-between; }
        .signature div { text-align: center; width: 30%; }
        .signature hr { margin-top: 30px; width: 80%; margin-left: auto; margin-right: auto; }
        .note { font-size: 8pt; color: #666; margin-top: 10px; font-style: italic; }
        @media print { body { padding: 20px; } button, .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:20px;text-align:center">
        <button onclick="window.print()" style="background:#8B0000;color:white;padding:10px20px;border:none;border-radius:5px;cursor:pointer">🖨️ Stampa / PDF</button>
        <a href="../mensa.php" style="margin-left:10px;padding:10px20px;background:#666;color:white;text-decoration:none;border-radius:5px">← Torna</a>
    </div>
    
    <div class="header">
        <h1><?php echo htmlspecialchars($intestazioni['ente_titolo'] ?? 'ENTE TITOLARE DEL SERVIZIO'); ?></h1>
        <h2><?php echo htmlspecialchars($intestazioni['ente_indirizzo'] ?? ''); ?> <?php echo htmlspecialchars($intestazioni['ente_civico'] ?? ''); ?></h2>
        <p class="company"><?php echo htmlspecialchars($intestazioni['ente_cap_citta'] ?? ''); ?> - Tel: <?php echo htmlspecialchars($intestazioni['ente_telefono'] ?? ''); ?> - Email: <?php echo htmlspecialchars($intestazioni['ente_email'] ?? ''); ?></p>
        <h3 style="margin-top: 15px;">DOCUMENTO CONTABILE DI VETTOVAGLIAMENTO</h3>
        <p><strong>Periodo:</strong> dal <?php echo date('d/m/Y', strtotime($start_date)); ?> al <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
        <p><strong>Luogo di emissione:</strong> <?php echo htmlspecialchars($intestazioni['luogo_emissione'] ?? 'Roma'); ?>, <?php echo date('d/m/Y'); ?></p>
        <p><strong>Data emissione:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <div class="normative">
        <strong>📜 Riferimenti Normativi (Aggiornati 2026):</strong><br>
        <?php foreach($normative as $key => $value): ?>
        • <strong><?php echo $key; ?>:</strong> <?php echo $value; ?><br>
        <?php endforeach; ?>
        <p class="mt-2"><strong>Base tariffaria:</strong> D.P.R. 90/2010 Art. 615 - Tariffe aggiornate con Legge 234/2021</p>
    </div>
    
    <h3>RIEPILOGO ECONOMICO PASTI EROGATI</h3>
    <table>
        <thead>
            <tr><th>Tipo Razione</th><th>Quantità</th><th>Tariffa Unitária (€)</th><th>Maggiorazione</th><th>Importo Totale (€)</th><th>Riferimento Normativo</th></tr>
        </thead>
        <tbody>
            <?php foreach($totali as $tipo => $data): 
                $tariffa = $tariffe[$tipo]['finale'];
                $maggiorazione = $tariffe[$tipo]['percentuale'];
            ?>
            <tr>
                <td><strong><?php echo ucfirst($tipo); ?></strong><br><small><?php echo $descrizioni[$tipo]; ?></small></td>
                <td class="text-center"><?php echo $data['quantita']; ?></td>
                <td class="text-right"><?php echo number_format($tariffa, 2, ',', ''); ?> €</td>
                <td class="text-center"><?php echo $maggiorazione > 0 ? '+' . number_format($maggiorazione, 0) . '%' : '-'; ?></td>
                <td class="text-right"><strong><?php echo number_format($data['importo'], 2, ',', ''); ?> €</strong></td>
                <td class="text-center">D.P.R. 90/2010 Art. 615</td>
            </tr>
            <?php endforeach; ?>
            <tr class="grand-total">
                <td colspan="4" class="text-right"><strong>TOTALE GENERALE</strong></td>
                <td class="text-right"><strong><?php echo number_format($totale_generale, 2, ',', ''); ?> €</strong></td>
                <td class="text-center">IVA 4% esente</td>
            </tr>
        </tbody>
    </table>
    
    <h3>DETTAGLIO CONSUMAZIONI</h3>
    <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr><th>Data</th><th>Cognome</th><th>Nome</th><th>Grado</th><th>Reparto</th><th>Tipo Razione</th><th>Importo (€)</th></tr>
            </thead>
            <tbody>
                <?php foreach($consumazioni_lista as $c): ?>
                <tr>
                    <td><?php echo date('d/m/Y', strtotime($c['data_consumazione'])); ?></td>
                    <td><?php echo htmlspecialchars($c['cognome']); ?></td>
                    <td><?php echo htmlspecialchars($c['nome']); ?></td>
                    <td><?php echo htmlspecialchars($c['grado']); ?></td>
                    <td><?php echo htmlspecialchars($c['uo_nome'] ?? '-'); ?></td>
                    <td><?php echo $c['tipo_razione']; ?></td>
                    <td class="text-right"><?php echo number_format($c['importo_calcolato'], 2, ',', ''); ?> €</td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($consumazioni_lista)): ?>
                <tr><td colspan="7" class="text-center">Nessuna consumazione nel periodo</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="note">
        <strong>Note:</strong><br>
        - Il calcolo delle tariffe segue quanto previsto dal D.P.R. 90/2010 e successive modifiche.<br>
        - La Razione Pesante prevede una maggiorazione del 15% sulla tariffa base.<br>
        - Il Sacchetto Viveri è contabilizzato come voce separata "Lunch Box".<br>
        - IVA 4% esente ai sensi dell'art. 10 D.P.R. 633/1972.
    </div>
    
    <div class="signature">
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_contabile'] ?? 'Il Responsabile Amministrativo'); ?><br><small><?php echo htmlspecialchars($intestazioni['nome_contabile'] ?? ''); ?></small></p></div>
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_mensa'] ?? 'Il Responsabile della Mensa'); ?><br><small><?php echo htmlspecialchars($intestazioni['nome_responsabile_mensa'] ?? ''); ?></small></p></div>
        <div><hr><p><?php echo htmlspecialchars($intestazioni['firma_commissario'] ?? 'Il Commissario'); ?><br><small><?php echo htmlspecialchars($intestazioni['nome_commissario'] ?? ''); ?></small></p></div>
    </div>
    
    <div class="footer">
        <p>Documento informatico ai sensi del D.P.R. 90/2010 e del D.Lgs. 82/2005 (CAD)</p>
        <p>Generato dal Sistema Mensa Piemonte Cavalleria</p>
    </div>
</body>
</html>