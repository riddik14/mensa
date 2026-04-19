<?php
// db_config.php
session_start();
date_default_timezone_set('Europe/Rome');

$db_file = __DIR__ . '/mensa.db';

try {
    $db = new SQLite3($db_file);
    $db->exec('PRAGMA foreign_keys = ON;');
    $db->exec('PRAGMA journal_mode = WAL;');
    
    // ============================================
    // TABELLE PRINCIPALI
    // ============================================
    
    $db->exec("
        -- UTENTI SISTEMA
        CREATE TABLE IF NOT EXISTS utenti_sistema (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            ruolo TEXT NOT NULL,
            uo_id INTEGER,
            attivo INTEGER DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        -- UNITA ORGANIZZATIVE
        CREATE TABLE IF NOT EXISTS unita_organizzative (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nome TEXT NOT NULL,
            codice TEXT UNIQUE NOT NULL
        );
        
        -- PERSONALE IN FORZA
        CREATE TABLE IF NOT EXISTS personale (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            cognome TEXT NOT NULL,
            nome TEXT NOT NULL,
            codice_fiscale TEXT UNIQUE NOT NULL,
            grado TEXT NOT NULL,
            categoria TEXT DEFAULT 'Truppa',
            uo_id INTEGER,
            attivo INTEGER DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (uo_id) REFERENCES unita_organizzative(id)
        );
        
        -- PERSONALE ESTERNO
        CREATE TABLE IF NOT EXISTS personale_esterno (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            cognome TEXT NOT NULL,
            nome TEXT NOT NULL,
            codice_fiscale TEXT UNIQUE NOT NULL,
            reparto TEXT,
            ente TEXT,
            motivo TEXT,
            data_inizio TEXT,
            data_fine TEXT,
            attivo INTEGER DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        -- PRENOTAZIONI
        CREATE TABLE IF NOT EXISTS prenotazioni (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_prenotazione TEXT NOT NULL,
            tipo_pasto TEXT CHECK(tipo_pasto IN ('colazione', 'pranzo', 'cena')) NOT NULL,
            tipo_razione TEXT CHECK(tipo_razione IN ('normale', 'pesante', 'sacchetto')) NOT NULL,
            stato TEXT DEFAULT 'prenotato',
            sacchetto_ritirato INTEGER DEFAULT 0,
            prenotato_da TEXT DEFAULT 'utente',
            gruppo_razione_k TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale),
            UNIQUE(codice_fiscale, data_prenotazione, tipo_pasto)
        );
        
        -- CONSUMAZIONI
        CREATE TABLE IF NOT EXISTS consumazioni (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_consumazione TEXT NOT NULL,
            tipo_pasto TEXT NOT NULL,
            tipo_razione TEXT NOT NULL,
            ora_consumazione TEXT,
            operatore TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale)
        );
        
        -- CONSUMAZIONI SENZA PRENOTAZIONE
        CREATE TABLE IF NOT EXISTS consumazioni_senza_prenotazione (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_consumazione TEXT NOT NULL,
            tipo_pasto TEXT NOT NULL,
            ora_consumazione TEXT,
            operatore TEXT,
            codice_abilitante TEXT,
            note TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale)
        );
        
        -- CODICI ABILITANTI
        CREATE TABLE IF NOT EXISTS codici_abilitanti (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice TEXT UNIQUE NOT NULL,
            descrizione TEXT,
            attivo INTEGER DEFAULT 1,
            scadenza TEXT,
            creato_da TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        -- OVERRIDE QR
        CREATE TABLE IF NOT EXISTS override_qr (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_inizio TEXT NOT NULL,
            data_fine TEXT NOT NULL,
            motivazione TEXT,
            operatore TEXT,
            attivo INTEGER DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale)
        );
        
        -- ACCESSI MENSA
        CREATE TABLE IF NOT EXISTS accessi_mensa (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_ingresso TEXT NOT NULL,
            ora_ingresso TEXT NOT NULL,
            data_uscita TEXT,
            ora_uscita TEXT,
            tempo_permanenza_minuti INTEGER,
            tipo_pasto TEXT,
            ha_consumato INTEGER DEFAULT 0,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale)
        );
        
        -- VALUTAZIONI SERVIZIO
        CREATE TABLE IF NOT EXISTS valutazioni_servizio (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            valutazione INTEGER CHECK(valutazione IN (1, 2, 3)),
            commento TEXT,
            data_valutazione TEXT,
            ora_valutazione TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale)
        );
        
        -- CONFIGURAZIONE ORARI MENSA
        CREATE TABLE IF NOT EXISTS config_orari_mensa (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tipo_pasto TEXT NOT NULL,
            ora_inizio TEXT NOT NULL,
            ora_fine TEXT NOT NULL,
            tempo_target_minuti INTEGER DEFAULT 30,
            attivo INTEGER DEFAULT 1,
            updated_by TEXT,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        -- RICHIESTE SACCHETTI
        CREATE TABLE IF NOT EXISTS richieste_sacchetti (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_richiesta TEXT NOT NULL,
            data_fruizione TEXT,
            tipo_pasto TEXT NOT NULL,
            quantita INTEGER DEFAULT 1,
            stato TEXT DEFAULT 'in_attesa',
            convertito_da_prenotazione INTEGER DEFAULT 0,
            validato_da TEXT,
            data_validazione TEXT,
            preparato_da TEXT,
            data_preparazione TEXT,
            ritirato_da TEXT,
            data_ritiro TEXT,
            conteggio_ritiro INTEGER,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale)
        );
        
        -- RICHIESTE RAZIONI K
        CREATE TABLE IF NOT EXISTS richieste_razione_k (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_richiesta TEXT NOT NULL,
            data_fruizione TEXT,
            stato TEXT DEFAULT 'in_attesa',
            convertito_da_prenotazione INTEGER DEFAULT 0,
            validato_da TEXT,
            data_validazione TEXT,
            preparato_da TEXT,
            data_preparazione TEXT,
            ritirato_da TEXT,
            data_ritiro TEXT,
            conteggio_ritiro INTEGER,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale)
        );
        
        -- AUDIT LOG
        CREATE TABLE IF NOT EXISTS audit_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            operazione TEXT NOT NULL,
            utente TEXT NOT NULL,
            dettagli TEXT,
            timestamp TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        -- CONFIGURAZIONE ORARI (consumazioni)
        CREATE TABLE IF NOT EXISTS config_orari (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tipo_pasto TEXT NOT NULL,
            ora_inizio TEXT NOT NULL,
            ora_fine TEXT NOT NULL,
            attivo INTEGER DEFAULT 1
        );
        
        -- LOCK PRENOTAZIONI
        CREATE TABLE IF NOT EXISTS lock_prenotazioni (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            data_riferimento TEXT NOT NULL,
            sbloccato INTEGER DEFAULT 0,
            operatore TEXT,
            motivazione TEXT,
            UNIQUE(data_riferimento)
        );
        
        -- CONFERME MENSA
        CREATE TABLE IF NOT EXISTS conferme_mensa (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            data_riferimento TEXT NOT NULL,
            confermato INTEGER DEFAULT 0,
            operatore TEXT,
            timestamp_conferma TEXT,
            UNIQUE(data_riferimento)
        );
        
        -- CHIUSURA TURNI
        CREATE TABLE IF NOT EXISTS chiusura_turni (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            data_riferimento TEXT NOT NULL,
            turno TEXT CHECK(turno IN ('colazione', 'pranzo', 'cena', 'giornata')) NOT NULL,
            chiuso INTEGER DEFAULT 0,
            chiuso_da TEXT,
            timestamp_chiusura TEXT,
            report_generato INTEGER DEFAULT 0,
            UNIQUE(data_riferimento, turno)
        );
        
        -- CONFIGURAZIONE SISTEMA
        CREATE TABLE IF NOT EXISTS config_sistema (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            chiave TEXT UNIQUE NOT NULL,
            valore TEXT,
            descrizione TEXT,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        -- CONFIGURAZIONE INTESTAZIONE
        CREATE TABLE IF NOT EXISTS config_intestazione (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            chiave TEXT UNIQUE NOT NULL,
            valore TEXT,
            descrizione TEXT,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        -- CONFIGURAZIONE IP WHITELIST
        CREATE TABLE IF NOT EXISTS config_ip_whitelist (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            indirizzo_ip TEXT NOT NULL,
            funzione TEXT CHECK(funzione IN ('mensa', 'contante', 'consumazione')) NOT NULL,
            descrizione TEXT,
            attivo INTEGER DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        -- CONFIGURAZIONE PREZZI
        CREATE TABLE IF NOT EXISTS config_prezzi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tipo_razione TEXT NOT NULL,
            prezzo_base REAL NOT NULL,
            percentuale_maggiorazione REAL DEFAULT 0,
            descrizione TEXT,
            riferimento_normativo TEXT,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_by TEXT,
            UNIQUE(tipo_razione)
        );
        
        -- CONFIGURAZIONE VISIBILITA
        CREATE TABLE IF NOT EXISTS config_visibilita (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            chiave TEXT UNIQUE NOT NULL,
            valore TEXT,
            descrizione TEXT,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE INDEX IF NOT EXISTS idx_prenotazioni_data ON prenotazioni(data_prenotazione);
        CREATE INDEX IF NOT EXISTS idx_prenotazioni_cf ON prenotazioni(codice_fiscale);
        CREATE INDEX IF NOT EXISTS idx_personale_uo ON personale(uo_id);
        CREATE INDEX IF NOT EXISTS idx_accessi_data ON accessi_mensa(data_ingresso);
    ");
    
    // ============================================
    // DATI DI DEFAULT
    // ============================================
    
    // Unità Organizzative
    $check = $db->querySingle("SELECT COUNT(*) FROM unita_organizzative");
    if($check == 0) {
        $unita = [
            ['Comando', 'CMD'], ['Maggiorità', 'MAG'], ['Logistico', 'LOG'],
            ['OAI', 'OAI'], ['Amministrazione', 'AMM'], ['COMSEDE', 'CSD'],
            ['1° Squadrone', '1SQ'], ['2° Squadrone', '2SQ'], ['3° Squadrone', '3SQ'],
            ['Squadrone Blindopesanti', 'SBP'], ['Strade Sicure', 'STS']
        ];
        foreach($unita as $u) $db->exec("INSERT INTO unita_organizzative (nome, codice) VALUES ('{$u[0]}', '{$u[1]}')");
    }
    
    // Orari default (consumazioni)
    $check = $db->querySingle("SELECT COUNT(*) FROM config_orari");
    if($check == 0) {
        $db->exec("INSERT INTO config_orari (tipo_pasto, ora_inizio, ora_fine) VALUES 
            ('colazione', '06:30', '07:30'), ('pranzo', '11:30', '14:00'), ('cena', '18:30', '20:00')");
    }
    
    // Orari mensa
    $check = $db->querySingle("SELECT COUNT(*) FROM config_orari_mensa");
    if($check == 0) {
        $db->exec("INSERT INTO config_orari_mensa (tipo_pasto, ora_inizio, ora_fine, tempo_target_minuti) VALUES 
            ('colazione', '06:30', '07:30', 30),
            ('pranzo', '11:30', '14:00', 30),
            ('cena', '18:30', '20:00', 30)");
    }
    
    // Prezzi default
    $check = $db->querySingle("SELECT COUNT(*) FROM config_prezzi");
    if($check == 0) {
        $db->exec("INSERT INTO config_prezzi (tipo_razione, prezzo_base, percentuale_maggiorazione, descrizione, riferimento_normativo) VALUES 
            ('normale', 7.50, 0, 'Razione ordinaria', 'D.P.R. 90/2010 Art. 615 c.2'),
            ('pesante', 7.50, 15, 'Razione pesante (+15%)', 'D.P.R. 90/2010 Art. 615 c.3'),
            ('sacchetto', 7.50, 0, 'Sacchetto viveri/Lunch Box', 'D.P.R. 90/2010 Art. 615 c.4'),
            ('razione_k', 12.00, 0, 'Razione K', 'D.P.R. 90/2010 Art. 615 c.5')");
    }
    
    // Configurazioni sistema
    $check = $db->querySingle("SELECT COUNT(*) FROM config_sistema WHERE chiave = 'blocco_inserimento_anagrafica_segreteria'");
    if($check == 0) $db->exec("INSERT INTO config_sistema (chiave, valore, descrizione) VALUES ('blocco_inserimento_anagrafica_segreteria', '0', '0=libero, 1=bloccato')");
    
    $check = $db->querySingle("SELECT COUNT(*) FROM config_visibilita WHERE chiave = 'mensa_vede_tariffe'");
    if($check == 0) $db->exec("INSERT INTO config_visibilita (chiave, valore, descrizione) VALUES ('mensa_vede_tariffe', '1', '1=visibile, 0=nascosto')");
    
    // Intestazioni default
    $check = $db->querySingle("SELECT COUNT(*) FROM config_intestazione");
    if($check == 0) {
        $intestazioni = [
            ['ente_titolo', 'ENTE TITOLARE DEL SERVIZIO'], ['ente_indirizzo', 'Via Esempio, 1'],
            ['ente_civico', ''], ['ente_cap_citta', '00100 Roma'],
            ['ente_telefono', '06 12345678'], ['ente_email', 'segreteria@esercito.difesa.it'],
            ['carica_responsabile_mensa', 'Capo Gestione'], ['nome_responsabile_mensa', 'Mario Rossi'],
            ['carica_commissario', 'Commissario'], ['nome_commissario', 'Giuseppe Verdi'],
            ['carica_contabile', 'Responsabile Amministrativo'], ['nome_contabile', 'Anna Bianchi'],
            ['luogo_emissione', 'Roma'], ['firma_mensa', 'Il Responsabile della Mensa'],
            ['firma_commissario', 'Il Commissario'], ['firma_contabile', 'Il Responsabile Amministrativo']
        ];
        foreach($intestazioni as $i) $db->exec("INSERT INTO config_intestazione (chiave, valore, descrizione) VALUES ('{$i[0]}', '{$i[1]}', '')");
    }
    
    // Codice abilitante default
    $check = $db->querySingle("SELECT COUNT(*) FROM codici_abilitanti WHERE codice = 'MENSA2026'");
    if($check == 0) $db->exec("INSERT INTO codici_abilitanti (codice, descrizione, attivo) VALUES ('MENSA2026', 'Codice abilitante per consumazioni senza prenotazione', 1)");
    
    // Utenti sistema
    $check = $db->querySingle("SELECT COUNT(*) FROM utenti_sistema");
    if($check == 0) {
        $db->exec("INSERT INTO utenti_sistema (username, password, ruolo) VALUES 
            ('segreteria', '" . password_hash('Segr@2024', PASSWORD_DEFAULT) . "', 'segreteria'),
            ('contante', '" . password_hash('Cont@2024', PASSWORD_DEFAULT) . "', 'contante'),
            ('mensa', '" . password_hash('Mens@2024', PASSWORD_DEFAULT) . "', 'mensa'),
            ('admin', '" . password_hash('Admin@2024', PASSWORD_DEFAULT) . "', 'admin')");
    }
    
    // Personale esempio (con il tuo CF)
    $check = $db->querySingle("SELECT COUNT(*) FROM personale");
    if($check == 0) {
        $db->exec("INSERT INTO personale (cognome, nome, codice_fiscale, grado, categoria, uo_id) VALUES 
            ('Rossi', 'Mario', 'RSSMRA80A01H501U', 'Capitano', 'Ufficiali', 1),
            ('Bianchi', 'Giuseppe', 'BNCGPP80A01H501V', 'Maresciallo', 'Sottufficiali', 7),
            ('Verdi', 'Anna', 'VRDANN80A01H501W', 'Tenente', 'Ufficiali', 8),
            ('Neri', 'Marco', 'NRIMRC80A01H501X', 'Soldato', 'Truppa', 9),
            ('Admin', 'Sistema', 'CCCDNC83B14A783X', 'Generale', 'Ufficiali', 1)");
    }
    
} catch (Exception $e) {
    die("Errore Database: " . $e->getMessage());
}

// ============================================
// FUNZIONI GLOBALI
// ============================================

function logAudit($db, $operazione, $dettagli) {
    $utente = $_SESSION['username'] ?? 'sistema';
    $stmt = $db->prepare("INSERT INTO audit_log (operazione, utente, dettagli) VALUES (:op, :user, :det)");
    $stmt->bindValue(':op', $operazione, SQLITE3_TEXT);
    $stmt->bindValue(':user', $utente, SQLITE3_TEXT);
    $stmt->bindValue(':det', $dettagli, SQLITE3_TEXT);
    $stmt->execute();
}

function isLoggedIn() { return isset($_SESSION['user_id']); }
function hasRole($role) { return isset($_SESSION['ruolo']) && $_SESSION['ruolo'] == $role; }
function getUserUO() { return $_SESSION['uo_id'] ?? null; }

function getAllUnitaOrganizzative($db) {
    $result = $db->query("SELECT * FROM unita_organizzative ORDER BY nome");
    $unita = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) $unita[] = $row;
    return $unita;
}

function getAllUtentiSistema($db) {
    $result = $db->query("SELECT u.*, un.nome as uo_nome FROM utenti_sistema u LEFT JOIN unita_organizzative un ON u.uo_id = un.id ORDER BY u.created_at DESC");
    $utenti = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) $utenti[] = $row;
    return $utenti;
}

function getPersonaleConUO($db, $codice_fiscale) {
    $stmt = $db->prepare("SELECT p.*, u.nome as uo_nome FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.codice_fiscale = :cf AND p.attivo = 1");
    $stmt->bindValue(':cf', $codice_fiscale, SQLITE3_TEXT);
    return $stmt->execute()->fetchArray(SQLITE3_ASSOC);
}

function getStatisticheProduzione($db, $data = null) {
    $data = $data ?? date('Y-m-d');
    $result = $db->querySingle("
        SELECT 
            COUNT(CASE WHEN tipo_pasto = 'colazione' AND tipo_razione = 'normale' THEN 1 END) as colazione_normale,
            COUNT(CASE WHEN tipo_pasto = 'colazione' AND tipo_razione = 'pesante' THEN 1 END) as colazione_pesante,
            COUNT(CASE WHEN tipo_pasto = 'colazione' AND tipo_razione = 'sacchetto' THEN 1 END) as colazione_sacchetto,
            COUNT(CASE WHEN tipo_pasto = 'pranzo' AND tipo_razione = 'normale' THEN 1 END) as pranzo_normale,
            COUNT(CASE WHEN tipo_pasto = 'pranzo' AND tipo_razione = 'pesante' THEN 1 END) as pranzo_pesante,
            COUNT(CASE WHEN tipo_pasto = 'pranzo' AND tipo_razione = 'sacchetto' THEN 1 END) as pranzo_sacchetto,
            COUNT(CASE WHEN tipo_pasto = 'cena' AND tipo_razione = 'normale' THEN 1 END) as cena_normale,
            COUNT(CASE WHEN tipo_pasto = 'cena' AND tipo_razione = 'pesante' THEN 1 END) as cena_pesante,
            COUNT(CASE WHEN tipo_pasto = 'cena' AND tipo_razione = 'sacchetto' THEN 1 END) as cena_sacchetto,
            COUNT(DISTINCT gruppo_razione_k) as razioni_k
        FROM prenotazioni 
        WHERE data_prenotazione = '$data' AND stato = 'prenotato'
    ", true);
    return $result ?: [
        'colazione_normale' => 0, 'colazione_pesante' => 0, 'colazione_sacchetto' => 0,
        'pranzo_normale' => 0, 'pranzo_pesante' => 0, 'pranzo_sacchetto' => 0,
        'cena_normale' => 0, 'cena_pesante' => 0, 'cena_sacchetto' => 0,
        'razioni_k' => 0
    ];
}

function haPrenotazioniAttive($db, $codice_fiscale) {
    $oggi = date('Y-m-d');
    return $db->querySingle("SELECT COUNT(*) FROM prenotazioni WHERE codice_fiscale = '$codice_fiscale' AND data_prenotazione >= '$oggi' AND stato = 'prenotato'") > 0;
}

function haOverrideQR($db, $codice_fiscale) {
    $oggi = date('Y-m-d');
    return $db->querySingle("SELECT COUNT(*) FROM override_qr WHERE codice_fiscale = '$codice_fiscale' AND data_inizio <= '$oggi' AND data_fine >= '$oggi' AND attivo = 1") > 0;
}

function isOrarioSbloccato($db, $data) {
    return $db->querySingle("SELECT sbloccato FROM lock_prenotazioni WHERE data_riferimento = '$data'") == 1;
}

function isGiornataChiusa($db, $data) {
    return $db->querySingle("SELECT chiuso FROM chiusura_turni WHERE data_riferimento = '$data' AND turno = 'giornata'") == 1;
}

function getClientIp() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP'])) $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR'])) $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED'])) $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR'])) $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED'])) $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR'])) $ipaddress = $_SERVER['REMOTE_ADDR'];
    else $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

function isIpAllowed($ip, $funzione) {
    global $db;
    $count_totali = $db->querySingle("SELECT COUNT(*) FROM config_ip_whitelist WHERE funzione = '$funzione' AND attivo = 1");
    if($count_totali == 0) return true;
    $count = $db->querySingle("SELECT COUNT(*) FROM config_ip_whitelist WHERE indirizzo_ip = '$ip' AND funzione = '$funzione' AND attivo = 1");
    return $count > 0;
}

function getConfigIntestazione($db, $chiave) {
    return $db->querySingle("SELECT valore FROM config_intestazione WHERE chiave = '$chiave'");
}

function convertiPrenotazioneInSacchetto($db, $codice_fiscale, $data_fruizione, $tipo_pasto) {
    $prenotazione = $db->querySingle("SELECT id FROM prenotazioni WHERE codice_fiscale = '$codice_fiscale' AND data_prenotazione = '$data_fruizione' AND tipo_pasto = '$tipo_pasto' AND stato = 'prenotato'");
    if($prenotazione) {
        $db->exec("UPDATE prenotazioni SET tipo_razione = 'sacchetto', prenotato_da = 'conversione_automatica' WHERE id = $prenotazione");
        return true;
    }
    return false;
}
?>