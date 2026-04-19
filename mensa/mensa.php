<?php
require_once 'db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'mensa'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');



$message = '';
$error = '';
$oggi = date('Y-m-d');
$ora_corrente = date('H:i');
$tab = $_GET['tab'] ?? 'dashboard';

// ============================================
// FUNZIONI
// ============================================
function isGiornataChiusa($db, $data) {
    return $db->querySingle("SELECT chiuso FROM chiusura_turni WHERE data_riferimento = '$data' AND turno = 'giornata'") == 1;
}

// ============================================
// CHIUSURA TURNI
// ============================================
if(isset($_GET['chiudi_turno'])) {
    $data = $_GET['data'] ?? $oggi;
    $turno = $_GET['chiudi_turno'];
    
    $gia_chiuso = $db->querySingle("SELECT chiuso FROM chiusura_turni WHERE data_riferimento = '$data' AND turno = '$turno'");
    if($gia_chiuso == 1) {
        $error = "⚠️ Il turno $turno è già stato chiuso per questa data";
    } else {
        $check = $db->querySingle("SELECT COUNT(*) FROM chiusura_turni WHERE data_riferimento = '$data' AND turno = '$turno'");
        if($check > 0) {
            $db->exec("UPDATE chiusura_turni SET chiuso = 1, chiuso_da = '{$_SESSION['username']}', timestamp_chiusura = datetime('now') WHERE data_riferimento = '$data' AND turno = '$turno'");
        } else {
            $db->exec("INSERT INTO chiusura_turni (data_riferimento, turno, chiuso, chiuso_da, timestamp_chiusura) VALUES ('$data', '$turno', 1, '{$_SESSION['username']}', datetime('now'))");
        }
        $message = $turno == 'giornata' ? "✅ Giornata chiusa! Report generato." : "✅ Turno $turno chiuso con successo!";
        logAudit($db, 'CHIUSURA_TURNO', "Chiuso turno $turno del $data");
    }
}

// ============================================
// PREPARAZIONE E RITIRI
// ============================================
if(isset($_GET['prepara_sacchetto'])) {
    $id = intval($_GET['prepara_sacchetto']);
    $db->exec("UPDATE richieste_sacchetti SET stato = 'pronto', preparato_da = '{$_SESSION['username']}', data_preparazione = datetime('now') WHERE id = $id");
    $message = "✅ Sacchetto pronto per il ritiro";
}

if(isset($_GET['prepara_k'])) {
    $id = intval($_GET['prepara_k']);
    $db->exec("UPDATE richieste_razione_k SET stato = 'pronto', preparato_da = '{$_SESSION['username']}', data_preparazione = datetime('now') WHERE id = $id");
    $message = "✅ Razione K pronta per il ritiro";
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['conferma_ritiro'])) {
    $tipo = $_POST['tipo_ritiro'];
    $id = intval($_POST['id_ritiro']);
    $conteggio = intval($_POST['conteggio']);
    
    if($tipo == 'sacchetto') {
        $richiesta = $db->querySingle("SELECT * FROM richieste_sacchetti WHERE id = $id", true);
        if($richiesta && $richiesta['stato'] == 'pronto') {
            if($conteggio == $richiesta['quantita']) {
                $db->exec("UPDATE richieste_sacchetti SET stato = 'ritirato', ritirato_da = '{$_SESSION['username']}', data_ritiro = datetime('now'), conteggio_ritiro = $conteggio WHERE id = $id");
                $db->exec("INSERT INTO prenotazioni (codice_fiscale, data_prenotazione, tipo_pasto, tipo_razione, stato, prenotato_da) VALUES ('{$richiesta['codice_fiscale']}', '{$richiesta['data_richiesta']}', '{$richiesta['tipo_pasto']}', 'sacchetto', 'consumato', 'mensa')");
                $message = "✅ Ritiro sacchetto confermato";
            } else {
                $error = "⚠️ Conteggio errato! Attesi: {$richiesta['quantita']}, Inseriti: $conteggio";
            }
        }
    } else if($tipo == 'razione_k') {
        $richiesta = $db->querySingle("SELECT * FROM richieste_razione_k WHERE id = $id", true);
        if($richiesta && $richiesta['stato'] == 'pronto') {
            if($conteggio == 3) {
                $db->exec("UPDATE richieste_razione_k SET stato = 'ritirato', ritirato_da = '{$_SESSION['username']}', data_ritiro = datetime('now'), conteggio_ritiro = $conteggio WHERE id = $id");
                foreach(['colazione', 'pranzo', 'cena'] as $pasto) {
                    $db->exec("INSERT INTO prenotazioni (codice_fiscale, data_prenotazione, tipo_pasto, tipo_razione, stato, prenotato_da) VALUES ('{$richiesta['codice_fiscale']}', '{$richiesta['data_richiesta']}', '$pasto', 'razione_k', 'consumato', 'mensa')");
                }
                $message = "✅ Ritiro Razione K confermato";
            } else {
                $error = "⚠️ Conteggio errato! La Razione K include 3 pasti. Inseriti: $conteggio";
            }
        }
    }
}

// ============================================
// AGGIORNA ORARI
// ============================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aggiorna_orari'])) {
    $id = intval($_POST['orario_id']);
    $ora_inizio = $_POST['ora_inizio'];
    $ora_fine = $_POST['ora_fine'];
    $db->exec("UPDATE config_orari SET ora_inizio = '$ora_inizio', ora_fine = '$ora_fine' WHERE id = $id");
    $message = "✅ Orari aggiornati";
}

// ============================================
// VERIFICA VISIBILITÀ TARIFFE
// ============================================
$mensa_vede_tariffe = $db->querySingle("SELECT valore FROM config_visibilita WHERE chiave = 'mensa_vede_tariffe'") == '1';

// ============================================
// DATI PER DASHBOARD
// ============================================
$consumazioni_colazione = $db->query("SELECT COUNT(*) as tot FROM consumazioni WHERE data_consumazione = '$oggi' AND tipo_pasto = 'colazione'")->fetchArray(SQLITE3_ASSOC)['tot'];
$consumazioni_pranzo = $db->query("SELECT COUNT(*) as tot FROM consumazioni WHERE data_consumazione = '$oggi' AND tipo_pasto = 'pranzo'")->fetchArray(SQLITE3_ASSOC)['tot'];
$consumazioni_cena = $db->query("SELECT COUNT(*) as tot FROM consumazioni WHERE data_consumazione = '$oggi' AND tipo_pasto = 'cena'")->fetchArray(SQLITE3_ASSOC)['tot'];

$prenotazioni_colazione = $db->query("SELECT COUNT(*) as tot FROM prenotazioni WHERE data_prenotazione = '$oggi' AND tipo_pasto = 'colazione' AND stato = 'prenotato'")->fetchArray(SQLITE3_ASSOC)['tot'];
$prenotazioni_pranzo = $db->query("SELECT COUNT(*) as tot FROM prenotazioni WHERE data_prenotazione = '$oggi' AND tipo_pasto = 'pranzo' AND stato = 'prenotato'")->fetchArray(SQLITE3_ASSOC)['tot'];
$prenotazioni_cena = $db->query("SELECT COUNT(*) as tot FROM prenotazioni WHERE data_prenotazione = '$oggi' AND tipo_pasto = 'cena' AND stato = 'prenotato'")->fetchArray(SQLITE3_ASSOC)['tot'];

$stats = getStatisticheProduzione($db, $oggi);
$orari = $db->query("SELECT * FROM config_orari");

$sacchetti_da_preparare = $db->query("SELECT rs.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_sacchetti rs JOIN personale p ON rs.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rs.stato = 'validato' ORDER BY rs.data_richiesta");
$k_da_preparare = $db->query("SELECT rk.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_razione_k rk JOIN personale p ON rk.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rk.stato = 'validato' ORDER BY rk.data_richiesta");
$sacchetti_pronti = $db->query("SELECT rs.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_sacchetti rs JOIN personale p ON rs.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rs.stato = 'pronto' ORDER BY rs.data_richiesta");
$k_pronte = $db->query("SELECT rk.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_razione_k rk JOIN personale p ON rk.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rk.stato = 'pronto' ORDER BY rk.data_richiesta");

$colazione_chiusa = $db->querySingle("SELECT chiuso FROM chiusura_turni WHERE data_riferimento = '$oggi' AND turno = 'colazione'");
$pranzo_chiuso = $db->querySingle("SELECT chiuso FROM chiusura_turni WHERE data_riferimento = '$oggi' AND turno = 'pranzo'");
$cena_chiusa = $db->querySingle("SELECT chiuso FROM chiusura_turni WHERE data_riferimento = '$oggi' AND turno = 'cena'");
$giornata_chiusa = $db->querySingle("SELECT chiuso FROM chiusura_turni WHERE data_riferimento = '$oggi' AND turno = 'giornata'");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensa - Piemonte Cavalleria</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar-item:hover { background: #8B0000; color: white; transform: translateX(5px); transition: all 0.3s; }
        .stat-card { transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-3px); }
        .progress-bar { height: 8px; border-radius: 4px; transition: width 0.5s ease; }
        .toggle-switch { position: relative; display: inline-block; width: 50px; height: 24px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .toggle-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px; }
        .toggle-slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .toggle-slider { background-color: #8B0000; }
        input:checked + .toggle-slider:before { transform: translateX(26px); }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <aside class="w-72 bg-white shadow-xl">
            <div class="p-6 border-b"><div class="flex items-center gap-3"><div class="text-3xl">🍽️</div><div><h2 class="font-bold text-lg text-[#8B0000]">Piemonte Cavalleria</h2><p class="text-xs text-gray-500">Area Mensa</p></div></div></div>
            <div class="p-4">
                <div class="mb-6 p-3 bg-gray-50 rounded-lg">
                    <p class="font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <p class="text-xs text-[#8B0000] mt-1">Ruolo: MENSA</p>
                    <p class="text-xs text-gray-500 mt-1">IP: <?php echo getClientIp(); ?> | Ora: <?php echo date('H:i:s'); ?></p>
                </div>
                <nav class="space-y-2">
                    <a href="mensa.php?tab=dashboard" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='dashboard'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">📊 Dashboard Live</a>
                    <a href="mensa.php?tab=previsioni" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='previsioni'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">📅 Previsioni</a>
                    <a href="mensa.php?tab=preparazione" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='preparazione'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">🍽️ Preparazione</a>
                    <a href="mensa.php?tab=ritiri" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='ritiri'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">🎒 Conferma Ritiri</a>
                    <a href="mensa.php?tab=orari" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='orari'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">⏰ Orari</a>
                    <?php if($mensa_vede_tariffe): ?>
                    <a href="mensa.php?tab=prezzi" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='prezzi'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">💰 Prezzi Razioni</a>
                    <?php endif; ?>
                    <a href="reports/report_giornaliero.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700">📄 Report Giornaliero</a>
                    <a href="reports/report_mensile.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700">📅 Report Mensile</a>
                    <a href="reports/report_contabile_economico.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700">💰 Documento Contabile</a>
                    <a href="logout.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-red-600 hover:text-white mt-4 border-t pt-4">🚪 Logout</a>
                </nav>
            </div>
        </aside>
        
        <main class="flex-1 p-8">
            <?php if($message): ?><div class="mb-4 p-3 bg-green-100 border-l-4 border-green-600 text-green-700 rounded"><?php echo $message; ?></div><?php endif; ?>
            <?php if($error): ?><div class="mb-4 p-3 bg-red-100 border-l-4 border-red-600 text-red-700 rounded"><?php echo $error; ?></div><?php endif; ?>
            
            <!-- DASHBOARD LIVE -->
            <?php if($tab == 'dashboard'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">📊 Dashboard Live Consumazioni</h1>
            
            <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
                <div class="flex items-center justify-between flex-wrap gap-4">
                    <div class="flex items-center gap-4">
                        <span class="font-semibold">🔄 Aggiornamento automatico:</span>
                        <label class="toggle-switch"><input type="checkbox" id="autoReloadToggle" checked><span class="toggle-slider"></span></label>
                        <span id="reloadStatus" class="text-sm text-green-600">Attivo</span>
                    </div>
                    <div class="auto-reload text-right">
                        <span class="inline-block w-2 h-2 bg-green-500 rounded-full animate-pulse mr-1"></span>
                        <span>Prossimo aggiornamento tra <span id="countdown" class="reload-countdown">30</span> secondi</span>
                        <button onclick="resetTimer()" class="ml-2 text-blue-600 text-xs underline">Reset</button>
                    </div>
                </div>
            </div>
            
            <!-- Sezione Chiusura Turni -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <h2 class="text-xl font-bold text-[#8B0000] mb-4">🔒 Chiusura Turni</h2>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-amber-50 p-3 rounded-lg text-center"><p class="font-semibold">☕ Colazione</p><p class="text-sm mb-2">06:30 - 07:30</p><?php if($colazione_chiusa == 1): ?><span class="text-green-600">✅ Chiuso</span><?php else: ?><a href="?chiudi_turno=colazione&tab=dashboard" class="bg-amber-600 text-white px-3 py-1 rounded text-sm" onclick="return confirm('Confermare chiusura?')">🔒 Chiudi Turno</a><?php endif; ?></div>
                    <div class="bg-red-50 p-3 rounded-lg text-center"><p class="font-semibold">🍝 Pranzo</p><p class="text-sm mb-2">11:30 - 14:00</p><?php if($pranzo_chiuso == 1): ?><span class="text-green-600">✅ Chiuso</span><?php else: ?><a href="?chiudi_turno=pranzo&tab=dashboard" class="bg-red-600 text-white px-3 py-1 rounded text-sm" onclick="return confirm('Confermare chiusura?')">🔒 Chiudi Turno</a><?php endif; ?></div>
                    <div class="bg-blue-50 p-3 rounded-lg text-center"><p class="font-semibold">🍲 Cena</p><p class="text-sm mb-2">18:30 - 20:00</p><?php if($cena_chiusa == 1): ?><span class="text-green-600">✅ Chiuso</span><?php else: ?><a href="?chiudi_turno=cena&tab=dashboard" class="bg-blue-600 text-white px-3 py-1 rounded text-sm" onclick="return confirm('Confermare chiusura?')">🔒 Chiudi Turno</a><?php endif; ?></div>
                    <div class="bg-gray-700 p-3 rounded-lg text-center text-white"><p class="font-semibold">📅 Chiusura Giornata</p><p class="text-sm mb-2">Report finale</p><?php if($giornata_chiusa == 1): ?><span class="text-green-300">✅ Chiusa</span><a href="reports/report_contabile_economico.php?start_date=<?php echo $oggi; ?>&end_date=<?php echo $oggi; ?>" class="bg-white text-gray-700 px-2 py-1 rounded text-xs ml-2">📄 Report</a><?php else: ?><a href="?chiudi_turno=giornata&tab=dashboard" class="bg-gray-500 text-white px-3 py-1 rounded text-sm" onclick="return confirm('Chiusura giornata?')">🔒 Chiudi Giornata</a><?php endif; ?></div>
                </div>
            </div>
            
            <!-- Card riepilogo -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-xl p-4 shadow-lg text-center"><p class="text-gray-500 text-sm">📅 Totale Prenotati</p><p class="text-2xl font-bold text-blue-600"><?php echo $prenotazioni_colazione + $prenotazioni_pranzo + $prenotazioni_cena; ?></p></div>
                <div class="bg-white rounded-xl p-4 shadow-lg text-center"><p class="text-gray-500 text-sm">✅ Totale Consumati</p><p class="text-2xl font-bold text-green-600"><?php echo $consumazioni_colazione + $consumazioni_pranzo + $consumazioni_cena; ?></p></div>
                <div class="bg-white rounded-xl p-4 shadow-lg text-center"><p class="text-gray-500 text-sm">⏳ Ancora da Servire</p><p class="text-2xl font-bold text-orange-600"><?php echo ($prenotazioni_colazione + $prenotazioni_pranzo + $prenotazioni_cena) - ($consumazioni_colazione + $consumazioni_pranzo + $consumazioni_cena); ?></p></div>
                <div class="bg-white rounded-xl p-4 shadow-lg text-center"><p class="text-gray-500 text-sm">📊 Percentuale</p><p class="text-2xl font-bold text-[#8B0000]"><?php echo ($prenotazioni_colazione + $prenotazioni_pranzo + $prenotazioni_cena) > 0 ? round((($consumazioni_colazione + $consumazioni_pranzo + $consumazioni_cena) / ($prenotazioni_colazione + $prenotazioni_pranzo + $prenotazioni_cena)) * 100, 1) : 0; ?>%</p></div>
            </div>
            
            <!-- Consumazioni per turno -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden"><div class="bg-amber-600 text-white p-4 flex justify-between items-center"><h3 class="font-bold text-xl">☕ Colazione</h3><span class="text-2xl font-bold"><?php echo $prenotazioni_colazione > 0 ? round(($consumazioni_colazione / $prenotazioni_colazione) * 100, 1) : 0; ?>%</span></div>
                    <div class="p-4"><div class="mb-3"><div class="flex justify-between text-sm mb-1"><span>Prenotati: <strong><?php echo $prenotazioni_colazione; ?></strong></span><span>Consumati: <strong><?php echo $consumazioni_colazione; ?></strong></span></div><div class="w-full bg-gray-200 rounded-full h-2"><div class="progress-bar bg-amber-600 rounded-full" style="width: <?php echo $prenotazioni_colazione > 0 ? ($consumazioni_colazione / $prenotazioni_colazione) * 100 : 0; ?>%"></div></div></div>
                    <?php $orario = $db->querySingle("SELECT ora_inizio, ora_fine FROM config_orari WHERE tipo_pasto = 'colazione'", true); $inizio = $orario['ora_inizio'] ?? '06:30'; $fine = $orario['ora_fine'] ?? '07:30'; $stato = ($ora_corrente >= $inizio && $ora_corrente <= $fine) ? '🟢 IN CORSO' : (($ora_corrente < $inizio) ? '⏳ IN ATTESA' : '✅ TERMINATA'); ?>
                    <div class="mt-3 pt-2 border-t text-center text-sm"><span class="text-gray-500">Orario: <?php echo $inizio; ?> - <?php echo $fine; ?></span><span class="ml-2 font-semibold"><?php echo $stato; ?></span></div></div>
                </div>
                <div class="bg-white rounded-xl shadow-lg overflow-hidden"><div class="bg-red-700 text-white p-4"><h3 class="font-bold text-xl">🍝 Pranzo</h3><span class="text-2xl font-bold"><?php echo $prenotazioni_pranzo > 0 ? round(($consumazioni_pranzo / $prenotazioni_pranzo) * 100, 1) : 0; ?>%</span></div>
                    <div class="p-4"><div class="mb-3"><div class="flex justify-between text-sm mb-1"><span>Prenotati: <strong><?php echo $prenotazioni_pranzo; ?></strong></span><span>Consumati: <strong><?php echo $consumazioni_pranzo; ?></strong></span></div><div class="progress-bar bg-red-700 rounded-full" style="width: <?php echo $prenotazioni_pranzo > 0 ? ($consumazioni_pranzo / $prenotazioni_pranzo) * 100 : 0; ?>%"></div></div>
                    <?php $orario = $db->querySingle("SELECT ora_inizio, ora_fine FROM config_orari WHERE tipo_pasto = 'pranzo'", true); $inizio = $orario['ora_inizio'] ?? '11:30'; $fine = $orario['ora_fine'] ?? '14:00'; $stato = ($ora_corrente >= $inizio && $ora_corrente <= $fine) ? '🟢 IN CORSO' : (($ora_corrente < $inizio) ? '⏳ IN ATTESA' : '✅ TERMINATA'); ?>
                    <div class="mt-3 pt-2 border-t text-center text-sm"><span class="text-gray-500">Orario: <?php echo $inizio; ?> - <?php echo $fine; ?></span><span class="ml-2 font-semibold"><?php echo $stato; ?></span></div></div>
                </div>
                <div class="bg-white rounded-xl shadow-lg overflow-hidden"><div class="bg-blue-800 text-white p-4"><h3 class="font-bold text-xl">🍲 Cena</h3><span class="text-2xl font-bold"><?php echo $prenotazioni_cena > 0 ? round(($consumazioni_cena / $prenotazioni_cena) * 100, 1) : 0; ?>%</span></div>
                    <div class="p-4"><div class="mb-3"><div class="flex justify-between text-sm mb-1"><span>Prenotati: <strong><?php echo $prenotazioni_cena; ?></strong></span><span>Consumati: <strong><?php echo $consumazioni_cena; ?></strong></span></div><div class="progress-bar bg-blue-800 rounded-full" style="width: <?php echo $prenotazioni_cena > 0 ? ($consumazioni_cena / $prenotazioni_cena) * 100 : 0; ?>%"></div></div>
                    <?php $orario = $db->querySingle("SELECT ora_inizio, ora_fine FROM config_orari WHERE tipo_pasto = 'cena'", true); $inizio = $orario['ora_inizio'] ?? '18:30'; $fine = $orario['ora_fine'] ?? '20:00'; $stato = ($ora_corrente >= $inizio && $ora_corrente <= $fine) ? '🟢 IN CORSO' : (($ora_corrente < $inizio) ? '⏳ IN ATTESA' : '✅ TERMINATA'); ?>
                    <div class="mt-3 pt-2 border-t text-center text-sm"><span class="text-gray-500">Orario: <?php echo $inizio; ?> - <?php echo $fine; ?></span><span class="ml-2 font-semibold"><?php echo $stato; ?></span></div></div>
                </div>
            </div>
            
            <!-- PREVISIONI -->
            <?php elseif($tab == 'previsioni'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">📅 Previsioni Prenotazioni</h1>
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <div class="flex flex-wrap gap-4 items-center">
                    <label class="font-semibold">Data:</label>
                    <input type="date" id="dataPrevisione" value="<?php echo $oggi; ?>" class="border-2 rounded-lg p-2">
                    <button onclick="cambiaDataPrevisione()" class="bg-[#8B0000] text-white px-4 py-2 rounded-lg">Visualizza</button>
                    <div class="flex gap-2 ml-auto"><button onclick="cambiaDataPrevisioneOffset(-1)" class="bg-gray-200 px-4 py-2 rounded-lg">◀ Prec</button><button onclick="cambiaDataPrevisioneOffset(1)" class="bg-gray-200 px-4 py-2 rounded-lg">Succ ▶</button><button onclick="cambiaDataPrevisione('<?php echo date('Y-m-d'); ?>')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">📅 Oggi</button></div>
                </div>
            </div>
            <?php
            $data_previsione = $_GET['data_previsione'] ?? $oggi;
            $stats_previsione = getStatisticheProduzione($db, $data_previsione);
            $prenotazioni_previsione = $db->query("SELECT pr.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE pr.data_prenotazione = '$data_previsione' AND pr.stato = 'prenotato' ORDER BY p.cognome, pr.tipo_pasto");
            ?>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-xl p-4 shadow-lg text-center"><p class="text-gray-500 text-sm">☕ Colazione</p><p class="text-2xl font-bold text-amber-600"><?php echo $stats_previsione['colazione_normale'] + $stats_previsione['colazione_pesante']; ?></p></div>
                <div class="bg-white rounded-xl p-4 shadow-lg text-center"><p class="text-gray-500 text-sm">🍝 Pranzo</p><p class="text-2xl font-bold text-red-600"><?php echo $stats_previsione['pranzo_normale'] + $stats_previsione['pranzo_pesante']; ?></p></div>
                <div class="bg-white rounded-xl p-4 shadow-lg text-center"><p class="text-gray-500 text-sm">🍲 Cena</p><p class="text-2xl font-bold text-blue-600"><?php echo $stats_previsione['cena_normale'] + $stats_previsione['cena_pesante']; ?></p></div>
                <div class="bg-white rounded-xl p-4 shadow-lg text-center"><p class="text-gray-500 text-sm">🎒 Sacchetti</p><p class="text-2xl font-bold text-purple-600"><?php echo $stats_previsione['colazione_sacchetto'] + $stats_previsione['pranzo_sacchetto'] + $stats_previsione['cena_sacchetto']; ?></p></div>
            </div>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden"><h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📋 Dettaglio Prenotazioni</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>Cognome</th><th>Nome</th><th>Grado</th><th>Reparto</th><th>Pasto</th><th>Razione</th></tr></thead>
                <tbody><?php while($p = $prenotazioni_previsione->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-3"><?php echo htmlspecialchars($p['cognome']); ?></td><td class="p-3"><?php echo htmlspecialchars($p['nome']); ?></td><td class="p-3"><?php echo htmlspecialchars($p['grado']); ?></td><td class="p-3"><?php echo htmlspecialchars($p['uo_nome']??'-'); ?></td><td class="p-3"><?php echo $p['tipo_pasto']; ?></td><td class="p-3"><?php echo $p['tipo_razione']; ?></td></tr><?php endwhile; ?></tbody></table></div>
            </div>
            
            <!-- PREPARAZIONE -->
            <?php elseif($tab == 'preparazione'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">🍽️ Preparazione Richieste</h1>
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">🎒 Sacchetti da Preparare</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>Data</th><th>CF</th><th>Cognome</th><th>Nome</th><th>Grado</th><th>Reparto</th><th>Pasto</th><th>Azioni</th></tr></thead>
                <tbody><?php while($s = $sacchetti_da_preparare->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($s['data_richiesta'])); ?></td><td class="p-2 font-mono"><?php echo $s['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($s['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($s['nome']); ?></td><td class="p-2"><?php echo htmlspecialchars($s['grado']); ?></td><td class="p-2"><?php echo htmlspecialchars($s['uo_nome']??'-'); ?></td><td class="p-2"><?php echo $s['tipo_pasto']; ?></td><td class="p-2"><a href="?prepara_sacchetto=<?php echo $s['id']; ?>&tab=preparazione" class="bg-blue-600 text-white px-3 py-1 rounded text-sm">✅ Prepara</a></td></tr><?php endwhile; ?></tbody></table></div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6"><h2 class="text-xl font-bold text-[#8B0000] mb-4">📦 Razioni K da Preparare</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>Data</th><th>CF</th><th>Cognome</th><th>Nome</th><th>Grado</th><th>Reparto</th><th>Azioni</th></tr></thead>
                <tbody><?php while($k = $k_da_preparare->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($k['data_richiesta'])); ?></td><td class="p-2 font-mono"><?php echo $k['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($k['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($k['nome']); ?></td><td class="p-2"><?php echo htmlspecialchars($k['grado']); ?></td><td class="p-2"><?php echo htmlspecialchars($k['uo_nome']??'-'); ?></td><td class="p-2"><a href="?prepara_k=<?php echo $k['id']; ?>&tab=preparazione" class="bg-blue-600 text-white px-3 py-1 rounded text-sm">✅ Prepara</a></td></tr><?php endwhile; ?></tbody><tr></div>
            </div>
            
            <!-- RITIRI -->
            <?php elseif($tab == 'ritiri'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">🎒 Conferma Ritiro</h1>
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">Sacchetti Pronti</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>Data</th><th>CF</th><th>Cognome</th><th>Nome</th><th>Pasto</th><th>Conteggio</th><th>Azioni</th></tr></thead>
                <tbody><?php while($s = $sacchetti_pronti->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($s['data_richiesta'])); ?></td><td class="p-2 font-mono"><?php echo $s['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($s['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($s['nome']); ?></td><td class="p-2"><?php echo $s['tipo_pasto']; ?></td><td class="p-2"><form method="POST" class="flex gap-2"><input type="hidden" name="tipo_ritiro" value="sacchetto"><input type="hidden" name="id_ritiro" value="<?php echo $s['id']; ?>"><input type="number" name="conteggio" placeholder="Conteggio" class="border-2 rounded p-1 w-20" required><button type="submit" name="conferma_ritiro" class="bg-green-600 text-white px-3 py-1 rounded text-sm">Conferma</button></form></td></tr><?php endwhile; ?></tbody></table></div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6"><h2 class="text-xl font-bold text-[#8B0000] mb-4">Razioni K Pronti</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>Data</th><th>CF</th><th>Cognome</th><th>Nome</th><th>Conteggio</th><th>Azioni</th></tr></thead>
                <tbody><?php while($k = $k_pronte->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($k['data_richiesta'])); ?></td><td class="p-2 font-mono"><?php echo $k['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($k['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($k['nome']); ?></td><td class="p-2"><form method="POST" class="flex gap-2"><input type="hidden" name="tipo_ritiro" value="razione_k"><input type="hidden" name="id_ritiro" value="<?php echo $k['id']; ?>"><input type="number" name="conteggio" placeholder="Conteggio (3)" class="border-2 rounded p-1 w-20" required><button type="submit" name="conferma_ritiro" class="bg-green-600 text-white px-3 py-1 rounded text-sm">Conferma</button></form></td></tr><?php endwhile; ?></tbody></table></div>
            </div>
            
            <!-- ORARI -->
            <?php elseif($tab == 'orari'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">⏰ Configurazione Orari</h1>
            <div class="bg-white rounded-xl shadow-lg p-6"><table class="w-full"><thead class="bg-gray-50"><tr><th>Tipo Pasto</th><th>Ora Inizio</th><th>Ora Fine</th><th>Azioni</th></tr></thead>
            <tbody><?php while($o = $orari->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-3 font-semibold"><?php echo $o['tipo_pasto']; ?></td>>
            <td class="p-3"><form method="POST" class="flex gap-2"><input type="hidden" name="orario_id" value="<?php echo $o['id']; ?>"><input type="time" name="ora_inizio" value="<?php echo $o['ora_inizio']; ?>" class="border-2 rounded-lg p-2 w-28"><input type="time" name="ora_fine" value="<?php echo $o['ora_fine']; ?>" class="border-2 rounded-lg p-2 w-28"><button type="submit" name="aggiorna_orari" class="bg-[#8B0000] text-white px-4 py-2 rounded-lg">Salva</button></form></td>>
            <td class="p-3 text-gray-500"><?php echo $o['ora_inizio']; ?> - <?php echo $o['ora_fine']; ?></td></tr><?php endwhile; ?></tbody></table></div>
            
            <!-- PREZZI (solo se visibile) -->
            <?php elseif($tab == 'prezzi' && $mensa_vede_tariffe): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">💰 Prezzi Razioni</h1>
            <div class="bg-yellow-50 border-l-4 border-yellow-600 p-4 mb-6 rounded"><p class="text-yellow-800 text-sm">📌 Visualizzazione soltanto - Le modifiche sono consentite solo al Contante</p></div>
            <div class="bg-white rounded-xl shadow-lg p-6"><table class="w-full"><thead class="bg-gray-50"><tr><th>Tipo Razione</th><th>Descrizione</th><th>Prezzo Base (€)</th><th>Maggiorazione</th><th>Prezzo Finale (€)</th></tr></thead>
            <tbody><?php $prezzi = $db->query("SELECT * FROM config_prezzi"); while($p = $prezzi->fetchArray(SQLITE3_ASSOC)): $prezzo_finale = $p['prezzo_base'] * (1 + ($p['percentuale_maggiorazione'] ?? 0) / 100); ?><tr class="border-b"><td class="p-3 font-semibold"><?php echo ucfirst($p['tipo_razione']); ?></td><td class="p-3 text-gray-600"><?php echo htmlspecialchars($p['descrizione']); ?></td><td class="p-3"><?php echo number_format($p['prezzo_base'], 2, ',', ''); ?> €</td><td class="p-3"><?php echo ($p['percentuale_maggiorazione'] ?? 0) > 0 ? '+' . number_format($p['percentuale_maggiorazione'] ?? 0, 0) . '%' : '-'; ?></td><td class="p-3 font-bold text-[#8B0000]"><?php echo number_format($prezzo_finale, 2, ',', ''); ?> €</td></tr><?php endwhile; ?></tbody></table></div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Auto-reload
        let autoReloadEnabled = localStorage.getItem('autoReloadEnabled') !== 'false';
        let countdown = 30;
        let timer;
        const toggle = document.getElementById('autoReloadToggle');
        const reloadStatus = document.getElementById('reloadStatus');
        const countdownEl = document.getElementById('countdown');
        if(toggle) { toggle.checked = autoReloadEnabled; reloadStatus.textContent = autoReloadEnabled ? 'Attivo' : 'Disattivato'; reloadStatus.className = autoReloadEnabled ? 'text-sm text-green-600' : 'text-sm text-red-600'; }
        function startCountdown() { if(timer) clearInterval(timer); if(!autoReloadEnabled) return; countdown = 30; if(countdownEl) countdownEl.textContent = countdown; timer = setInterval(function() { if(!autoReloadEnabled) { clearInterval(timer); return; } countdown--; if(countdownEl) countdownEl.textContent = countdown; if(countdown <= 0) { clearInterval(timer); location.reload(); } }, 1000); }
        function resetTimer() { if(!autoReloadEnabled) return; clearInterval(timer); countdown = 30; if(countdownEl) countdownEl.textContent = countdown; startCountdown(); }
        if(toggle) { toggle.addEventListener('change', function() { autoReloadEnabled = this.checked; localStorage.setItem('autoReloadEnabled', autoReloadEnabled); reloadStatus.textContent = autoReloadEnabled ? 'Attivo' : 'Disattivato'; reloadStatus.className = autoReloadEnabled ? 'text-sm text-green-600' : 'text-sm text-red-600'; if(autoReloadEnabled) startCountdown(); else { if(timer) clearInterval(timer); if(countdownEl) countdownEl.textContent = '--'; } }); }
        <?php if($tab == 'dashboard') startCountdown(); ?>
        function cambiaDataPrevisione(data) { if(data) window.location.href = '?tab=previsioni&data_previsione=' + data; else window.location.href = '?tab=previsioni&data_previsione=' + document.getElementById('dataPrevisione').value; }
        function cambiaDataPrevisioneOffset(offset) { const d = new Date('<?php echo $oggi; ?>'); d.setDate(d.getDate() + offset); window.location.href = '?tab=previsioni&data_previsione=' + d.toISOString().split('T')[0]; }
    </script>
</body>
</html>
