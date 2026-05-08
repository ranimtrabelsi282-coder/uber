<?php
/* ============================================
   UBER-CUEILLETTE - Profil Ouvrier
   ============================================ */
session_start();
require_once '../config.php';

if (!isset($_SESSION['ouvrier_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_ouv = $_SESSION['ouvrier_id'];
$conn   = connexionBD();
$succes = '';
$erreur = '';

$ouv = $conn->query("SELECT * FROM ouvrier WHERE id_ouvrier=$id_ouv")->fetch_assoc();

// Moyenne des notes
$moy = $conn->query("SELECT AVG(note) FROM candidature WHERE id_ouvrier=$id_ouv AND note IS NOT NULL")->fetch_row()[0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom         = trim($_POST['nom'] ?? '');
    $prenom      = trim($_POST['prenom'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($nom === '' || $prenom === '' || $email === '') {
        $erreur = "Les champs nom, prénom et email sont obligatoires.";
    } else {
        // Mise à jour sans photo
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $photo_data = file_get_contents($_FILES['photo']['tmp_name']);
            $stmt = $conn->prepare("UPDATE ouvrier SET nom=?, prenom=?, email=?, description=?, photo=? WHERE id_ouvrier=?");
            $null = null;
            $stmt->bind_param("sssssi", $nom, $prenom, $email, $description, $null, $id_ouv);
            $stmt->send_long_data(4, $photo_data);
        } else {
            $stmt = $conn->prepare("UPDATE ouvrier SET nom=?, prenom=?, email=?, description=? WHERE id_ouvrier=?");
            $stmt->bind_param("ssssi", $nom, $prenom, $email, $description, $id_ouv);
        }

        if ($stmt->execute()) {
            $_SESSION['ouvrier_nom'] = $nom . ' ' . $prenom;
            $ouv = $conn->query("SELECT * FROM ouvrier WHERE id_ouvrier=$id_ouv")->fetch_assoc();
            $succes = "Profil mis à jour avec succès !";
        } else {
            $erreur = "Erreur lors de la mise à jour.";
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mon Profil - Uber-Cueillette</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="navbar">
  <a href="../index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="tableau_bord.php">Accueil</a>
    <a href="offres.php">Offres</a>
    <a href="mes_candidatures.php">Mes candidatures</a>
    <a href="mes_chantiers.php">Mes chantiers</a>
    <a href="profil.php" class="active">Mon Profil</a>
    <a href="../deconnexion.php" class="btn-deconnexion">Déconnexion</a>
  </nav>
</div>

<div class="conteneur" style="max-width:580px;">
  <div class="carte">

    <!-- Entête profil -->
    <div class="profil-entete">
      <?php if ($ouv['photo']): ?>
        <img src="photo.php?id=<?= $id_ouv ?>" alt="Photo">
      <?php else: ?>
        <div class="avatar-placeholder">👷</div>
      <?php endif; ?>
      <div>
        <h2><?= htmlspecialchars($ouv['prenom'] . ' ' . $ouv['nom']) ?></h2>
        <p>@<?= htmlspecialchars($ouv['pseudo']) ?> — Ouvrier de récolte</p>
        <p style="font-size:0.85rem; color:#9e9e9e;">CIN : <?= htmlspecialchars($ouv['CIN']) ?></p>
        <?php if ($moy !== null): ?>
          <p class="note-etoile">★ <?= number_format($moy, 1) ?> / 10 (moyenne)</p>
        <?php else: ?>
          <p style="color:#9e9e9e; font-size:0.88rem;">Pas encore noté</p>
        <?php endif; ?>
      </div>
    </div>

    <h3 class="carte-titre">✏️ Modifier le profil</h3>

    <?php if ($succes): ?>
      <div class="message message-succes"><?= htmlspecialchars($succes) ?></div>
    <?php elseif ($erreur): ?>
      <div class="message message-erreur"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <div class="form-ligne">
        <div class="form-groupe">
          <label>Nom</label>
          <input type="text" name="nom" value="<?= htmlspecialchars($ouv['nom']) ?>">
        </div>
        <div class="form-groupe">
          <label>Prénom</label>
          <input type="text" name="prenom" value="<?= htmlspecialchars($ouv['prenom']) ?>">
        </div>
      </div>

      <div class="form-groupe">
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($ouv['email']) ?>">
      </div>

      <div class="form-groupe">
        <label>Description (expérience, niveau éducatif…)</label>
        <textarea name="description" rows="3"><?= htmlspecialchars($ouv['description'] ?? '') ?></textarea>
      </div>

      <div class="form-groupe">
        <label>Changer la photo (optionnel)</label>
        <input type="file" name="photo" accept="image/*" onchange="previewPhoto(this)">
        <img id="apercu_photo" src="" alt="Aperçu"
             style="display:none; margin-top:10px; width:90px; height:90px; object-fit:cover; border-radius:50%; border:2px solid #4caf50;">
      </div>

      <div class="form-groupe">
        <label>Pseudo <small style="color:#9e9e9e;">(non modifiable)</small></label>
        <input type="text" value="<?= htmlspecialchars($ouv['pseudo']) ?>" disabled style="background:#f5f5f5;">
      </div>

      <button type="submit" class="btn btn-vert" style="width:100%;">💾 Enregistrer</button>
    </form>
  </div>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
<script src="../js/validation.js"></script>
</body>
</html>
