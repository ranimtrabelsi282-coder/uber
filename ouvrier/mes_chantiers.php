<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['ouvrier_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_ouv = $_SESSION['ouvrier_id'];
$conn   = connexionBD();

$chantiers = $conn->query("
    SELECT c.*, o.adresse, o.date_debut, o.date_fin, o.prix_journee,
           tf.libelle AS fruit, g.libelle AS gouvernorat,
           ag.nom AS agri_nom, ag.prenom AS agri_prenom
    FROM candidature c
    JOIN offre o       ON c.id_offre = o.id_offre
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    JOIN agriculteur ag ON o.id_agriculteur = ag.id_agriculteur
    WHERE c.id_ouvrier=$id_ouv
      AND c.decision='accepte'
      AND o.date_fin < CURDATE()
    ORDER BY o.date_fin DESC
");

$total = $conn->query("
    SELECT SUM(c.remuneration) FROM candidature c
    JOIN offre o ON c.id_offre=o.id_offre
    WHERE c.id_ouvrier=$id_ouv AND c.decision='accepte'
      AND o.date_fin < CURDATE() AND c.remuneration IS NOT NULL
")->fetch_row()[0] ?? 0;

$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mes chantiers - Uber-Cueillette</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="navbar">
  <a href="../index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="tableau_bord.php">Accueil</a>
    <a href="offres.php">Offres</a>
    <a href="mes_candidatures.php">Mes candidatures</a>
    <a href="mes_chantiers.php" class="active">Mes chantiers</a>
    <a href="profil.php">Mon Profil</a>
    <a href="../deconnexion.php" class="btn-deconnexion">Déconnexion</a>
  </nav>
</div>

<div class="conteneur">
  <div class="flex-entre mb-20">
    <h2 class="titre-page">🏗️ Mes chantiers clôturés</h2>
    <?php if ($total > 0): ?>
      <div class="bloc-total-gains">
        <div class="label-total-gains">Total des gains</div>
        <div class="montant-total-gains"><?= number_format($total, 2) ?> DT</div>
      </div>
    <?php endif; ?>
  </div>

  <?php
  $liste = [];
  while ($c = $chantiers->fetch_assoc()) { $liste[] = $c; }
  ?>

  <?php if (empty($liste)): ?>
    <div class="carte vide">
      <span class="emoji-vide">🏗️</span>
      Vous n'avez pas encore de chantiers terminés.
    </div>
  <?php else: ?>

  <?php foreach ($liste as $c): ?>
    <?php
      $jours = (strtotime($c['date_fin']) - strtotime($c['date_debut'])) / 86400 + 1;
    ?>
    <div class="carte carte-chantier">
      <div class="chantier-contenu">

        <!-- Infos chantier -->
        <div class="chantier-infos">
          <h3 class="chantier-titre">
            <?php
              $emojis = ['Olives'=>'🫒','Agrumes'=>'🍊','Tomates'=>'🍅','Dattes'=>'🌴','Pommes'=>'🍎','Pêches'=>'🍑'];
              echo ($emojis[$c['fruit']] ?? '🌿') . ' ';
            ?>
            <?= htmlspecialchars($c['fruit']) ?> — <?= htmlspecialchars($c['gouvernorat']) ?>
          </h3>
          <p class="chantier-detail">📍 <?= htmlspecialchars($c['adresse']) ?></p>
          <p class="chantier-detail">
            📅 Du <?= $c['date_debut'] ?> au <?= $c['date_fin'] ?>
            (<?= $jours ?> jour<?= $jours > 1 ? 's' : '' ?>)
          </p>
          <p class="chantier-detail">
            🚜 Agriculteur : <?= htmlspecialchars($c['agri_prenom'] . ' ' . $c['agri_nom']) ?>
          </p>
          <p class="chantier-detail">
            💰 Prix/jour : <?= number_format($c['prix_journee'], 2) ?> DT
          </p>
        </div>

        <!-- Note et gains -->
        <div class="chantier-note">
          <?php if ($c['note'] !== null): ?>
            <div class="bloc-note">
              <div class="label-note">Note obtenue</div>
              <div class="valeur-note">
                <?= $c['note'] ?><span class="sur-dix">/10</span>
              </div>
              <?php
                $etoiles = round($c['note'] / 2);
                echo '<div class="etoiles-note">';
                for ($i = 1; $i <= 5; $i++) {
                  echo $i <= $etoiles ? '★' : '☆';
                }
                echo '</div>';
              ?>
            </div>
          <?php else: ?>
            <span class="badge badge-gris">Pas encore noté</span>
          <?php endif; ?>

          <?php if ($c['remuneration'] !== null): ?>
            <div class="bloc-remuneration">
              <div class="label-remuneration">Rémunération</div>
              <div class="montant-remuneration">
                <?= number_format($c['remuneration'], 2) ?> DT
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Commentaire -->
      <?php if ($c['commentaire']): ?>
        <div class="bloc-commentaire">
          <strong class="label-commentaire">💬 Commentaire de l'agriculteur :</strong><br>
          <span class="texte-commentaire"><?= htmlspecialchars($c['commentaire']) ?></span>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php endif; ?>

</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
</body>
</html>
