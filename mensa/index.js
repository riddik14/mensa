function confermaPrenotazioni() {
    if(selectedDays.length === 0) {
        playSound('error');
        mostraMessaggio('prenota', 'Seleziona almeno un giorno', 'error');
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
        if(data.success) {
            playSound('success');
            // Mostra messaggio con nominativo e squadrone
            let msgHtml = `<div style="background: linear-gradient(135deg, #8B0000, #5a0000); color: white; padding: 20px; border-radius: 15px; text-align: center;">
                <div style="font-size: 48px;">✅</div>
                <div style="font-size: 20px; font-weight: bold;">PRENOTATO!</div>
                <div style="margin-top: 10px;">👤 ${data.personale?.cognome} ${data.personale?.nome}</div>
                <div>⭐ ${data.personale?.grado}</div>
                <div>🏢 ${data.personale?.uo_nome || 'Reparto'}</div>
                <div style="margin-top: 10px; font-size: 14px;">${data.message.split('\n').join('<br>')}</div>
            </div>`;
            document.getElementById('prenota-message').innerHTML = msgHtml;
            setTimeout(() => {
                closeModal('prenota');
                resetPrenota();
            }, 4000);
        } else {
            playSound('error');
            mostraMessaggio('prenota', `❌ ${data.message}`, 'error');
        }
    });
}