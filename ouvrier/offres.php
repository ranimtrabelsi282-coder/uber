<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['ouvrier_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_ouv = $_SESSION['ouvrier_id'];
$conn   = connexionBD();

$filtre_fruit = intval($_GET['fruit'] ?? 0);
$filtre_gouv  = intval($_GET['gouv'] ?? 0);
$tri_prix     = $_GET['tri'] ?? '';

$where = "WHERE o.date_limite >= CURDATE()
          AND (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepte') < o.nombre_ouvriers";

if ($filtre_fruit > 0) $where .= " AND o.id_type_fruit=$filtre_fruit";
if ($filtre_gouv  > 0) $where .= " AND o.id_gouvernorat=$filtre_gouv";

$order = "ORDER BY o.id_offre DESC";
if ($tri_prix === 'asc')  $order = "ORDER BY o.prix_journee ASC";
if ($tri_prix === 'desc') $order = "ORDER BY o.prix_journee DESC";

$offres = $conn->query("
    SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepte') AS nb_acceptes,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND id_ouvrier=$id_ouv) AS deja_postule
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    $where $order
");

$fruits       = $conn->query("SELECT * FROM type_fruit ORDER BY libelle");
$gouvernorats = $conn->query("SELECT * FROM gouvernorat ORDER BY libelle");

// Libellés pour le bandeau filtres
$libelle_fruit = '';
$libelle_gouv  = '';
if ($filtre_fruit > 0) {
    $r = $conn->query("SELECT libelle FROM type_fruit WHERE id_type_fruit=$filtre_fruit")->fetch_assoc();
    $libelle_fruit = $r ? $r['libelle'] : '';
}
if ($filtre_gouv > 0) {
    $r = $conn->query("SELECT libelle FROM gouvernorat WHERE id_gouvernorat=$filtre_gouv")->fetch_assoc();
    $libelle_gouv = $r ? $r['libelle'] : '';
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Offres disponibles - Uber-Cueillette</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="navbar">
  <a href="../index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="tableau_bord.php">Accueil</a>
    <a href="offres.php" class="active">Offres</a>
    <a href="mes_candidatures.php">Mes candidatures</a>
    <a href="mes_chantiers.php">Mes chantiers</a>
    <a href="profil.php">Mon Profil</a>
    <a href="../deconnexion.php" class="btn-deconnexion">Déconnexion</a>
  </nav>
</div>

<div class="conteneur">
  <h2 class="titre-page">🌿 Offres de récolte disponibles</h2>

  <!-- FILTRES -->
  <form method="GET" class="filtres filtres-aligne">

    <div class="form-groupe">
      <label>🍋 Type de fruit</label>
      <select name="fruit">
        <option value="">Tous les fruits</option>
        <?php while ($f = $fruits->fetch_assoc()): ?>
          <option value="<?= $f['id_type_fruit'] ?>"
            <?= ($filtre_fruit == $f['id_type_fruit']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($f['libelle']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <div class="form-groupe">
      <label>📍 Gouvernorat</label>
      <select name="gouv">
        <option value="">Tous les gouvernorats</option>
        <?php while ($g = $gouvernorats->fetch_assoc()): ?>
          <option value="<?= $g['id_gouvernorat'] ?>"
            <?= ($filtre_gouv == $g['id_gouvernorat']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($g['libelle']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <div class="form-groupe">
      <label>💰 Trier par prix</label>
      <select name="tri">
        <option value="">Par défaut</option>
        <option value="desc" <?= ($tri_prix === 'desc') ? 'selected' : '' ?>>Prix décroissant ↓</option>
        <option value="asc"  <?= ($tri_prix === 'asc')  ? 'selected' : '' ?>>Prix croissant ↑</option>
      </select>
    </div>

    <div class="form-groupe boutons-filtres">
      <button type="submit" class="btn btn-vert">🔍 Rechercher</button>
      <a href="offres.php" class="btn btn-gris">✖ Réinitialiser</a>
    </div>
  </form>

  <!-- Bandeau filtres actifs -->
  <?php if ($filtre_fruit || $filtre_gouv || $tri_prix): ?>
    <div class="bandeau-filtres">
      🔎 Filtres actifs :
      <?php if ($libelle_fruit): ?>
        <strong>🍋 <?= htmlspecialchars($libelle_fruit) ?></strong>
      <?php endif; ?>
      <?php if ($libelle_gouv): ?>
        <?= $libelle_fruit ? ' — ' : '' ?><strong>📍 <?= htmlspecialchars($libelle_gouv) ?></strong>
      <?php endif; ?>
      <?php if ($tri_prix): ?>
        — Tri : <strong><?= $tri_prix === 'desc' ? 'Prix décroissant ↓' : 'Prix croissant ↑' ?></strong>
      <?php endif; ?>
      &nbsp;·&nbsp; <a href="offres.php" class="lien-effacer-filtres">Effacer les filtres</a>
    </div>
  <?php endif; ?>

  <!-- LISTE DES OFFRES -->
  <?php
  $liste = [];
  while ($o = $offres->fetch_assoc()) { $liste[] = $o; }
  ?>

  <?php if (empty($liste)): ?>
    <div class="carte vide">
      <span class="emoji-vide">📭</span>
      Aucune offre disponible avec ces critères.
    </div>
  <?php else: ?>

  <?php foreach ($liste as $o): ?>
    <div class="carte-offre">
      <div class="info-offre">
        <h3>
          <?php
            $emojis = ['Olives'=>'🫒','Agrumes'=>'🍊','Tomates'=>'🍅','Dattes'=>'🌴','Pommes'=>'🍎','Pêches'=>'🍑'];
            echo ($emojis[$o['fruit']] ?? '🌿') . ' ';
          ?>
          <?= htmlspecialchars($o['fruit']) ?> — <?= htmlspecialchars($o['gouvernorat']) ?>
        </h3>
        <p>📍 <?= htmlspecialchars($o['adresse']) ?></p>
        <p>📅 Du <?= $o['date_debut'] ?> au <?= $o['date_fin'] ?></p>
        <p>👷 <?= $o['nb_acceptes'] ?> / <?= $o['nombre_ouvriers'] ?> ouvriers acceptés</p>
        <p>⏰ Date limite de candidature : <strong><?= $o['date_limite'] ?></strong></p>
      </div>

      <div class="offre-actions offre-actions-large">
        <div class="prix"><?= number_format($o['prix_journee'], 2) ?> DT/j</div>
        <?php
          $jours = (strtotime($o['date_fin']) - strtotime($o['date_debut'])) / 86400 + 1;
          $total = $jours * $o['prix_journee'];
        ?>
        <small class="total-estime">≈ <?= number_format($total, 0) ?> DT total</small>

        <?php if ($o['deja_postule'] > 0): ?>
          <span class="badge badge-vert">✔ Déjà postulé</span>
        <?php else: ?>
          <a href="postuler.php?id=<?= $o['id_offre'] ?>" class="btn btn-vert btn-petit">✔ Postuler</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <?php endif; ?>

</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
</body>
</html>