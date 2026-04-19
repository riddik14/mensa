<?php
require_once '../db_config.php';

$filtro_uo = $_GET['uo'] ?? '';
$uo_nome = $_GET['uo_nome'] ?? '';
$oggi = date('Y-m-d');
$data_selezionata = $_GET['data'] ?? $oggi;
$confermato = $db->querySingle("SELECT confermato FROM conferme_mensa WHERE data_riferimento = '$data_selezionata'");
$default_tipo_pasto = $_COOKIE['default_tipo_pasto'] ?? 'pranzo';
$default_tipo_razione = $_COOKIE['default_tipo_razione'] ?? 'normale';

$personale_lista = $db->query("SELECT p.*, u.nome as uo_nome FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.attivo = 1 $filtro_uo ORDER BY p.cognome");
$stats = getStatisticheProduzione($db, $data_selezionata);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prenotazioni Pasti</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { padding: 20px; background: white; }
        .status-prenotato { background: #fef3c7; color: #d97706; padding: 2px 8px; border-radius: 20px; font-size: 11px; }
    </style>
</head>
<body>
    <h1 class="text-2xl font-bold text-[#8B0000] mb-4">📅 Prenotazione Pasti Normali</h1>
    <?php if(!empty($uo_nome)): ?>
        <div class="bg-blue-50 border-l-4 border-blue-500 p-2 mb-4 rounded"><p class="text-blue-700 text-sm">🔍 Ufficio: <strong><?php echo htmlspecialchars($uo_nome); ?></strong></p></div>
    <?php endif; ?>
    
    <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
        <div class="flex flex-wrap gap-4 items-center">
            <label class="font-semibold">Data:</label>
            <input type="date" id="dataSelector" value="<?php echo $data_selezionata; ?>" class="border-2 rounded-lg p-2">
            <button onclick="cambiaData()" class="bg-[#8B0000] text-white px-4 py-2 rounded-lg">Visualizza</button>
            <div class="ml-auto <?php echo $confermato == 1 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'; ?> px-3 py-1 rounded-lg text-sm">
                <?php echo $confermato == 1 ? '🔒 Data confermata' : '✅ Data modificabile'; ?>
            </div>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-gray-50 rounded-xl p-3 text-center"><h3 class="font-bold text-[#8B0000]">☕ Colazione</h3><p>Normale: <?php echo $stats['colazione_normale']; ?></p><p>Pesante: <?php echo $stats['colazione_pesante']; ?></p></div>
        <div class="bg-gray-50 rounded-xl p-3 text-center"><h3 class="font-bold text-[#8B0000]">🍝 Pranzo</h3><p>Normale: <?php echo $stats['pranzo_normale']; ?></p><p>Pesante: <?php echo $stats['pranzo_pesante']; ?></p></div>
        <div class="bg-gray-50 rounded-xl p-3 text-center"><h3 class="font-bold text-[#8B0000]">🍲 Cena</h3><p>Normale: <?php echo $stats['cena_normale']; ?></p><p>Pesante: <?php echo $stats['cena_pesante']; ?></p></div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
        <h2 class="text-xl font-bold text-[#8B0000] mb-4">📋 Nuova Prenotazione</h2>
        <form method="POST" action="../segreteria.php?tab=prenotazioni">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                <div><label class="font-semibold">Data inizio</label><input type="date" name="data_inizio" value="<?php echo $oggi; ?>" class="w-full border-2 rounded-lg p-2"></div>
                <div><label class="font-semibold">Data fine</label><input type="date" name="data_fine" value="<?php echo $oggi; ?>" class="w-full border-2 rounded-lg p-2"></div>
                <div><label class="font-semibold">Tipo pasto</label><select name="tipo_pasto" class="w-full border-2 rounded-lg p-2"><option value="colazione">☕ Colazione</option><option value="pranzo" selected>🍝 Pranzo</option><option value="cena">🍲 Cena</option></select></div>
                <div><label class="font-semibold">Tipo razione</label><select name="tipo_razione" class="w-full border-2 rounded-lg p-2"><option value="normale">Normale</option><option value="pesante">Pesante</option></select></div>
            </div>
            <div class="mb-4"><label class="font-semibold">Seleziona Personale</label><div class="border rounded-lg p-3 max-h-60 overflow-y-auto"><?php $personale_lista->reset(); while($row = $personale_lista->fetchArray(SQLITE3_ASSOC)): ?><label class="flex items-center gap-2 p-2 hover:bg-gray-50"><input type="checkbox" name="selected_personale[]" value="<?php echo $row['codice_fiscale']; ?>"> <?php echo $row['cognome'].' '.$row['nome'].' - '.$row['grado'].' ('.$row['uo_nome'].')'; ?></label><?php endwhile; ?></div></div>
            <button type="submit" name="prenotazione_massiva" class="bg-[#8B0000] text-white px-6 py-3 rounded-lg font-bold w-full" <?php echo $confermato==1?'disabled':''; ?>>✅ Prenota</button>
        </form>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <h2 class="text-xl font-bold text-[#8B0000] p-4 pb-0">📋 Prenotazioni del <?php echo date('d/m/Y', strtotime($data_selezionata)); ?></h2>
        <div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th>CF</th><th>Cognome</th><th>Nome</th><th>Grado</th><th>Reparto</th><th>Pasto</th><th>Razione</th><th>Azioni</th></tr></thead>
        <tbody><?php $prenotazioni = $db->query("SELECT pr.*, p.cognome, p.nome, p.grado, u.nome as uo_nome FROM prenotazioni pr JOIN personale p ON pr.codice_fiscale = p.codice_fiscale LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE pr.data_prenotazione = '$data_selezionata' ORDER BY p.cognome"); while($p = $prenotazioni->fetchArray(SQLITE3_ASSOC)): ?><tr class="border-b"><td class="p-3 font-mono"><?php echo $p['codice_fiscale']; ?></td><td class="p-3"><?php echo htmlspecialchars($p['cognome']); ?></td><td class="p-3"><?php echo htmlspecialchars($p['nome']); ?></td><td class="p-3"><?php echo htmlspecialchars($p['grado']); ?></td><td class="p-3"><?php echo htmlspecialchars($p['uo_nome']??'-'); ?></td><td class="p-3"><?php echo $p['tipo_pasto']; ?></td><td class="p-3"><?php echo $p['tipo_razione']; ?></td><td class="p-3"><?php if($confermato != 1): ?><a href="../segreteria.php?elimina_prenotazione=<?php echo $p['id']; ?>&data_pren=<?php echo $data_selezionata; ?>&tab=prenotazioni" class="text-red-600 text-sm" onclick="return confirm('Eliminare?')">🗑️</a><?php else: ?><span class="text-gray-400">🔒</span><?php endif; ?></td></tr><?php endwhile; ?></tbody></table></div>
    </div>
    
    <script>
        function cambiaData() { window.location.href = 'segreteria_prenotazioni.php?data=' + document.getElementById('dataSelector').value + '&uo=<?php echo urlencode($filtro_uo); ?>&uo_nome=<?php echo urlencode($uo_nome); ?>'; }
    </script>
</body>
</html>