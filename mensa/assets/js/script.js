// ============================================
// PIEMONTE CAVALLERIA - SISTEMA MENSA
// JavaScript Principale
// ============================================

// Variabili globali
let currentUser = null;
let selectedDays = [];
let selectedTipoPasto = 'pranzo';
let html5QrCodePrenota = null;
let html5QrCodeConsuma = null;

// ============================================
// FUNZIONI AUDIO
// ============================================
function playSound(type) {
    let audio = null;
    if (type === 'success') audio = document.getElementById('sound-success');
    else if (type === 'error') audio = document.getElementById('sound-error');
    else if (type === 'buon-appetito') audio = document.getElementById('sound-buon-appetito');
    else if (type === 'beep') audio = document.getElementById('sound-beep');
    
    if (audio) {
        audio.currentTime = 0;
        audio.play().catch(e => console.log('Audio non supportato'));
    }
}

// ============================================
// BANNER CENTRALE
// ============================================
function showCenterBanner(type, title, message, details = null, duration = 4000) {
    // Rimuovi banner esistenti
    const existingBanner = document.querySelector('.center-banner');
    const existingOverlay = document.querySelector('.overlay-banner');
    if (existingBanner) existingBanner.remove();
    if (existingOverlay) existingOverlay.remove();
    
    // Crea overlay
    const overlay = document.createElement('div');
    overlay.className = 'overlay-banner';
    document.body.appendChild(overlay);
    
    // Crea banner
    const banner = document.createElement('div');
    banner.className = `center-banner banner-${type}`;
    
    let icon = type === 'success' ? '✅' : '❌';
    
    let detailsHtml = '';
    if (details) {
        detailsHtml = `<div class="banner-details">${details}</div>`;
    }
    
    banner.innerHTML = `
        <div class="banner-content">
            <div class="banner-icon">${icon}</div>
            <div class="banner-title">${title}</div>
            <div class="banner-message">${message}</div>
            ${detailsHtml}
            <button class="banner-close" onclick="closeBanner()">Chiudi</button>
        </div>
    `;
    
    document.body.appendChild(banner);
    
    setTimeout(() => closeBanner(), duration);
}

function closeBanner() {
    const banner = document.querySelector('.center-banner');
    const overlay = document.querySelector('.overlay-banner');
    if (banner) {
        banner.classList.add('fade-out');
        setTimeout(() => banner.remove(), 300);
    }
    if (overlay) overlay.remove();
}

// ============================================
// MODAL MANAGEMENT
// ============================================
function openModal(type) {
    const modalId = type === 'prenota' ? 'modalPrenota' : 'modalConsuma';
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    if (type === 'prenota') {
        setTimeout(() => startScannerPrenota(), 100);
    } else if (type === 'consuma') {
        setTimeout(() => startScannerConsuma(), 100);
    }
}

function closeModal(type) {
    const modalId = type === 'prenota' ? 'modalPrenota' : 'modalConsuma';
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
    
    if (type === 'prenota' && html5QrCodePrenota) {
        html5QrCodePrenota.stop().catch(e => console.log);
        html5QrCodePrenota = null;
    }
    if (type === 'consuma' && html5QrCodeConsuma) {
        html5QrCodeConsuma.stop().catch(e => console.log);
        html5QrCodeConsuma = null;
    }
}

// ============================================
// SCANNER QR CODE
// ============================================
function startScannerPrenota() {
    if (html5QrCodePrenota) return;
    
    const readerElement = document.getElementById('qr-reader-prenota');
    if (!readerElement) return;
    
    html5QrCodePrenota = new Html5Qrcode("qr-reader-prenota");
    const config = { fps: 10, qrbox: 250 };
    
    html5QrCodePrenota.start({ facingMode: "environment" }, config, (decodedText) => {
        playSound('beep');
        verificaPersonale(decodedText, 'prenota');
    }).catch(err => {
        console.log("Errore scanner:", err);
        readerElement.innerHTML = '<p class="text-red-500 text-center p-4">⚠️ Errore fotocamera</p>';
    });
}

function startScannerConsuma() {
    if (html5QrCodeConsuma) return;
    
    const readerElement = document.getElementById('qr-reader-consuma');
    if (!readerElement) return;
    
    html5QrCodeConsuma = new Html5Qrcode("qr-reader-consuma");
    const config = { fps: 10, qrbox: 250 };
    
    html5QrCodeConsuma.start({ facingMode: "environment" }, config, (decodedText) => {
        playSound('beep');
        verificaPersonale(decodedText, 'consuma');
    }).catch(err => {
        console.log("Errore scanner:", err);
        readerElement.innerHTML = '<p class="text-red-500 text-center p-4">⚠️ Errore fotocamera</p>';
    });
}

// ============================================
// VERIFICA PERSONALE
// ============================================
function verificaPersonale(codiceFiscale, tipo) {
    fetch('api/verifica_personale.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ codice_fiscale: codiceFiscale })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentUser = data.personale;
            if (tipo === 'prenota') {
                mostraStepPrenota();
            } else {
                mostraStepConsuma();
            }
        } else {
            playSound('error');
            showCenterBanner('error', 'ERRORE', data.message);
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showCenterBanner('error', 'ERRORE DI CONNESSIONE', 'Impossibile contattare il server');
    });
}

// ============================================
// STEP PRENOTAZIONE
// ============================================
function mostraStepPrenota() {
    if (html5QrCodePrenota) {
        html5QrCodePrenota.stop();
        html5QrCodePrenota = null;
    }
    
    const step1 = document.getElementById('prenota-step-1');
    const step2 = document.getElementById('prenota-step-2');
    if (step1) step1.style.display = 'none';
    if (step2) step2.style.display = 'block';
    
    const userInfo = document.getElementById('prenota-user-info');
    if (userInfo && currentUser) {
        userInfo.innerHTML = `
            <div class="user-icon">👤</div>
            <div class="user-name">${escapeHtml(currentUser.cognome)} ${escapeHtml(currentUser.nome)}</div>
            <div class="user-details">${escapeHtml(currentUser.grado)} - ${escapeHtml(currentUser.categoria)}</div>
            <div class="user-cf">CF: ${currentUser.codice_fiscale}</div>
        `;
    }
    
    // Controllo orario limite
    const oggi = new Date();
    const ore = String(oggi.getHours()).padStart(2, '0');
    const minuti = String(oggi.getMinutes()).padStart(2, '0');
    const oraCorrente = `${ore}:${minuti}`;
    const orarioLimite = '09:00';
    const orarioInfo = document.getElementById('orario-info');
    
    if (orarioInfo) {
        if (oraCorrente > orarioLimite) {
            orarioInfo.innerHTML = '⚠️ ATTENZIONE: Sono passate le 09:00. Non è più possibile prenotare per oggi. Seleziona giorni futuri (inclusi weekend).';
            orarioInfo.classList.add('warning');
        } else {
            orarioInfo.innerHTML = 'ℹ️ È possibile prenotare fino alle 09:00 per il giorno stesso. Sabato e Domenica sono abilitati.';
            orarioInfo.classList.remove('warning');
        }
    }
    
    caricaGiorniDisponibili();
}

function mostraStepConsuma() {
    if (html5QrCodeConsuma) {
        html5QrCodeConsuma.stop();
        html5QrCodeConsuma = null;
    }
    
    const step1 = document.getElementById('consuma-step-1');
    const step2 = document.getElementById('consuma-step-2');
    if (step1) step1.style.display = 'none';
    if (step2) step2.style.display = 'block';
    
    const userInfo = document.getElementById('consuma-user-info');
    if (userInfo && currentUser) {
        userInfo.innerHTML = `
            <div class="user-icon">👤</div>
            <div class="user-name">${escapeHtml(currentUser.cognome)} ${escapeHtml(currentUser.nome)}</div>
            <div class="user-details">${escapeHtml(currentUser.grado)} - ${escapeHtml(currentUser.categoria)}</div>
            <div class="user-cf">CF: ${currentUser.codice_fiscale}</div>
        `;
    }
}

// ============================================
// GIORNI DISPONIBILI (MAX 14 GIORNI)
// ============================================
function caricaGiorniDisponibili() {
    const oggi = new Date();
    const giorni = [];
    
    for (let i = 0; i < 14; i++) {
        const data = new Date(oggi);
        data.setDate(oggi.getDate() + i);
        giorni.push(new Date(data));
    }
    
    const container = document.getElementById('days-container');
    if (!container) return;
    
    container.innerHTML = giorni.map(data => {
        const giornoNum = data.getDay();
        const isWeekend = (giornoNum === 0 || giornoNum === 6);
        const weekendClass = isWeekend ? 'weekend' : '';
        const giornoNome = data.toLocaleDateString('it-IT', { weekday: 'short' });
        const iconaWeekend = isWeekend ? ' 🎉' : '';
        const dataStr = data.toISOString().split('T')[0];
        
        return `
            <div class="day-checkbox ${weekendClass}" onclick="toggleDay(this, '${dataStr}')">
                <input type="checkbox" value="${dataStr}">
                <div class="day-number">${data.getDate()} ${data.toLocaleDateString('it-IT', { month: 'short' })}</div>
                <div class="day-name">${giornoNome}${iconaWeekend}</div>
            </div>
        `;
    }).join('');
}

function toggleDay(element, day) {
    element.classList.toggle('selected');
    const checkbox = element.querySelector('input');
    checkbox.checked = !checkbox.checked;
    
    if (checkbox.checked) {
        if (!selectedDays.includes(day)) {
            selectedDays.push(day);
            playSound('beep');
        }
    } else {
        selectedDays = selectedDays.filter(d => d !== day);
    }
}

// ============================================
// TIPO PASTO
// ============================================
function setTipoPasto(tipo) {
    selectedTipoPasto = tipo;
    
    const btnPranzo = document.getElementById('btn-pranzo');
    const btnCena = document.getElementById('btn-cena');
    
    if (btnPranzo && btnCena) {
        if (tipo === 'pranzo') {
            btnPranzo.classList.add('active');
            btnPranzo.classList.remove('inactive');
            btnCena.classList.add('inactive');
            btnCena.classList.remove('active');
        } else {
            btnCena.classList.add('active');
            btnCena.classList.remove('inactive');
            btnPranzo.classList.add('inactive');
            btnPranzo.classList.remove('active');
        }
    }
    
    playSound('beep');
}

// ============================================
// CONFERMA PRENOTAZIONI
// ============================================
function confermaPrenotazioni() {
    if (selectedDays.length === 0) {
        playSound('error');
        showCenterBanner('error', 'ERRORE', 'Seleziona almeno un giorno');
        return;
    }
    
    fetch('api/prenota.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            codice_fiscale: currentUser.codice_fiscale,
            giorni: selectedDays,
            tipo_pasto: selectedTipoPasto
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            playSound('success');
            playSound('buon-appetito');
            
            showCenterBanner('success', data.message, 
                `${currentUser.cognome} ${currentUser.nome}`,
                data.details || '',
                5000);
            
            // Ricarica storico prenotazioni se disponibile
            if (typeof caricaStoricoPrenotazioni === 'function') {
                caricaStoricoPrenotazioni(currentUser.codice_fiscale);
            }
            
            setTimeout(() => {
                closeModal('prenota');
                resetPrenota();
            }, 4500);
        } else {
            playSound('error');
            showCenterBanner('error', 'ERRORE', data.message);
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showCenterBanner('error', 'ERRORE DI CONNESSIONE', 'Impossibile completare la prenotazione');
    });
}

// ============================================
// CONFERMA CONSUMAZIONE
// ============================================
function confermaConsumazione(tipoPasto) {
    fetch('api/consuma.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            codice_fiscale: currentUser.codice_fiscale,
            tipo_pasto: tipoPasto
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            playSound('success');
            playSound('buon-appetito');
            
            showCenterBanner('success', 'BUON APPETITO!', data.message, '', 4000);
            
            setTimeout(() => {
                closeModal('consuma');
                resetConsuma();
            }, 3500);
        } else {
            playSound('error');
            let msg = data.message;
            if (data.personale) {
                msg = `${data.personale.cognome} ${data.personale.nome} - ${data.message}`;
            }
            showCenterBanner('error', 'CONSUMAZIONE NON RIUSCITA', msg);
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showCenterBanner('error', 'ERRORE DI CONNESSIONE', 'Impossibile registrare la consumazione');
    });
}

// ============================================
// FUNZIONI DI UTILITY
// ============================================
function escapeHtml(str) {
    if (!str) return '';
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function resetPrenota() {
    currentUser = null;
    selectedDays = [];
    selectedTipoPasto = 'pranzo';
    
    const step1 = document.getElementById('prenota-step-1');
    const step2 = document.getElementById('prenota-step-2');
    if (step1) step1.style.display = 'block';
    if (step2) step2.style.display = 'none';
    
    startScannerPrenota();
}

function resetConsuma() {
    currentUser = null;
    
    const step1 = document.getElementById('consuma-step-1');
    const step2 = document.getElementById('consuma-step-2');
    if (step1) step1.style.display = 'block';
    if (step2) step2.style.display = 'none';
    
    startScannerConsuma();
}

// ============================================
// INIT
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const btnPranzo = document.getElementById('btn-pranzo');
    const btnCena = document.getElementById('btn-cena');
    
    if (btnPranzo && btnCena) {
        btnPranzo.classList.add('active');
        btnCena.classList.add('inactive');
    }
});