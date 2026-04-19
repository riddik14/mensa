<?php
require_once '../db_config.php';

$oggi = date('Y-m-d');
$data_selezionata = $_GET['data'] ?? $oggi;
$confermato = $db->querySingle("SELECT confermato FROM conferme_mensa WHERE data_riferimento = '$data_selezionata'");
$default_tipo_pasto = $_COOKIE['default_tipo_pasto'] ?? 'pranzo';
$default_tipo_razione = $_COOKIE['default_tipo_razione'] ?? 'normale';

$personale_lista = $db->query("SELECT p.*, u.nome as uo_nome FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.attivo = 1 ORDER BY p.cognome");
$stats = getStatisticheProduzione($db, $data_selezionata);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prenotazione Pasti</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body style="padding: 20px; background: white;">
    <div id="step-1">
        <h3 class="text-xl font-bold mb-4 text-center">Passo 1: Scansiona il tuo QR Code</h3>
        <div class="scanner-container"><div id="qr-reader-prenota"></div></div>
        <p class="text-center text-gray-500 mt-2">Posiziona il QR Code davanti alla fotocamera</p>
        <div class="relative my-4 max-w-[500px] mx-auto"><div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-300"></div></div><div class="relative flex justify-center text-sm"><span class="px-2 bg-white text-gray-500">oppure</span></div></div>
        <div class="flex-input"><input type="text" id="cf-manuale" placeholder="Inserisci codice fiscale manualmente" maxlength="16"><button onclick="verificaPersonaleManuale()">Cerca</button></div>
    </div>
    <div id="step-2" style="display:none;">
        <div id="user-info" class="user-card"></div>
        <div id="orario-info" class="orario-info"></div>
        <h3 class="text-xl font-bold mb-4 text-center">Seleziona i giorni (max 7 giorni, dal giorno successivo)</h3>
        <div id="days-container" class="days-selector" style="max-width: 500px; margin: 0 auto;"></div>
        <div class="tipo-pasto-buttons"><button onclick="setTipoPasto('pranzo')" id="btn-pranzo" class="btn-tipo-pasto active">🍝 Pranzo (12:00-14:00)</button><button onclick="setTipoPasto('cena')" id="btn-cena" class="btn-tipo-pasto inactive">🍲 Cena (19:00-21:00)</button></div>
        <button onclick="confermaPrenotazioni()" class="btn-primary">✅ Conferma Nuove Prenotazioni</button>
        <div class="mt-4 p-3 bg-gray-100 rounded-lg" style="max-width: 500px; margin: 10px auto;"><p class="text-sm text-gray-600 font-semibold mb-2">🗑️ Annulla prenotazioni esistenti (solo future):</p><div id="prenotazioni-list" class="space-y-2 max-h-40 overflow-y-auto"></div></div>
        <button onclick="reset()" class="btn-outline">🔄 Nuova scansione</button>
    </div>
    
    <script>
        let currentUser = null, selectedDays = [], selectedTipoPasto = 'pranzo', html5QrCode = null, prenotazioniUtente = [], isScanning = false;
        
        function sendMessage(action, data) { window.parent.postMessage({ action: action, ...data }, '*'); }
        function playSound(type) { sendMessage('playSound', { sound: type }); }
        function showBanner(type, title, message, details, duration) { sendMessage('showBanner', { type: type, title: title, message: message, details: details, duration: duration }); }
        
        function startScanner() {
            if(html5QrCode || isScanning) return;
            const element = document.getElementById('qr-reader-prenota');
            if(!element) return;
            element.innerHTML = '';
            isScanning = true;
            html5QrCode = new Html5Qrcode("qr-reader-prenota");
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
                if(data.success) { currentUser = data.personale; caricaPrenotazioniUtente(() => mostraStep2()); }
                else { playSound('error'); showBanner('error', 'ERRORE', data.message); }
            }).catch(() => showBanner('error', 'ERRORE DI CONNESSIONE', 'Impossibile contattare il server'));
        }
        
        function caricaPrenotazioniUtente(callback) {
            if(!currentUser) return;
            fetch(`../api/storico_prenotazioni.php?cf=${currentUser.codice_fiscale}`).then(r => r.json()).then(data => {
                if(data.success) { prenotazioniUtente = data.prenotazioni; if(callback) callback(); }
            });
        }
        
        function mostraStep2() {
            stopScanner();
            document.getElementById('step-1').style.display = 'none';
            document.getElementById('step-2').style.display = 'block';
            document.getElementById('user-info').innerHTML = `<div class="text-4xl mb-2">👤</div><div class="text-xl font-bold">${currentUser.cognome} ${currentUser.nome}</div><div>${currentUser.grado} - ${currentUser.categoria}</div><div class="text-sm font-mono mt-2">CF: ${currentUser.codice_fiscale}</div>`;
            
            const oggi = new Date();
            const ore = String(oggi.getHours()).padStart(2,'0');
            const minuti = String(oggi.getMinutes()).padStart(2,'0');
            const oraCorrente = `${ore}:${minuti}`;
            const orarioInfo = document.getElementById('orario-info');
            if(oraCorrente > '09:00') {
                orarioInfo.innerHTML = '⚠️ ATTENZIONE: Sono passate le 09:00. Non è più possibile prenotare per oggi. Seleziona giorni futuri.';
                orarioInfo.classList.add('warning');
            } else {
                orarioInfo.innerHTML = 'ℹ️ È possibile prenotare fino alle 09:00 per il giorno stesso. Max 7 giorni.';
                orarioInfo.classList.remove('warning');
            }
            caricaGiorniDisponibili();
            aggiornaListaPrenotazioni();
        }
        
        function aggiornaListaPrenotazioni() {
            const container = document.getElementById('prenotazioni-list');
            const oggi = new Date(); oggi.setHours(0,0,0,0);
            // Solo prenotazioni future (data > oggi)
            const future = prenotazioniUtente.filter(p => new Date(p.data_prenotazione) > oggi && p.stato === 'prenotato');
            if(future.length === 0) { container.innerHTML = '<p class="text-gray-500 text-sm text-center py-2">Nessuna prenotazione futura</p>'; return; }
            let html = '';
            future.forEach(p => {
                const data = new Date(p.data_prenotazione).toLocaleDateString('it-IT');
                const pasto = p.tipo_pasto === 'pranzo' ? '🍝 Pranzo' : '🍲 Cena';
                html += `<div class="flex justify-between items-center bg-white p-2 rounded-lg border"><div><span class="font-medium">${data}</span><span class="text-gray-500 ml-2">${pasto}</span></div><button onclick="annullaPrenotazione(${p.id})" class="bg-red-600 text-white px-3 py-1 rounded-lg text-sm">🗑️ Annulla</button></div>`;
            });
            container.innerHTML = html;
        }
        
        function annullaPrenotazione(id) {
            if(!confirm('Annullare questa prenotazione?')) return;
            fetch('../api/elimina_prenotazione.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ prenotazione_id: id, codice_fiscale: currentUser.codice_fiscale })
            }).then(r => r.json()).then(data => {
                if(data.success) { 
                    playSound('success'); 
                    showBanner('success', 'PRENOTAZIONE ANNULLATA', data.message); 
                    caricaPrenotazioniUtente(() => { caricaGiorniDisponibili(); aggiornaListaPrenotazioni(); }); 
                } else { 
                    playSound('error'); 
                    showBanner('error', 'ERRORE', data.message); 
                }
            });
        }
        
        function caricaGiorniDisponibili() {
            const oggi = new Date();
            const oreCorrente = oggi.getHours();
            const giorni = [];
            // Mostra 7 giorni a partire da DOMANI (i+1)
            for(let i = 1; i <= 7; i++) {
                const data = new Date(oggi);
                data.setDate(oggi.getDate() + i);
                giorni.push(data);
            }
            const container = document.getElementById('days-container');
            container.innerHTML = giorni.map(data => {
                const giornoNum = data.getDay();
                const isWeekend = (giornoNum === 0 || giornoNum === 6);
                const weekendClass = isWeekend ? 'weekend' : '';
                const dataStr = data.toISOString().split('T')[0];
                const isPrenotato = prenotazioniUtente.some(p => p.data_prenotazione === dataStr && p.stato === 'prenotato');
                const iconaWeekend = isWeekend ? ' 🎉' : '';
                const nomeGiorno = data.toLocaleDateString('it-IT', { weekday: 'short' });
                
                return `<div class="day-checkbox ${weekendClass} ${isPrenotato ? 'disabled' : ''}" onclick="toggleDay(this,'${dataStr}')" ${isPrenotato ? 'style="opacity:0.5;pointer-events:none"' : ''}>
                            <input type="checkbox" value="${dataStr}" ${isPrenotato ? 'disabled' : ''}>
                            <div class="font-bold">${data.getDate()} ${data.toLocaleDateString('it-IT', { month: 'short' })}</div>
                            <div class="text-sm">${nomeGiorno}${iconaWeekend}</div>
                            ${isPrenotato ? '<div class="badge-prenotato mt-1">✅ Prenotato</div>' : ''}
                        </div>`;
            }).join('');
        }
        
        function toggleDay(el, day) {
            if(el.classList.contains('disabled')) return;
            el.classList.toggle('selected');
            const cb = el.querySelector('input');
            if(cb) cb.checked = !cb.checked;
            if(cb && cb.checked) { if(!selectedDays.includes(day)) selectedDays.push(day); playSound('beep'); }
            else { selectedDays = selectedDays.filter(d => d !== day); }
        }
        
        function setTipoPasto(tipo) {
            selectedTipoPasto = tipo;
            document.getElementById('btn-pranzo').className = `btn-tipo-pasto ${tipo === 'pranzo' ? 'active' : 'inactive'}`;
            document.getElementById('btn-cena').className = `btn-tipo-pasto ${tipo === 'cena' ? 'active' : 'inactive'}`;
            playSound('beep');
        }
        
        function confermaPrenotazioni() {
            if(selectedDays.length === 0) { playSound('error'); showBanner('error', 'ERRORE', 'Seleziona almeno un giorno'); return; }
            fetch('../api/prenota.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codice_fiscale: currentUser.codice_fiscale, giorni: selectedDays, tipo_pasto: selectedTipoPasto })
            }).then(r => r.json()).then(data => {
                if(data.success) {
                    playSound('success'); playSound('buon-appetito');
                    showBanner('success', 'PRENOTAZIONE CONFERMATA!', data.message, '', 4000);
                    selectedDays = [];
                    document.querySelectorAll('.day-checkbox.selected').forEach(cb => { cb.classList.remove('selected'); const inp = cb.querySelector('input'); if(inp) inp.checked = false; });
                    caricaPrenotazioniUtente(() => { caricaGiorniDisponibili(); aggiornaListaPrenotazioni(); });
                } else { playSound('error'); showBanner('error', 'ERRORE', data.message); }
            });
        }
        
        function reset() {
            stopScanner();
            currentUser = null; selectedDays = []; prenotazioniUtente = [];
            document.getElementById('step-1').style.display = 'block';
            document.getElementById('step-2').style.display = 'none';
            document.getElementById('cf-manuale').value = '';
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