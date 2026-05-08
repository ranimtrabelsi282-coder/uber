<?php
/* Servir la photo d'un ouvrier depuis la BD */
require_once '../config.php';
$id = intval($_GET['id'] ?? 0);
$conn = connexionBD();
$row = $conn->query("SELECT photo FROM ouvrier WHERE id_ouvrier=$id")->fetch_assoc();
$conn->close();
if ($row && $row['photo']) {
    header('Content-Type: image/jpeg');
    echo $row['photo'];
} else {
    // Retourner une image placeholder 1x1 transparente
    header('Content-Type: image/png');
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
}
?>
