<?php
/* ============================================
   UBER-CUEILLETTE - Postuler à une offre
   ============================================ */
session_start();
require_once '../config.php';

if (!isset($_SESSION['ouvrier_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_ouv   = $_SESSION['ouvrier_id'];
$id_offre = intval($_GET['id'] ?? 0);
$conn     = connexionBD();

// Récupérer l'offre
$offre = $conn->query("
    SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat,
           ag.nom AS agri_nom, ag.prenom AS agri_prenom
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit=tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat=g.id_gouvernorat
    JOIN agriculteur ag ON o.id_agriculteur=ag.id_agriculteur
    WHERE o.id_offre=$id_offre
")->fetch_assoc();

if (!$offre) { header('Location: offres.php'); exit; }

// Vérifier si déjà postulé
$deja = $conn->query("SELECT COUNT(*) FROM candidature WHERE id_offre=$id_offre AND id_ouvrier=$id_ouv")->fetch_row()[0];
$nb_acceptes = $conn->query("SELECT COUNT(*) FROM candidature WHERE id_offre=$id_offre AND decision='accepte'")->fetch_row()[0];
$auj = date('Y-m-d');
$cloturee = ($auj > $offre['date_limite']) || ($nb_acceptes >= $offre['nombre_ouvriers']);

$message = '';

// Traitement de la candidature
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$deja && !$cloturee) {
    $stmt = $conn->prepare("INSERT INTO candidature (id_offre, id_ouvrier, decision) VALUES (?,?,'encours')");
    $stmt->bind_param("ii", $id_offre, $id_ouv);
    if ($stmt->execute()) {
        $message = 'succes';
    } else {
        $message = 'erreur';
    }
}
$conn->close();

// Calculer les jours et le gain estimé
$jours = (strtotime($offre['date_fin']) - strtotime($offre['date_debut'])) / 86400 + 1;
$gain  = $jours * $offre['prix_journee'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Postuler - Uber-Cueillette</title>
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

<div class="conteneur" style="max-width:580px;">

  <?php if ($message === 'succes'): ?>
    <div class="carte text-centre">
      <div style="font-size:4rem; margin-bottom:15px;">✅</div>
      <h2 style="font-family:'Playfair Display',serif; color:#2e7d32; margin-bottom:10px;">
        Candidature envoyée !
      </h2>
      <p style="color:#616161; margin-bottom:25px;">
        Votre candidature pour la récolte de <strong><?= htmlspecialchars($offre['fruit']) ?></strong>
        à <?= htmlspecialchars($offre['gouvernorat']) ?> a été envoyée avec succès.<br>
        L'agriculteur examinera votre profil et vous contactera.
      </p>
      <a href="offres.php"           class="btn btn-vert">Voir d'autres offres</a>
      <a href="mes_candidatures.php" class="btn btn-contour" style="margin-left:10px;">Mes candidatures</a>
    </div>

  <?php elseif ($deja > 0): ?>
    <div class="carte text-centre">
      <div style="font-size:3rem; margin-bottom:10px;">ℹ️</div>
      <h2 style="color:#1565c0;">Vous avez déjà postulé</h2>
      <p style="color:#616161; margin:15px 0;">Votre candidature est en cours d'examen.</p>
      <a href="offres.php" class="btn btn-vert">Retour aux offres</a>
    </div>

  <?php elseif ($cloturee): ?>
    <div class="carte text-centre">
      <div style="font-size:3rem; margin-bottom:10px;">🔒</div>
      <h2 style="color:#c62828;">Offre clôturée</h2>
      <p style="color:#616161; margin:15px 0;">Cette offre n'accepte plus de candidatures.</p>
      <a href="offres.php" class="btn btn-vert">Voir d'autres offres</a>
    </div>

  <?php else: ?>
    <!-- Détail de l'offre + confirmation -->
    <div class="carte">
      <h2 class="carte-titre">📋 Détail de l'offre</h2>

      <div style="background:#e8f5e9; border-radius:10px; padding:20px; margin-bottom:20px;">
        <h3 style="color:#2e7d32; margin-bottom:12px; font-size:1.2rem;">
          <?php
            $emojis = ['Olives'=>'🫒','Agrumes'=>'🍊','Tomates'=>'🍅','Dattes'=>'🌴','Pommes'=>'🍎','Pêches'=>'🍑'];
            echo ($emojis[$offre['fruit']] ?? '🌿') . ' ';
          ?>
          <?= htmlspecialchars($offre['fruit']) ?>
        </h3>
        <table style="width:100%; font-size:0.93rem; border-collapse:collapse;">
          <tr>
            <td style="padding:6px 0; color:#616161; width:45%;">📍 Lieu :</td>
            <td><strong><?= htmlspecialchars($offre['adresse']) ?>, <?= htmlspecialchars($offre['gouvernorat']) ?></strong></td>
          </tr>
          <tr>
            <td style="padding:6px 0; color:#616161;">📅 Période :</td>
            <td><strong>Du <?= $offre['date_debut'] ?> au <?= $offre['date_fin'] ?></strong></td>
          </tr>
          <tr>
            <td style="padding:6px 0; color:#616161;">📆 Durée :</td>
            <td><strong><?= $jours ?> jour<?= ($jours > 1) ? 's' : '' ?></strong></td>
          </tr>
          <tr>
            <td style="padding:6px 0; color:#616161;">💰 Prix/jour :</td>
            <td><strong style="color:#f57c00;"><?= number_format($offre['prix_journee'], 2) ?> DT</strong></td>
          </tr>
          <tr>
            <td style="padding:6px 0; color:#616161;">💵 Gain estimé :</td>
            <td><strong style="color:#2e7d32; font-size:1.1rem;"><?= number_format($gain, 2) ?> DT</strong></td>
          </tr>
          <tr>
            <td style="padding:6px 0; color:#616161;">👷 Ouvriers demandés :</td>
            <td><strong><?= $offre['nombre_ouvriers'] ?></strong></td>
          </tr>
          <tr>
            <td style="padding:6px 0; color:#616161;">⏰ Date limite :</td>
            <td><strong><?= $offre['date_limite'] ?></strong></td>
          </tr>
          <tr>
            <td style="padding:6px 0; color:#616161;">🚜 Agriculteur :</td>
            <td><strong><?= htmlspecialchars($offre['agri_prenom'] . ' ' . $offre['agri_nom']) ?></strong></td>
          </tr>
        </table>
      </div>

      <p style="color:#616161; font-size:0.9rem; margin-bottom:20px;">
        ⚠️ En postulant, vous vous engagez à travailler pendant toute la durée du chantier (<?= $jours ?> jours).
      </p>

      <form method="POST" style="display:flex; gap:12px; justify-content:flex-end;">
        <a href="offres.php" class="btn btn-gris">Annuler</a>
        <button type="submit" class="btn btn-vert">✔ Confirmer ma candidature</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
</body>
</html>
