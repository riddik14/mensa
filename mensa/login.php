<?php
require_once 'db_config.php';

if(isLoggedIn()) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $stmt = $db->prepare("SELECT * FROM utenti_sistema WHERE username = :user AND attivo = 1");
    $stmt->bindValue(':user', $username, SQLITE3_TEXT);
    $result = $stmt->execute();
    $user = $result->fetchArray(SQLITE3_ASSOC);
    
    if($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['ruolo'] = $user['ruolo'];
        $_SESSION['uo_id'] = $user['uo_id'];
        logAudit($db, 'LOGIN', "Login: $username");
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Username o password errati!";
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Piemonte Cavalleria</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen flex items-center justify-center p-4" style="background: linear-gradient(135deg, #8B0000 0%, #5a0000 100%);">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-[#8B0000] p-6 text-center">
            <div class="text-5xl mb-3">🔐</div>
            <h1 class="text-2xl font-bold text-white">Area Riservata</h1>
            <p class="text-white/80 text-sm">Piemonte Cavalleria</p>
        </div>
        
        <div class="p-8">
            <?php if($error): ?>
                <div class="mb-4 p-3 bg-red-100 border-l-4 border-red-600 text-red-700 rounded">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-5">
                    <label class="block text-gray-700 font-semibold mb-2">👤 Username</label>
                    <input type="text" name="username" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-[#8B0000] outline-none">
                </div>
                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">🔒 Password</label>
                    <input type="password" name="password" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-[#8B0000] outline-none">
                </div>
                <button type="submit" class="w-full bg-[#8B0000] text-white py-3 rounded-lg font-bold hover:bg-[#6B0000] transition">Accedi</button>
            </form>
            
            <div class="mt-6 text-center text-sm text-gray-500">
                <p>Credenziali:</p>
                <p class="font-mono text-xs">admin / Admin@2024</p>
                <p class="font-mono text-xs">segreteria / Segr@2024</p>
                <p class="font-mono text-xs">contante / Cont@2024</p>
                <p class="font-mono text-xs">mensa / Mens@2024</p>
            </div>
            
            <div class="mt-6 pt-4 border-t text-center">
                <a href="index.php" class="text-[#8B0000] hover:underline">← Torna alla Home</a>
            </div>
        </div>
    </div>
</body>
</html>