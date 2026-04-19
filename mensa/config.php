<?php
// config.php - Configurazione principale con SQLite
session_start();

// Percorso del database
$db_file = __DIR__ . '/mensa.db';

try {
    $conn = new SQLite3($db_file);
    $conn->exec('PRAGMA foreign_keys = ON;');
    
    // Creazione tabelle
    $conn->exec('
        CREATE TABLE IF NOT EXISTS personale (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            cognome TEXT NOT NULL,
            nome TEXT NOT NULL,
            codice_fiscale TEXT UNIQUE NOT NULL,
            grado TEXT NOT NULL,
            reparto TEXT NOT NULL,
            tipo_ruolo TEXT CHECK(tipo_ruolo IN ("effettivo", "transito")) DEFAULT "effettivo",
            password TEXT DEFAULT "mensa2024",
            data_arrivo TEXT,
            data_partenza TEXT,
            attivo INTEGER DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE TABLE IF NOT EXISTS prenotazioni (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_prenotazione TEXT NOT NULL,
            tipo_pasto TEXT CHECK(tipo_pasto IN ("pranzo", "cena")) DEFAULT "pranzo",
            stato TEXT CHECK(stato IN ("prenotato", "consumato", "cancellato")) DEFAULT "prenotato",
            timestamp_prenotazione TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale) ON DELETE CASCADE,
            UNIQUE(codice_fiscale, data_prenotazione, tipo_pasto)
        );
        
        CREATE TABLE IF NOT EXISTS consumazioni (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codice_fiscale TEXT NOT NULL,
            data_consumazione TEXT NOT NULL,
            tipo_pasto TEXT CHECK(tipo_pasto IN ("pranzo", "cena")) DEFAULT "pranzo",
            ora_consumazione TEXT,
            metodo_verifica TEXT CHECK(metodo_verifica IN ("qrcode", "manual")) DEFAULT "qrcode",
            FOREIGN KEY (codice_fiscale) REFERENCES personale(codice_fiscale) ON DELETE CASCADE,
            UNIQUE(codice_fiscale, data_consumazione, tipo_pasto)
        );
        
        CREATE TABLE IF NOT EXISTS audit_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            operazione TEXT,
            utente TEXT,
            dettagli TEXT,
            timestamp TEXT DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE INDEX IF NOT EXISTS idx_personale_cf ON personale(codice_fiscale);
        CREATE INDEX IF NOT EXISTS idx_prenotazioni_data ON prenotazioni(data_prenotazione);
        CREATE INDEX IF NOT EXISTS idx_consumazioni_data ON consumazioni(data_consumazione);
    ');
    
    // Inserimento personale di esempio se vuoto
    $check = $conn->query("SELECT COUNT(*) as cnt FROM personale");
    $row = $check->fetchArray(SQLITE3_ASSOC);
    
    if($row['cnt'] == 0) {
        $conn->exec("
            INSERT INTO personale (cognome, nome, codice_fiscale, grado, reparto, tipo_ruolo, password) VALUES 
            ('Rossi', 'Mario', 'RSSMRA80A01H501U', 'Capitano', '3° Reggimento Fanteria', 'effettivo', 'mensa2024'),
            ('Bianchi', 'Giuseppe', 'BNCGPP80A01H501V', 'Maresciallo', '2° Reggimento Artiglieria', 'effettivo', 'mensa2024'),
            ('Verdi', 'Anna', 'VRDANN80A01H501W', 'Tenente', 'Comando Brigata', 'effettivo', 'mensa2024'),
            ('Neri', 'Marco', 'NRIMRC80A01H501X', 'Soldato', '1° Reggimento Logistico', 'transito', 'mensa2024'),
            ('Admin', 'Sistema', 'ADMSYS80A01H501U', 'Generale', 'Stato Maggiore', 'effettivo', 'admin2024')
        ");
    }
    
} catch (Exception $e) {
    die("Errore connessione database: " . $e->getMessage());
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function logOperation($conn, $operazione, $dettagli) {
    $utente = $_SESSION['user_cf'] ?? 'sistema';
    $stmt = $conn->prepare("INSERT INTO audit_log (operazione, utente, dettagli) VALUES (:op, :user, :det)");
    $stmt->bindValue(':op', $operazione, SQLITE3_TEXT);
    $stmt->bindValue(':user', $utente, SQLITE3_TEXT);
    $stmt->bindValue(':det', $dettagli, SQLITE3_TEXT);
    $stmt->execute();
}
?>
