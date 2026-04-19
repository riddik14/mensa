<?php
require_once '../db_config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uscita Mensa - Valuta il Servizio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { padding: 20px; background: white; font-family: Arial, sans-serif; }
        
        .scanner-container {
            background: #000;
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 20px;
            width: 100%;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
        }
        
        #qr-reader-valuta {
            width: 100%;
            min-height: 400px;
        }
        
        #qr-reader-valuta video {
            width: 100% !important;
            height: auto !important;
            object-fit: cover;
        }
        
        #qr-reader-valuta__scan_region {
            background: transparent !important;
        }
        
        .user-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #8B0000, #5a0000);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 50px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            max-width: 500px;
            display: block;
            margin: 10px auto;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #8B0000;
            color: #8B0000;
            padding: 12px;
            border-radius: 50px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            max-width: 500px;
            display: block;
            margin: 10px auto;
        }
        
        .rating-btn {
            font-size: 48px;
            padding: 20px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
            background: #f0f0f0;
            display: inline-block;
            margin: 0 10px;
            text-align: center;
        }
        
        .rating-btn:hover { transform: scale(1.05); }
        .rating-btn.selected { background: #8B0000; color: white; }
        .rating-1 { color: #dc2626; }
        .rating-2 { color: #f59e0b; }
        .rating-3 { color: #10b981; }
        
        .hidden { display: none; }
        
        .permanenza-info {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
            padding: 10px;
            margin: 10px auto;
            border-radius: 8px;
            max-width: 500px;
        }
        
        .warning-permanenza {
            background: #fef3c7;
            border-left-color: #f59e0b;
        }
        
        .alert-permanenza {
            background: #fee2e2;
            border-left-color: #dc2626;
        }
        
        .flex-input {
            display: flex;
            gap: 10px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .flex-input input { flex: 1; }
        .flex-input button { padding: 10px 20px; }
        
        .rating-container {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        
        @media (max-width: 640px) {
            body { padding: 10px; }
            .scanner-container { max-width: 100%; }
            #qr-reader-valuta { min-height: 350px; }
            .rating-btn { font-size: 36px; padding: 15px; margin: 0 5px; }
        }
    </style>
</head>
<body>
    <div id="step-1">
        <h3 class="text-2xl font-bold mb-4 text-center">🚪 Uscita Mensa</h3>
        <p class="text-center text-gray-600 mb-4">Scansiona il tuo QR Code per registrare l'uscita</p>
        <div class="scanner-container">
            <div id="qr-reader-valuta"></div>
        </div>
        <p class="text-center text-gray-500 mt-2">Posiziona il QR Code davanti alla fotocamera</p>
        <div class="relative my-4 max-w-[500px] mx-auto">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-300"></div></div>
            <div class="relative flex justify-center text-sm"><span class="px-2 bg-white text-gray-500">oppure</span></div>
        </div>
        <div class="flex-input">
            <input type="text" id="cf-manuale" placeholder="Inserisci codice fiscale manualmente" class="border-2 rounded-lg p-2 text-center uppercase" maxlength="16">
            <button onclick="verificaPersonaleManuale()" class="bg-gray-600 text-white px-4 py-2 rounded-lg">Cerca</button>
        </div>
    </div>
    <div id="step-2" style="display:none;">
        <div id="user-info" class="user-card"></div>
        <div id="permanenza-info" class="permanenza-info hidden"></div>
        <h3 class="text-xl font-bold text-center mb-4">Come valuti il servizio di oggi?</h3>
        <div class="rating-container">
            <div class="rating-btn rating-1 text-center" onclick="setValutazione(1)">
                <div class="text-6xl mb-2">😞</div>
                <div class="text-sm">Insoddisfatto</div>
            </div>
            <div class="rating-btn rating-2 text-center" onclick="setValutazione(2)">
                <div class="text-6xl mb-2">😐</div>
                <div class="text-sm">Soddisfatto</div>
            </div>
            <div class="rating-btn rating-3 text-center" onclick="setValutazione(3)">
                <div class="text-6xl mb-2">😊</div>
                <div class="text-sm">Molto soddisfatto</div>
            </div>
        </div>
        <div class="max-w-[500px] mx-auto mb-4">
            <label class="block text-gray-700 font-semibold mb-2">Commento (opzionale)</label>
            <textarea id="commento" rows="3" placeholder="Lascia un commento..." class="w-full border-2 rounded-lg p-2"></textarea>
        </div>
        <button onclick="inviaValutazioneEUscita()" class="btn-primary">📤 REGISTRA USCITA E INVIA VALUTAZIONE</button>
        <button onclick="reset()" class="btn-outline mt-4">🔄 Nuova scansione</button>
    </div>
    
    <script>
        let currentUser = null;
        let valutazioneSelezionata = null;
        let html5QrCode = null;
        let tempoPermanenza = null;
        
        function sendMessage(action, data) { window.parent.postMessage({ action: action, ...data }, '*'); }
        function playSound(type) { sendMessage('playSound', { sound: type }); }
        function showBanner(type, title, message) { sendMessage('showBanner', { type: type, title: title, message: message }); }
        
        function startScanner() {
            if(html5QrCode) return;
            const element = document.getElementById('qr-reader-valuta');
            if(!element) return;
            element.innerHTML = '';
            
            html5QrCode = new Html5Qrcode("qr-reader-valuta");
            const config = { 
                fps: 10, 
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0
            };
            
            html5QrCode.start({ facingMode: "environment" }, config, (decodedText) => {
                playSound('beep');
                verificaPersonale(decodedText);
            }).catch(err => { 
                console.error("Errore scanner:", err);
                element.innerHTML = '<p class="text-red-500 text-center p-4">⚠️ Errore fotocamera. Verifica i permessi.</p>';
            });
        }
        
        function verificaPersonaleManuale() {
            const cf = document.getElementById('cf-manuale').value.toUpperCase().trim();
            if(!cf || cf.length < 5) { alert('Inserisci un codice fiscale valido'); return; }
            verificaPersonale(cf);
        }
        
        function verificaPersonale(codiceFiscale) {
            fetch('../api/verifica_personale.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codice_fiscale: codiceFiscale })
            }).then(r => r.json()).then(data => {
                if(data.success) { currentUser = data.personale; caricaDatiAccesso(); }
                else { playSound('error'); alert('Personale non trovato'); reset(); }
            }).catch(() => { alert('Errore di connessione'); reset(); });
        }
        
        function caricaDatiAccesso() {
            fetch(`../api/get_accesso_attivo.php?cf=${currentUser.codice_fiscale}`).then(r => r.json()).then(data => {
                if(data.success && data.accesso) { tempoPermanenza = data.tempo_permanenza; mostraStep2(data); }
                else { alert('Nessun ingresso registrato per oggi'); reset(); }
            });
        }
        
        function mostraStep2(accessoData) {
            if(html5QrCode) { html5QrCode.stop(); html5QrCode = null; }
            document.getElementById('step-1').style.display = 'none';
            document.getElementById('step-2').style.display = 'block';
            document.getElementById('user-info').innerHTML = `<div class="text-4xl mb-2">👤</div><div class="text-xl font-bold">${currentUser.cognome} ${currentUser.nome}</div><div>${currentUser.grado} - ${currentUser.categoria}</div><div class="text-sm font-mono mt-2">CF: ${currentUser.codice_fiscale}</div>`;
            
            const permanenzaDiv = document.getElementById('permanenza-info');
            permanenzaDiv.classList.remove('hidden');
            let permanenzaClass = '', permanenzaMessage = '';
            if(tempoPermanenza <= 30) {
                permanenzaClass = 'permanenza-info';
                permanenzaMessage = `✅ Tempo di permanenza: ${tempoPermanenza} minuti (entro i 30 minuti previsti)`;
            } else if(tempoPermanenza <= 45) {
                permanenzaClass = 'permanenza-info warning-permanenza';
                permanenzaMessage = `⚠️ Tempo di permanenza: ${tempoPermanenza} minuti (superato di ${tempoPermanenza - 30} minuti)`;
            } else {
                permanenzaClass = 'permanenza-info alert-permanenza';
                permanenzaMessage = `❌ Tempo di permanenza: ${tempoPermanenza} minuti (superato di ${tempoPermanenza - 30} minuti)`;
            }
            permanenzaDiv.className = permanenzaClass;
            permanenzaDiv.innerHTML = `<p class="font-semibold">⏱️ Tempo di permanenza</p><p>${permanenzaMessage}</p><p class="text-xs mt-1">Ingresso: ${accessoData.ora_ingresso} | Uscita: ${new Date().toLocaleTimeString('it-IT')}</p>`;
            valutazioneSelezionata = null;
            document.querySelectorAll('.rating-btn').forEach(btn => btn.classList.remove('selected'));
        }
        
        function setValutazione(voto) {
            valutazioneSelezionata = voto;
            document.querySelectorAll('.rating-btn').forEach(btn => btn.classList.remove('selected'));
            document.querySelector(`.rating-btn.rating-${voto}`).classList.add('selected');
            playSound('beep');
        }
        
        function inviaValutazioneEUscita() {
            if(!valutazioneSelezionata) { alert('Seleziona una valutazione'); return; }
            const commento = document.getElementById('commento').value;
            fetch('../api/registra_uscita_e_valutazione.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    codice_fiscale: currentUser.codice_fiscale, 
                    valutazione: valutazioneSelezionata, 
                    commento: commento, 
                    tempo_permanenza: tempoPermanenza 
                })
            }).then(r => r.json()).then(data => {
                if(data.success) {
                    playSound('success');
                    let msg = 'Grazie per la tua valutazione!';
                    if(tempoPermanenza > 30) msg += `\n⚠️ Attenzione: hai superato il tempo massimo di permanenza (${tempoPermanenza} minuti).`;
                    alert(msg);
                    reset();
                } else { alert('Errore durante il salvataggio'); }
            });
        }
        
        function reset() {
            if(html5QrCode) { html5QrCode.stop(); html5QrCode = null; }
            currentUser = null;
            document.getElementById('step-1').style.display = 'block';
            document.getElementById('step-2').style.display = 'none';
            document.getElementById('cf-manuale').value = '';
            document.getElementById('commento').value = '';
            startScanner();
        }
        
        startScanner();
    </script>
</body>
</html>