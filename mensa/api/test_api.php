<?php
// test_api.php - Chiama questo file per testare la connessione API
header('Content-Type: application/json');

echo json_encode([
    'status' => 'ok',
    'message' => 'API funzionante',
    'timestamp' => date('Y-m-d H:i:s'),
    'php_version' => PHP_VERSION
]);
?>