<?php
require_once '../db_config.php';

$filtro_uo = $_GET['uo'] ?? '';
$uo_nome = $_GET['uo_nome'] ?? '';

$sacchetti_in_attesa = $db->query("SELECT rs.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_sacchetti rs JOIN personale p ON rs.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rs.stato = 'in_attesa' $filtro_uo ORDER BY rs.data_richiesta DESC");
$sacchetti_validati = $db->query("SELECT rs.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_sacchetti rs JOIN personale p ON rs.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rs.stato = 'validato' $filtro_uo ORDER BY rs.data_richiesta DESC");
$sacchetti_pronti = $db->query("SELECT rs.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_sacchetti rs JOIN personale p ON rs.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rs.stato = 'pronto' $filtro_uo ORDER BY rs.data_richiesta DESC");
$k_in_attesa = $db->query("SELECT rk.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_razione_k rk JOIN personale p ON rk.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rk.stato = 'in_attesa' $filtro_uo ORDER BY rk.data_richiesta DESC");
$k_pronti = $db->query("SELECT rk.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM richieste_razione_k rk JOIN personale p ON rk.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE rk.stato = 'pronto' $filtro_uo ORDER BY rk.data_richiesta DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stato Richieste</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body style="padding: 20px; background: white;">
    <h1 class="text-2xl font-bold text-[#8B0000] mb-4">📊 Stato Richieste</h1>
    
    <div id="attesa" class="bg-white rounded-xl shadow-lg p-4 mb-6"><h2 class="text-xl font-bold text-yellow-700 mb-3">⏳ In Attesa</h2>
        <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>Data Richiesta</th><th>Data Fruizione</th><th>CF</th><th>Cognome</th><th>Nome</th><th>Tipo</th><th>Pasto</th></tr></thead>
        <tbody><?php while($s = $sacchetti_in_attesa->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($s['data_richiesta'])); ?></td><td class="p-2"><?php echo date('d/m/Y', strtotime($s['data_fruizione'])); ?></td><td class="p-2 font-mono"><?php echo $s['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($s['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($s['nome']); ?></td><td class="p-2">Sacchetto</td><td class="p-2"><?php echo $s['tipo_pasto']; ?></td></tr><?php endwhile; ?>
        <?php while($k = $k_in_attesa->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($k['data_richiesta'])); ?></td><td class="p-2"><?php echo date('d/m/Y', strtotime($k['data_fruizione'])); ?></td><td class="p-2 font-mono"><?php echo $k['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($k['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($k['nome']); ?><td><td class="p-2">Razione K</td><td class="p-2">-</td></tr><?php endwhile; ?></tbody></table></div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-4 mb-6"><h2 class="text-xl font-bold text-blue-700 mb-3">✅ Validati (in preparazione)</h2>
        <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>Data Richiesta</th><th>Data Fruizione</th><th>CF</th><th>Cognome</th><th>Nome</th><th>Tipo</th><th>Pasto</th></tr></thead>
        <tbody><?php while($s = $sacchetti_validati->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($s['data_richiesta'])); ?></td><td class="p-2"><?php echo date('d/m/Y', strtotime($s['data_fruizione'])); ?></td><td class="p-2 font-mono"><?php echo $s['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($s['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($s['nome']); ?></td><td class="p-2">Sacchetto</td><td class="p-2"><?php echo $s['tipo_pasto']; ?></td></tr><?php endwhile; ?></tbody></table></div>
    </div>
    
    <div id="ritiri" class="bg-white rounded-xl shadow-lg p-4 mb-6"><h2 class="text-xl font-bold text-green-700 mb-3">🎒 Pronti per il Ritiro</h2>
        <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><td><th>Data Richiesta</th><th>Data Fruizione</th><th>CF</th><th>Cognome</th><th>Nome</th><th>Tipo</th><th>Pasto</th><th>Conteggio</th><th>Azioni</th></tr></thead>
        <tbody><?php while($s = $sacchetti_pronti->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($s['data_richiesta'])); ?></td><td class="p-2"><?php echo date('d/m/Y', strtotime($s['data_fruizione'])); ?></td><td class="p-2 font-mono"><?php echo $s['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($s['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($s['nome']); ?></td><td class="p-2">Sacchetto</td><td class="p-2"><?php echo $s['tipo_pasto']; ?></td><td class="p-2"><form method="POST" action="../segreteria.php?tab=stato" class="flex gap-2"><input type="hidden" name="tipo_ritiro" value="sacchetto"><input type="hidden" name="id_ritiro" value="<?php echo $s['id']; ?>"><input type="number" name="conteggio" placeholder="Conteggio" class="border-2 rounded p-1 w-20" required><button type="submit" name="conferma_ritiro" class="bg-green-600 text-white px-3 py-1 rounded text-sm">✅ Conferma</button></form></td></tr><?php endwhile; ?>
        <?php while($k = $k_pronti->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-2"><?php echo date('d/m/Y', strtotime($k['data_richiesta'])); ?></td><td class="p-2"><?php echo date('d/m/Y', strtotime($k['data_fruizione'])); ?></td><td class="p-2 font-mono"><?php echo $k['codice_fiscale']; ?></td><td class="p-2"><?php echo htmlspecialchars($k['cognome']); ?></td><td class="p-2"><?php echo htmlspecialchars($k['nome']); ?></td><td class="p-2">Razione K</td><td class="p-2">-</td><td class="p-2"><form method="POST" action="../segreteria.php?tab=stato" class="flex gap-2"><input type="hidden" name="tipo_ritiro" value="razione_k"><input type="hidden" name="id_ritiro" value="<?php echo $k['id']; ?>"><input type="number" name="conteggio" placeholder="Conteggio (3)" class="border-2 rounded p-1 w-20" required><button type="submit" name="conferma_ritiro" class="bg-green-600 text-white px-3 py-1 rounded text-sm">✅ Conferma</button></form></td></tr><?php endwhile; ?></tbody></table></div>
    </div>
</body>
</html>