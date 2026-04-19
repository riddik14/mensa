<?php
require_once '../db_config.php';

$filtro_uo = $_GET['uo'] ?? '';
$uo_nome = $_GET['uo_nome'] ?? '';
$oggi = date('Y-m-d');
$confermato = $db->querySingle("SELECT confermato FROM conferme_mensa WHERE data_riferimento = '$oggi'");

$personale_lista = $db->query("SELECT p.*, u.nome as uo_nome FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.attivo = 1 $filtro_uo ORDER BY p.cognome");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Richieste Razioni K e Sacchetti</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { padding: 20px; background: white; }
        .checkbox-group { max-height: 400px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; }
        .checkbox-item { padding: 8px; border-bottom: 1px solid #f0f0f0; }
        .checkbox-item:hover { background: #f9f9f9; }
        .counter-badge { background: #8B0000; color: white; border-radius: 20px; padding: 2px 8px; font-size: 12px; margin-left: 10px; }
        .search-input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 15px; }
        .tipo-sacchetto-btn { padding: 8px 16px; border-radius: 30px; cursor: pointer; background: #f0f0f0; border: 1px solid #ccc; }
        .tipo-sacchetto-btn.selected { background: #8B0000; color: white; }
    </style>
</head>
<body>
    <h1 class="text-2xl font-bold text-[#8B0000] mb-4">📦 Razioni K e Sacchetti Viveri</h1>
    <?php if(!empty($uo_nome)): ?>
        <div class="bg-blue-50 border-l-4 border-blue-500 p-2 mb-4 rounded"><p class="text-blue-700 text-sm">🔍 Ufficio: <strong><?php echo htmlspecialchars($uo_nome); ?></strong></p></div>
    <?php endif; ?>
    
    <!-- RAZIONI K -->
    <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
        <h2 class="text-xl font-bold text-[#8B0000] mb-4">📦 Razione K (Colazione + Pranzo + Cena)</h2>
        <form method="POST" action="../segreteria.php?tab=richieste">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div><label class="font-semibold">Data richiesta</label><input type="date" name="data_k" value="<?php echo $oggi; ?>" class="border-2 rounded-lg p-2 w-64" required></div>
                <div><label class="font-semibold text-green-700">📅 Data fruizione</label><input type="date" name="data_fruizione_k" value="<?php echo $oggi; ?>" class="border-2 rounded-lg p-2 w-64 border-green-500" required></div>
            </div>
            <div class="mb-4">
                <div class="flex justify-between items-center mb-2"><label class="font-semibold">Seleziona Personale</label><span id="conteggio-k" class="counter-badge">0</span></div>
                <input type="text" id="searchK" placeholder="🔍 Cerca..." class="search-input">
                <div class="checkbox-group" id="listaK"><?php $personale_lista->reset(); while($row = $personale_lista->fetchArray(SQLITE3_ASSOC)): ?><label class="checkbox-item flex items-center gap-2" data-nome="<?php echo strtolower($row['cognome'].' '.$row['nome']); ?>"><input type="checkbox" name="selected_k[]" value="<?php echo $row['codice_fiscale']; ?>" class="k-checkbox" onchange="aggiornaContatoreK()"><span class="font-medium"><?php echo $row['cognome'].' '.$row['nome']; ?></span><span class="text-gray-500 text-sm ml-2">- <?php echo $row['grado']; ?></span></label><?php endwhile; ?></div>
            </div>
            <button type="submit" name="richiedi_razione_k" class="bg-blue-700 text-white px-6 py-3 rounded-lg font-bold w-full" <?php echo $confermato==1?'disabled':''; ?>>➕ Invia Richiesta Razione K</button>
        </form>
    </div>
    
    <!-- SACCHETTI -->
    <div class="bg-white rounded-xl shadow-lg p-4">
        <h2 class="text-xl font-bold text-[#8B0000] mb-4">🎒 Sacchetti Viveri</h2>
        <form method="POST" action="../segreteria.php?tab=richieste">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div><label class="font-semibold">Data richiesta</label><input type="date" name="data_sacchetti" value="<?php echo $oggi; ?>" class="border-2 rounded-lg p-2 w-64" required></div>
                <div><label class="font-semibold text-green-700">📅 Data fruizione</label><input type="date" name="data_fruizione_sacchetti" value="<?php echo $oggi; ?>" class="border-2 rounded-lg p-2 w-64 border-green-500" required></div>
            </div>
            <div class="mb-4"><label class="font-semibold block mb-2">Tipi di sacchetto:</label>
                <div class="flex gap-3 flex-wrap"><button type="button" class="tipo-sacchetto-btn selected" data-tipo="colazione" onclick="toggleTipo(this, 'colazione')">☕ Colazione</button><button type="button" class="tipo-sacchetto-btn selected" data-tipo="pranzo" onclick="toggleTipo(this, 'pranzo')">🍝 Pranzo</button><button type="button" class="tipo-sacchetto-btn selected" data-tipo="cena" onclick="toggleTipo(this, 'cena')">🍲 Cena</button></div>
                <input type="hidden" name="tipi_sacchetto[]" id="tipo_colazione" value="colazione"><input type="hidden" name="tipi_sacchetto[]" id="tipo_pranzo" value="pranzo"><input type="hidden" name="tipi_sacchetto[]" id="tipo_cena" value="cena">
            </div>
            <div class="mb-4">
                <div class="flex justify-between items-center mb-2"><label class="font-semibold">Seleziona Personale</label><span id="conteggio-sacchetti" class="counter-badge">0</span></div>
                <input type="text" id="searchS" placeholder="🔍 Cerca..." class="search-input">
                <div class="checkbox-group" id="listaS"><?php $personale_lista->reset(); while($row = $personale_lista->fetchArray(SQLITE3_ASSOC)): ?><label class="checkbox-item flex items-center gap-2" data-nome="<?php echo strtolower($row['cognome'].' '.$row['nome']); ?>"><input type="checkbox" name="sacchetti_selezioni[]" value="<?php echo $row['codice_fiscale']; ?>" class="s-checkbox" onchange="aggiornaContatoreS()"><span class="font-medium"><?php echo $row['cognome'].' '.$row['nome']; ?></span><span class="text-gray-500 text-sm ml-2">- <?php echo $row['grado']; ?></span></label><?php endwhile; ?></div>
            </div>
            <button type="submit" name="richiedi_sacchetti" class="bg-purple-600 text-white px-6 py-3 rounded-lg font-bold w-full" <?php echo $confermato==1?'disabled':''; ?>>➕ Invia Richiesta Sacchetti</button>
        </form>
    </div>
    
    <script>
        function aggiornaContatoreK() { document.getElementById('conteggio-k').textContent = document.querySelectorAll('.k-checkbox:checked').length; }
        function aggiornaContatoreS() { document.getElementById('conteggio-sacchetti').textContent = document.querySelectorAll('.s-checkbox:checked').length; }
        function toggleTipo(btn, tipo) { btn.classList.toggle('selected'); document.getElementById('tipo_' + tipo).value = btn.classList.contains('selected') ? tipo : ''; }
        document.getElementById('searchK')?.addEventListener('keyup', function() { let s = this.value.toLowerCase(); document.querySelectorAll('#listaK .checkbox-item').forEach(i => { i.style.display = i.getAttribute('data-nome').includes(s) ? 'flex' : 'none'; }); });
        document.getElementById('searchS')?.addEventListener('keyup', function() { let s = this.value.toLowerCase(); document.querySelectorAll('#listaS .checkbox-item').forEach(i => { i.style.display = i.getAttribute('data-nome').includes(s) ? 'flex' : 'none'; }); });
        aggiornaContatoreK(); aggiornaContatoreS();
    </script>
</body>
</html>