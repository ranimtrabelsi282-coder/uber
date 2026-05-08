<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['agriculteur_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_agri = $_SESSION['agriculteur_id'];
$conn    = connexionBD();

$nb_offres = $conn->query("SELECT COUNT(*) FROM offre WHERE id_agriculteur=$id_agri")->fetch_row()[0];

$nb_candidatures = $conn->query("
    SELECT COUNT(*) FROM candidature c
    JOIN offre o ON c.id_offre = o.id_offre
    WHERE o.id_agriculteur=$id_agri
")->fetch_row()[0];

$nb_acceptes = $conn->query("
    SELECT COUNT(*) FROM candidature c
    JOIN offre o ON c.id_offre = o.id_offre
    WHERE o.id_agriculteur=$id_agri AND c.decision='accepte'
")->fetch_row()[0];

$offres = $conn->query("
    SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepte') AS nb_acceptes
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    WHERE o.id_agriculteur=$id_agri
    ORDER BY o.id_offre DESC
    LIMIT 3
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord - Agriculteur</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="navbar">
  <a href="../index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="tableau_bord.php" class="active">Accueil</a>
    <a href="mes_offres.php">Mes Offres</a>
    <a href="ajouter_offre.php">+ Offre</a>
    <a href="profil.php">Mon Profil</a>
    <a href="../deconnexion.php" class="btn-deconnexion">Déconnexion</a>
  </nav>
</div>

<div class="conteneur">

  <h1 class="titre-bienvenue">
    👋 Bonjour, <?= htmlspecialchars($_SESSION['agriculteur_nom']) ?>
  </h1>

  <!-- Statistiques -->
  <div class="grille-stats">
    <div class="carte carte-stat stat-vert">
      <div class="stat-nombre stat-nombre-vert"><?= $nb_offres ?></div>
      <div class="stat-label">Offres publiées</div>
    </div>
    <div class="carte carte-stat stat-orange">
      <div class="stat-nombre stat-nombre-orange"><?= $nb_candidatures ?></div>
      <div class="stat-label">Candidatures reçues</div>
    </div>
    <div class="carte carte-stat stat-bleu">
      <div class="stat-nombre stat-nombre-bleu"><?= $nb_acceptes ?></div>
      <div class="stat-label">Ouvriers acceptés</div>
    </div>
  </div>

  <!-- Actions rapides -->
  <div class="carte">
    <h2 class="carte-titre">⚡ Actions rapides</h2>
    <div class="actions-rapides">
      <a href="ajouter_offre.php" class="btn btn-vert">➕ Ajouter une offre</a>
      <a href="mes_offres.php"    class="btn btn-contour">📋 Mes offres</a>
      <a href="profil.php"        class="btn btn-gris">👤 Mon profil</a>
    </div>
  </div>

  <!-- Dernières offres -->
  <div class="carte">
    <div class="flex-entre mb-20">
      <h2 class="carte-titre carte-titre-inline">📋 Mes dernières offres</h2>
      <a href="mes_offres.php" class="lien-voir-tout">Voir tout →</a>
    </div>

    <?php while ($o = $offres->fetch_assoc()): ?>
      <?php
        $auj      = date('Y-m-d');
        $cloturee = ($auj > $o['date_limite']) || ($o['nb_acceptes'] >= $o['nombre_ouvriers']);
        $statut   = $cloturee ? 'Clôturée' : 'Active';
        $classe   = $cloturee ? 'badge-rouge' : 'badge-vert';
      ?>
      <div class="carte-offre">
        <div class="info-offre">
          <h3><?= htmlspecialchars($o['fruit']) ?> — <?= htmlspecialchars($o['gouvernorat']) ?></h3>
          <p>📅 Du <?= $o['date_debut'] ?> au <?= $o['date_fin'] ?></p>
          <p>👷 <?= $o['nb_acceptes'] ?> / <?= $o['nombre_ouvriers'] ?> ouvriers acceptés</p>
          <p>⏰ Date limite : <?= $o['date_limite'] ?></p>
          <span class="badge <?= $classe ?>"><?= $statut ?></span>
        </div>
        <div class="offre-actions">
          <div class="prix"><?= number_format($o['prix_journee'], 2) ?> DT/j</div>
          <a href="postulants.php?id=<?= $o['id_offre'] ?>" class="btn btn-contour btn-petit">Voir postulants</a>
        </div>
      </div>
    <?php endwhile; ?>

    <?php if ($nb_offres == 0): ?>
      <div class="vide">
        <span class="emoji-vide">📭</span>
        Vous n'avez pas encore publié d'offre.
        <br><br>
        <a href="ajouter_offre.php" class="btn btn-vert">Publier ma première offre</a>
      </div>
    <?php endif; ?>
  </div>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
</body>
</html>
