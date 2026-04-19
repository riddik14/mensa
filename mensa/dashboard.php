<?php
require_once 'db_config.php';

if(!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$ruolo = $_SESSION['ruolo'];

// Reindirizza in base al ruolo
switch($ruolo) {
    case 'segreteria':
        header("Location: segreteria.php");
        break;
    case 'contante':
        header("Location: contante.php");
        break;
    case 'mensa':
        header("Location: mensa.php");
        break;
    case 'admin':
        header("Location: admin.php");
        break;
    default:
        header("Location: index.php");
}
exit();
?>