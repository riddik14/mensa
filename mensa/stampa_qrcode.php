<?php
require_once 'db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'segreteria'])) {
    header("Location: login.php");
    exit();
}

$action = $_GET['action'] ?? 'view';
$cf = $_GET['cf'] ?? '';

// Stampa singola
if($action == 'single' && $cf) {
    $personale = getPersonaleConUO($db, $cf);
    if(!$personale) {
        die("Personale non trovato");
    }
    ?>
    <!DOCTYPE html>
    <html lang="it">
    <head>
        <meta charset="UTF-8">
        <title>QR Code - <?php echo htmlspecialchars($personale['cognome'] . ' ' . $personale['nome']); ?></title>
        <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Segoe UI', Arial, sans-serif;
                background: #f5f5f5;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
            }
            .qr-card {
                background: white;
                border-radius: 20px;
                padding: 30px;
                text-align: center;
                box-shadow: 0 10px 40px rgba(0,0,0,0.2);
                max-width: 400px;
                width: 100%;
            }
            .qr-container {
                background: white;
                padding: 20px;
                border-radius: 16px;
                margin-bottom: 20px;
                display: inline-block;
                border: 2px solid #8B0000;
            }
            .qr-name {
                font-size: 24px;
                font-weight: bold;
                color: #8B0000;
                margin-top: 15px;
            }
            .qr-details {
                font-size: 14px;
                color: #555;
                margin-top: 8px;
            }
            .qr-cf {
                font-family: monospace;
                font-size: 12px;
                color: #888;
                margin-top: 10px;
            }
            .btn-print {
                background: #8B0000;
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 30px;
                font-size: 16px;
                cursor: pointer;
                margin-top: 20px;
                margin-right: 10px;
            }
            .btn-back {
                background: #666;
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 30px;
                font-size: 16px;
                cursor: pointer;
                margin-top: 20px;
                text-decoration: none;
                display: inline-block;
            }
            .btn-back:hover { background: #555; }
            .btn-print:hover { background: #6B0000; }
            @media print {
                .no-print { display: none; }
                .qr-card { box-shadow: none; padding: 0; }
                body { background: white; padding: 0; }
            }
        </style>
    </head>
    <body>
        <div class="qr-card">
            <div class="qr-container">
                <div id="qrcode"></div>
            </div>
            <div class="qr-name"><?php echo htmlspecialchars($personale['cognome'] . ' ' . $personale['nome']); ?></div>
            <div class="qr-details"><?php echo htmlspecialchars($personale['grado']); ?> - <?php echo htmlspecialchars($personale['uo_nome'] ?? 'Reparto'); ?></div>
            <div class="qr-cf">CF: <?php echo $personale['codice_fiscale']; ?></div>
            
            <div class="no-print">
                <button class="btn-print" onclick="window.print()">🖨️ Stampa QR Code</button>
                <a href="segreteria.php" class="btn-back">← Torna alla Segreteria</a>
            </div>
        </div>
        
        <script>
            new QRCode(document.getElementById("qrcode"), {
                text: "<?php echo $personale['codice_fiscale']; ?>",
                width: 200,
                height: 200,
                colorDark: "#8B0000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}

// Stampa massiva
if($action == 'massiva') {
    $personale_lista = $db->query("SELECT p.*, u.nome as uo_nome 
                                   FROM personale p 
                                   LEFT JOIN unita_organizzative u ON p.uo_id = u.id 
                                   WHERE p.attivo = 1 
                                   ORDER BY p.cognome");
    ?>
    <!DOCTYPE html>
    <html lang="it">
    <head>
        <meta charset="UTF-8">
        <title>QR Code Massivi - Piemonte Cavalleria</title>
        <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f0f0; padding: 20px; }
            .print-controls { text-align: center; margin-bottom: 30px; position: sticky; top: 20px; z-index: 100; background: rgba(255,255,255,0.95); padding: 15px; border-radius: 50px; display: inline-block; width: auto; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
            .controls-container { text-align: center; position: sticky; top: 20px; z-index: 100; margin-bottom: 30px; }
            .btn-print { background: #8B0000; color: white; border: none; padding: 12px 28px; border-radius: 40px; font-size: 16px; font-weight: bold; cursor: pointer; margin: 0 5px; }
            .btn-back { background: #555; color: white; border: none; padding: 12px 28px; border-radius: 40px; font-size: 16px; font-weight: bold; cursor: pointer; margin: 0 5px; text-decoration: none; display: inline-block; }
            .qr-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; max-width: 1200px; margin: 0 auto; }
            .qr-card { background: white; border-radius: 16px; padding: 20px 15px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border: 1px solid #e0e0e0; page-break-inside: avoid; break-inside: avoid; position: relative; }
            .qr-card::after { content: ''; position: absolute; bottom: -10px; left: 10%; width: 80%; height: 1px; background: repeating-linear-gradient(90deg, #ccc, #ccc 10px, transparent 10px, transparent 20px); }
            .qr-name { font-size: 14px; font-weight: bold; color: #8B0000; margin-bottom: 4px; }
            .qr-grade { font-size: 11px; color: #555; margin-bottom: 4px; }
            .qr-reparto { font-size: 10px; color: #777; margin-bottom: 6px; }
            .qr-cf { font-family: monospace; font-size: 9px; color: #999; background: #f5f5f5; padding: 4px 8px; border-radius: 8px; display: inline-block; }
            @media print {
                body { background: white; padding: 0; margin: 0; }
                .controls-container { display: none; }
                .qr-grid { gap: 15px; padding: 10px; }
                .qr-card { box-shadow: none; border: 1px solid #ddd; }
                .qr-card::after { display: none; }
                @page { size: A4; margin: 1.5cm; }
            }
            @media (max-width: 900px) { .qr-grid { grid-template-columns: repeat(2, 1fr); } }
            @media (max-width: 600px) { .qr-grid { grid-template-columns: 1fr; } }
        </style>
    </head>
    <body>
        <div class="controls-container">
            <div class="print-controls">
                <button class="btn-print" onclick="window.print()">🖨️ Stampa Tutti i QR Code</button>
                <a href="segreteria.php" class="btn-back">← Torna alla Segreteria</a>
            </div>
        </div>
        
        <div class="qr-grid">
            <?php 
            $counter = 0;
            while($row = $personale_lista->fetchArray(SQLITE3_ASSOC)): 
                $counter++;
                $qr_id = "qr_" . $row['id'] . "_" . $counter;
            ?>
            <div class="qr-card">
                <div class="qr-code" id="<?php echo $qr_id; ?>"></div>
                <div class="qr-name"><?php echo htmlspecialchars($row['cognome'] . ' ' . $row['nome']); ?></div>
                <div class="qr-grade"><?php echo htmlspecialchars($row['grado']); ?></div>
                <div class="qr-reparto"><?php echo htmlspecialchars($row['uo_nome'] ?? 'Reparto non assegnato'); ?></div>
                <div class="qr-cf"><?php echo $row['codice_fiscale']; ?></div>
            </div>
            <script>
                new QRCode(document.getElementById("<?php echo $qr_id; ?>"), {
                    text: "<?php echo $row['codice_fiscale']; ?>",
                    width: 120,
                    height: 120,
                    colorDark: "#8B0000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
            </script>
            <?php endwhile; ?>
        </div>
        
        <?php if($counter == 0): ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 16px;">
            <p>❌ Nessun personale presente nel database.</p>
            <a href="segreteria.php" class="btn-back">➕ Aggiungi Personale</a>
        </div>
        <?php endif; ?>
    </body>
    </html>
    <?php
    exit;
}

// Selezione per stampa singola
$personale_lista = $db->query("SELECT p.*, u.nome as uo_nome 
                               FROM personale p 
                               LEFT JOIN unita_organizzative u ON p.uo_id = u.id 
                               WHERE p.attivo = 1 
                               ORDER BY p.cognome");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stampa QR Code - Piemonte Cavalleria</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Playfair Display', serif; background: #f0f0f0; }
        .card-hover:hover { transform: translateY(-3px); box-shadow: 0 10px 25px -5px rgba(139,0,0,0.2); }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <aside class="w-72 bg-white shadow-xl">
            <div class="p-6 border-b">
                <div class="flex items-center gap-3">
                    <div class="text-3xl">🖨️</div>
                    <div>
                        <h2 class="font-bold text-lg text-[#8B0000]">Piemonte Cavalleria</h2>
                        <p class="text-xs text-gray-500">Stampa QR Code</p>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <div class="mb-6 p-3 bg-gray-50 rounded-lg">
                    <p class="text-xs text-gray-500">Connesso come</p>
                    <p class="font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <p class="text-xs text-[#8B0000] mt-1">Ruolo: <?php echo strtoupper($_SESSION['ruolo']); ?></p>
                </div>
                <nav class="space-y-2">
                    <a href="segreteria.php" class="flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition">
                        <span>📅</span> Prenotazioni
                    </a>
                    <a href="stampa_qrcode.php" class="flex items-center gap-3 p-3 rounded-lg bg-[#8B0000] text-white">
                        <span>🖨️</span> Stampa QR Code
                    </a>
                    <a href="logout.php" class="flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-red-600 hover:text-white transition mt-4 border-t pt-4">
                        <span>🚪</span> Logout
                    </a>
                </nav>
            </div>
        </aside>
        
        <main class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-[#8B0000] mb-6">🖨️ Stampa QR Code Personale</h1>
            
            <!-- Stampa Massiva -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8 card-hover transition">
                <div class="flex items-center gap-4 mb-4">
                    <div class="text-5xl">📄</div>
                    <div>
                        <h2 class="text-xl font-bold text-[#8B0000]">Stampa Massiva (Tutto il Personale)</h2>
                        <p class="text-gray-600 text-sm">Genera un documento A4 con tutti i QR Code del personale in forza, organizzati in griglia 3x3 con linee di taglio.</p>
                    </div>
                </div>
                <a href="?action=massiva" class="inline-block bg-[#8B0000] text-white px-8 py-3 rounded-xl font-bold hover:bg-[#6B0000] transition transform hover:scale-105">
                    🖨️ Genera PDF / Stampa Massiva
                </a>
            </div>
            
            <!-- Stampa Singola -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover transition">
                <div class="flex items-center gap-4 mb-4">
                    <div class="text-5xl">👤</div>
                    <div>
                        <h2 class="text-xl font-bold text-[#8B0000]">Stampa Singola</h2>
                        <p class="text-gray-600 text-sm">Seleziona un singolo militare per stampare il suo QR Code personale.</p>
                    </div>
                </div>
                
                <form method="GET" class="flex flex-wrap gap-4 items-end">
                    <input type="hidden" name="action" value="single">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Seleziona Personale</label>
                        <select name="cf" required class="w-full border-2 border-gray-200 rounded-lg p-3 focus:border-[#8B0000] outline-none">
                            <option value="">-- Seleziona un militare --</option>
                            <?php 
                            $personale_lista->reset();
                            while($row = $personale_lista->fetchArray(SQLITE3_ASSOC)): 
                            ?>
                            <option value="<?php echo $row['codice_fiscale']; ?>">
                                <?php echo htmlspecialchars($row['cognome'] . ' ' . $row['nome'] . ' - ' . $row['grado'] . ' - ' . ($row['uo_nome'] ?? '')); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" class="bg-[#8B0000] text-white px-8 py-3 rounded-xl font-bold hover:bg-[#6B0000] transition">
                        👤 Visualizza e Stampa QR
                    </button>
                </form>
            </div>
            
            <!-- Info -->
            <div class="mt-8 p-4 bg-blue-50 rounded-lg border-l-4 border-blue-500">
                <p class="text-sm text-blue-800">
                    <strong>ℹ️ Informazioni:</strong><br>
                    • La stampa massiva genera un documento formato A4 con griglia 3x3.<br>
                    • Ogni QR Code è accompagnato da nome, cognome, grado, reparto e codice fiscale.<br>
                    • Le linee tratteggiate facilitano il ritaglio dei singoli QR Code.
                </p>
            </div>
        </main>
    </div>
</body>
</html>