<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['agriculteur_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_agri = $_SESSION['agriculteur_id'];
$conn    = connexionBD();
$message = '';

if (isset($_GET['supprimer'])) {
    $id_offre = intval($_GET['supprimer']);
    $check = $conn->query("SELECT COUNT(*) FROM candidature WHERE id_offre=$id_offre")->fetch_row()[0];
    if ($check > 0) {
        $message = '<div class="message message-erreur">Impossible de supprimer : des candidats ont postulé.</div>';
    } else {
        $conn->query("DELETE FROM offre WHERE id_offre=$id_offre AND id_agriculteur=$id_agri");
        $message = '<div class="message message-succes">Offre supprimée avec succès.</div>';
    }
}

$auj = date('Y-m-d');
$offres = $conn->query("
    SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre) AS nb_total,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepte') AS nb_acceptes
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    WHERE o.id_agriculteur=$id_agri
    ORDER BY o.id_offre DESC
");
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mes offres - Uber-Cueillette</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="navbar">
  <a href="../index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="tableau_bord.php">Accueil</a>
    <a href="mes_offres.php" class="active">Mes Offres</a>
    <a href="ajouter_offre.php">+ Offre</a>
    <a href="profil.php">Mon Profil</a>
    <a href="../deconnexion.php" class="btn-deconnexion">Déconnexion</a>
  </nav>
</div>

<div class="conteneur">
  <div class="flex-entre mb-20">
    <h2 class="titre-page">📋 Mes offres de récolte</h2>
    <a href="ajouter_offre.php" class="btn btn-vert">➕ Ajouter une offre</a>
  </div>

  <?= $message ?>

  <?php
  $liste = [];
  while ($o = $offres->fetch_assoc()) { $liste[] = $o; }
  ?>

  <?php if (empty($liste)): ?>
    <div class="carte vide">
      <span class="emoji-vide">📭</span>
      Vous n'avez pas encore d'offres.
      <br><br>
      <a href="ajouter_offre.php" class="btn btn-vert">Publier ma première offre</a>
    </div>
  <?php else: ?>

  <?php foreach ($liste as $o): ?>
    <?php
      $cloturee = ($auj > $o['date_limite']) || ($o['nb_acceptes'] >= $o['nombre_ouvriers']);
      $statut   = $cloturee ? 'Clôturée' : 'Active';
      $classe   = $cloturee ? 'badge-rouge' : 'badge-vert';
    ?>
    <div class="carte-offre">
      <div class="info-offre">
        <h3>🌿 <?= htmlspecialchars($o['fruit']) ?> — <?= htmlspecialchars($o['gouvernorat']) ?></h3>
        <p>📍 <?= htmlspecialchars($o['adresse']) ?></p>
        <p>📅 Du <?= $o['date_debut'] ?> au <?= $o['date_fin'] ?></p>
        <p>👷 <?= $o['nb_acceptes'] ?> / <?= $o['nombre_ouvriers'] ?> ouvriers acceptés</p>
        <p>📨 <?= $o['nb_total'] ?> candidature(s) au total</p>
        <p>⏰ Date limite : <?= $o['date_limite'] ?></p>
        <span class="badge <?= $classe ?>"><?= $statut ?></span>
      </div>
      <div class="offre-actions">
        <div class="prix"><?= number_format($o['prix_journee'], 2) ?> DT/j</div>
        <a href="postulants.php?id=<?= $o['id_offre'] ?>" class="btn btn-contour btn-petit">
          👥 Postulants (<?= $o['nb_total'] ?>)
        </a>
        <?php if ($auj > $o['date_fin'] && $o['nb_acceptes'] > 0): ?>
          <a href="noter_ouvriers.php?id=<?= $o['id_offre'] ?>" class="btn btn-orange btn-petit">
            ⭐ Noter ouvriers
          </a>
        <?php endif; ?>
        <?php if ($o['nb_total'] == 0): ?>
          <a href="mes_offres.php?supprimer=<?= $o['id_offre'] ?>"
             class="btn btn-rouge btn-petit"
             onclick="return confirmerSuppression('Supprimer cette offre ?')">
            🗑 Supprimer
          </a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
<script src="../js/validation.js"></script>
</body>
</html>
