<?php
/* ============================================
   UBER-CUEILLETTE - Tableau de bord Ouvrier
   ============================================ */
session_start();
require_once '../config.php';

if (!isset($_SESSION['ouvrier_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_ouv = $_SESSION['ouvrier_id'];
$conn   = connexionBD();

// Statistiques
$nb_candidatures = $conn->query("SELECT COUNT(*) FROM candidature WHERE id_ouvrier=$id_ouv")->fetch_row()[0];
$nb_acceptes     = $conn->query("SELECT COUNT(*) FROM candidature WHERE id_ouvrier=$id_ouv AND decision='accepte'")->fetch_row()[0];
$total_gains     = $conn->query("SELECT SUM(remuneration) FROM candidature WHERE id_ouvrier=$id_ouv AND remuneration IS NOT NULL")->fetch_row()[0] ?? 0;
$moyenne_note    = $conn->query("SELECT AVG(note) FROM candidature WHERE id_ouvrier=$id_ouv AND note IS NOT NULL")->fetch_row()[0];

// 3 dernières offres disponibles
$offres = $conn->query("
    SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    WHERE o.date_limite >= CURDATE()
      AND (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepte') < o.nombre_ouvriers
      AND o.id_offre NOT IN (SELECT id_offre FROM candidature WHERE id_ouvrier=$id_ouv)
    ORDER BY o.prix_journee DESC
    LIMIT 3
");
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord - Ouvrier</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="navbar">
  <a href="../index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="tableau_bord.php" class="active">Accueil</a>
    <a href="offres.php">Offres</a>
    <a href="mes_candidatures.php">Mes candidatures</a>
    <a href="mes_chantiers.php">Mes chantiers</a>
    <a href="profil.php">Mon Profil</a>
    <a href="../deconnexion.php" class="btn-deconnexion">Déconnexion</a>
  </nav>
</div>

<div class="conteneur">
  <h1 style="font-family:'Playfair Display',serif; color:#2e7d32; margin-bottom:25px;">
    👋 Bonjour, <?= htmlspecialchars($_SESSION['ouvrier_nom']) ?>
  </h1>

  <!-- Statistiques -->
  <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:18px; margin-bottom:30px;">
    <div class="carte" style="text-align:center; border-top:4px solid #2e7d32;">
      <div style="font-size:2rem; font-weight:700; color:#2e7d32;"><?= $nb_candidatures ?></div>
      <div style="color:#616161; font-size:0.88rem;">Candidatures</div>
    </div>
    <div class="carte" style="text-align:center; border-top:4px solid #1565c0;">
      <div style="font-size:2rem; font-weight:700; color:#1565c0;"><?= $nb_acceptes ?></div>
      <div style="color:#616161; font-size:0.88rem;">Acceptées</div>
    </div>
    <div class="carte" style="text-align:center; border-top:4px solid #f57c00;">
      <div style="font-size:2rem; font-weight:700; color:#f57c00;">
        <?= $moyenne_note !== null ? number_format($moyenne_note, 1) : '—' ?>
      </div>
      <div style="color:#616161; font-size:0.88rem;">Note moyenne /10</div>
    </div>
    <div class="carte" style="text-align:center; border-top:4px solid #558b2f;">
      <div style="font-size:2rem; font-weight:700; color:#558b2f;"><?= number_format($total_gains, 0) ?></div>
      <div style="color:#616161; font-size:0.88rem;">Gains (DT)</div>
    </div>
  </div>

  <!-- Actions rapides -->
  <div class="carte">
    <h2 class="carte-titre">⚡ Actions rapides</h2>
    <div style="display:flex; gap:12px; flex-wrap:wrap;">
      <a href="offres.php"           class="btn btn-vert">🌿 Voir les offres</a>
      <a href="mes_candidatures.php" class="btn btn-contour">📋 Mes candidatures</a>
      <a href="mes_chantiers.php"    class="btn btn-gris">🏗️ Mes chantiers</a>
    </div>
  </div>

  <!-- Offres recommandées -->
  <div class="carte">
    <div class="flex-entre mb-20">
      <h2 class="carte-titre" style="margin-bottom:0; border:none; padding:0;">🌟 Offres disponibles</h2>
      <a href="offres.php" style="color:#2e7d32; font-weight:600; font-size:0.9rem;">Voir toutes →</a>
    </div>

    <?php
    $liste = [];
    while ($o = $offres->fetch_assoc()) { $liste[] = $o; }
    ?>

    <?php if (empty($liste)): ?>
      <div class="vide">
        <span class="emoji-vide">📭</span>
        Aucune nouvelle offre disponible pour le moment.
      </div>
    <?php else: ?>
      <?php foreach ($liste as $o): ?>
        <div class="carte-offre">
          <div class="info-offre">
            <h3>🌿 <?= htmlspecialchars($o['fruit']) ?> — <?= htmlspecialchars($o['gouvernorat']) ?></h3>
            <p>📍 <?= htmlspecialchars($o['adresse']) ?></p>
            <p>📅 Du <?= $o['date_debut'] ?> au <?= $o['date_fin'] ?></p>
            <p>👷 <?= $o['nombre_ouvriers'] ?> ouvriers demandés</p>
            <p>⏰ Date limite : <?= $o['date_limite'] ?></p>
          </div>
          <div style="display:flex; flex-direction:column; gap:10px; align-items:flex-end;">
            <div class="prix"><?= number_format($o['prix_journee'], 2) ?> DT/j</div>
            <a href="postuler.php?id=<?= $o['id_offre'] ?>" class="btn btn-vert" style="font-size:0.88rem;">
              ✔ Postuler
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
</body>
</html>
