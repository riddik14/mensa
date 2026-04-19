<?php
require_once 'config.php';

$data_inizio = $_GET['data_inizio'] ?? date('Y-m-01');
$data_fine = $_GET['data_fine'] ?? date('Y-m-t');

// Statistiche
$stats = $conn->query("
    SELECT 
        data_prenotazione as data,
        COUNT(CASE WHEN stato='prenotato' THEN 1 END) as prenotati,
        COUNT(CASE WHEN stato='consumato' THEN 1 END) as consumati
    FROM prenotazioni 
    WHERE data_prenotazione BETWEEN '$data_inizio' AND '$data_fine'
    GROUP BY data_prenotazione
    ORDER BY data DESC
");

$totali = $conn->query("
    SELECT 
        SUM(CASE WHEN stato='prenotato' THEN 1 ELSE 0 END) as tot_prenotati,
        SUM(CASE WHEN stato='consumato' THEN 1 ELSE 0 END) as tot_consumati
    FROM prenotazioni 
    WHERE data_prenotazione BETWEEN '$data_inizio' AND '$data_fine'
")->fetchArray(SQLITE3_ASSOC);
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Ufficio - Report Mensa</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; }
        .header { background: linear-gradient(135deg, #1e3c72, #2a5298); color: white; padding: 30px; text-align: center; }
        .container { max-width: 1400px; margin: 0 auto; padding: 30px; }
        .filter-bar { background: white; padding: 20px; border-radius: 16px; margin-bottom: 30px; display: flex; gap: 15px; align-items: end; flex-wrap: wrap; }
        .filter-bar input, .filter-bar button { padding: 12px 20px; border-radius: 10px; }
        .filter-bar input { border: 2px solid #e2e8f0; }
        .filter-bar button { background: #1e3c72; color: white; border: none; cursor: pointer; }
        .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .card { background: white; padding: 25px; border-radius: 20px; text-align: center; }
        .card .number { font-size: 42px; font-weight: 800; color: #1e3c72; }
        .chart-container { background: white; padding: 25px; border-radius: 20px; margin-bottom: 30px; height: 400px; }
        .table-container { background: white; padding: 25px; border-radius: 20px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; }
        .btn-export { background: #10b981; color: white; padding: 12px 24px; border: none; border-radius: 10px; cursor: pointer; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chart-line"></i> Ufficio - Report Statistici</h1>
        <p>Analisi consumi e prenotazioni mensa</p>
    </div>
    
    <div class="container">
        <div class="filter-bar">
            <div>
                <label>Data Inizio:</label><br>
                <input type="date" id="data_inizio" value="<?php echo $data_inizio; ?>">
            </div>
            <div>
                <label>Data Fine:</label><br>
                <input type="date" id="data_fine" value="<?php echo $data_fine; ?>">
            </div>
            <button onclick="aggiornaReport()"><i class="fas fa-search"></i> Aggiorna</button>
        </div>
        
        <div class="cards">
            <div class="card"><div class="number"><?php echo $totali['tot_prenotati'] ?? 0; ?></div><div>Totale Prenotazioni</div></div>
            <div class="card"><div class="number"><?php echo $totali['tot_consumati'] ?? 0; ?></div><div>Totale Consumazioni</div></div>
            <div class="card"><div class="number"><?php echo ($totali['tot_prenotati'] ?? 0) - ($totali['tot_consumati'] ?? 0); ?></div><div>Differenza</div></div>
            <div class="card"><div class="number"><?php echo $totali['tot_prenotati'] > 0 ? round(($totali['tot_consumati'] / $totali['tot_prenotati']) * 100, 1) : 0; ?>%</div><div>Tasso Consumazione</div></div>
        </div>
        
        <div class="chart-container">
            <canvas id="statsChart"></canvas>
        </div>
        
        <div class="table-container">
            <h3><i class="fas fa-calendar-week"></i> Dettaglio Giornaliero</h3>
            <table>
                <thead><tr><th>Data</th><th>Prenotati</th><th>Consumati</th><th>Differenza</th><th>% Consumo</th></tr></thead>
                <tbody>
                    <?php 
                    $chart_data = ['dates' => [], 'prenotati' => [], 'consumati' => []];
                    while($row = $stats->fetchArray(SQLITE3_ASSOC)): 
                        $diff = $row['prenotati'] - $row['consumati'];
                        $perc = $row['prenotati'] > 0 ? round(($row['consumati'] / $row['prenotati']) * 100, 1) : 0;
                        $chart_data['dates'][] = $row['data'];
                        $chart_data['prenotati'][] = $row['prenotati'];
                        $chart_data['consumati'][] = $row['consumati'];
                    ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($row['data'])); ?></td>
                        <td><?php echo $row['prenotati']; ?></td>
                        <td><?php echo $row['consumati']; ?></td>
                        <td><?php echo $diff; ?></td>
                        <td><?php echo $perc; ?>%</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <button class="btn-export" onclick="esportaCSV()"><i class="fas fa-file-excel"></i> Esporta Report CSV</button>
        </div>
    </div>
    
    <script>
    const ctx = document.getElementById('statsChart').getContext('2d');
    let chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_data['dates']); ?>,
            datasets: [{
                label: 'Prenotazioni',
                data: <?php echo json_encode($chart_data['prenotati']); ?>,
                borderColor: '#1e3c72',
                backgroundColor: 'rgba(30, 60, 114, 0.1)',
                tension: 0.3,
                fill: true
            }, {
                label: 'Consumazioni',
                data: <?php echo json_encode($chart_data['consumati']); ?>,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' },
                title: { display: true, text: 'Andamento Prenotazioni vs Consumazioni' }
            }
        }
    });
    
    function aggiornaReport() {
        const start = document.getElementById('data_inizio').value;
        const end = document.getElementById('data_fine').value;
        window.location.href = `ufficio.php?data_inizio=${start}&data_fine=${end}`;
    }
    
    function esportaCSV() {
        window.location.href = `export_csv.php?data_inizio=<?php echo $data_inizio; ?>&data_fine=<?php echo $data_fine; ?>`;
    }
    </script>
</body>
</html>