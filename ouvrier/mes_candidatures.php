<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['ouvrier_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_ouv = $_SESSION['ouvrier_id'];
$conn   = connexionBD();

$candidatures = $conn->query("
    SELECT c.*, o.adresse, o.date_debut, o.date_fin, o.prix_journee, o.date_limite,
           tf.libelle AS fruit, g.libelle AS gouvernorat,
           ag.nom AS agri_nom, ag.prenom AS agri_prenom
    FROM candidature c
    JOIN offre o       ON c.id_offre = o.id_offre
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    JOIN agriculteur ag ON o.id_agriculteur = ag.id_agriculteur
    WHERE c.id_ouvrier=$id_ouv
    ORDER BY c.date_candidature DESC
");
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mes candidatures - Uber-Cueillette</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="navbar">
  <a href="../index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="tableau_bord.php">Accueil</a>
    <a href="offres.php">Offres</a>
    <a href="mes_candidatures.php" class="active">Mes candidatures</a>
    <a href="mes_chantiers.php">Mes chantiers</a>
    <a href="profil.php">Mon Profil</a>
    <a href="../deconnexion.php" class="btn-deconnexion">Déconnexion</a>
  </nav>
</div>

<div class="conteneur">
  <h2 class="titre-page">📋 Mes candidatures</h2>

  <?php
  $liste = [];
  while ($c = $candidatures->fetch_assoc()) { $liste[] = $c; }
  ?>

  <?php if (empty($liste)): ?>
    <div class="carte vide">
      <span class="emoji-vide">📭</span>
      Vous n'avez pas encore postulé à une offre.
      <br><br>
      <a href="offres.php" class="btn btn-vert">Voir les offres disponibles</a>
    </div>
  <?php else: ?>

  <div class="carte carte-tableau">
    <table class="tableau">
      <thead>
        <tr>
          <th>Offre</th>
          <th>Gouvernorat</th>
          <th>Période</th>
          <th>Prix/j</th>
          <th>Date candidature</th>
          <th>Décision</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($liste as $c): ?>
          <?php
            $badge_class = 'badge-orange';
            $label = 'En cours';
            if ($c['decision'] === 'accepte') { $badge_class = 'badge-vert';  $label = '✔ Accepté'; }
            if ($c['decision'] === 'refuse')  { $badge_class = 'badge-rouge'; $label = '✘ Refusé';  }
          ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($c['fruit']) ?></strong><br>
              <small class="texte-gris"><?= htmlspecialchars($c['adresse']) ?></small><br>
              <small class="texte-gris">🚜 <?= htmlspecialchars($c['agri_prenom'] . ' ' . $c['agri_nom']) ?></small>
            </td>
            <td><?= htmlspecialchars($c['gouvernorat']) ?></td>
            <td><?= $c['date_debut'] ?><br><small>→ <?= $c['date_fin'] ?></small></td>
            <td><strong class="texte-prix"><?= number_format($c['prix_journee'], 2) ?> DT</strong></td>
            <td><small><?= substr($c['date_candidature'], 0, 10) ?></small></td>
            <td><span class="badge <?= $badge_class ?>"><?= $label ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
</body>
</html>