<?php
require_once 'db_config.php';
require_once 'functions.php';

if(!isLoggedIn() || $_SESSION['ruolo'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';

// Backup database
if(isset($_GET['backup'])) {
    $backup_file = __DIR__ . '/backups/mensa_backup_' . date('Ymd_His') . '.db';
    if(!is_dir(__DIR__ . '/backups')) mkdir(__DIR__ . '/backups');
    copy($db_file, $backup_file);
    $message = "✅ Backup creato: " . basename($backup_file);
    logAudit($db, 'BACKUP', "Backup creato da admin");
}

// Audit log
$audit = $db->query("SELECT * FROM audit_log ORDER BY timestamp DESC LIMIT 100");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Piemonte Cavalleria</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex">
        <?php include 'sidebar.inc.php'; ?>
        
        <main class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">⚙️ Pannello di Amministrazione</h1>
            
            <?php if($message): ?>
                <div class="mb-4 p-3 bg-green-100 border-l-4 border-green-600 text-green-700 rounded"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <!-- Backup -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <h2 class="text-xl font-bold text-[#8B0000] mb-4">💾 Backup Database</h2>
                <a href="?backup=1" class="inline-block bg-[#8B0000] text-white px-6 py-3 rounded-lg font-bold hover:bg-[#6B0000] transition">
                    📀 Crea Backup Ora
                </a>
                <p class="text-sm text-gray-500 mt-2">I backup vengono salvati nella cartella /backups/</p>
            </div>
            
            <!-- Audit Log -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <h2 class="text-xl font-bold text-[#8B0000] p-6 pb-0">📜 Audit Log - Registro Operazioni</h2>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr><th>Data/Ora</th><th>Operazione</th><th>Utente</th><th>Dettagli</th></tr>
                        </thead>
                        <tbody>
                            <?php while($log = $audit->fetchArray(SQLITE3_ASSOC)): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3 text-sm"><?php echo $log['timestamp']; ?></td>
                                <td class="p-3"><span class="px-2 py-1 bg-gray-100 rounded-full text-xs"><?php echo $log['operazione']; ?></span></td>
                                <td class="p-3"><?php echo htmlspecialchars($log['utente']); ?></td>
                                <td class="p-3 text-sm text-gray-600"><?php echo htmlspecialchars($log['dettagli']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>