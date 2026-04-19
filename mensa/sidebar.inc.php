<?php
if(!isset($_SESSION)) session_start();
$ruolo = $_SESSION['ruolo'] ?? '';
$username = $_SESSION['username'] ?? '';
?>
<aside class="w-72 bg-white shadow-xl min-h-screen border-r border-gray-200">
    <div class="p-6 border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="text-3xl">🛡️</div>
            <div>
                <h2 class="font-bold text-lg text-[#8B0000]">Piemonte Cavalleria</h2>
                <p class="text-xs text-gray-500">2° Reggimento</p>
            </div>
        </div>
    </div>
    
    <div class="p-4">
        <div class="mb-6 p-3 bg-gray-50 rounded-lg">
            <p class="text-xs text-gray-500">Connesso come</p>
            <p class="font-semibold"><?php echo htmlspecialchars($username); ?></p>
            <p class="text-xs text-[#8B0000] mt-1">Ruolo: <?php echo strtoupper($ruolo); ?></p>
        </div>
        
        <nav class="space-y-2">
            <a href="dashboard.php" class="flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition">
                <span>📊</span> <span>Dashboard</span>
            </a>
            
            <?php if($ruolo == 'admin' || $ruolo == 'segreteria' || $ruolo == 'contante'): ?>
            <a href="segreteria.php" class="flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition">
                <span>👥</span> <span>Gestione Personale</span>
            </a>
            <?php endif; ?>
            
            <?php if($ruolo == 'admin' || $ruolo == 'contante'): ?>
            <a href="contante.php" class="flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition">
                <span>📈</span> <span>Statistiche Contante</span>
            </a>
            <?php endif; ?>
            
            <?php if($ruolo == 'admin' || $ruolo == 'mensa'): ?>
            <a href="mensa.php" class="flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition">
                <span>🍽️</span> <span>Area Mensa</span>
            </a>
            <?php endif; ?>
            
            <?php if($ruolo == 'admin'): ?>
            <a href="admin.php" class="flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-[#8B0000] hover:text-white transition">
                <span>⚙️</span> <span>Admin Panel</span>
            </a>
            <?php endif; ?>
            
            <a href="logout.php" class="flex items-center gap-3 p-3 rounded-lg text-gray-700 hover:bg-red-600 hover:text-white transition mt-4 border-t pt-4">
                <span>🚪</span> <span>Logout</span>
            </a>
        </nav>
    </div>
</aside>