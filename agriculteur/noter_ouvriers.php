<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['agriculteur_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_agri  = $_SESSION['agriculteur_id'];
$id_offre = intval($_GET['id'] ?? 0);
$conn     = connexionBD();
$message  = '';

$offre = $conn->query("SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit=tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat=g.id_gouvernorat
    WHERE o.id_offre=$id_offre AND o.id_agriculteur=$id_agri
")->fetch_assoc();

if (!$offre) { header('Location: mes_offres.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notes         = $_POST['note'] ?? [];
    $commentaires  = $_POST['commentaire'] ?? [];
    $remunerations = $_POST['remuneration'] ?? [];

    foreach ($notes as $id_cand => $note) {
        $id_cand  = intval($id_cand);
        $note_val = intval($note);
        $comm     = trim($commentaires[$id_cand] ?? '');
        $rem      = floatval($remunerations[$id_cand] ?? 0);

        if ($note_val >= 0 && $note_val <= 10) {
            $stmt = $conn->prepare("UPDATE candidature SET note=?, commentaire=?, remuneration=? WHERE id_candidature=? AND id_offre=?");
            $stmt->bind_param("isdii", $note_val, $comm, $rem, $id_cand, $id_offre);
            $stmt->execute();
        }
    }
    $message = '<div class="message message-succes">Notes enregistrées avec succès !</div>';
}

$ouvriers = $conn->query("
    SELECT c.*, ov.nom, ov.prenom, ov.photo
    FROM candidature c
    JOIN ouvrier ov ON c.id_ouvrier = ov.id_ouvrier
    WHERE c.id_offre=$id_offre AND c.decision='accepte'
    ORDER BY ov.nom
");
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Noter les ouvriers - Uber-Cueillette</title>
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

<div class="conteneur conteneur-moyen">
  <div class="carte">
    <h2 class="carte-titre">⭐ Évaluer les ouvriers — <?= htmlspecialchars($offre['fruit']) ?></h2>
    <p class="info-offre-detail">
      📅 <?= $offre['date_debut'] ?> → <?= $offre['date_fin'] ?> |
      📍 <?= htmlspecialchars($offre['adresse']) ?>
    </p>

    <?= $message ?>

    <form method="POST">
    <?php
    $liste = [];
    while ($ov = $ouvriers->fetch_assoc()) { $liste[] = $ov; }
    ?>

    <?php if (empty($liste)): ?>
      <div class="vide">
        <span class="emoji-vide">👥</span>
        Aucun ouvrier accepté pour cette offre.
      </div>
    <?php else: ?>

    <?php foreach ($liste as $ov): ?>
      <div class="bloc-ouvrier-notation">
        <div class="ouvrier-entete-notation">
          <?php if ($ov['photo']): ?>
            <img src="photo_ouvrier.php?id=<?= $ov['id_ouvrier'] ?>" class="photo-notation">
          <?php else: ?>
            <div class="avatar-notation">👤</div>
          <?php endif; ?>
          <div>
            <strong class="nom-ouvrier-notation">
              <?= htmlspecialchars($ov['nom']) ?> <?= htmlspecialchars($ov['prenom']) ?>
            </strong><br>
            <?php if ($ov['note'] !== null): ?>
              <span class="badge badge-vert">Déjà noté : <?= $ov['note'] ?>/10</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-ligne">
          <div class="form-groupe">
            <label>Note (0 à 10) *</label>
            <input type="number" name="note[<?= $ov['id_candidature'] ?>]"
                   min="0" max="10" placeholder="7"
                   value="<?= $ov['note'] ?? '' ?>">
          </div>
          <div class="form-groupe">
            <label>Rémunération accordée (DT)</label>
            <input type="number" name="remuneration[<?= $ov['id_candidature'] ?>]"
                   step="0.5" min="0" placeholder="350"
                   value="<?= $ov['remuneration'] ?? '' ?>">
          </div>
        </div>

        <div class="form-groupe">
          <label>Commentaire</label>
          <input type="text" name="commentaire[<?= $ov['id_candidature'] ?>]"
                 placeholder="Ex: Très sérieux, ponctuel..."
                 value="<?= htmlspecialchars($ov['commentaire'] ?? '') ?>">
        </div>
      </div>
    <?php endforeach; ?>

    <div class="form-actions">
      <a href="mes_offres.php" class="btn btn-gris">Retour</a>
      <button type="submit" class="btn btn-vert">💾 Enregistrer les notes</button>
    </div>
    <?php endif; ?>
    </form>
  </div>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
</body>
</html>
