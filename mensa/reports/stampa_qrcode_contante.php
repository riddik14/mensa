<?php
require_once '../db_config.php';

if(!isLoggedIn() || !in_array($_SESSION['ruolo'], ['admin', 'contante'])) {
    header("Location: ../login.php");
    exit();
}

$action = $_GET['action'] ?? 'view';
$tipo_massivo = $_GET['tipo_massivo'] ?? 'tutti';
$selected_cf = isset($_POST['selected_cf']) ? $_POST['selected_cf'] : (isset($_GET['cf']) ? [$_GET['cf']] : []);

// Stampa selezionati
if($action == 'selezionati' && !empty($selected_cf)) {
    $personale_selezionato = [];
    foreach($selected_cf as $cf) {
        $persona = getPersonaleConUO($db, $cf);
        if($persona) {
            $persona['tipo'] = 'forza';
            $personale_selezionato[] = $persona;
        } else {
            $esterno = $db->querySingle("SELECT *, 'esterno' as tipo FROM personale_esterno WHERE codice_fiscale = '$cf' AND attivo = 1", true);
            if($esterno) $personale_selezionato[] = $esterno;
        }
    }
    $titolo = "Personale Selezionato (" . count($personale_selezionato) . " persone)";
    ?>
    <!DOCTYPE html><html><head><meta charset="UTF-8"><title>QR Code - <?php echo $titolo; ?></title><script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:Arial;background:#f0f0f0;padding:20px}.controls-container{text-align:center;position:sticky;top:20px;z-index:100;margin-bottom:30px}.btn-print{background:#8B0000;color:white;border:none;padding:12px28px;border-radius:40px;font-size:16px;cursor:pointer}.btn-back{background:#555;color:white;padding:12px28px;border-radius:40px;text-decoration:none;display:inline-block;margin-left:10px}.qr-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;max-width:1200px;margin:0 auto}.qr-card{background:white;border-radius:16px;padding:20px15px;text-align:center;border:1px solid #e0e0e0;position:relative}.qr-card::after{content:'';position:absolute;bottom:-10px;left:10%;width:80%;height:1px;background:repeating-linear-gradient(90deg,#ccc,#ccc10px,transparent10px,transparent20px)}.qr-name{font-size:14px;font-weight:bold;color:#8B0000}.qr-cf{font-family:monospace;font-size:9px;color:#999;background:#f5f5f5;padding:4px8px;border-radius:8px;display:inline-block;margin-top:5px}.badge-tipo{display:inline-block;background:#8B0000;color:white;padding:2px8px;border-radius:10px;font-size:8px;margin-top:5px}@media print{.controls-container{display:none}.qr-card::after{display:none}@page{size:A4;margin:1.5cm}}</style></head>
    <body><div class="controls-container"><button class="btn-print" onclick="window.print()">🖨️ Stampa QR Code</button><a href="stampa_qrcode_contante.php" class="btn-back">← Indietro</a></div>
    <h2 style="text-align:center;color:#8B0000;margin-bottom:20px;">QR Code - <?php echo $titolo; ?></h2>
    <div class="qr-grid"><?php foreach($personale_selezionato as $row): $qr_id="qr_".md5($row['codice_fiscale']); $is_esterno=($row['tipo']=='esterno'); ?>
    <div class="qr-card"><div id="<?php echo $qr_id; ?>"></div><div class="qr-name"><?php echo htmlspecialchars($row['cognome'].' '.$row['nome']); ?></div><div class="qr-cf"><?php echo $row['codice_fiscale']; ?></div><div class="badge-tipo"><?php echo $is_esterno?'Esterno':'In Forza'; ?></div></div>
    <script>new QRCode(document.getElementById("<?php echo $qr_id; ?>"),{text:"<?php echo $row['codice_fiscale']; ?>",width:120,height:120,colorDark:"#8B0000"});</script><?php endforeach; ?></div></body></html>
    <?php
    exit;
}

// Stampa singola
if($action == 'single' && isset($_GET['cf'])) {
    $cf = $_GET['cf'];
    $tipo = $_GET['tipo'] ?? 'personale';
    if($tipo == 'esterno') $personale = $db->querySingle("SELECT *, 'esterno' as tipo FROM personale_esterno WHERE codice_fiscale = '$cf' AND attivo = 1", true);
    else $personale = getPersonaleConUO($db, $cf);
    if(!$personale) die("Personale non trovato");
    ?>
    <!DOCTYPE html><html><head><meta charset="UTF-8"><title>QR Code - <?php echo $personale['cognome']; ?></title><script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>body{font-family:Arial;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#f5f5f5}.qr-card{background:white;border-radius:20px;padding:30px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,0.2)}.qr-container{padding:20px;border:2px solid #8B0000;border-radius:16px;display:inline-block}.qr-name{font-size:24px;font-weight:bold;color:#8B0000;margin-top:15px}.btn-print{background:#8B0000;color:white;border:none;padding:12px24px;border-radius:30px;cursor:pointer;margin-top:20px}@media print{.btn-print{display:none}}</style></head>
    <body><div class="qr-card"><div class="qr-container"><div id="qrcode"></div></div><div class="qr-name"><?php echo htmlspecialchars($personale['cognome'].' '.$personale['nome']); ?></div><div class="qr-cf">CF: <?php echo $personale['codice_fiscale']; ?></div><button class="btn-print" onclick="window.print()">🖨️ Stampa</button><a href="stampa_qrcode_contante.php" style="display:inline-block;margin-left:10px;padding:12px24px;background:#666;color:white;border-radius:30px;text-decoration:none">← Indietro</a></div>
    <script>new QRCode(document.getElementById("qrcode"),{text:"<?php echo $personale['codice_fiscale']; ?>",width:200,height:200,colorDark:"#8B0000"});</script></body></html>
    <?php
    exit;
}

// Stampa massiva predefinita
if($action == 'massiva') {
    if($tipo_massivo == 'esterni') {
        $personale_lista = $db->query("SELECT *, 'esterno' as tipo FROM personale_esterno WHERE attivo = 1 ORDER BY cognome");
        $titolo = "Personale Esterno";
    } elseif($tipo_massivo == 'forza') {
        $personale_lista = $db->query("SELECT p.*, u.nome as uo_nome, 'forza' as tipo FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.attivo = 1 ORDER BY p.cognome");
        $titolo = "Personale in Forza";
    } else {
        $forza = $db->query("SELECT p.*, u.nome as uo_nome, 'forza' as tipo FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.attivo = 1");
        $esterni = $db->query("SELECT *, 'esterno' as tipo FROM personale_esterno WHERE attivo = 1");
        $personale_lista = [];
        while($row = $forza->fetchArray(SQLITE3_ASSOC)) $personale_lista[] = $row;
        while($row = $esterni->fetchArray(SQLITE3_ASSOC)) $personale_lista[] = $row;
        $titolo = "Tutto il Personale";
    }
    ?>
    <!DOCTYPE html><html><head><meta charset="UTF-8"><title>QR Code - <?php echo $titolo; ?></title><script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:Arial;background:#f0f0f0;padding:20px}.controls-container{text-align:center;position:sticky;top:20px;z-index:100;margin-bottom:30px}.btn-print{background:#8B0000;color:white;border:none;padding:12px28px;border-radius:40px;font-size:16px;cursor:pointer}.btn-back{background:#555;color:white;padding:12px28px;border-radius:40px;text-decoration:none;display:inline-block;margin-left:10px}.qr-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;max-width:1200px;margin:0 auto}.qr-card{background:white;border-radius:16px;padding:20px15px;text-align:center;border:1px solid #e0e0e0;position:relative}.qr-card::after{content:'';position:absolute;bottom:-10px;left:10%;width:80%;height:1px;background:repeating-linear-gradient(90deg,#ccc,#ccc10px,transparent10px,transparent20px)}.qr-name{font-size:14px;font-weight:bold;color:#8B0000}.qr-cf{font-family:monospace;font-size:9px;color:#999;background:#f5f5f5;padding:4px8px;border-radius:8px;display:inline-block;margin-top:5px}.badge-tipo{display:inline-block;background:#8B0000;color:white;padding:2px8px;border-radius:10px;font-size:8px;margin-top:5px}@media print{.controls-container{display:none}.qr-card::after{display:none}@page{size:A4;margin:1.5cm}}</style></head>
    <body><div class="controls-container"><button class="btn-print" onclick="window.print()">🖨️ Stampa QR Code</button><a href="stampa_qrcode_contante.php" class="btn-back">← Indietro</a></div>
    <h2 style="text-align:center;color:#8B0000;margin-bottom:20px;">QR Code - <?php echo $titolo; ?></h2>
    <div class="qr-grid"><?php foreach($personale_lista as $row): $qr_id="qr_".md5($row['codice_fiscale']); $is_esterno=($row['tipo']=='esterno'); ?>
    <div class="qr-card"><div id="<?php echo $qr_id; ?>"></div><div class="qr-name"><?php echo htmlspecialchars($row['cognome'].' '.$row['nome']); ?></div><div class="qr-cf"><?php echo $row['codice_fiscale']; ?></div><div class="badge-tipo"><?php echo $is_esterno?'Esterno':'In Forza'; ?></div></div>
    <script>new QRCode(document.getElementById("<?php echo $qr_id; ?>"),{text:"<?php echo $row['codice_fiscale']; ?>",width:120,height:120,colorDark:"#8B0000"});</script><?php endforeach; ?></div></body></html>
    <?php
    exit;
}

// Pagina principale
$personale_forza = $db->query("SELECT p.*, u.nome as uo_nome FROM personale p LEFT JOIN unita_organizzative u ON p.uo_id = u.id WHERE p.attivo = 1 ORDER BY p.cognome");
$personale_esterno = $db->query("SELECT * FROM personale_esterno WHERE attivo = 1 ORDER BY cognome");
?>
<!DOCTYPE html>
<html lang="it">
<head><meta charset="UTF-8"><title>Stampa QR Code - Contante</title><script src="https://cdn.tailwindcss.com"></script>
<script>
function toggleSelezionaTutti(prefix, checkboxId) {
    const checkboxes = document.querySelectorAll('input[name="' + prefix + '[]"]');
    const selectAllCheckbox = document.getElementById(checkboxId);
    checkboxes.forEach(cb => cb.checked = selectAllCheckbox.checked);
}
</script>
</head>
<body class="bg-gray-100 p-8">
<div class="max-w-6xl mx-auto">
    <div class="flex justify-between items-center mb-6"><h1 class="text-3xl font-bold text-[#8B0000]">🖨️ Stampa QR Code</h1><a href="../contante.php?tab=anagrafica" class="bg-gray-600 text-white px-4 py-2 rounded-lg">← Torna</a></div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">👤 Stampa Singola</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div><h3 class="font-semibold mb-2">📋 Personale in Forza</h3><form method="GET" class="flex gap-2"><input type="hidden" name="action" value="single"><input type="hidden" name="tipo" value="personale"><select name="cf" class="flex-1 border-2 rounded-lg p-2"><option value="">Seleziona</option><?php $personale_forza->reset(); while($row=$personale_forza->fetchArray(SQLITE3_ASSOC)): ?><option value="<?php echo $row['codice_fiscale']; ?>"><?php echo $row['cognome'].' '.$row['nome'].' - '.$row['grado']; ?></option><?php endwhile; ?></select><button type="submit" class="bg-[#8B0000] text-white px-4 py-2 rounded-lg">Stampa</button></form></div>
            <div><h3 class="font-semibold mb-2">🔸 Personale Esterno</h3><form method="GET" class="flex gap-2"><input type="hidden" name="action" value="single"><input type="hidden" name="tipo" value="esterno"><select name="cf" class="flex-1 border-2 rounded-lg p-2"><option value="">Seleziona</option><?php $personale_esterno->reset(); while($row=$personale_esterno->fetchArray(SQLITE3_ASSOC)): ?><option value="<?php echo $row['codice_fiscale']; ?>"><?php echo $row['cognome'].' '.$row['nome']; ?></option><?php endwhile; ?></select><button type="submit" class="bg-[#8B0000] text-white px-4 py-2 rounded-lg">Stampa</button></form></div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8"><h2 class="text-xl font-bold text-[#8B0000] mb-4">📦 Stampa Massiva Predefinita</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4"><a href="?action=massiva&tipo_massivo=forza" class="bg-[#8B0000] text-white p-4 rounded-lg text-center hover:bg-[#6B0000]">🎖️ Personale in Forza</a><a href="?action=massiva&tipo_massivo=esterni" class="bg-[#8B0000] text-white p-4 rounded-lg text-center hover:bg-[#6B0000]">🔸 Personale Esterno</a><a href="?action=massiva&tipo_massivo=tutti" class="bg-[#8B0000] text-white p-4 rounded-lg text-center hover:bg-[#6B0000]">📇 Tutto il Personale</a></div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6"><h2 class="text-xl font-bold text-[#8B0000] mb-4">✅ Stampa Cumulativa (Seleziona più persone)</h2>
        <form method="POST" action="?action=selezionati">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div><div class="flex justify-between items-center mb-2"><h3 class="font-semibold">Personale in Forza</h3><label class="text-sm text-blue-600"><input type="checkbox" id="selectAllForza" onclick="toggleSelezionaTutti('selected_cf', 'selectAllForza')"> Seleziona tutti</label></div>
                    <div class="border rounded-lg p-3 max-h-60 overflow-y-auto"><?php $personale_forza->reset(); while($row=$personale_forza->fetchArray(SQLITE3_ASSOC)): ?><label class="flex items-center gap-2 p-2 hover:bg-gray-50"><input type="checkbox" name="selected_cf[]" value="<?php echo $row['codice_fiscale']; ?>"> <?php echo $row['cognome'].' '.$row['nome']; ?></label><?php endwhile; ?></div></div>
                <div><div class="flex justify-between items-center mb-2"><h3 class="font-semibold">Personale Esterno</h3><label class="text-sm text-blue-600"><input type="checkbox" id="selectAllEsterni" onclick="toggleSelezionaTutti('selected_cf', 'selectAllEsterni')"> Seleziona tutti</label></div>
                    <div class="border rounded-lg p-3 max-h-60 overflow-y-auto"><?php $personale_esterno->reset(); while($row=$personale_esterno->fetchArray(SQLITE3_ASSOC)): ?><label class="flex items-center gap-2 p-2 hover:bg-gray-50"><input type="checkbox" name="selected_cf[]" value="<?php echo $row['codice_fiscale']; ?>"> <?php echo $row['cognome'].' '.$row['nome']; ?></label><?php endwhile; ?></div></div>
            </div>
            <button type="submit" class="bg-[#8B0000] text-white px-6 py-3 rounded-lg font-bold w-full">🖨️ Stampa QR Selezionati</button>
        </form>
    </div>
</div>
</body>
</html>