<?php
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
$moy = $conn->query("SELECT AVG(note) FROM candidature WHERE id_ouvrier=$id_ouv AND note IS NOT NULL")->fetch_row()[0];

// ---- Fonction : redimensionner la photo et retourner JPEG compressé ----
function redimensionnerPhoto($chemin, $max = 200) {
    $info = getimagesize($chemin);
    if (!$info) return file_get_contents($chemin);

    $type = $info[2];
    if ($type === IMAGETYPE_JPEG)      $src = imagecreatefromjpeg($chemin);
    elseif ($type === IMAGETYPE_PNG)   $src = imagecreatefrompng($chemin);
    elseif ($type === IMAGETYPE_GIF)   $src = imagecreatefromgif($chemin);
    elseif ($type === IMAGETYPE_WEBP)  $src = imagecreatefromwebp($chemin);
    else return file_get_contents($chemin);

    $w = imagesx($src);
    $h = imagesy($src);

    // Calculer les nouvelles dimensions (max 200x200)
    if ($w > $h) {
        $nw = $max;
        $nh = intval($h * $max / $w);
    } else {
        $nh = $max;
        $nw = intval($w * $max / $h);
    }

    $dst = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    // Capturer le JPEG en mémoire
    ob_start();
    imagejpeg($dst, null, 75); // qualité 75%
    $data = ob_get_clean();

    imagedestroy($src);
    imagedestroy($dst);
    return $data;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom         = trim($_POST['nom'] ?? '');
    $prenom      = trim($_POST['prenom'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($nom === '' || $prenom === '' || $email === '') {
        $erreur = "Les champs nom, prénom et email sont obligatoires.";
    } else {
        $avec_photo = isset($_FILES['photo']) && $_FILES['photo']['error'] === 0 && $_FILES['photo']['size'] > 0;

        if ($avec_photo) {
            // Redimensionner → JPEG léger ~5-20 Ko max
            $photo_data = redimensionnerPhoto($_FILES['photo']['tmp_name'], 200);
            $photo_hex  = bin2hex($photo_data);
            $nom_esc    = $conn->real_escape_string($nom);
            $prenom_esc = $conn->real_escape_string($prenom);
            $email_esc  = $conn->real_escape_string($email);
            $desc_esc   = $conn->real_escape_string($description);

            $sql = "UPDATE ouvrier SET nom='$nom_esc', prenom='$prenom_esc', email='$email_esc', description='$desc_esc', photo=0x$photo_hex WHERE id_ouvrier=$id_ouv";
            $ok  = $conn->query($sql);
        } else {
            $stmt = $conn->prepare("UPDATE ouvrier SET nom=?, prenom=?, email=?, description=? WHERE id_ouvrier=?");
            $stmt->bind_param("ssssi", $nom, $prenom, $email, $description, $id_ouv);
            $ok = $stmt->execute();
        }

        if ($ok) {
            $_SESSION['ouvrier_nom'] = $nom . ' ' . $prenom;
            $ouv = $conn->query("SELECT * FROM ouvrier WHERE id_ouvrier=$id_ouv")->fetch_assoc();
            $succes = "Profil mis à jour avec succès !";
        } else {
            $erreur = "Erreur : " . $conn->error;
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

    <div class="profil-entete">
      <?php if ($ouv['photo']): ?>
        <img src="photo.php?id=<?= $id_ouv ?>&t=<?= time() ?>" alt="Photo">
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
        <label>Description</label>
        <textarea name="description" rows="3"><?= htmlspecialchars($ouv['description'] ?? '') ?></textarea>
      </div>

      <div class="form-groupe">
        <label>Changer la photo (optionnel)</label>
        <?php if ($ouv['photo']): ?>
          <div style="margin-bottom:8px;">
            <img src="photo.php?id=<?= $id_ouv ?>&t=<?= time() ?>"
                 style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid #4caf50;">
            <small style="display:block;color:#616161;margin-top:4px;">Photo actuelle</small>
          </div>
        <?php endif; ?>
        <input type="file" name="photo" accept="image/*" onchange="previewPhoto(this)">
        <img id="apercu_photo" src="" alt="Aperçu"
             style="display:none;margin-top:10px;width:80px;height:80px;
                    object-fit:cover;border-radius:50%;border:2px solid #4caf50;">
        <small style="color:#9e9e9e;">Laissez vide pour garder la photo actuelle</small>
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