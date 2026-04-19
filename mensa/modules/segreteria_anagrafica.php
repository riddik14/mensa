<?php
require_once '../db_config.php';

$filtro_uo = $_GET['uo'] ?? '';
$uo_nome = $_GET['uo_nome'] ?? '';
$blocco_anagrafica = $db->querySingle("SELECT valore FROM config_sistema WHERE chiave = 'blocco_inserimento_anagrafica_segreteria'") == '1';
$unita = getAllUnitaOrganizzative($db);
$personale_lista = $db->query("SELECT p.*, u.nome as uo_nome FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.attivo = 1 $filtro_uo ORDER BY p.cognome");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anagrafica Personale</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body style="padding: 20px; background: white;">
    <h1 class="text-2xl font-bold text-[#8B0000] mb-4">👥 Gestione Anagrafica</h1>
    <?php if(!empty($uo_nome)): ?>
        <div class="bg-blue-50 border-l-4 border-blue-500 p-2 mb-4 rounded"><p class="text-blue-700 text-sm">🔍 Ufficio: <strong><?php echo htmlspecialchars($uo_nome); ?></strong></p></div>
    <?php endif; ?>
    
    <?php if($blocco_anagrafica): ?>
        <div class="bg-red-100 border-l-4 border-red-600 p-3 mb-4 rounded"><p class="text-red-700 font-semibold">🔒 Inserimento anagrafica bloccato dal Contante</p></div>
    <?php endif; ?>
    
    <?php if(!$blocco_anagrafica): ?>
    <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
        <h2 class="text-xl font-bold text-[#8B0000] mb-4">➕ Nuovo Ingresso</h2>
        <form method="POST" action="../segreteria.php?tab=anagrafica" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <input type="text" name="cognome" placeholder="Cognome" required class="border-2 rounded-lg p-2"><input type="text" name="nome" placeholder="Nome" required class="border-2 rounded-lg p-2"><input type="text" name="codice_fiscale" placeholder="CF" maxlength="16" required class="border-2 rounded-lg p-2"><input type="text" name="grado" placeholder="Grado" required class="border-2 rounded-lg p-2">
            <select name="categoria" class="border-2 rounded-lg p-2"><option value="Ufficiali">Ufficiali</option><option value="Sottufficiali">Sottufficiali</option><option value="Graduati">Graduati</option><option value="Truppa">Truppa</option></select>
            <select name="uo_id" class="border-2 rounded-lg p-2"><option value="">Comando/Ufficio</option><?php foreach($unita as $u): ?><option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['nome']); ?></option><?php endforeach; ?></select>
            <button type="submit" name="inserisci_personale" class="bg-[#8B0000] text-white rounded-lg p-2 font-bold">➕ Inserisci</button>
        </form>
    </div>
    <?php endif; ?>
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <h2 class="text-xl font-bold text-[#8B0000] p-4 pb-0">📋 Elenco Personale</h2>
        <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>CF</th><th>Cognome</th><th>Nome</th><th>Grado</th><th>Comando</th><th>Azioni</th></tr></thead>
        <tbody><?php while($row = $personale_lista->fetchArray(SQLITE3_ASSOC)): $hasPren = haPrenotazioniAttive($db, $row['codice_fiscale']); ?><tr class="border-b"><td class="p-3 font-mono"><?php echo $row['codice_fiscale']; ?></td><td class="p-3"><?php echo htmlspecialchars($row['cognome']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['nome']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['grado']); ?></td><td class="p-3"><?php echo htmlspecialchars($row['uo_nome']??'-'); ?></td><td class="p-3"><?php if(!$hasPren): ?><a href="../segreteria.php?disabilita_personale=<?php echo $row['codice_fiscale']; ?>&tab=anagrafica" class="text-red-600 text-sm" onclick="return confirm('Disattivare?')">Disattiva</a><?php else: ?><span class="text-gray-400 text-sm">Prenotazioni attive</span><?php endif; ?></td></tr><?php endwhile; ?></tbody></table></div>
    </div>
</body>
</html>