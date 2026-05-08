<?php
/* ============================================
   UBER-CUEILLETTE - Configuration Base de Données
   ============================================ */

define('DB_SERVEUR', 'localhost');
define('DB_NOM',     'uber_cueillette');
define('DB_USER',    'root');
define('DB_PASS',    '');

function connexionBD() {
    $conn = new mysqli(DB_SERVEUR, DB_USER, DB_PASS, DB_NOM);
    if ($conn->connect_error) {
        die("Erreur de connexion à la base de données : " . $conn->connect_error);
    }
    $conn->set_charset("utf8");
    return $conn;
}
?>
