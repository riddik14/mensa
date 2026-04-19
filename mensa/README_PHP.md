╔════════════════════════════════════════════════════════════════════════════════╗
║           GESTIONE PERSONALE - SETUP PHP/QNAP (Solo HTML + PHP)               ║
║            ✓ Niente Node.js, npm o compilazione                               ║
║            ✓ Database SQLite locale (zero config)                             ║
║            ✓ Funziona su qualsiasi webserver (Apache, Nginx + PHP-FPM)       ║
╚════════════════════════════════════════════════════════════════════════════════╝

═══════════════════════════════════════════════════════════════════════════════════
📋 REQUISITI
═══════════════════════════════════════════════════════════════════════════════════

✓ PHP 7.4+ (su QNAP: già incluso)
✓ Webserver (Apache o Nginx, su QNAP: Web Station)
✓ SQLite3 (PHP ext, su QNAP: già incluso)
✓ Niente npm, Node.js o build tools

═══════════════════════════════════════════════════════════════════════════════════
🚀 SETUP SU QNAP (5 MINUTI)
═══════════════════════════════════════════════════════════════════════════════════

### 1. Via SSH: Copia file

ssh admin@192.168.1.50

cd /share/web  # o /share/www (dipende versione QNAP)

# Estrai ZIP
unzip gestione_personale.zip

# Dai permessi
chmod 755 gestione_personale
chmod 777 gestione_personale/data
chmod 777 gestione_personale/uploads
chmod 777 gestione_personale/backups

### 2. Apri browser

http://192.168.1.50/gestione_personale/

### 3. Accedi

Admin:
  Username: admin
  Password: admin123

Dipendente (Tessera):
  Codice Fiscale: RSSMRA70A01H501X

═══════════════════════════════════════════════════════════════════════════════════
📁 STRUTTURA CARTELLE
═══════════════════════════════════════════════════════════════════════════════════

gestione_personale/
├── index.php                  ← HOME (login + dashboard)
├── includes/
│   ├── auth.php              ← Autenticazione + funzioni
│   └── db.php                ← Database SQLite
├── admin/
│   └── dipendente-save.php   ← Salva dipendenti
├── sql/
│   └── schema.sql            ← Schema DB
├── data/                      ← SQLite database (auto-creato)
│   └── gestione.db
├── uploads/                   ← File crittografati
├── backups/                   ← Backup
└── .htaccess                  ← Protezione file sensibili

═══════════════════════════════════════════════════════════════════════════════════
🔑 PASSWORD ADMIN
═══════════════════════════════════════════════════════════════════════════════════

Default:
  Username: admin
  Password: admin123

Per cambiare password (in produzione):

1. Genera hash PHP:

php << 'EOF'
$password = 'TuaNuovaPassword123!';
$hash = password_hash($password, PASSWORD_BCRYPT);
echo "Hash bcrypt: " . $hash . "\n";
echo "UPDATE utenti SET password_hash = '" . $hash . "' WHERE username = 'admin';\n";
EOF

2. Esegui query nel DB (sqlite3):

sqlite3 data/gestione.db "UPDATE utenti SET password_hash = '$HASH' WHERE username = 'admin';"

═══════════════════════════════════════════════════════════════════════════════════
👥 GESTIONE DIPENDENTI (ADMIN)
═══════════════════════════════════════════════════════════════════════════════════

1. Accedi come admin
2. Vai su "Dipendenti"
3. Registra:
   - Cognome: Rossi
   - Nome: Mario
   - CF: RSSMRA70A01H501X  ← IMPORTANTE (per login tessera)
   - Matricola: MAT001
   - Reparto: Amministrazione
   - Qualifica: Impiegato

4. Clicca "Salva Dipendente"

Dipendente poi accede con:
  Codice Fiscale: RSSMRA70A01H501X

═══════════════════════════════════════════════════════════════════════════════════
📊 FUNZIONALITÀ
═══════════════════════════════════════════════════════════════════════════════════

ADMIN:
  ✓ Dashboard
  ✓ Registra dipendenti
  ✓ Ricerca persona (cognome/nome/CF/matricola)
  ✓ Visualizza TUTTI i dati di una persona
  ✓ Download ZIP protetto (password) con dati completi + documenti
  ✓ Configurazione sito

DIPENDENTE:
  ✓ Dashboard
  ✓ Visualizza SOLO i suoi dati
  ✓ Scarica i suoi documenti

═══════════════════════════════════════════════════════════════════════════════════
🔐 DATABASE SQLITE
═══════════════════════════════════════════════════════════════════════════════════

File: data/gestione.db (auto-creato al primo accesso)

Se vuoi verificare/editare manualmente:

ssh admin@192.168.1.50
cd /share/web/gestione_personale
sqlite3 data/gestione.db

# Comandi utili:
SELECT * FROM utenti;
SELECT * FROM dipendenti;
SELECT * FROM audit_log ORDER BY timestamp DESC LIMIT 10;

.quit

═══════════════════════════════════════════════════════════════════════════════════
📤 FILE MANAGER (Caricamento Documenti)
═══════════════════════════════════════════════════════════════════════════════════

File caricati:
  Cartella: uploads/
  Formato: UUID.enc (crittografato AES-256-GCM)
  Nome originale: salvato in DB

Sicurezza:
  - File non leggibili da filesystem
  - Solo il portale sa decrittare (via DB)
  - Backup automatico supportato

═══════════════════════════════════════════════════════════════════════════════════
🔄 BACKUP AUTOMATICO (Crontab)
═══════════════════════════════════════════════════════════════════════════════════

SSH in QNAP:

crontab -e

# Aggiungi backup giornaliero alle 2:00 AM:
0 2 * * * tar -czf /share/web/gestione_personale/backups/backup_$(date +\%Y\%m\%d).tar.gz /share/web/gestione_personale/data /share/web/gestione_personale/uploads

# Salva file con :wq

═══════════════════════════════════════════════════════════════════════════════════
🧪 TEST RAPIDO (Da terminale)
═══════════════════════════════════════════════════════════════════════════════════

Verifica PHP:

php -v

Verifica estensioni:

php -m | grep sqlite

═══════════════════════════════════════════════════════════════════════════════════
❓ TROUBLESHOOTING
═══════════════════════════════════════════════════════════════════════════════════

❌ "No such table"
   → data/ cartella non ha permessi
   → chmod 777 data/

❌ "Permission denied"
   → chmod 777 data uploads backups

❌ "Login fallito"
   → Controlla: SELECT * FROM utenti WHERE username='admin'
   → Reset: UPDATE utenti SET password_hash = 'admin123' WHERE username='admin'

❌ "HTTPS certificate warning"
   → Normale con certificato auto-firmato
   → Ignora oppure configura certificato valido

═══════════════════════════════════════════════════════════════════════════════════
✨ PROSSIMI STEP
═══════════════════════════════════════════════════════════════════════════════════

☐ Copia su /share/web/ di QNAP
☐ Accedi a http://IP_QNAP/gestione_personale/
☐ Cambia password admin
☐ Registra dipendenti
☐ Test login tessera (CF matching)
☐ Test upload documenti
☐ Test download ZIP
☐ Configura backup automatico

═══════════════════════════════════════════════════════════════════════════════════

TUTTO FUNZIONA SUBITO - NIENTE DA COMPILARE!
