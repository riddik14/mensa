<?php
require_once 'db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'contante'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');

// Verifica IP per Contante
//$client_ip = getClientIp();
//if(!isIpAllowed($client_ip, 'contante') && $_SESSION['ruolo'] != 'admin') {
  //  die("Accesso negato. Il tuo IP ($client_ip) non è autorizzato per l'accesso al Contante.");
//}

$message = '';
$error = '';
$oggi = date('Y-m-d');
$data_selezionata = $_GET['data'] ?? $oggi;
$tab = $_GET['tab'] ?? 'dashboard';

// ============================================
// FUNZIONI
// ============================================
function getStatisticheProduzioneContante($db, $data) {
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

// ============================================
// GESTIONE AZIONI
// ============================================

// Sblocco orario
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['sblocca_orario'])) {
    $data_sblocco = $_POST['data_sblocco'];
    $motivazione = $_POST['motivazione'] ?? '';
    $check = $db->querySingle("SELECT COUNT(*) FROM lock_prenotazioni WHERE data_riferimento = '$data_sblocco'");
    if($check > 0) {
        $db->exec("UPDATE lock_prenotazioni SET sbloccato = 1, operatore = '{$_SESSION['username']}', motivazione = '$motivazione' WHERE data_riferimento = '$data_sblocco'");
    } else {
        $db->exec("INSERT INTO lock_prenotazioni (data_riferimento, sbloccato, operatore, motivazione) VALUES ('$data_sblocco', 1, '{$_SESSION['username']}', '$motivazione')");
    }
    $message = "✅ Orario sbloccato per il $data_sblocco";
    logAudit($db, 'SBLOCCA_ORARIO', "Orario sbloccato per $data_sblocco");
}

// Blocco orario
if(isset($_GET['blocca_orario'])) {
    $data_blocco = $_GET['blocca_orario'];
    $db->exec("UPDATE lock_prenotazioni SET sbloccato = 0 WHERE data_riferimento = '$data_blocco'");
    $message = "🔒 Orario bloccato per il $data_blocco";
}

// Conferma mensa
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['conferma_mensa'])) {
    $data_conferma = $_POST['data_conferma'];
    $check = $db->querySingle("SELECT COUNT(*) FROM conferme_mensa WHERE data_riferimento = '$data_conferma'");
    if($check > 0) {
        $db->exec("UPDATE conferme_mensa SET confermato = 1, operatore = '{$_SESSION['username']}', timestamp_conferma = datetime('now') WHERE data_riferimento = '$data_conferma'");
    } else {
        $db->exec("INSERT INTO conferme_mensa (data_riferimento, confermato, operatore, timestamp_conferma) VALUES ('$data_conferma', 1, '{$_SESSION['username']}', datetime('now'))");
    }
    $message = "✅ Dati confermati per la mensa del $data_conferma. I prenotati possono ora consumare.";
    logAudit($db, 'CONFERMA_MENSA', "Dati confermati per $data_conferma");
}

// ============================================
// GESTIONE CODICI ABILITANTI
// ============================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aggiungi_codice'])) {
    $codice = strtoupper(trim($_POST['codice']));
    $descrizione = $_POST['descrizione'];
    $scadenza = $_POST['scadenza'] ?: null;
    
    $check = $db->querySingle("SELECT COUNT(*) FROM codici_abilitanti WHERE codice = '$codice'");
    if($check == 0) {
        $stmt = $db->prepare("INSERT INTO codici_abilitanti (codice, descrizione, scadenza, creato_da) VALUES (:cod, :desc, :scad, :op)");
        $stmt->bindValue(':cod', $codice, SQLITE3_TEXT);
        $stmt->bindValue(':desc', $descrizione, SQLITE3_TEXT);
        $stmt->bindValue(':scad', $scadenza, SQLITE3_TEXT);
        $stmt->bindValue(':op', $_SESSION['username'], SQLITE3_TEXT);
        $stmt->execute();
        $message = "✅ Codice $codice aggiunto con successo!";
        logAudit($db, 'AGGIUNGI_CODICE', "Aggiunto codice $codice");
    } else {
        $error = "❌ Codice già esistente!";
    }
}

if(isset($_GET['toggle_codice'])) {
    $id = intval($_GET['toggle_codice']);
    $db->exec("UPDATE codici_abilitanti SET attivo = CASE WHEN attivo = 1 THEN 0 ELSE 1 END WHERE id = $id");
    $message = "✅ Stato codice modificato";
    logAudit($db, 'TOGGLE_CODICE', "Toggle codice ID $id");
}

if(isset($_GET['elimina_codice'])) {
    $id = intval($_GET['elimina_codice']);
    $db->exec("DELETE FROM codici_abilitanti WHERE id = $id");
    $message = "✅ Codice eliminato";
    logAudit($db, 'ELIMINA_CODICE', "Eliminato codice ID $id");
}

// ============================================
// GESTIONE INTESTAZIONE REPORT
// ============================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['salva_intestazione'])) {
    $campi = [
        'ente_titolo', 'ente_indirizzo', 'ente_civico', 'ente_cap_citta',
        'ente_telefono', 'ente_email', 'carica_responsabile_mensa', 'nome_responsabile_mensa',
        'carica_commissario', 'nome_commissario', 'carica_contabile', 'nome_contabile',
        'luogo_emissione', 'firma_mensa', 'firma_commissario', 'firma_contabile'
    ];
    foreach($campi as $campo) {
        if(isset($_POST[$campo])) {
            $db->exec("UPDATE config_intestazione SET valore = '{$_POST[$campo]}', updated_at = datetime('now') WHERE chiave = '$campo'");
        }
    }
    $message = "✅ Intestazioni aggiornate con successo!";
    logAudit($db, 'AGGIORNA_INTESTAZIONE', "Intestazioni aggiornate");
}

// ============================================
// GESTIONE TOGGLE TARIFFE MENSA
// ============================================
if(isset($_GET['toggle_tariffe_mensa'])) {
    $nuovo_valore = $_GET['toggle_tariffe_mensa'];
    $db->exec("UPDATE config_visibilita SET valore = '$nuovo_valore', updated_at = datetime('now') WHERE chiave = 'mensa_vede_tariffe'");
    $message = $nuovo_valore == '1' ? "✅ Menu Tariffe VISIBILE per la mensa" : "✅ Menu Tariffe NASCOSTO per la mensa";
}

// ============================================
// GESTIONE AGGIORNA TARIFFE
// ============================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aggiorna_tariffe'])) {
    $tipi = $_POST['tipo_razione'];
    $prezzi_base = $_POST['prezzo_base'];
    $percentuali = $_POST['percentuale'];
    for($i = 0; $i < count($tipi); $i++) {
        $tipo = $tipi[$i];
        $prezzo = floatval(str_replace(',', '.', $prezzi_base[$i]));
        $perc = floatval($percentuali[$i]);
        $db->exec("UPDATE config_prezzi SET prezzo_base = $prezzo, percentuale_maggiorazione = $perc, updated_at = datetime('now'), updated_by = '{$_SESSION['username']}' WHERE tipo_razione = '$tipo'");
    }
    $message = "✅ Tariffe aggiornate con successo!";
}

// ============================================
// GESTIONE OVERRIDE
// ============================================
if(isset($_GET['attiva_override'])) {
    $cf = $_GET['attiva_override'];
    $oggi_date = date('Y-m-d');
    $data_fine = date('Y-m-d', strtotime('+30 days'));
    $exists = $db->querySingle("SELECT COUNT(*) FROM override_qr WHERE codice_fiscale = '$cf' AND attivo = 1 AND data_fine >= '$oggi_date'");
    if($exists == 0) {
        $stmt = $db->prepare("INSERT INTO override_qr (codice_fiscale, data_inizio, data_fine, motivazione, operatore) VALUES (:cf, :start, :end, 'Override sacchetto', :op)");
        $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
        $stmt->bindValue(':start', $oggi_date, SQLITE3_TEXT);
        $stmt->bindValue(':end', $data_fine, SQLITE3_TEXT);
        $stmt->bindValue(':op', $_SESSION['username'], SQLITE3_TEXT);
        $stmt->execute();
        $message = "✅ Override attivato";
    } else {
        $message = "⚠️ Override già attivo";
    }
}

if(isset($_GET['disabilita_override'])) {
    $cf = $_GET['disabilita_override'];
    $db->exec("UPDATE override_qr SET attivo = 0 WHERE codice_fiscale = '$cf' AND attivo = 1");
    $message = "✅ Override disattivato";
}

// ============================================
// GESTIONE ANAGRAFICA
// ============================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['inserisci_personale'])) {
    $cf = strtoupper(trim($_POST['codice_fiscale']));
    $check = $db->querySingle("SELECT COUNT(*) FROM personale WHERE codice_fiscale = '$cf'");
    if($check == 0) {
        $stmt = $db->prepare("INSERT INTO personale (cognome, nome, codice_fiscale, grado, categoria, uo_id) VALUES (:cog, :nom, :cf, :grad, :cat, :uo)");
        $stmt->bindValue(':cog', $_POST['cognome'], SQLITE3_TEXT);
        $stmt->bindValue(':nom', $_POST['nome'], SQLITE3_TEXT);
        $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
        $stmt->bindValue(':grad', $_POST['grado'], SQLITE3_TEXT);
        $stmt->bindValue(':cat', $_POST['categoria'], SQLITE3_TEXT);
        $stmt->bindValue(':uo', intval($_POST['uo_id']), SQLITE3_INTEGER);
        if($stmt->execute()) {
            $message = "✅ Personale inserito con successo!";
            logAudit($db, 'INSERIMENTO_PERSONALE', "Inserito $cf");
        } else {
            $error = "Errore durante l'inserimento";
        }
    } else {
        $error = "❌ Codice fiscale già esistente!";
    }
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['sposta_personale'])) {
    $cf = $_POST['codice_fiscale_sposta'];
    $nuovo_uo = intval($_POST['nuova_uo']);
    $db->exec("UPDATE personale SET uo_id = $nuovo_uo WHERE codice_fiscale = '$cf'");
    $message = "✅ Personale spostato con successo!";
    logAudit($db, 'SPOSTAMENTO_PERSONALE', "$cf spostato");
}

if(isset($_GET['disabilita_personale'])) {
    $cf = $_GET['disabilita_personale'];
    if(haPrenotazioniAttive($db, $cf)) {
        $error = "❌ Impossibile disattivare: il personale ha prenotazioni attive";
    } else {
        $db->exec("UPDATE personale SET attivo = 0 WHERE codice_fiscale = '$cf'");
        $message = "✅ Personale disattivato";
    }
}

// ============================================
// GESTIONE ESTERNI
// ============================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['inserisci_esterno'])) {
    $cf = strtoupper(trim($_POST['codice_fiscale_est']));
    $check = $db->querySingle("SELECT COUNT(*) FROM personale_esterno WHERE codice_fiscale = '$cf'");
    if($check == 0) {
        $stmt = $db->prepare("INSERT INTO personale_esterno (cognome, nome, codice_fiscale, reparto, ente, motivo, data_inizio, data_fine) VALUES (:cog, :nom, :cf, :rep, :ente, :mot, :start, :end)");
        $stmt->bindValue(':cog', $_POST['cognome_est'], SQLITE3_TEXT);
        $stmt->bindValue(':nom', $_POST['nome_est'], SQLITE3_TEXT);
        $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
        $stmt->bindValue(':rep', $_POST['reparto_est'], SQLITE3_TEXT);
        $stmt->bindValue(':ente', $_POST['ente_est'], SQLITE3_TEXT);
        $stmt->bindValue(':mot', $_POST['motivo_est'], SQLITE3_TEXT);
        $stmt->bindValue(':start', $_POST['data_inizio_est'], SQLITE3_TEXT);
        $stmt->bindValue(':end', $_POST['data_fine_est'], SQLITE3_TEXT);
        if($stmt->execute()) {
            $message = "✅ Personale esterno inserito con successo!";
            logAudit($db, 'INSERIMENTO_ESTERNO', "Inserito esterno $cf");
        } else {
            $error = "Errore durante l'inserimento";
        }
    } else {
        $error = "❌ Codice fiscale già esistente!";
    }
}

if(isset($_GET['disabilita_esterno'])) {
    $cf = $_GET['disabilita_esterno'];
    $db->exec("UPDATE personale_esterno SET attivo = 0 WHERE codice_fiscale = '$cf'");
    $message = "✅ Personale esterno disattivato";
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['prenota_esterno'])) {
    $cf_list = isset($_POST['cf_esterno_prenota']) ? $_POST['cf_esterno_prenota'] : [];
    $data = $_POST['data_prenotazione_est'];
    $tipo_pasto = $_POST['tipo_pasto_est'];
    $tipo_razione = $_POST['tipo_razione_est'];
    
    $inseriti = 0;
    foreach($cf_list as $cf) {
        $esterno_check = $db->querySingle("SELECT COUNT(*) FROM personale_esterno WHERE codice_fiscale = '$cf' AND attivo = 1");
        if($esterno_check > 0) {
            $personale_check = $db->querySingle("SELECT COUNT(*) FROM personale WHERE codice_fiscale = '$cf'");
            if($personale_check == 0) {
                $esterno = $db->querySingle("SELECT * FROM personale_esterno WHERE codice_fiscale = '$cf'", true);
                $db->exec("INSERT INTO personale (cognome, nome, codice_fiscale, grado, categoria, uo_id) VALUES ('{$esterno['cognome']}', '{$esterno['nome']}', '$cf', 'Esterno', 'Esterno', 1)");
            }
            try {
                $stmt = $db->prepare("INSERT INTO prenotazioni (codice_fiscale, data_prenotazione, tipo_pasto, tipo_razione, prenotato_da) VALUES (:cf, :data, :tipo, :razione, 'contante')");
                $stmt->bindValue(':cf', $cf, SQLITE3_TEXT);
                $stmt->bindValue(':data', $data, SQLITE3_TEXT);
                $stmt->bindValue(':tipo', $tipo_pasto, SQLITE3_TEXT);
                $stmt->bindValue(':razione', $tipo_razione, SQLITE3_TEXT);
                $stmt->execute();
                $inseriti++;
            } catch(Exception $e) {}
        }
    }
    if($inseriti > 0) $message = "✅ $inseriti prenotazioni effettuate";
    else $error = "❌ Nessuna prenotazione effettuata";
}

// ============================================
// BLOCCO ANAGRAFICA SEGRETERIA
// ============================================
if(isset($_GET['blocca_anagrafica_segreteria'])) {
    $nuovo_valore = $_GET['blocca_anagrafica_segreteria'];
    $db->exec("UPDATE config_sistema SET valore = '$nuovo_valore', updated_at = datetime('now') WHERE chiave = 'blocco_inserimento_anagrafica_segreteria'");
    $message = $nuovo_valore == '1' ? "✅ Inserimento anagrafica BLOCCATO per la segreteria" : "✅ Inserimento anagrafica LIBERO per la segreteria";
    logAudit($db, 'CONFIG_ANAGRAFICA', "Blocco anagrafica segreteria = $nuovo_valore");
}

// ============================================
// DATI PER VISTE
// ============================================
$stats = getStatisticheProduzioneContante($db, $data_selezionata);
$conferma_status = $db->querySingle("SELECT confermato FROM conferme_mensa WHERE data_riferimento = '$data_selezionata'");
$lock_status = $db->querySingle("SELECT sbloccato FROM lock_prenotazioni WHERE data_riferimento = '$data_selezionata'");
$blocco_anagrafica = $db->querySingle("SELECT valore FROM config_sistema WHERE chiave = 'blocco_inserimento_anagrafica_segreteria'") == '1';
$mensa_vede_tariffe = $db->querySingle("SELECT valore FROM config_visibilita WHERE chiave = 'mensa_vede_tariffe'") == '1';

$unita = getAllUnitaOrganizzative($db);
$personale = $db->query("SELECT p.*, u.nome as uo_nome FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.attivo = 1 ORDER BY p.cognome");
$personale_esterno = $db->query("SELECT * FROM personale_esterno WHERE attivo = 1 ORDER BY cognome");

// Persone con sacchetti per override
$persone_con_sacchetti = $db->query("
    SELECT DISTINCT p.codice_fiscale, p.cognome, p.nome, p.grado, u.nome as uo_nome,
           (SELECT COUNT(*) FROM override_qr WHERE codice_fiscale = p.codice_fiscale AND attivo = 1 AND data_fine >= date('now')) as has_override
    FROM prenotazioni pr
    JOIN personale p ON pr.codice_fiscale = p.codice_fiscale
    LEFT JOIN unita_organizzative u ON p.uo_id = u.id
    WHERE pr.tipo_razione = 'sacchetto' AND pr.stato = 'prenotato' AND pr.data_prenotazione >= date('now')
    GROUP BY p.codice_fiscale
    ORDER BY p.cognome
");

// Statistiche consumazioni senza prenotazione
$consumi_sp_totali = $db->querySingle("SELECT COUNT(*) FROM consumazioni_senza_prenotazione");
$consumi_sp_oggi = $db->querySingle("SELECT COUNT(*) FROM consumazioni_senza_prenotazione WHERE data_consumazione = '$oggi'");
$consumi_sp_per_pasto = $db->query("
    SELECT tipo_pasto, COUNT(*) as totale 
    FROM consumazioni_senza_prenotazione 
    WHERE data_consumazione = '$oggi' 
    GROUP BY tipo_pasto
");

// Lista consumazioni SP per dettaglio
$consumi_sp_dettaglio = $db->query("
    SELECT csp.*, p.cognome, p.nome 
    FROM consumazioni_senza_prenotazione csp
    JOIN personale p ON csp.codice_fiscale = p.codice_fiscale
    ORDER BY csp.data_consumazione DESC, csp.ora_consumazione DESC
    LIMIT 100
");

// Codici abilitanti
$codici = $db->query("SELECT * FROM codici_abilitanti ORDER BY created_at DESC");

// Intestazioni
$intestazioni = [];
$intestazioni_db = $db->query("SELECT * FROM config_intestazione");
while($row = $intestazioni_db->fetchArray(SQLITE3_ASSOC)) {
    $intestazioni[$row['chiave']] = $row['valore'];
}

// Tariffe
$prezzi = $db->query("SELECT * FROM config_prezzi");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contante - Piemonte Cavalleria</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .sidebar-item:hover { background: #8B0000; color: white; transform: translateX(5px); transition: all 0.3s; }
        .checkbox-group { max-height: 300px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; }
        .checkbox-item { padding: 8px; border-bottom: 1px solid #f0f0f0; }
        .checkbox-item:hover { background: #f9f9f9; }
        iframe { border: none; width: 100%; height: 600px; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <aside class="w-72 bg-white shadow-xl">
            <div class="p-6 border-b"><div class="flex items-center gap-3"><div class="text-3xl">💰</div><div><h2 class="font-bold text-lg text-[#8B0000]">Piemonte Cavalleria</h2><p class="text-xs text-gray-500">Area Contante</p></div></div></div>
            <div class="p-4">
                <div class="mb-6 p-3 bg-gray-50 rounded-lg">
                    <p class="font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <p class="text-xs text-[#8B0000] mt-1">Ruolo: CONTANTE</p>
                    <p class="text-xs text-gray-500 mt-1">IP: <?php echo getClientIp(); ?></p>
                </div>
<nav class="space-y-2">
    <a href="contante.php?tab=dashboard" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='dashboard'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">
        📊 Dashboard
    </a>
    <a href="contante.php?tab=anagrafica" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='anagrafica'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">
        👥 Anagrafica
    </a>
    <a href="contante.php?tab=esterni" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='esterni'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">
        🔸 Esterni
    </a>
    
    <!-- MENU CONFIGURAZIONE -->
    <div class="mt-2 pt-2 border-t">
        <p class="text-xs text-gray-400 px-3 mb-1">⚙️ CONFIGURAZIONE</p>
        <a href="contante.php?tab=override" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='override'?'bg-[#8B0000] text-white':'text-gray-700'; ?> ml-3">
            🎒 Override QR
        </a>
        <a href="contante.php?tab=tariffe" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='tariffe'?'bg-[#8B0000] text-white':'text-gray-700'; ?> ml-3">
            💰 Tariffe Razioni
        </a>
        <a href="contante.php?tab=gestione_codici" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='gestione_codici'?'bg-[#8B0000] text-white':'text-gray-700'; ?> ml-3">
            🔑 Codici Abilitanti
        </a>
        <a href="contante.php?tab=intestazione" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='intestazione'?'bg-[#8B0000] text-white':'text-gray-700'; ?> ml-3">
            📄 Intestazione Report
        </a>
        <a href="contante.php?tab=visibilita" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='visibilita'?'bg-[#8B0000] text-white':'text-gray-700'; ?> ml-3">
            👁️ Visibilità Menu Mensa
        </a>
    </div>
    
    <!-- SEZIONE CONSUMAZIONI SP -->
    <a href="contante.php?tab=consumazioni_sp" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='consumazioni_sp'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">
        📋 Consumazioni SP
    </a>
    
    <!-- SEZIONE REPORT -->
    <div class="mt-2 pt-2 border-t">
        <p class="text-xs text-gray-400 px-3 mb-1">📊 REPORT</p>
        <a href="reports/report_numerico_giornaliero.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition ml-3">
            📊 Report Numerico Giornaliero
        </a>
        <a href="reports/report_numerico_mensile.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition ml-3">
            📅 Report Numerico Mensile
        </a>
        <a href="reports/report_contabile_economico.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition ml-3">
            💰 Documento Contabile
        </a>
    </div>
    
    <!-- SEZIONE ALTRO -->
    <a href="reports/stampa_qrcode_contante.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition">
        🖨️ Stampa QR Code
    </a>
    <a href="logout.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-red-600 hover:text-white transition mt-4 border-t pt-4">
        🚪 Logout
    </a>
</nav>
            </div>
        </aside>
        
        <main class="flex-1 p-8">
            <?php if($message): ?><div class="mb-4 p-3 bg-green-100 border-l-4 border-green-600 text-green-700 rounded"><?php echo $message; ?></div><?php endif; ?>
            <?php if($error): ?><div class="mb-4 p-3 bg-red-100 border-l-4 border-red-600 text-red-700 rounded"><?php echo $error; ?></div><?php endif; ?>
            
            <!-- DASHBOARD -->
            <?php if($tab == 'dashboard'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">💰 Dashboard</h1>
            
            <!-- Selettore data -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <div class="flex flex-wrap gap-4 items-center justify-between">
                    <div class="flex gap-4 items-center">
                        <label class="font-semibold">Data:</label>
                        <input type="date" id="dataSelector" value="<?php echo $data_selezionata; ?>" class="border-2 rounded-lg p-2">
                        <button onclick="cambiaData()" class="bg-[#8B0000] text-white px-4 py-2 rounded-lg">Visualizza</button>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="cambiaDataOffset(-1)" class="bg-gray-200 px-4 py-2 rounded-lg">◀ Prec</button>
                        <button onclick="cambiaDataOffset(1)" class="bg-gray-200 px-4 py-2 rounded-lg">Succ ▶</button>
                        <button onclick="cambiaData('<?php echo date('Y-m-d'); ?>')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">📅 Oggi</button>
                    </div>
                </div>
            </div>
            
            <!-- Card statistiche -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-xl p-4 shadow"><h3 class="font-bold text-[#8B0000]">☕ Colazione</h3><p>Normale: <?php echo $stats['colazione_normale']; ?></p><p>Pesante: <?php echo $stats['colazione_pesante']; ?></p><p>Sacchetto: <?php echo $stats['colazione_sacchetto']; ?></p></div>
                <div class="bg-white rounded-xl p-4 shadow"><h3 class="font-bold text-[#8B0000]">🍝 Pranzo</h3><p>Normale: <?php echo $stats['pranzo_normale']; ?></p><p>Pesante: <?php echo $stats['pranzo_pesante']; ?></p><p>Sacchetto: <?php echo $stats['pranzo_sacchetto']; ?></p></div>
                <div class="bg-white rounded-xl p-4 shadow"><h3 class="font-bold text-[#8B0000]">🍲 Cena</h3><p>Normale: <?php echo $stats['cena_normale']; ?></p><p>Pesante: <?php echo $stats['cena_pesante']; ?></p><p>Sacchetto: <?php echo $stats['cena_sacchetto']; ?></p></div>
            </div>
            
            <!-- Consumazioni SP di oggi -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-xl p-4 shadow text-center border-l-4 border-orange-500">
                    <p class="text-gray-500 text-sm">⚠️ Consumazioni SP Totali</p>
                    <p class="text-2xl font-bold text-orange-600"><?php echo $consumi_sp_totali; ?></p>
                </div>
                <div class="bg-white rounded-xl p-4 shadow text-center border-l-4 border-orange-500">
                    <p class="text-gray-500 text-sm">📅 Consumazioni SP Oggi</p>
                    <p class="text-2xl font-bold text-orange-600"><?php echo $consumi_sp_oggi; ?></p>
                </div>
                <div class="bg-white rounded-xl p-4 shadow text-center border-l-4 border-orange-500">
                    <p class="text-gray-500 text-sm">🍽️ Per pasto</p>
                    <div class="flex justify-center gap-3 mt-1">
                        <?php 
                        $col_sp = 0; $pranzo_sp = 0; $cena_sp = 0;
                        while($row = $consumi_sp_per_pasto->fetchArray(SQLITE3_ASSOC)) {
                            if($row['tipo_pasto'] == 'colazione') $col_sp = $row['totale'];
                            if($row['tipo_pasto'] == 'pranzo') $pranzo_sp = $row['totale'];
                            if($row['tipo_pasto'] == 'cena') $cena_sp = $row['totale'];
                        }
                        ?>
                        <span class="text-xs">☕ <?php echo $col_sp; ?></span>
                        <span class="text-xs">🍝 <?php echo $pranzo_sp; ?></span>
                        <span class="text-xs">🍲 <?php echo $cena_sp; ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Pannelli controllo -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold text-[#8B0000] mb-4">🔓 Sblocco Orario</h2>
                    <p class="mb-2">Stato: <?php echo $lock_status == 1 ? '✅ SBLOCCO ATTIVO' : '🔒 BLOCCO ATTIVO'; ?></p>
                    <form method="POST" class="flex gap-3"><input type="hidden" name="data_sblocco" value="<?php echo $data_selezionata; ?>"><input type="text" name="motivazione" placeholder="Motivazione" class="flex-1 border-2 rounded-lg p-2"><button type="submit" name="sblocca_orario" class="bg-green-600 text-white px-4 py-2 rounded-lg">Sblocca</button></form>
                    <?php if($lock_status == 1): ?><div class="mt-3"><a href="?blocca_orario=<?php echo $data_selezionata; ?>&tab=dashboard" class="text-red-600 text-sm">🔒 Blocca</a></div><?php endif; ?>
                </div>
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold text-[#8B0000] mb-4">✅ Conferma Mensa</h2>
                    <p class="mb-2">Stato: <?php echo $conferma_status == 1 ? '<span class="text-green-600 font-semibold">✅ CONFERMATO</span>' : '<span class="text-yellow-600 font-semibold">⏳ IN ATTESA</span>'; ?></p>
                    <p class="text-xs text-gray-500 mb-3">⚠️ Dopo la conferma, i prenotati potranno consumare negli orari stabiliti.</p>
                    <form method="POST"><input type="hidden" name="data_conferma" value="<?php echo $data_selezionata; ?>"><button type="submit" name="conferma_mensa" class="bg-[#8B0000] text-white px-6 py-2 rounded-lg w-full" <?php echo $conferma_status == 1 ? 'disabled' : ''; ?>><?php echo $conferma_status == 1 ? 'Già Confermato' : 'Conferma Dati alla Mensa'; ?></button></form>
                </div>
            </div>
            
            <!-- OVERRIDE -->
            <?php elseif($tab == 'override'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">🎒 Override QR Code</h1>
            <div class="bg-yellow-50 rounded-xl p-4 mb-6"><p>⚠️ L'override permette al personale con sacchetto di usare il QR Code in mensa.</p></div>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden"><h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📋 Personale con Sacchetto</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>CF</th><th>Cognome</th><th>Nome</th><th>Grado</th><th>Comando</th><th>Stato</th><th>Azioni</th></tr></thead>
                <tbody><?php while($row = $persone_con_sacchetti->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-3 font-mono"><?php echo $row['codice_fiscale']; ?></td><td class="p-3"><?php echo htmlspecialchars($row['cognome']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['nome']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['grado']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['uo_nome']??'-'); ?></td><td class="p-3"><?php echo $row['has_override']>0?'🔓 Override Attivo':'🔒 Normale'; ?></td><td class="p-3"><?php if($row['has_override']>0): ?><a href="?disabilita_override=<?php echo $row['codice_fiscale']; ?>&tab=override" class="bg-yellow-600 text-white px-2 py-1 rounded text-xs">Disabilita</a><?php else: ?><a href="?attiva_override=<?php echo $row['codice_fiscale']; ?>&tab=override" class="bg-green-600 text-white px-2 py-1 rounded text-xs">Attiva</a><?php endif; ?></td></tr><?php endwhile; ?></tbody></table></div>
            </div>
            
            <!-- TARIFFE -->
            <?php elseif($tab == 'tariffe'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">💰 Gestione Tariffe</h1>
            <div class="bg-yellow-50 border-l-4 border-yellow-600 p-4 mb-6 rounded"><p class="text-yellow-800 text-sm">📌 Riferimenti Normativi D.P.R. 90/2010 Art. 615</p></div>
            <div class="bg-white rounded-xl shadow-lg p-6">
                <form method="POST" id="formTariffe">
                    <table class="w-full"><thead class="bg-gray-50"><tr><th>Tipo</th><th>Descrizione</th><th>Prezzo Base (€)</th><th>Maggiorazione</th><th>Prezzo Finale (€)</th></tr></thead>
                    <tbody><?php while($p = $prezzi->fetchArray(SQLITE3_ASSOC)): $prezzo_finale = $p['prezzo_base'] * (1 + ($p['percentuale_maggiorazione'] ?? 0) / 100); ?><tr class="border-b"><td class="p-3 font-semibold"><?php echo ucfirst($p['tipo_razione']); ?><input type="hidden" name="tipo_razione[]" value="<?php echo $p['tipo_razione']; ?>"></td><td class="p-3 text-gray-600"><?php echo htmlspecialchars($p['descrizione']); ?></td><td class="p-3"><input type="number" name="prezzo_base[]" value="<?php echo number_format($p['prezzo_base'], 2, '.', ''); ?>" step="0.01" min="0" class="border-2 rounded-lg p-2 w-28 text-right prezzo-base" data-tipo="<?php echo $p['tipo_razione']; ?>"></td><td class="p-3"><input type="number" name="percentuale[]" value="<?php echo $p['percentuale_maggiorazione'] ?? 0; ?>" step="0.5" min="0" class="border-2 rounded-lg p-2 w-20 text-right percentuale" data-tipo="<?php echo $p['tipo_razione']; ?>"><span class="text-gray-500">%</span></td><td class="p-3"><span class="prezzo-finale font-bold text-[#8B0000]" id="prezzo_<?php echo $p['tipo_razione']; ?>"><?php echo number_format($prezzo_finale, 2, ',', ''); ?></span> €</td></tr><?php endwhile; ?></tbody></table>
                    <div class="mt-6"><button type="submit" name="aggiorna_tariffe" class="bg-[#8B0000] text-white px-6 py-3 rounded-lg font-bold">💾 Salva Tariffe</button></div>
                </form>
            </div>
            
            <!-- GESTIONE CODICI ABILITANTI -->
            <?php elseif($tab == 'gestione_codici'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">🔑 Gestione Codici Abilitanti</h1>
            
            <div class="bg-yellow-50 border-l-4 border-yellow-600 p-4 mb-6 rounded">
                <p class="text-yellow-800">ℹ️ I codici abilitanti permettono al personale NON prenotato di consumare il pasto in mensa.</p>
                <p class="text-yellow-700 text-sm mt-1">Codice di default: <strong>MENSA2026</strong></p>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <h2 class="text-xl font-bold text-[#8B0000] mb-4">➕ Nuovo Codice Abilitante</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="text" name="codice" placeholder="Codice (es. MENSA2026)" required class="border-2 rounded-lg p-2 uppercase">
                    <input type="text" name="descrizione" placeholder="Descrizione" class="border-2 rounded-lg p-2">
                    <input type="date" name="scadenza" placeholder="Scadenza" class="border-2 rounded-lg p-2">
                    <button type="submit" name="aggiungi_codice" class="bg-[#8B0000] text-white rounded-lg p-2 font-bold">➕ Aggiungi Codice</button>
                </form>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📋 Codici Abilitanti Attivi</h2>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50"><tr><th>Codice</th><th>Descrizione</th><th>Scadenza</th><th>Stato</th><th>Azioni</th></tr></thead>
                        <tbody>
                            <?php while($c = $codici->fetchArray(SQLITE3_ASSOC)): ?>
                            <tr class="border-b">
                                <td class="p-3 font-mono font-bold"><?php echo $c['codice']; ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($c['descrizione']); ?></td>
                                <td class="p-3"><?php echo $c['scadenza'] ? date('d/m/Y', strtotime($c['scadenza'])) : 'Mai'; ?></td>
                                <td class="p-3"><?php echo $c['attivo'] ? '<span class="text-green-600">✅ Attivo</span>' : '<span class="text-red-600">🔒 Disabilitato</span>'; ?></td>
                                <td class="p-3">
                                    <a href="?toggle_codice=<?php echo $c['id']; ?>&tab=gestione_codici" class="text-yellow-600 text-sm mr-2">🔄 Toggle</a>
                                    <a href="?elimina_codice=<?php echo $c['id']; ?>&tab=gestione_codici" class="text-red-600 text-sm" onclick="return confirm('Rimuovere?')">🗑️ Elimina</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- INTESTAZIONE REPORT -->
            <?php elseif($tab == 'intestazione'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">📄 Intestazione Report</h1>
            <div class="bg-white rounded-xl shadow-lg p-6">
                <form method="POST">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div><label class="font-semibold">Ente Titolare</label><input type="text" name="ente_titolo" value="<?php echo htmlspecialchars($intestazioni['ente_titolo'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Indirizzo</label><input type="text" name="ente_indirizzo" value="<?php echo htmlspecialchars($intestazioni['ente_indirizzo'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Civico</label><input type="text" name="ente_civico" value="<?php echo htmlspecialchars($intestazioni['ente_civico'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">CAP e Città</label><input type="text" name="ente_cap_citta" value="<?php echo htmlspecialchars($intestazioni['ente_cap_citta'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Telefono</label><input type="text" name="ente_telefono" value="<?php echo htmlspecialchars($intestazioni['ente_telefono'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Email</label><input type="email" name="ente_email" value="<?php echo htmlspecialchars($intestazioni['ente_email'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Carica Responsabile Mensa</label><input type="text" name="carica_responsabile_mensa" value="<?php echo htmlspecialchars($intestazioni['carica_responsabile_mensa'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Nome Responsabile Mensa</label><input type="text" name="nome_responsabile_mensa" value="<?php echo htmlspecialchars($intestazioni['nome_responsabile_mensa'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Carica Commissario</label><input type="text" name="carica_commissario" value="<?php echo htmlspecialchars($intestazioni['carica_commissario'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Nome Commissario</label><input type="text" name="nome_commissario" value="<?php echo htmlspecialchars($intestazioni['nome_commissario'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Carica Contabile</label><input type="text" name="carica_contabile" value="<?php echo htmlspecialchars($intestazioni['carica_contabile'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Nome Contabile</label><input type="text" name="nome_contabile" value="<?php echo htmlspecialchars($intestazioni['nome_contabile'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Luogo di Emissione</label><input type="text" name="luogo_emissione" value="<?php echo htmlspecialchars($intestazioni['luogo_emissione'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Firma Mensa</label><input type="text" name="firma_mensa" value="<?php echo htmlspecialchars($intestazioni['firma_mensa'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Firma Commissario</label><input type="text" name="firma_commissario" value="<?php echo htmlspecialchars($intestazioni['firma_commissario'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                        <div><label class="font-semibold">Firma Contabile</label><input type="text" name="firma_contabile" value="<?php echo htmlspecialchars($intestazioni['firma_contabile'] ?? ''); ?>" class="w-full border-2 rounded-lg p-2"></div>
                    </div>
                    <button type="submit" name="salva_intestazione" class="bg-[#8B0000] text-white px-6 py-3 rounded-lg font-bold w-full">💾 Salva Intestazioni</button>
                </form>
            </div>
            
            <!-- VISIBILITÀ MENU MENSA -->
            <?php elseif($tab == 'visibilita'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">👁️ Visibilità Menu per Mensa</h1>
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-[#8B0000] mb-4">🔒 Controllo Visibilità Tariffe</h2>
                <div class="flex items-center gap-4">
                    <div class="flex-1">
                        <p>Menu Tariffe per la Mensa: <?php echo $mensa_vede_tariffe ? '<span class="text-green-600 font-semibold">✅ VISIBILE</span>' : '<span class="text-red-600 font-semibold">🔒 NASCOSTO</span>'; ?></p>
                        <p class="text-sm text-gray-500 mt-2">Quando nascosto, la mensa non vede la voce "Prezzi Razioni" nel menu laterale.</p>
                    </div>
                    <a href="?toggle_tariffe_mensa=<?php echo $mensa_vede_tariffe ? '0' : '1'; ?>&tab=visibilita" class="px-6 py-2 rounded-lg <?php echo $mensa_vede_tariffe ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'; ?> text-white"><?php echo $mensa_vede_tariffe ? '🔒 Nascondi alla Mensa' : '👁️ Mostra alla Mensa'; ?></a>
                </div>
            </div>
            
            <!-- CONSUMAZIONI SP -->
            <?php elseif($tab == 'consumazioni_sp'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">📋 Consumazioni Senza Prenotazione</h1>
            
            <div class="bg-orange-50 border-l-4 border-orange-500 p-4 mb-6 rounded">
                <p class="text-orange-800">ℹ️ Questi sono i pasti consumati senza una prenotazione attiva, autorizzati tramite codice abilitante.</p>
            </div>
            
            <!-- Statistiche SP -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <div class="bg-white rounded-xl p-4 shadow text-center">
                    <p class="text-gray-500 text-sm">📊 Totale Storico</p>
                    <p class="text-2xl font-bold text-orange-600"><?php echo $consumi_sp_totali; ?></p>
                </div>
                <div class="bg-white rounded-xl p-4 shadow text-center">
                    <p class="text-gray-500 text-sm">📅 Oggi</p>
                    <p class="text-2xl font-bold text-orange-600"><?php echo $consumi_sp_oggi; ?></p>
                </div>
                <div class="bg-white rounded-xl p-4 shadow text-center">
                    <p class="text-gray-500 text-sm">🔑 Codice più usato</p>
                    <p class="text-sm font-mono"><?php 
                        $codice_piu_usato = $db->querySingle("SELECT codice_abilitante, COUNT(*) as tot FROM consumazioni_senza_prenotazione GROUP BY codice_abilitante ORDER BY tot DESC LIMIT 1");
                        echo $codice_piu_usato ? htmlspecialchars($codice_piu_usato) : '-';
                    ?></p>
                </div>
            </div>
            
            <!-- Dettaglio consumazioni SP -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📜 Elenco Dettaglio Consumazioni SP</h2>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr><th>Data</th><th>Ora</th><th>Codice Fiscale</th><th>Cognome</th><th>Nome</th><th>Pasto</th><th>Codice Abilitante</th><th>Operatore</th></tr>
                        </thead>
                        <tbody>
                            <?php while($cs = $consumi_sp_dettaglio->fetchArray(SQLITE3_ASSOC)): ?>
                            <tr class="border-b">
                                <td class="p-3"><?php echo date('d/m/Y', strtotime($cs['data_consumazione'])); ?></td>
                                <td class="p-3"><?php echo $cs['ora_consumazione']; ?></td>
                                <td class="p-3 font-mono"><?php echo $cs['codice_fiscale']; ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($cs['cognome']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($cs['nome']); ?></td>
                                <td class="p-3"><?php echo $cs['tipo_pasto']; ?></td>
                                <td class="p-3 font-mono"><?php echo $cs['codice_abilitante']; ?></td>
                                <td class="p-3"><?php echo $cs['operatore']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if($consumi_sp_dettaglio->fetchArray(SQLITE3_ASSOC) === false): ?>
                            <tr class="border-b"><td colspan="8" class="p-6 text-center text-gray-500">Nessuna consumazione senza prenotazione</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- ANAGRAFICA -->
            <?php elseif($tab == 'anagrafica'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">👥 Anagrafica Personale</h1>
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">➕ Nuovo Ingresso</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="text" name="cognome" placeholder="Cognome" required class="border-2 rounded-lg p-2"><input type="text" name="nome" placeholder="Nome" required class="border-2 rounded-lg p-2"><input type="text" name="codice_fiscale" placeholder="CF" maxlength="16" required class="border-2 rounded-lg p-2"><input type="text" name="grado" placeholder="Grado" required class="border-2 rounded-lg p-2">
                    <select name="categoria" class="border-2 rounded-lg p-2"><option value="Ufficiali">Ufficiali</option><option value="Sottufficiali">Sottufficiali</option><option value="Graduati">Graduati</option><option value="Truppa">Truppa</option></select>
                    <select name="uo_id" class="border-2 rounded-lg p-2"><option value="">Comando/Ufficio</option><?php foreach($unita as $u): ?><option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['nome']); ?></option><?php endforeach; ?></select>
                    <button type="submit" name="inserisci_personale" class="bg-[#8B0000] text-white rounded-lg p-2 font-bold">➕ Inserisci</button>
                </form>
            </div>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden"><h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📋 Elenco Personale</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>CF</th><th>Cognome</th><th>Nome</th><th>Grado</th><th>Comando</th><th>Sposta a</th><th>Azioni</th></tr></thead>
                <tbody><?php while($row = $personale->fetchArray(SQLITE3_ASSOC)): $hasPren = haPrenotazioniAttive($db, $row['codice_fiscale']); ?><tr class="border-b"><td class="p-3 font-mono"><?php echo $row['codice_fiscale']; ?></td><td class="p-3"><?php echo htmlspecialchars($row['cognome']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['nome']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['grado']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['uo_nome']??'-'); ?></td>
                <td class="p-3"><form method="POST" class="flex gap-1"><input type="hidden" name="codice_fiscale_sposta" value="<?php echo $row['codice_fiscale']; ?>"><select name="nuova_uo" class="border rounded text-sm p-1"><?php foreach($unita as $u): ?><option value="<?php echo $u['id']; ?>"><?php echo $u['nome']; ?></option><?php endforeach; ?></select><button type="submit" name="sposta_personale" class="bg-blue-600 text-white px-2 py-1 rounded text-xs">Sposta</button></form></td>
                <td class="p-3"><?php if(!$hasPren): ?><a href="?disabilita_personale=<?php echo $row['codice_fiscale']; ?>&tab=anagrafica" class="text-red-600 text-sm">Disattiva</a><?php else: ?><span class="text-gray-400 text-sm">Prenotazioni attive</span><?php endif; ?></td></tr><?php endwhile; ?></tbody></table></div>
            </div>
            
            <!-- ESTERNI -->
            <?php elseif($tab == 'esterni'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">🔸 Personale Esterno</h1>
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">➕ Nuovo Esterno</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="text" name="cognome_est" placeholder="Cognome" required class="border-2 rounded-lg p-2"><input type="text" name="nome_est" placeholder="Nome" required class="border-2 rounded-lg p-2"><input type="text" name="codice_fiscale_est" placeholder="CF" maxlength="16" required class="border-2 rounded-lg p-2"><input type="text" name="reparto_est" placeholder="Reparto" class="border-2 rounded-lg p-2"><input type="text" name="ente_est" placeholder="Ente" class="border-2 rounded-lg p-2"><input type="text" name="motivo_est" placeholder="Motivo" class="border-2 rounded-lg p-2"><input type="date" name="data_inizio_est" class="border-2 rounded-lg p-2"><input type="date" name="data_fine_est" class="border-2 rounded-lg p-2"><button type="submit" name="inserisci_esterno" class="bg-[#8B0000] text-white rounded-lg p-2 font-bold">Inserisci</button>
                </form>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">📅 Prenota Esterni</h2>
                <form method="POST"><div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4"><div><label>Seleziona Esterni</label><div class="checkbox-group"><?php $est_check = $db->query("SELECT * FROM personale_esterno WHERE attivo = 1 ORDER BY cognome"); while($est = $est_check->fetchArray(SQLITE3_ASSOC)): ?><label class="checkbox-item flex items-center gap-2"><input type="checkbox" name="cf_esterno_prenota[]" value="<?php echo $est['codice_fiscale']; ?>"> <?php echo $est['cognome'].' '.$est['nome']; ?></label><?php endwhile; ?></div></div><div><label>Data</label><input type="date" name="data_prenotazione_est" value="<?php echo $oggi; ?>" class="w-full border-2 rounded-lg p-2"></div><div><label>Tipo Pasto & Razione</label><select name="tipo_pasto_est" class="w-full border-2 rounded-lg p-2 mb-2"><option value="colazione">☕ Colazione</option><option value="pranzo">🍝 Pranzo</option><option value="cena">🍲 Cena</option></select><select name="tipo_razione_est" class="w-full border-2 rounded-lg p-2"><option value="normale">Normale</option><option value="pesante">Pesante</option></select></div></div><button type="submit" name="prenota_esterno" class="bg-[#8B0000] text-white px-6 py-3 rounded-lg font-bold w-full">Prenota</button></form>
            </div>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden"><h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📋 Elenco Esterni</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>CF</th><th>Cognome</th><th>Nome</th><th>Reparto</th><th>Periodo</th><th>Azioni</th></tr></thead>
                <tbody><?php while($est = $personale_esterno->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-3 font-mono"><?php echo $est['codice_fiscale']; ?></td><td class="p-3"><?php echo htmlspecialchars($est['cognome']); ?></td><td class="p-3"><?php echo htmlspecialchars($est['nome']); ?></td><td class="p-3"><?php echo htmlspecialchars($est['reparto']??'-'); ?></td><td class="p-3 text-sm"><?php echo $est['data_inizio']?date('d/m/Y',strtotime($est['data_inizio'])):''; ?> <?php echo $est['data_fine']?'- '.date('d/m/Y',strtotime($est['data_fine'])):''; ?></td><td class="p-3"><a href="?disabilita_esterno=<?php echo $est['codice_fiscale']; ?>&tab=esterni" class="text-red-600 text-sm">Rimuovi</a></td></tr><?php endwhile; ?></tbody></table></div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        function cambiaData(data) {
            if(data) window.location.href = '?tab=dashboard&data=' + data;
            else window.location.href = '?tab=dashboard&data=' + document.getElementById('dataSelector').value;
        }
        function cambiaDataOffset(offset) {
            const d = new Date('<?php echo $data_selezionata; ?>');
            d.setDate(d.getDate() + offset);
            window.location.href = '?tab=dashboard&data=' + d.toISOString().split('T')[0];
        }
        
        // Calcolo automatico prezzo finale per tariffe
        document.querySelectorAll('.prezzo-base, .percentuale').forEach(el => {
            if(el) {
                el.addEventListener('input', function() {
                    const tipo = this.dataset.tipo;
                    const base = parseFloat(document.querySelector(`.prezzo-base[data-tipo="${tipo}"]`).value) || 0;
                    const perc = parseFloat(document.querySelector(`.percentuale[data-tipo="${tipo}"]`).value) || 0;
                    const finale = base * (1 + perc / 100);
                    document.getElementById(`prezzo_${tipo}`).textContent = finale.toFixed(2).replace('.', ',');
                });
            }
        });
    </script>
</body>
</html>
