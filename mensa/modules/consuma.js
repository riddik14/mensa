let currentUser = null, overrideAttivo = false, cfInAttesa = null, html5QrCode = null, pastoCorrente = null, isScanning = false;

function sendMessage(action, data) { window.parent.postMessage({ action: action, ...data }, '*'); }
function playSound(type) { sendMessage('playSound', { sound: type }); }
function showBanner(type, title, message, details, duration) { sendMessage('showBanner', { type: type, title: title, message: message, details: details, duration: duration }); }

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
        else { playSound('error'); showBanner('error', 'ERRORE', data.message); resetConsuma(); }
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
                setTimeout(() => resetConsuma(), 3000);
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

window.resetConsuma = resetConsuma;
startScanner();