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

$check = $conn->query("SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit=tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat=g.id_gouvernorat
    WHERE o.id_offre=$id_offre AND o.id_agriculteur=$id_agri
")->fetch_assoc();

if (!$check) { header('Location: mes_offres.php'); exit; }

$offre = $check;

if (isset($_GET['action']) && isset($_GET['cand'])) {
    $action  = $_GET['action'];
    $id_cand = intval($_GET['cand']);

    $nb_acceptes = $conn->query("SELECT COUNT(*) FROM candidature WHERE id_offre=$id_offre AND decision='accepte'")->fetch_row()[0];

    if ($action === 'accepter') {
        if ($nb_acceptes >= $offre['nombre_ouvriers']) {
            $message = '<div class="message message-erreur">Le nombre maximum d\'ouvriers est atteint. L\'offre est clôturée.</div>';
        } else {
            $conn->query("UPDATE candidature SET decision='accepte' WHERE id_candidature=$id_cand");
            $message = '<div class="message message-succes">Candidat accepté !</div>';
        }
    } elseif ($action === 'refuser') {
        $conn->query("UPDATE candidature SET decision='refuse' WHERE id_candidature=$id_cand");
        $message = '<div class="message message-info">Candidat refusé.</div>';
    }
}

$nb_acceptes  = $conn->query("SELECT COUNT(*) FROM candidature WHERE id_offre=$id_offre AND decision='accepte'")->fetch_row()[0];
$quota_atteint = ($nb_acceptes >= $offre['nombre_ouvriers']);
$cloturee      = $quota_atteint || (date('Y-m-d') > $offre['date_limite']);

$postulants = $conn->query("
    SELECT c.*, ov.nom, ov.prenom, ov.photo,
           (SELECT AVG(note) FROM candidature WHERE id_ouvrier=ov.id_ouvrier AND note IS NOT NULL) AS moyenne_note,
           (SELECT GROUP_CONCAT(commentaire SEPARATOR ' | ') FROM candidature WHERE id_ouvrier=ov.id_ouvrier AND commentaire IS NOT NULL) AS commentaires
    FROM candidature c
    JOIN ouvrier ov ON c.id_ouvrier = ov.id_ouvrier
    WHERE c.id_offre=$id_offre
    ORDER BY c.date_candidature DESC
");
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Postulants - Uber-Cueillette</title>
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

  <!-- Info offre -->
  <div class="carte carte-offre-info">
    <h2 class="titre-postulants">
      👥 Postulants — <?= htmlspecialchars($offre['fruit']) ?> (<?= htmlspecialchars($offre['gouvernorat']) ?>)
    </h2>
    <p class="detail-postulants">
      📅 Du <?= $offre['date_debut'] ?> au <?= $offre['date_fin'] ?> &nbsp;|&nbsp;
      💰 <?= number_format($offre['prix_journee'], 2) ?> DT/j &nbsp;|&nbsp;
      👷 <?= $nb_acceptes ?>/<?= $offre['nombre_ouvriers'] ?> ouvriers acceptés
      &nbsp;
      <?php if ($cloturee): ?>
        <span class="badge badge-rouge">Offre clôturée</span>
      <?php else: ?>
        <span class="badge badge-vert">Offre active</span>
      <?php endif; ?>
    </p>
  </div>

  <?= $message ?>

  <a href="mes_offres.php" class="lien-retour">← Retour</a>

  <?php
  $liste = [];
  while ($p = $postulants->fetch_assoc()) { $liste[] = $p; }
  ?>

  <?php if (empty($liste)): ?>
    <div class="carte vide">
      <span class="emoji-vide">📭</span>
      Aucun candidat pour le moment.
    </div>
  <?php else: ?>

  <?php foreach ($liste as $p): ?>
    <div class="card-postulant">

      <!-- Photo -->
      <?php if ($p['photo']): ?>
        <img src="photo_ouvrier.php?id=<?= $p['id_ouvrier'] ?>" alt="Photo">
      <?php else: ?>
        <div class="avatar-ph">👤</div>
      <?php endif; ?>

      <!-- Infos -->
      <div class="infos-postulant">
        <strong class="nom-postulant">
          <?= htmlspecialchars($p['nom']) ?> <?= htmlspecialchars($p['prenom']) ?>
        </strong><br>
        <?php if ($p['moyenne_note'] !== null): ?>
          <span class="note-etoile">★ <?= number_format($p['moyenne_note'], 1) ?>/10</span>
        <?php else: ?>
          <span class="aucune-note">Aucune note</span>
        <?php endif; ?>
        <br>
        <?php if ($p['commentaires']): ?>
          <small class="commentaire-postulant">💬 <?= htmlspecialchars(substr($p['commentaires'], 0, 100)) ?>...</small>
        <?php endif; ?>
        <br>
        <small class="date-candidature">Candidature le : <?= $p['date_candidature'] ?></small>
      </div>

      <!-- Décision -->
      <div class="decision-postulant">
        <?php if ($p['decision'] === 'encours'): ?>
          <span class="badge badge-orange">En cours</span>
          <?php if (!$quota_atteint): ?>
            <a href="?id=<?= $id_offre ?>&action=accepter&cand=<?= $p['id_candidature'] ?>" class="btn btn-vert btn-petit">✔ Accepter</a>
          <?php endif; ?>
          <a href="?id=<?= $id_offre ?>&action=refuser&cand=<?= $p['id_candidature'] ?>" class="btn btn-rouge btn-petit">✘ Refuser</a>
        <?php elseif ($p['decision'] === 'accepte'): ?>
          <span class="badge badge-vert">✔ Accepté</span>
        <?php else: ?>
          <span class="badge badge-rouge">✘ Refusé</span>
        <?php endif; ?>
      </div>

    </div>
  <?php endforeach; ?>
  <?php endif; ?>

</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
</body>
</html>
