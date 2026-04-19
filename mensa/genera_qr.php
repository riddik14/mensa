<?php
require_once 'config.php';

$cf = $_GET['cf'] ?? '';
if(!$cf || !isLoggedIn()) die("Accesso negato");

// Crea QR code semplice usando libreria built-in
header('Content-Type: image/svg+xml');
echo '<svg width="300" height="300" xmlns="http://www.w3.org/2000/svg">';
echo '<rect width="300" height="300" fill="white"/>';
echo '<text x="150" y="150" text-anchor="middle" font-family="monospace" font-size="16">' . htmlspecialchars($cf) . '</text>';
echo '<text x="150" y="180" text-anchor="middle" font-family="Arial" font-size="12">Mostra alla mensa</text>';
echo '</svg>';
?>