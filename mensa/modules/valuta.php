<?php
require_once '../db_config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uscita Mensa - Valuta il Servizio</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body style="padding: 20px; background: white;">
    <div id="step-1">
        <h3 class="text-2xl font-bold mb-4 text-center">🚪 Uscita Mensa</h3>
        <p class="text-center text-gray-600 mb-4">Scansiona il tuo QR Code per registrare l'uscita</p>
        <div class="scanner-container"><div id="qr-reader-valuta"></div></div>
        <p class="text-center text-gray-500 mt-2">Posiziona il QR Code davanti alla fotocamera</p>
        <div class="relative my-4 max-w-[500px] mx-auto"><div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-300"></div></div><div class="relative flex justify-center text-sm"><span class="px-2 bg-white text-gray-500">oppure</span></div></div>
        <div class="flex-input"><input type="text" id="cf-manuale" placeholder="Inserisci codice fiscale manualmente" maxlength="16"><button onclick="verificaPersonaleManuale()">Cerca</button></div>
    </div>
    <div id="step-2" style="display:none;">
        <div id="user-info" class="user-card"></div>
        <div id="permanenza-info" class="permanenza-info hidden"></div>
        <h3 class="text-xl font-bold text-center mb-4">Come valuti il servizio di oggi?</h3>
        <div class="rating-container">
            <div class="rating-btn rating-1 text-center" onclick="setValutazione(1)"><div class="text-6xl mb-2">😞</div><div class="text-sm">Insoddisfatto</div></div>
            <div class="rating-btn rating-2 text-center" onclick="setValutazione(2)"><div class="text-6xl mb-2">😐</div><div class="text-sm">Soddisfatto</div></div>
            <div class="rating-btn rating-3 text-center" onclick="setValutazione(3)"><div class="text-6xl mb-2">😊</div><div class="text-sm">Molto soddisfatto</div></div>
        </div>
        <div class="max-w-[500px] mx-auto mb-4"><label class="block text-gray-700 font-semibold mb-2">Commento (opzionale)</label><textarea id="commento" rows="3" placeholder="Lascia un commento..." class="w-full border-2 rounded-lg p-2"></textarea></div>
        <button onclick="inviaValutazioneEUscita()" class="btn-primary">📤 REGISTRA USCITA E INVIA VALUTAZIONE</button>
        <button onclick="reset()" class="btn-outline mt-4">🔄 Nuova scansione</button>
    </div>
    
    <script>
        let currentUser = null, valutazioneSelezionata = null, html5QrCode = null, tempoPermanenza = null, isScanning = false;
        
        function sendMessage(action, data) { window.parent.postMessage({ action: action, ...data }, '*'); }
        function playSound(type) { sendMessage('playSound', { sound: type }); }
        
        function startScanner() {
            if(html5QrCode || isScanning) return;
            const element = document.getElementById('qr-reader-valuta');
            if(!element) return;
            element.innerHTML = '';
            isScanning = true;
            html5QrCode = new Html5Qrcode("qr-reader-valuta");
            html5QrCode.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 250, height: 250 } }, (decodedText) => {
                playSound('beep');
                verificaPersonale(decodedText);
            }).catch(err => { element.innerHTML = '<p class="text-red-500 text-center p-4">⚠️ Errore fotocamera</p>'; isScanning = false; html5QrCode = null; });
        }
        
        function stopScanner() { if(html5QrCode) { html5QrCode.stop().catch(e => console.log); html5QrCode = null; isScanning = false; } }
        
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
            stopScanner();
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
                body: JSON.stringify({ codice_fiscale: currentUser.codice_fiscale, valutazione: valutazioneSelezionata, commento: commento, tempo_permanenza: tempoPermanenza })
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
            stopScanner();
            currentUser = null;
            document.getElementById('step-1').style.display = 'block';
            document.getElementById('step-2').style.display = 'none';
            document.getElementById('cf-manuale').value = '';
            document.getElementById('commento').value = '';
            startScanner();
        }
        
        window.addEventListener('load', function() { startScanner(); });
    </script>
</body>
</html>