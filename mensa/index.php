<?php
require_once 'db_config.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Piemonte Cavalleria - Sistema Mensa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Stili aggiuntivi per i giorni di prenotazione */
        .days-selector {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin: 20px 0;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        @media (max-width: 700px) {
            .days-selector { grid-template-columns: repeat(4, 1fr); }
        }
        @media (max-width: 500px) {
            .days-selector { grid-template-columns: repeat(3, 1fr); }
        }
        .day-checkbox {
            background: #f0f0f0;
            border-radius: 10px;
            padding: 12px 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .day-checkbox.selected {
            background: #8B0000;
            color: white;
            border-color: #D4AF37;
        }
        .day-checkbox.disabled {
            background: #ddd;
            color: #999;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .day-checkbox.weekend {
            background: #ffe5e5;
        }
        .badge-prenotato {
            display: inline-block;
            background: #fef3c7;
            color: #d97706;
            font-size: 9px;
            padding: 2px 6px;
            border-radius: 10px;
            margin-top: 4px;
        }
        .tipo-pasto-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        .btn-tipo-pasto {
            flex: 1;
            padding: 0.75rem;
            border-radius: 0.75rem;
            font-weight: bold;
            border: 2px solid #e2e8f0;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-tipo-pasto.active {
            border-color: #8B0000;
            color: #8B0000;
        }
        .btn-tipo-pasto.inactive {
            border-color: #e2e8f0;
            color: #9ca3af;
        }
        .btn-primary {
            background: linear-gradient(135deg, #8B0000, #5a0000);
            color: white;
            padding: 0.9375rem;
            border: none;
            border-radius: 3.125rem;
            font-size: 1.125rem;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            max-width: 500px;
            display: block;
            margin: 0.625rem auto;
        }
        .btn-outline {
            background: transparent;
            border: 2px solid #8B0000;
            color: #8B0000;
            padding: 0.75rem;
            border-radius: 3.125rem;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            max-width: 500px;
            display: block;
            margin: 0.625rem auto;
        }
        .flex-input {
            display: flex;
            gap: 10px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        .flex-input input {
            flex: 1;
            border: 2px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.5rem;
            text-align: center;
            text-transform: uppercase;
        }
        .flex-input button {
            background: #6b7280;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <audio id="sound-success" preload="auto"><source src="https://www.myinstants.com/media/sounds/win.mp3" type="audio/mpeg"></audio>
    <audio id="sound-error" preload="auto"><source src="https://www.myinstants.com/media/sounds/error-sound.mp3" type="audio/mpeg"></audio>
    <audio id="sound-beep" preload="auto"><source src="https://www.myinstants.com/media/sounds/beep-07.mp3" type="audio/mpeg"></audio>
    
    <nav class="navbar">
        <div class="navbar-container">
            <div class="logo"><div class="logo-icon">🛡️</div><div><h1>Piemonte Cavalleria</h1><p>2° Reggimento - Sistema Mensa</p></div></div>
            <div class="nav-buttons">
                <button onclick="openModal('prenota')" class="btn-nav btn-prenota">📅 PRENOTA / ANNULLA</button>
                <button onclick="openModal('consuma')" class="btn-nav btn-consuma">🍽️ CONSUMA</button>
                <a href="login.php" class="btn-nav btn-area-riservata">🔐 AREA RISERVATA</a>
            </div>
        </div>
    </nav>
    
    <div class="hero"><div class="hero-icon">⚔️ 🐎 🛡️</div><h1>Benvenuti al Sistema Mensa</h1><p>Prenota il tuo pasto (max 15 giorni) e utilizza il QR Code</p></div>
    
    <!-- MODAL PRENOTA -->
    <div id="modalPrenota" class="modal-fullscreen">
        <div class="modal-header"><h2>📅 Prenota / Annulla Pasto</h2><button class="close-btn" onclick="closeModal('prenota')">&times;</button></div>
        <div class="modal-content">
            <div id="prenota-step-1">
                <h3 class="text-xl font-bold mb-4 text-center">Passo 1: Scansiona il tuo QR Code</h3>
                <div class="scanner-container"><div id="qr-reader-prenota"></div></div>
                <p class="text-center text-gray-500 mt-2">Posiziona il QR Code davanti alla fotocamera</p>
                <div class="relative my-4 max-w-[500px] mx-auto"><div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-300"></div></div><div class="relative flex justify-center text-sm"><span class="px-2 bg-white text-gray-500">oppure</span></div></div>
                <div class="flex-input"><input type="text" id="cf-manuale-prenota" placeholder="Inserisci codice fiscale manualmente" maxlength="16"><button onclick="verificaPersonaleManualePrenota()">Cerca</button></div>
            </div>
            <div id="prenota-step-2" style="display:none;">
                <div id="prenota-user-info" class="user-card"></div>
                <div id="prenota-orario-info" class="orario-info"></div>
                <h3 class="text-xl font-bold mb-4 text-center">Seleziona i giorni (max 15 giorni)</h3>
                <div id="days-container" class="days-selector"></div>
                <div class="tipo-pasto-buttons">
                    <button onclick="setTipoPasto('colazione')" id="btn-colazione" class="btn-tipo-pasto active">☕ Colazione</button>
                    <button onclick="setTipoPasto('pranzo')" id="btn-pranzo" class="btn-tipo-pasto inactive">🍝 Pranzo</button>
                    <button onclick="setTipoPasto('cena')" id="btn-cena" class="btn-tipo-pasto inactive">🍲 Cena</button>
                </div>
                <button onclick="confermaPrenotazioni()" class="btn-primary">✅ Conferma Prenotazioni</button>
                <div class="mt-4 p-3 bg-gray-100 rounded-lg" style="max-width: 500px; margin: 10px auto;">
                    <p class="text-sm text-gray-600 font-semibold mb-2">🗑️ Annulla prenotazioni esistenti:</p>
                    <div id="prenotazioni-list" class="space-y-2 max-h-40 overflow-y-auto"></div>
                </div>
                <button onclick="resetPrenota()" class="btn-outline">🔄 Nuova scansione</button>
            </div>
        </div>
    </div>
    
    <!-- MODAL CONSUMA -->
    <div id="modalConsuma" class="modal-fullscreen">
        <div class="modal-header"><h2>🍽️ Consuma Pasto</h2><button class="close-btn" onclick="closeModal('consuma')">&times;</button></div>
        <div class="modal-content">
            <div id="consuma-step-1">
                <h3 class="text-xl font-bold mb-4 text-center">🍽️ Ingresso Mensa</h3>
                <div id="consuma-orario-info" class="text-center mb-4"><div class="timer-display" id="orario-corrente"></div></div>
                <div class="scanner-container"><div id="qr-reader-consuma"></div></div>
                <p class="text-center text-gray-500 mt-2">Posiziona il QR Code davanti alla fotocamera</p>
                <div class="relative my-4 max-w-[500px] mx-auto"><div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-300"></div></div><div class="relative flex justify-center text-sm"><span class="px-2 bg-white text-gray-500">oppure</span></div></div>
                <div class="flex-input"><input type="text" id="cf-manuale-consuma" placeholder="Inserisci codice fiscale manualmente" maxlength="16"><button onclick="verificaPersonaleManualeConsuma()">Cerca</button></div>
            </div>
            <div id="consuma-step-2" style="display:none;">
                <div id="consuma-user-info" class="user-card"></div>
                <div id="override-indicator" class="hidden mb-4 p-3 bg-yellow-100 border-l-4 border-yellow-600 rounded">
                    <p class="text-yellow-800 font-semibold">🔓 MODALITÀ OPERATORE</p>
                    <p class="text-yellow-700 text-sm">Nessuna prenotazione trovata. Inserisci il codice abilitante per autorizzare.</p>
                </div>
                <div class="form-group" style="max-width:500px;margin:0 auto 15px auto">
                    <label class="block font-semibold mb-2">🔑 Codice Abilitante</label>
                    <input type="text" id="codice-abilitante" placeholder="Inserisci codice abilitante" class="w-full border-2 rounded-lg p-2 uppercase" autocomplete="off">
                    <p class="text-xs text-gray-500 mt-1">Codice: <strong>MENSA2026</strong></p>
                </div>
                <div id="pasto-corrente-info" class="text-center text-sm text-gray-500 mb-4"></div>
                <button onclick="confermaConsumazione()" id="btn-consuma" class="btn-primary">✅ CONSUMA E REGISTRA INGRESSO</button>
                <button onclick="resetConsuma()" class="btn-outline mt-4">🔄 Nuova scansione</button>
            </div>
        </div>
    </div>
    
    <footer class="footer"><p>Conforme al D.P.R. 90/2010 - GDPR compliant</p><p>© 2° Reggimento Piemonte Cavalleria</p></footer>
    
    <script>
        // ============================================
        // VARIABILI GLOBALI PRENOTA
        // ============================================
        let currentUserPrenota = null;
        let selectedDays = [];
        let selectedTipoPasto = 'colazione';
        let html5QrCodePrenota = null;
        let prenotazioniUtente = [];
        let isScanningPrenota = false;
        
        // ============================================
        // VARIABILI GLOBALI CONSUMA
        // ============================================
        let currentUserConsuma = null;
        let overrideAttivo = false;
        let cfInAttesa = null;
        let html5QrCodeConsuma = null;
        let pastoCorrente = null;
        let isScanningConsuma = false;
        
        // ============================================
        // FUNZIONI COMUNI
        // ============================================
        function playSound(type) {
            let audio = document.getElementById('sound-' + type);
            if(audio) { audio.currentTime = 0; audio.play().catch(e => console.log('Audio non supportato')); }
        }
        
        function showBanner(type, title, message, details, duration) {
            document.querySelectorAll('.center-banner, .overlay-banner').forEach(el => el.remove());
            const overlay = document.createElement('div'); overlay.className = 'overlay-banner'; document.body.appendChild(overlay);
            const banner = document.createElement('div'); banner.className = `center-banner banner-${type}`;
            let icon = type === 'success' ? '✅' : (type === 'warning' ? '⚠️' : '❌');
            banner.innerHTML = `<div class="banner-content"><div class="banner-icon">${icon}</div><div class="banner-title">${title}</div><div class="banner-message">${message}</div>${details ? `<div class="banner-details">${details}</div>` : ''}<button class="banner-close" onclick="closeBanner()">Chiudi</button></div>`;
            document.body.appendChild(banner);
            setTimeout(() => closeBanner(), duration || 4000);
        }
        
        function closeBanner() {
            const banner = document.querySelector('.center-banner'), overlay = document.querySelector('.overlay-banner');
            if(banner) { banner.classList.add('fade-out'); setTimeout(() => banner.remove(), 300); }
            if(overlay) overlay.remove();
        }
        
        function openModal(type) {
            const modal = document.getElementById('modal' + type.charAt(0).toUpperCase() + type.slice(1));
            if(modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
                if(type === 'prenota') {
                    setTimeout(() => startScannerPrenota(), 500);
                } else {
                    setTimeout(() => startScannerConsuma(), 500);
                }
            }
        }
        
        function closeModal(type) {
            const modal = document.getElementById('modal' + type.charAt(0).toUpperCase() + type.slice(1));
            if(modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
                if(type === 'prenota') {
                    if(html5QrCodePrenota) { html5QrCodePrenota.stop().catch(e => console.log); html5QrCodePrenota = null; isScanningPrenota = false; }
                } else {
                    if(html5QrCodeConsuma) { html5QrCodeConsuma.stop().catch(e => console.log); html5QrCodeConsuma = null; isScanningConsuma = false; }
                }
            }
        }
        
        // ============================================
        // FUNZIONI PRENOTA
        // ============================================
        function startScannerPrenota() {
            if(html5QrCodePrenota || isScanningPrenota) return;
            const element = document.getElementById('qr-reader-prenota');
            if(!element) return;
            element.innerHTML = '';
            isScanningPrenota = true;
            html5QrCodePrenota = new Html5Qrcode("qr-reader-prenota");
            html5QrCodePrenota.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 250, height: 250 } }, (decodedText) => {
                playSound('beep');
                verificaPersonalePrenota(decodedText);
            }).catch(err => { 
                element.innerHTML = '<p class="text-red-500 text-center p-4">⚠️ Errore fotocamera</p>';
                isScanningPrenota = false; 
                html5QrCodePrenota = null; 
            });
        }
        
        function verificaPersonaleManualePrenota() {
            const cf = document.getElementById('cf-manuale-prenota').value.toUpperCase().trim();
            if(!cf || cf.length < 5) { showBanner('error', 'ERRORE', 'Inserisci un codice fiscale valido'); return; }
            verificaPersonalePrenota(cf);
        }
        
        function verificaPersonalePrenota(codiceFiscale) {
            fetch('api/verifica_personale.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codice_fiscale: codiceFiscale })
            }).then(r => r.json()).then(data => {
                if(data.success) { 
                    currentUserPrenota = data.personale; 
                    caricaPrenotazioniUtente(() => mostraStepPrenota()); 
                } else { 
                    playSound('error'); 
                    showBanner('error', 'ERRORE', data.message); 
                }
            }).catch(() => showBanner('error', 'ERRORE DI CONNESSIONE', 'Impossibile contattare il server'));
        }
        
        function caricaPrenotazioniUtente(callback) {
            if(!currentUserPrenota) return;
            fetch(`api/storico_prenotazioni.php?cf=${currentUserPrenota.codice_fiscale}`).then(r => r.json()).then(data => {
                if(data.success) { prenotazioniUtente = data.prenotazioni; if(callback) callback(); }
            });
        }
        
        function mostraStepPrenota() {
            if(html5QrCodePrenota) { html5QrCodePrenota.stop(); html5QrCodePrenota = null; isScanningPrenota = false; }
            document.getElementById('prenota-step-1').style.display = 'none';
            document.getElementById('prenota-step-2').style.display = 'block';
            document.getElementById('prenota-user-info').innerHTML = `<div class="text-4xl mb-2">👤</div><div class="text-xl font-bold">${currentUserPrenota.cognome} ${currentUserPrenota.nome}</div><div>${currentUserPrenota.grado} - ${currentUserPrenota.categoria}</div><div class="text-sm font-mono mt-2">CF: ${currentUserPrenota.codice_fiscale}</div>`;
            
            const oggi = new Date();
            const ore = String(oggi.getHours()).padStart(2,'0');
            const minuti = String(oggi.getMinutes()).padStart(2,'0');
            const oraCorrente = `${ore}:${minuti}`;
            const orarioInfo = document.getElementById('prenota-orario-info');
            if(oraCorrente > '09:00') {
                orarioInfo.innerHTML = '⚠️ ATTENZIONE: Sono passate le 09:00. Non è più possibile prenotare per oggi. Seleziona giorni futuri.';
                orarioInfo.classList.add('warning');
            } else {
                orarioInfo.innerHTML = 'ℹ️ È possibile prenotare fino alle 09:00 per il giorno stesso. Max 15 giorni.';
                orarioInfo.classList.remove('warning');
            }
            caricaGiorniDisponibili();
            aggiornaListaPrenotazioni();
        }
        
        function aggiornaListaPrenotazioni() {
            const container = document.getElementById('prenotazioni-list');
            const oggi = new Date(); oggi.setHours(0,0,0,0);
            const future = prenotazioniUtente.filter(p => new Date(p.data_prenotazione) > oggi && p.stato === 'prenotato');
            if(future.length === 0) { container.innerHTML = '<p class="text-gray-500 text-sm text-center py-2">Nessuna prenotazione futura</p>'; return; }
            let html = '';
            future.forEach(p => {
                const data = new Date(p.data_prenotazione).toLocaleDateString('it-IT');
                const pasto = p.tipo_pasto === 'colazione' ? '☕ Colazione' : (p.tipo_pasto === 'pranzo' ? '🍝 Pranzo' : '🍲 Cena');
                html += `<div class="flex justify-between items-center bg-white p-2 rounded-lg border"><div><span class="font-medium">${data}</span><span class="text-gray-500 ml-2">${pasto}</span></div><button onclick="annullaPrenotazione(${p.id})" class="bg-red-600 text-white px-3 py-1 rounded-lg text-sm">🗑️ Annulla</button></div>`;
            });
            container.innerHTML = html;
        }
        
        function annullaPrenotazione(id) {
            if(!confirm('Annullare questa prenotazione?')) return;
            fetch('api/elimina_prenotazione.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ prenotazione_id: id, codice_fiscale: currentUserPrenota.codice_fiscale })
            }).then(r => r.json()).then(data => {
                if(data.success) { playSound('success'); showBanner('success', 'PRENOTAZIONE ANNULLATA', data.message); caricaPrenotazioniUtente(() => { caricaGiorniDisponibili(); aggiornaListaPrenotazioni(); }); }
                else { playSound('error'); showBanner('error', 'ERRORE', data.message); }
            });
        }
        
        function caricaGiorniDisponibili() {
            const oggi = new Date();
            const giorni = [];
            for(let i = 1; i <= 15; i++) {
                const data = new Date(oggi);
                data.setDate(oggi.getDate() + i);
                giorni.push(data);
            }
            const container = document.getElementById('days-container');
            container.innerHTML = giorni.map(data => {
                const isWeekend = data.getDay() === 0 || data.getDay() === 6;
                const dataStr = data.toISOString().split('T')[0];
                const isPrenotato = prenotazioniUtente.some(p => p.data_prenotazione === dataStr && p.stato === 'prenotato');
                return `<div class="day-checkbox ${isWeekend ? 'weekend' : ''} ${isPrenotato ? 'disabled' : ''}" onclick="toggleDay(this,'${dataStr}')" ${isPrenotato ? 'style="opacity:0.5;pointer-events:none"' : ''}>
                            <input type="checkbox" value="${dataStr}" ${isPrenotato ? 'disabled' : ''}>
                            <div class="font-bold">${data.getDate()} ${data.toLocaleDateString('it-IT', { month: 'short' })}</div>
                            <div class="text-sm">${data.toLocaleDateString('it-IT', { weekday: 'short' })}${isWeekend ? ' 🎉' : ''}</div>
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
            document.getElementById('btn-colazione').className = `btn-tipo-pasto ${tipo === 'colazione' ? 'active' : 'inactive'}`;
            document.getElementById('btn-pranzo').className = `btn-tipo-pasto ${tipo === 'pranzo' ? 'active' : 'inactive'}`;
            document.getElementById('btn-cena').className = `btn-tipo-pasto ${tipo === 'cena' ? 'active' : 'inactive'}`;
            playSound('beep');
        }
        
        function confermaPrenotazioni() {
            if(selectedDays.length === 0) { playSound('error'); showBanner('error', 'ERRORE', 'Seleziona almeno un giorno'); return; }
            fetch('api/prenota.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    codice_fiscale: currentUserPrenota.codice_fiscale, 
                    giorni: selectedDays, 
                    tipo_pasto: selectedTipoPasto 
                })
            }).then(r => r.json()).then(data => {
                if(data.success) {
                    playSound('success');
                    showBanner('success', 'PRENOTAZIONE CONFERMATA!', data.message, '', 4000);
                    selectedDays = [];
                    document.querySelectorAll('.day-checkbox.selected').forEach(cb => { cb.classList.remove('selected'); const inp = cb.querySelector('input'); if(inp) inp.checked = false; });
                    caricaPrenotazioniUtente(() => { caricaGiorniDisponibili(); aggiornaListaPrenotazioni(); });
                } else { playSound('error'); showBanner('error', 'ERRORE', data.message); }
            });
        }
        
        function resetPrenota() {
            if(html5QrCodePrenota) { html5QrCodePrenota.stop().catch(e => console.log); html5QrCodePrenota = null; isScanningPrenota = false; }
            currentUserPrenota = null; selectedDays = []; prenotazioniUtente = [];
            document.getElementById('prenota-step-1').style.display = 'block';
            document.getElementById('prenota-step-2').style.display = 'none';
            document.getElementById('cf-manuale-prenota').value = '';
            startScannerPrenota();
        }
        
        // ============================================
        // FUNZIONI CONSUMA
        // ============================================
        function aggiornaOrario() {
            const now = new Date();
            const orario = now.toLocaleTimeString('it-IT');
            const orarioInfo = document.getElementById('orario-corrente');
            if(orarioInfo) orarioInfo.innerHTML = orario;
            const ora = now.toTimeString().slice(0,5);
            if(ora >= '06:30' && ora <= '07:30') {
                pastoCorrente = 'colazione';
                document.getElementById('pasto-corrente-info').innerHTML = '<span class="pasto-indicator pasto-colazione">☕ COLAZIONE IN CORSO (06:30-07:30)</span>';
            } else if(ora >= '11:30' && ora <= '14:00') {
                pastoCorrente = 'pranzo';
                document.getElementById('pasto-corrente-info').innerHTML = '<span class="pasto-indicator pasto-pranzo">🍝 PRANZO IN CORSO (11:30-14:00)</span>';
            } else if(ora >= '18:30' && ora <= '20:00') {
                pastoCorrente = 'cena';
                document.getElementById('pasto-corrente-info').innerHTML = '<span class="pasto-indicator pasto-cena">🍲 CENA IN CORSO (18:30-20:00)</span>';
            } else {
                pastoCorrente = null;
                document.getElementById('pasto-corrente-info').innerHTML = '<span class="pasto-indicator pasto-nullo">⏳ NESSUN PASTO IN CORSO</span>';
            }
        }
        
        setInterval(aggiornaOrario, 1000);
        aggiornaOrario();
        
        function startScannerConsuma() {
            if(html5QrCodeConsuma || isScanningConsuma) return;
            const element = document.getElementById('qr-reader-consuma');
            if(!element) return;
            element.innerHTML = '';
            isScanningConsuma = true;
            html5QrCodeConsuma = new Html5Qrcode("qr-reader-consuma");
            html5QrCodeConsuma.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 250, height: 250 } }, (decodedText) => {
                playSound('beep');
                verificaPersonaleConsuma(decodedText);
            }).catch(err => { 
                element.innerHTML = '<p class="text-red-500 text-center p-4">⚠️ Errore fotocamera</p>';
                isScanningConsuma = false; 
                html5QrCodeConsuma = null; 
            });
        }
        
        function verificaPersonaleManualeConsuma() {
            const cf = document.getElementById('cf-manuale-consuma').value.toUpperCase().trim();
            if(!cf || cf.length < 5) { showBanner('error', 'ERRORE', 'Inserisci un codice fiscale valido'); return; }
            verificaPersonaleConsuma(cf);
        }
        
        function verificaPersonaleConsuma(codiceFiscale) {
            fetch('api/verifica_personale.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codice_fiscale: codiceFiscale })
            }).then(r => r.json()).then(data => {
                if(data.success) { currentUserConsuma = data.personale; mostraStepConsuma(); }
                else { playSound('error'); showBanner('error', 'ERRORE', data.message); resetConsuma(); }
            }).catch(() => showBanner('error', 'ERRORE DI CONNESSIONE', 'Impossibile contattare il server'));
        }
        
        function mostraStepConsuma() {
            if(html5QrCodeConsuma) { html5QrCodeConsuma.stop(); html5QrCodeConsuma = null; isScanningConsuma = false; }
            document.getElementById('consuma-step-1').style.display = 'none';
            document.getElementById('consuma-step-2').style.display = 'block';
            document.getElementById('consuma-user-info').innerHTML = `<div class="text-4xl mb-2">👤</div><div class="text-xl font-bold">${currentUserConsuma.cognome} ${currentUserConsuma.nome}</div><div>${currentUserConsuma.grado} - ${currentUserConsuma.categoria}</div><div class="text-sm font-mono mt-2">CF: ${currentUserConsuma.codice_fiscale}</div>`;
            overrideAttivo = false; cfInAttesa = null;
            document.getElementById('override-indicator').classList.add('hidden');
            document.getElementById('codice-abilitante').value = '';
            if(pastoCorrente) verificaPrenotazioneAutomatica();
            else showBanner('warning', 'NESSUN PASTO IN CORSO', 'Attendi l\'orario di apertura della mensa.', '', 5000);
        }
        
        function verificaPrenotazioneAutomatica() {
            if(!pastoCorrente) return;
            fetch('api/consuma.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    codice_fiscale: currentUserConsuma.codice_fiscale, 
                    tipo_pasto: pastoCorrente, 
                    codice_abilitante: '', 
                    override_attivato: false 
                })
            }).then(r => r.json()).then(data => {
                if(data.success) {
                    playSound('cassa');
                    registraIngresso();
                    showBanner('success', 'INGRESSO REGISTRATO!', `Benvenuto ${currentUserConsuma.cognome} ${currentUserConsuma.nome}!\nPasto: ${pastoCorrente.toUpperCase()}`, '', 4000);
                    setTimeout(() => resetConsuma(), 3000);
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
            fetch('api/registra_ingresso.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    codice_fiscale: currentUserConsuma.codice_fiscale, 
                    tipo_pasto: pastoCorrente 
                })
            }).catch(e => console.log);
        }
        
        function confermaConsumazione() {
            if(!pastoCorrente) { showBanner('error', 'ERRORE', 'Nessun pasto in corso'); return; }
            const codice = document.getElementById('codice-abilitante').value.toUpperCase().trim();
            if(overrideAttivo && cfInAttesa) {
                fetch('api/consuma.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        codice_fiscale: cfInAttesa, 
                        tipo_pasto: pastoCorrente, 
                        codice_abilitante: codice, 
                        override_attivato: true 
                    })
                }).then(r => r.json()).then(data => {
                    if(data.success && data.override_attivato) {
                        playSound('cassa');
                        registraIngresso();
                        showBanner('success', 'INGRESSO AUTORIZZATO!', `Accesso consentito per ${currentUserConsuma.cognome} ${currentUserConsuma.nome}`, '', 4000);
                        setTimeout(() => resetConsuma(), 3000);
                    } else { playSound('error'); showBanner('error', 'ERRORE', data.message); }
                });
                return;
            }
            fetch('api/consuma.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    codice_fiscale: currentUserConsuma.codice_fiscale, 
                    tipo_pasto: pastoCorrente, 
                    codice_abilitante: codice, 
                    override_attivato: false 
                })
            }).then(r => r.json()).then(data => {
                if(data.success) {
                    playSound('cassa');
                    registraIngresso();
                    showBanner('success', 'INGRESSO REGISTRATO!', `Benvenuto ${currentUserConsuma.cognome} ${currentUserConsuma.nome}!`, '', 4000);
                    setTimeout(() => resetConsuma(), 3000);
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
        
        function resetConsuma() {
            if(html5QrCodeConsuma) { html5QrCodeConsuma.stop().catch(e => console.log); html5QrCodeConsuma = null; isScanningConsuma = false; }
            currentUserConsuma = null; overrideAttivo = false; cfInAttesa = null;
            document.getElementById('consuma-step-1').style.display = 'block';
            document.getElementById('consuma-step-2').style.display = 'none';
            document.getElementById('cf-manuale-consuma').value = '';
            document.getElementById('codice-abilitante').value = '';
            document.getElementById('codice-abilitante').classList.remove('border-yellow-500', 'bg-yellow-50');
            document.getElementById('override-indicator').classList.add('hidden');
            const btn = document.getElementById('btn-consuma');
            btn.textContent = '✅ CONSUMA E REGISTRA INGRESSO';
            btn.className = 'btn-primary';
            startScannerConsuma();
        }
    </script>
</body>
</html>