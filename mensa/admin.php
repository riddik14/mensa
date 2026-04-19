<?php
require_once 'db_config.php';

if(!isLoggedIn() || $_SESSION['ruolo'] != 'admin') {
    header("Location: login.php");
    exit();
}

date_default_timezone_set('Europe/Rome');

$message = '';
$error = '';

// ============================================
// FUNZIONE PER OTTENERE UTENTI (definita UNA SOLA VOLTA)
// ============================================
if(!function_exists('getAllUtentiSistema')) {
    function getAllUtentiSistema($db) {
        $result = $db->query("SELECT u.*, un.nome as uo_nome 
                              FROM utenti_sistema u 
                              LEFT JOIN unita_organizzative un ON u.uo_id = un.id 
                              ORDER BY u.created_at DESC");
        $utenti = [];
        while($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $utenti[] = $row;
        }
        return $utenti;
    }
}

// ============================================
// GESTIONE UTENTI
// ============================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crea_utente'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $ruolo = $_POST['ruolo'];
    $uo_id = !empty($_POST['uo_id']) ? intval($_POST['uo_id']) : null;
    
    $check = $db->querySingle("SELECT COUNT(*) FROM utenti_sistema WHERE username = '$username'");
    if($check == 0) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO utenti_sistema (username, password, ruolo, uo_id) VALUES (:user, :pass, :ruolo, :uo)");
        $stmt->bindValue(':user', $username, SQLITE3_TEXT);
        $stmt->bindValue(':pass', $hash, SQLITE3_TEXT);
        $stmt->bindValue(':ruolo', $ruolo, SQLITE3_TEXT);
        $stmt->bindValue(':uo', $uo_id, $uo_id ? SQLITE3_INTEGER : SQLITE3_NULL);
        if($stmt->execute()) {
            $message = "✅ Utente $username creato con successo!";
            logAudit($db, 'CREAZIONE_UTENTE', "Creato utente $username con ruolo $ruolo");
        } else {
            $error = "Errore nella creazione dell'utente";
        }
    } else {
        $error = "❌ Username già esistente!";
    }
}

// Reset password con inserimento manuale
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $id = intval($_POST['user_id_reset']);
    $nuova_password = $_POST['nuova_password'];
    $conferma_password = $_POST['conferma_password'];
    
    if(empty($nuova_password)) {
        $error = "❌ Inserire una nuova password";
    } elseif($nuova_password !== $conferma_password) {
        $error = "❌ Le password non coincidono";
    } elseif(strlen($nuova_password) < 6) {
        $error = "❌ La password deve essere di almeno 6 caratteri";
    } else {
        $hash = password_hash($nuova_password, PASSWORD_DEFAULT);
        $db->exec("UPDATE utenti_sistema SET password = '$hash' WHERE id = $id");
        $message = "✅ Password aggiornata con successo";
        logAudit($db, 'RESET_PASSWORD', "Reset password utente ID $id");
    }
}

// Toggle utente
if(isset($_GET['toggle_user'])) {
    $id = intval($_GET['toggle_user']);
    $db->exec("UPDATE utenti_sistema SET attivo = CASE WHEN attivo = 1 THEN 0 ELSE 1 END WHERE id = $id");
    $message = "✅ Stato utente modificato";
}

// Elimina utente
if(isset($_GET['delete_user'])) {
    $id = intval($_GET['delete_user']);
    $ruolo_check = $db->querySingle("SELECT ruolo FROM utenti_sistema WHERE id = $id");
    if($ruolo_check != 'admin') {
        $db->exec("DELETE FROM utenti_sistema WHERE id = $id");
        $message = "✅ Utente eliminato";
    } else {
        $error = "❌ Non puoi eliminare l'utente admin!";
    }
}

// Backup
if(isset($_GET['backup'])) {
    if(!is_dir(__DIR__ . '/backups')) mkdir(__DIR__ . '/backups', 0777, true);
    $backup_file = __DIR__ . '/backups/mensa_backup_' . date('Ymd_His') . '.db';
    copy($db_file, $backup_file);
    $message = "✅ Backup creato: " . basename($backup_file);
}

// ============================================
// GESTIONE IP WHITELIST
// ============================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aggiungi_ip'])) {
    $ip = $_POST['indirizzo_ip'];
    $funzione = $_POST['funzione'];
    $descrizione = $_POST['descrizione'];
    
    $check = $db->querySingle("SELECT COUNT(*) FROM config_ip_whitelist WHERE indirizzo_ip = '$ip' AND funzione = '$funzione'");
    if($check == 0) {
        $db->exec("INSERT INTO config_ip_whitelist (indirizzo_ip, funzione, descrizione) VALUES ('$ip', '$funzione', '$descrizione')");
        $message = "✅ IP $ip aggiunto per la funzione $funzione";
        logAudit($db, 'AGGIUNGI_IP', "Aggiunto IP $ip per $funzione");
    } else {
        $error = "❌ IP già presente per questa funzione";
    }
}

if(isset($_GET['rimuovi_ip'])) {
    $id = intval($_GET['rimuovi_ip']);
    $db->exec("DELETE FROM config_ip_whitelist WHERE id = $id");
    $message = "✅ IP rimosso";
}

if(isset($_GET['toggle_ip'])) {
    $id = intval($_GET['toggle_ip']);
    $db->exec("UPDATE config_ip_whitelist SET attivo = CASE WHEN attivo = 1 THEN 0 ELSE 1 END WHERE id = $id");
    $message = "✅ Stato IP modificato";
}

$unita = getAllUnitaOrganizzative($db);
$utenti = getAllUtentiSistema($db);
$ip_lista = $db->query("SELECT * FROM config_ip_whitelist ORDER BY funzione, indirizzo_ip");
$audit = $db->query("SELECT * FROM audit_log ORDER BY timestamp DESC LIMIT 100");
$tab = $_GET['tab'] ?? 'utenti';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Piemonte Cavalleria</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .sidebar-item:hover { background: #8B0000; color: white; transform: translateX(5px); transition: all 0.3s; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 20px; padding: 30px; max-width: 450px; width: 90%; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <aside class="w-72 bg-white shadow-xl">
            <div class="p-6 border-b"><div class="flex items-center gap-3"><div class="text-3xl">⚙️</div><div><h2 class="font-bold text-lg text-[#8B0000]">Piemonte Cavalleria</h2><p class="text-xs text-gray-500">Area Admin</p></div></div></div>
            <div class="p-4">
                <div class="mb-6 p-3 bg-gray-50 rounded-lg">
                    <p class="font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <p class="text-xs text-[#8B0000] mt-1">Ruolo: ADMIN</p>
                    <p class="text-xs text-gray-500 mt-1">IP: <?php echo getClientIp(); ?></p>
                </div>
                <nav class="space-y-2">
                    <a href="admin.php?tab=utenti" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='utenti'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">👥 Gestione Utenti</a>
                    <a href="admin.php?tab=ip" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='ip'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">🌐 IP Whitelist</a>
                    <a href="admin.php?tab=audit" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='audit'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">📜 Audit Log</a>
                    <a href="dashboard.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700">📊 Dashboard</a>
                    <a href="logout.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-red-600 hover:text-white mt-4 border-t pt-4">🚪 Logout</a>
                </nav>
            </div>
        </aside>
        
        <main class="flex-1 p-8">
            <?php if($message): ?><div class="mb-4 p-3 bg-green-100 border-l-4 border-green-600 text-green-700 rounded"><?php echo $message; ?></div><?php endif; ?>
            <?php if($error): ?><div class="mb-4 p-3 bg-red-100 border-l-4 border-red-600 text-red-700 rounded"><?php echo $error; ?></div><?php endif; ?>
            
            <!-- TAB UTENTI -->
            <?php if($tab == 'utenti'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">👥 Gestione Utenti</h1>
            
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">➕ Crea Nuovo Utente</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="text" name="username" placeholder="Username" required class="border-2 rounded-lg p-2">
                    <input type="password" name="password" placeholder="Password" required class="border-2 rounded-lg p-2">
                    <select name="ruolo" required class="border-2 rounded-lg p-2"><option value="segreteria">Segreteria</option><option value="contante">Contante</option><option value="mensa">Mensa</option><option value="admin">Admin</option></select>
                    <select name="uo_id" class="border-2 rounded-lg p-2"><option value="">Nessuna UO</option><?php foreach($unita as $u): ?><option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['nome']); ?></option><?php endforeach; ?></select>
                    <button type="submit" name="crea_utente" class="bg-[#8B0000] text-white rounded-lg p-2 font-bold">➕ Crea Utente</button>
                </form>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg overflow-hidden"><h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📋 Utenti del Sistema</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>Username</th><th>Ruolo</th><th>UO</th><th>Stato</th><th>Azioni</th></tr></thead>
                <tbody><?php foreach($utenti as $u): ?><tr class="border-b"><td class="p-3 font-semibold"><?php echo htmlspecialchars($u['username']); ?></td><td class="p-3"><span class="px-2 py-1 rounded-full text-xs bg-gray-200"><?php echo $u['ruolo']; ?></span></td><td class="p-3"><?php echo htmlspecialchars($u['uo_nome'] ?? '-'); ?></td><td class="p-3"><span class="px-2 py-1 rounded-full text-xs <?php echo $u['attivo']?'bg-green-100 text-green-800':'bg-red-100 text-red-800'; ?>"><?php echo $u['attivo']?'Attivo':'Disabilitato'; ?></span></td>
                <td class="p-3"><button onclick="openResetModal(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username']); ?>')" class="text-blue-600 text-sm mr-2">🔑 Reset Pwd</button><a href="?toggle_user=<?php echo $u['id']; ?>&tab=utenti" class="text-yellow-600 text-sm mr-2">🔄 <?php echo $u['attivo']?'Disabilita':'Abilita'; ?></a><?php if($u['ruolo']!='admin'): ?><a href="?delete_user=<?php echo $u['id']; ?>&tab=utenti" class="text-red-600 text-sm" onclick="return confirm('Eliminare?')">🗑️ Elimina</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 mt-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">💾 Backup Database</h2><a href="?backup=1&tab=utenti" class="inline-block bg-[#8B0000] text-white px-6 py-3 rounded-lg font-bold">📀 Crea Backup Ora</a><p class="text-sm text-gray-500 mt-2">I backup vengono salvati nella cartella /backups/</p></div>
            
            <!-- TAB IP WHITELIST -->
            <?php elseif($tab == 'ip'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">🌐 IP Whitelist</h1>
            <div class="bg-blue-50 rounded-xl p-4 mb-6"><p class="text-blue-800 text-sm">🔒 Limita l'accesso a Mensa e Contante solo dagli IP specificati. La Segreteria e le prenotazioni pubbliche non sono soggette a restrizioni.<br>⚠️ <strong>Se non vengono inseriti IP, l'accesso è libero per tutti.</strong></p></div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">➕ Aggiungi IP Autorizzato</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="text" name="indirizzo_ip" placeholder="IP (es. 192.168.1.10)" required class="border-2 rounded-lg p-2">
                    <select name="funzione" class="border-2 rounded-lg p-2"><option value="mensa">Mensa</option><option value="contante">Contante</option><option value="consumazione">Consumazione (passante)</option></select>
                    <input type="text" name="descrizione" placeholder="Descrizione" class="border-2 rounded-lg p-2">
                    <button type="submit" name="aggiungi_ip" class="bg-[#8B0000] text-white rounded-lg p-2 font-bold">➕ Aggiungi IP</button>
                </form>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg overflow-hidden"><h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📋 Lista IP Autorizzati</h2>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>IP</th><th>Funzione</th><th>Descrizione</th><th>Stato</th><th>Azioni</th></tr></thead>
                <tbody><?php while($ip = $ip_lista->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-3 font-mono"><?php echo $ip['indirizzo_ip']; ?></td><td class="p-3"><span class="px-2 py-1 rounded-full text-xs bg-gray-200"><?php echo $ip['funzione']; ?></span></td><td class="p-3"><?php echo htmlspecialchars($ip['descrizione']); ?></td><td class="p-3"><?php echo $ip['attivo']?'✅ Attivo':'🔒 Disabilitato'; ?></td><td class="p-3"><a href="?toggle_ip=<?php echo $ip['id']; ?>&tab=ip" class="text-yellow-600 text-sm mr-2">🔄 Toggle</a><a href="?rimuovi_ip=<?php echo $ip['id']; ?>&tab=ip" class="text-red-600 text-sm" onclick="return confirm('Rimuovere?')">🗑️ Rimuovi</a></td></tr><?php endwhile; ?></tbody></table></div>
            </div>
            
            <!-- TAB AUDIT LOG -->
            <?php elseif($tab == 'audit'): ?>
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">📜 Audit Log</h1>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden"><div class="overflow-x-auto max-h-96"><table class="w-full"><thead class="bg-gray-50 sticky top-0"><tr><th>Data/Ora (Roma)</th><th>Operazione</th><th>Utente</th><th>Dettagli</th></tr></thead>
                <tbody><?php while($log = $audit->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-3 text-sm"><?php echo date('d/m/Y H:i:s', strtotime($log['timestamp'])); ?></td><td class="p-3"><span class="px-2 py-1 bg-gray-100 rounded-full text-xs"><?php echo $log['operazione']; ?></span></td><td class="p-3"><?php echo htmlspecialchars($log['utente']); ?></td><td class="p-3 text-sm text-gray-600"><?php echo htmlspecialchars($log['dettagli']); ?></td></td><?php endwhile; ?></tbody></table></div>
                <div class="p-3 bg-gray-50 text-xs text-gray-500 text-center">Fuso orario: Roma (UTC+1/CET) - <?php echo date('d/m/Y H:i:s'); ?></div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Modal Reset Password -->
    <div id="resetModal" class="modal"><div class="modal-content"><h2 class="text-xl font-bold text-[#8B0000] mb-4">🔑 Reset Password</h2><p id="resetUsername" class="text-gray-600 mb-4"></p>
        <form method="POST" id="resetForm"><input type="hidden" name="user_id_reset" id="resetUserId"><div class="mb-4"><label class="block text-gray-700 font-semibold mb-2">Nuova Password</label><input type="password" name="nuova_password" id="nuova_password" required class="w-full border-2 rounded-lg p-2"></div>
        <div class="mb-4"><label class="block text-gray-700 font-semibold mb-2">Conferma Password</label><input type="password" name="conferma_password" id="conferma_password" required class="w-full border-2 rounded-lg p-2"></div>
        <div class="flex gap-3"><button type="submit" name="reset_password" class="bg-[#8B0000] text-white px-4 py-2 rounded-lg font-bold">✅ Conferma Reset</button><button type="button" onclick="closeResetModal()" class="bg-gray-500 text-white px-4 py-2 rounded-lg font-bold">Annulla</button></div></form></div></div>
    
    <script>
        function openResetModal(userId, username) { document.getElementById('resetUserId').value = userId; document.getElementById('resetUsername').innerHTML = 'Utente: <strong>' + username + '</strong>'; document.getElementById('resetModal').classList.add('active'); document.getElementById('nuova_password').value = ''; document.getElementById('conferma_password').value = ''; }
        function closeResetModal() { document.getElementById('resetModal').classList.remove('active'); }
        document.getElementById('resetModal').addEventListener('click', function(e) { if(e.target === this) closeResetModal(); });
        document.getElementById('resetForm').addEventListener('submit', function(e) { const pwd = document.getElementById('nuova_password').value; const confirm = document.getElementById('conferma_password').value; if(pwd.length < 6) { e.preventDefault(); alert('La password deve essere di almeno 6 caratteri'); return false; } if(pwd !== confirm) { e.preventDefault(); alert('Le password non coincidono'); return false; } });
    </script>
</body>
</html>