<?php
require_once 'db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'segreteria'])) {
    header("Location: login.php");
    exit();
}

$uo_id_segreteria = $_SESSION['uo_id'] ?? null;
$ruolo_utente = $_SESSION['ruolo'];
$tab = $_GET['tab'] ?? 'prenotazioni';

// Filtro per Ufficio
if($ruolo_utente == 'segreteria' && !empty($uo_id_segreteria)) {
    $filtro_uo = "AND p.uo_id = " . intval($uo_id_segreteria);
    $uo_nome = $db->querySingle("SELECT nome FROM unita_organizzative WHERE id = $uo_id_segreteria");
} else {
    $filtro_uo = "";
    $uo_nome = "";
}

// Contatori per banner
$totale_pronti = $db->querySingle("SELECT COUNT(*) FROM richieste_sacchetti WHERE stato = 'pronto' $filtro_uo") + 
                 $db->querySingle("SELECT COUNT(*) FROM richieste_razione_k WHERE stato = 'pronto' $filtro_uo");
$totale_in_attesa = $db->querySingle("SELECT COUNT(*) FROM richieste_sacchetti WHERE stato = 'in_attesa' $filtro_uo") + 
                    $db->querySingle("SELECT COUNT(*) FROM richieste_razione_k WHERE stato = 'in_attesa' $filtro_uo");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Segreteria - Piemonte Cavalleria</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .sidebar-item:hover { background: #8B0000; color: white; transform: translateX(5px); transition: all 0.3s; }
        
        /* REGOLAZIONE ALTEZZA IFRAME - MODIFICA QUESTO VALORE */
        iframe { 
            border: none; 
            width: 100%; 
            height: 750px;  /* <--- MODIFICA QUESTA ALTEZZA (in pixel) */
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        /* Versione responsive per schermi piccoli */
        @media (max-width: 768px) {
            iframe { 
                height: 650px;  /* Altezza ridotta per mobile */
            }
        }
        
        /* Se vuoi altezza automatica, usa questa versione invece di quella sopra */
        /*
        iframe { 
            border: none; 
            width: 100%; 
            min-height: 600px;
            height: auto;
            background: white; 
            border-radius: 12px; 
        }
        */
        
        .tab-active { background: #8B0000; color: white; }
        .tab-inactive { background: #f3f4f6; color: #374151; }
        .tab-inactive:hover { background: #e5e7eb; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="w-72 bg-white shadow-xl">
            <div class="p-6 border-b"><div class="flex items-center gap-3"><div class="text-3xl">📋</div><div><h2 class="font-bold text-lg text-[#8B0000]">Piemonte Cavalleria</h2><p class="text-xs text-gray-500">Area Segreteria</p></div></div></div>
            <div class="p-4">
                <div class="mb-6 p-3 bg-gray-50 rounded-lg">
                    <p class="font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <p class="text-xs text-[#8B0000] mt-1">Ruolo: SEGRETERIA</p>
                    <?php if(!empty($uo_nome)): ?>
                        <p class="text-xs text-gray-600 mt-1">📁 Ufficio: <?php echo htmlspecialchars($uo_nome); ?></p>
                    <?php endif; ?>
                </div>
                <nav class="space-y-2">
                    <a href="segreteria.php?tab=prenotazioni" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='prenotazioni'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">📅 Pasti Normali</a>
                    <a href="segreteria.php?tab=richieste" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='richieste'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">📦 Razioni K e Sacchetti</a>
                    <a href="segreteria.php?tab=stato" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='stato'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">📊 Stato Richieste</a>
                    <a href="segreteria.php?tab=anagrafica" class="sidebar-item flex items-center gap-3 p-3 rounded-lg <?php echo $tab=='anagrafica'?'bg-[#8B0000] text-white':'text-gray-700'; ?>">👥 Anagrafica</a>
                    <a href="stampa_qrcode.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700">🖨️ Stampa QR Code</a>
                    <a href="logout.php" class="sidebar-item flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-red-600 hover:text-white mt-4 border-t pt-4">🚪 Logout</a>
                </nav>
            </div>
        </aside>
        
        <main class="flex-1 p-8">
            <!-- Banner avvisi -->
            <?php if($totale_pronti > 0): ?>
                <div class="mb-4 p-3 bg-green-100 border-l-4 border-green-600 rounded-lg flex justify-between items-center">
                    <span class="text-green-700">✅ <strong><?php echo $totale_pronti; ?></strong> richieste pronte per il ritiro</span>
                    <a href="segreteria.php?tab=stato#ritiri" class="bg-green-600 text-white px-3 py-1 rounded text-sm">Vedi →</a>
                </div>
            <?php endif; ?>
            <?php if($totale_in_attesa > 0): ?>
                <div class="mb-4 p-3 bg-yellow-100 border-l-4 border-yellow-600 rounded-lg flex justify-between items-center">
                    <span class="text-yellow-700">⏳ <strong><?php echo $totale_in_attesa; ?></strong> richieste in attesa di validazione</span>
                    <a href="segreteria.php?tab=stato#attesa" class="bg-yellow-600 text-white px-3 py-1 rounded text-sm">Vedi →</a>
                </div>
            <?php endif; ?>
            
            <!-- Contenuto con iframe -->
            <?php if($tab == 'prenotazioni'): ?>
                <iframe src="modules/segreteria_prenotazioni.php?uo=<?php echo urlencode($filtro_uo); ?>&uo_nome=<?php echo urlencode($uo_nome); ?>"></iframe>
            <?php elseif($tab == 'richieste'): ?>
                <iframe src="modules/segreteria_richieste.php?uo=<?php echo urlencode($filtro_uo); ?>&uo_nome=<?php echo urlencode($uo_nome); ?>"></iframe>
            <?php elseif($tab == 'stato'): ?>
                <iframe src="modules/segreteria_stato.php?uo=<?php echo urlencode($filtro_uo); ?>&uo_nome=<?php echo urlencode($uo_nome); ?>"></iframe>
            <?php elseif($tab == 'anagrafica'): ?>
                <iframe src="modules/segreteria_anagrafica.php?uo=<?php echo urlencode($filtro_uo); ?>&uo_nome=<?php echo urlencode($uo_nome); ?>"></iframe>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Script per regolare automaticamente l'altezza dell'iframe (opzionale) -->
    <script>
        function resizeIframe(iframe) {
            try {
                // Prova a ottenere l'altezza del contenuto
                var height = iframe.contentWindow.document.body.scrollHeight;
                if (height > 0) {
                    iframe.style.height = height + 30 + 'px';
                }
            } catch(e) {
                console.log('Non è possibile regolare automaticamente l\'altezza');
            }
        }
        
        // Applica a tutti gli iframe esistenti
        document.querySelectorAll('iframe').forEach(iframe => {
            iframe.addEventListener('load', function() {
                resizeIframe(this);
            });
            // Se l'iframe è già caricato
            if (iframe.contentWindow && iframe.contentWindow.document) {
                setTimeout(() => resizeIframe(iframe), 100);
            }
        });
    </script>
</body>
</html>