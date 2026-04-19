<?php
require_once '../db_config.php';

$oggi = date('Y-m-d');
$ora_corrente = date('H:i');
$confermato = $db->querySingle("SELECT confermato FROM conferme_mensa WHERE data_riferimento = '$oggi'");

function getPastoCorrente($db) {
    $ora = date('H:i');
    $orari = $db->query("SELECT tipo_pasto, ora_inizio, ora_fine FROM config_orari_mensa WHERE attivo = 1");
    while($o = $orari->fetchArray(SQLITE3_ASSOC)) {
        if($ora >= $o['ora_inizio'] && $ora <= $o['ora_fine']) return $o['tipo_pasto'];
    }
    return null;
}

$pasto_corrente = getPastoCorrente($db);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consuma Pasto</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body style="padding: 20px; background: white;">
    <div id="step-1">
        <h3 class="text-xl font-bold mb-4 text-center">🍽️ Ingresso Mensa</h3>
        <div id="orario-info" class="text-center mb-4"></div>
        <div class="scanner-container"><div id="qr-reader-consuma"></div></div>
        <p class="text-center text-gray-500 mt-2">Posiziona il QR Code davanti alla fotocamera</p>
        <div class="relative my-4 max-w-[500px] mx-auto"><div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-300"></div></div><div class="relative flex justify-center text-sm"><span class="px-2 bg-white text-gray-500">oppure</span></div></div>
        <div class="flex-input"><input type="text" id="cf-manuale" placeholder="Inserisci codice fiscale manualmente" maxlength="16"><button onclick="verificaPersonaleManuale()">Cerca</button></div>
    </div>
    <div id="step-2" style="display:none;">
        <div id="user-info" class="user-card"></div>
        <div id="override-indicator" class="hidden override-indicator mb-4 p-3 bg-yellow-100 border-l-4 border-yellow-600 rounded"><p class="text-yellow-800 font-semibold">🔓 MODALITÀ OPERATORE</p><p class="text-yellow-700 text-sm">Nessuna prenotazione trovata. Inserisci il codice abilitante per autorizzare.</p></div>
        <div class="form-group" style="max-width:500px;margin:0 auto 15px auto"><label class="block font-semibold mb-2">🔑 Codice Abilitante</label><input type="text" id="codice-abilitante" placeholder="Inserisci codice abilitante" class="w-full border-2 rounded-lg p-2 uppercase" autocomplete="off"><p class="text-xs text-gray-500 mt-1">Codice: <strong>MENSA2026</strong></p></div>
        <div id="pasto-corrente-info" class="text-center text-sm text-gray-500 mb-4"></div>
        <button onclick="confermaConsumazione()" id="btn-consuma" class="btn-primary">✅ CONSUMA E REGISTRA INGRESSO</button>
        <button onclick="reset()" class="btn-outline mt-4">🔄 Nuova scansione</button>
    </div>
    
    <script>
        let currentUser = null, overrideAttivo = false, cfInAttesa = null, html5QrCode = null, pastoCorrente = null, isScanning = false;
        
        function sendMessage(action, data) { window.parent.postMessage({ action: action, ...data }, '*'); }
        function playSound(type) { sendMessage('playSound', { sound: type }); }
        function showBanner(type, title, message, details, duration) { sendMessage('showBanner', { type: type, title: title, message: message, details: details, duration: duration }); }
        
        function aggiornaOrario() {
            const now = new Date();
            const orario = now.toLocaleTimeString('it-IT');
            const data = now.toLocaleDateString('it-IT');
            const orarioInfo = document.getElementById('orario-info');
            if(orarioInfo) orarioInfo.innerHTML = `<div class="timer-display">${orario}</div><div class="text-sm">${data}</div>`;
            fetch('../api/get_pasto_corrente.php').then(r => r.json()).then(data => {
                if(data.pasto) {
                    pastoCorrente = data.pasto;
                    const pastoInfo = document.getElementById('pasto-corrente-info');
                    if(pastoInfo) {
                        let icon = data.pasto === 'colazione' ? '☕' : (data.pasto === 'pranzo' ? '🍝' : '🍲');
                        pastoInfo.innerHTML = `<span class="pasto-indicator pasto-${data.pasto}">${icon} ${data.pasto.toUpperCase()} (${data.orario_inizio} - ${data.orario_fine})</span>`;
                    }
                } else {
                    pastoCorrente = null;
                    const pastoInfo = document.getElementById('pasto-corrente-info');
                    if(pastoInfo) pastoInfo.innerHTML = '<span class="pasto-indicator pasto-nullo">⏳ NESSUN PASTO IN CORSO</span>';
                }
            });
        }
        
        aggiornaOrario();
        setInterval(aggiornaOrario, 1000);
        
        function startScanner() {
            if(html5QrCode || isScanning) return;
            const element = document.getElementById('qr-reader-consuma');
            if(!element) return;
            element.innerHTML = '';
            isScanning = true;
            html5QrCode = new Html5Qrcode("qr-reader-consuma");
            html5QrCode.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 250, height: 250 } }, (decodedText) => {
                playSound('beep');
                verificaPersonale(decodedText);
            }).catch(err => { element.innerHTML = '<p class="text-red-500 text-center p-4">⚠️ Errore fotocamera</p>'; isScanning = false; html5QrCode = null; });
        }
        
        function stopScanner() { if(html5QrCode) { html5QrCode.stop().catch(e => console.log); html5QrCode = null; isScanning = false; } }
        
        function verificaPersonaleManuale() {
            const cf = document.getElementById('cf-manuale').value.toUpperCase().trim();
            if(!cf || cf.length < 5) { showBanner('error', 'ERRORE', 'Inserisci un codice fiscale valido'); return; }
            verificaPersonale(cf);
        }
        
        function verificaPersonale(codiceFiscale) {
            fetch('../api/verifica_personale.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codice_fiscale: codiceFiscale })
            }).then(r => r.json()).then(data => {
                if(data.success) { currentUser = data.personale; mostraStep2(); }
                else { playSound('error'); showBanner('error', 'ERRORE', data.message); reset(); }
            }).catch(() => showBanner('error', 'ERRORE DI CONNESSIONE', 'Impossibile contattare il server'));
        }
        
        function mostraStep2() {
            stopScanner();
            document.getElementById('step-1').style.display = 'none';
            document.getElementById('step-2').style.display = 'block';
            document.getElementById('user-info').innerHTML = `<div class="text-4xl mb-2">👤</div><div class="text-xl font-bold">${currentUser.cognome} ${currentUser.nome}</div><div>${currentUser.grado} - ${currentUser.categoria}</div><div class="text-sm font-mono mt-2">CF: ${currentUser.codice_fiscale}</div>`;
            overrideAttivo = false; cfInAttesa = null;
            document.getElementById('override-indicator').classList.add('hidden');
            document.getElementById('codice-abilitante').value = '';
            if(pastoCorrente) verificaPrenotazioneAutomatica();
            else showBanner('warning', 'NESSUN PASTO IN CORSO', 'Attendi l\'orario di apertura della mensa.', '', 5000);
        }
        
        function verificaPrenotazioneAutomatica() {
            if(!pastoCorrente) return;
            fetch('../api/consuma.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codice_fiscale: currentUser.codice_fiscale, tipo_pasto: pastoCorrente, codice_abilitante: '', override_attivato: false })
            }).then(r => r.json()).then(data => {
                if(data.success) {
                    playSound('cassa'); playSound('buon-appetito');
                    registraIngresso();
                    showBanner('success', 'INGRESSO REGISTRATO!', `Benvenuto ${currentUser.cognome} ${currentUser.nome}!\nPasto: ${pastoCorrente.toUpperCase()}`, '', 4000);
                    setTimeout(() => reset(), 3000);
                } else if(data.richiede_override) {
                    playSound('error');
                    overrideAttivo = true; cfInAttesa = data.cf;
                    document.getElementById('override-indicator').classList.remove('hidden');
                    const btn = document.getElementById('btn-consuma');
                    btn.textContent = '🔓 AUTORIZZA CONSUMAZIONE';
                    btn.className = 'btn-warning';
                    showBanner('warning', 'PRENOTAZIONE NON TROVATA', data.message, `<div>CF: ${data.cf}<br>${data.personale?.cognome} ${data.personale?.nome}</div>`, 10000);
                    const codiceInput = document.getElementById('codice-abilitante');
                    if(codiceInput) { codiceInput.classList.add('border-yellow-500', 'bg-yellow-50'); codiceInput.placeholder = 'Inserisci codice abilitante'; codiceInput.focus(); }
                } else { showBanner('error', 'ERRORE', data.message); }
            });
        }
        
        function registraIngresso() {
            fetch('../api/registra_ingresso.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codice_fiscale: currentUser.codice_fiscale, tipo_pasto: pastoCorrente })
            }).catch(e => console.log);
        }
        
        function confermaConsumazione() {
            if(!pastoCorrente) { showBanner('error', 'ERRORE', 'Nessun pasto in corso'); return; }
            const codice = document.getElementById('codice-abilitante').value.toUpperCase().trim();
            if(overrideAttivo && cfInAttesa) {
                fetch('../api/consuma.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ codice_fiscale: cfInAttesa, tipo_pasto: pastoCorrente, codice_abilitante: codice, override_attivato: true })
                }).then(r => r.json()).then(data => {
                    if(data.success && data.override_attivato) {
                        playSound('cassa'); playSound('buon-appetito');
                        registraIngresso();
                        showBanner('success', 'INGRESSO AUTORIZZATO!', `Accesso consentito per ${currentUser.cognome} ${currentUser.nome}`, '', 4000);
                        setTimeout(() => reset(), 3000);
                    } else { playSound('error'); showBanner('error', 'ERRORE', data.message); }
                });
                return;
            }
            fetch('../api/consuma.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codice_fiscale: currentUser.codice_fiscale, tipo_pasto: pastoCorrente, codice_abilitante: codice, override_attivato: false })
            }).then(r => r.json()).then(data => {
                if(data.success) {
                    playSound('cassa'); playSound('buon-appetito');
                    registraIngresso();
                    showBanner('success', 'INGRESSO REGISTRATO!', `Benvenuto ${currentUser.cognome} ${currentUser.nome}!`, '', 4000);
                    setTimeout(() => reset(), 3000);
                } else if(data.richiede_override) {
                    playSound('error');
                    overrideAttivo = true; cfInAttesa = data.cf;
                    document.getElementById('override-indicator').classList.remove('hidden');
                    const btn = document.getElementById('btn-consuma');
                    btn.textContent = '🔓 AUTORIZZA CONSUMAZIONE';
                    btn.className = 'btn-warning';
                    showBanner('warning', 'PRENOTAZIONE NON TROVATA', data.message, `<div>CF: ${data.cf}<br>${data.personale?.cognome} ${data.personale?.nome}</div>`, 10000);
                    const codiceInput = document.getElementById('codice-abilitante');
                    if(codiceInput) { codiceInput.classList.add('border-yellow-500', 'bg-yellow-50'); codiceInput.placeholder = 'Inserisci codice abilitante'; codiceInput.focus(); }
                } else { showBanner('error', 'ERRORE', data.message); }
            });
        }
        
        function reset() {
            stopScanner();
            currentUser = null; overrideAttivo = false; cfInAttesa = null;
            document.getElementById('step-1').style.display = 'block';
            document.getElementById('step-2').style.display = 'none';
            document.getElementById('cf-manuale').value = '';
            document.getElementById('codice-abilitante').value = '';
            document.getElementById('codice-abilitante').classList.remove('border-yellow-500', 'bg-yellow-50');
            document.getElementById('override-indicator').classList.add('hidden');
            const btn = document.getElementById('btn-consuma');
            btn.textContent = '✅ CONSUMA E REGISTRA INGRESSO';
            btn.className = 'btn-primary';
            startScanner();
        }
        
        window.addEventListener('message', function(event) {
            if(event.data && event.data.action === 'reset') reset();
            if(event.data && event.data.action === 'startScanner') startScanner();
            if(event.data && event.data.action === 'stopScanner') stopScanner();
        });
        
        window.addEventListener('load', function() { startScanner(); });
    </script>
</body>
</html>