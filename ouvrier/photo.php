<?php
/* Servir la photo d'un ouvrier */
session_start();
require_once '../config.php';
$id = intval($_GET['id'] ?? 0);
$conn = connexionBD();
$row = $conn->query("SELECT photo FROM ouvrier WHERE id_ouvrier=$id")->fetch_assoc();
$conn->close();
if ($row && $row['photo']) {
    header('Content-Type: image/jpeg');
    echo $row['photo'];
} else {
    header('Content-Type: image/png');
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
}
?>
