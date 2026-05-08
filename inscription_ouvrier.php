<?php
/* ============================================
   UBER-CUEILLETTE - Inscription Ouvrier
   ============================================ */
session_start();
require_once 'config.php';

$succes = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom         = trim($_POST['nom'] ?? '');
    $prenom      = trim($_POST['prenom'] ?? '');
    $cin         = trim($_POST['CIN'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $pseudo      = trim($_POST['pseudo'] ?? '');
    $mdp         = $_POST['password'] ?? '';
    $photo_data  = null;

    // Lire la photo
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $photo_data = file_get_contents($_FILES['photo']['tmp_name']);
    }

    if (!preg_match('/^\d{8}$/', $cin)) {
        $erreur = "Le CIN doit contenir exactement 8 chiffres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "L'email est invalide.";
    } elseif (!preg_match('/^[a-zA-Z]+$/', $pseudo)) {
        $erreur = "Le pseudo doit contenir uniquement des lettres.";
    } elseif (!preg_match('/^[a-zA-Z0-9]{7,}[$#]$/', $mdp)) {
        $erreur = "Le mot de passe est invalide (8+ caractères lettres/chiffres, finit par \$ ou #).";
    } elseif ($photo_data === null) {
        $erreur = "La photo est obligatoire.";
    } else {
        $conn = connexionBD();
        $check = $conn->prepare("SELECT id_ouvrier FROM ouvrier WHERE pseudo=? OR email=? OR CIN=?");
        $check->bind_param("sss", $pseudo, $email, $cin);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $erreur = "Ce pseudo, email ou CIN est déjà utilisé.";
        } else {
            $stmt = $conn->prepare("INSERT INTO ouvrier (nom, prenom, CIN, email, photo, description, pseudo, password) VALUES (?,?,?,?,?,?,?,?)");
            $null = null;
            $stmt->bind_param("ssssssss", $nom, $prenom, $cin, $email, $null, $description, $pseudo, $mdp);
            $stmt->send_long_data(4, $photo_data);
            if ($stmt->execute()) {
                $succes = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
            } else {
                $erreur = "Une erreur est survenue. Réessayez.";
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription Ouvrier - Uber-Cueillette</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="navbar">
  <a href="index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="index.php">Accueil</a>
    <a href="connexion.php">Se connecter</a>
  </nav>
</div>

<div class="conteneur" style="max-width:600px;">
  <div class="carte">
    <h2 class="carte-titre">👷 Inscription Ouvrier de Récolte</h2>

    <?php if ($succes): ?>
      <div class="message message-succes">
        <?= htmlspecialchars($succes) ?>
        <br><a href="connexion.php" class="btn btn-vert" style="margin-top:10px; display:inline-block;">Se connecter</a>
      </div>
    <?php elseif ($erreur): ?>
      <div class="message message-erreur"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php if (!$succes): ?>
    <form method="POST" enctype="multipart/form-data" onsubmit="return validerInscriptionOuvrier()">

      <div class="form-ligne">
        <div class="form-groupe">
          <label for="nom">Nom *</label>
          <input type="text" id="nom" name="nom" placeholder="Votre nom"
                 value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
          <span class="erreur" id="err_nom"></span>
        </div>
        <div class="form-groupe">
          <label for="prenom">Prénom *</label>
          <input type="text" id="prenom" name="prenom" placeholder="Votre prénom"
                 value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
          <span class="erreur" id="err_prenom"></span>
        </div>
      </div>

      <div class="form-ligne">
        <div class="form-groupe">
          <label for="CIN">Numéro CIN * (8 chiffres)</label>
          <input type="text" id="CIN" name="CIN" placeholder="12345678" maxlength="8"
                 value="<?= htmlspecialchars($_POST['CIN'] ?? '') ?>">
          <span class="erreur" id="err_CIN"></span>
        </div>
        <div class="form-groupe">
          <label for="email">Email *</label>
          <input type="email" id="email" name="email" placeholder="votre@email.com"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          <span class="erreur" id="err_email"></span>
        </div>
      </div>

      <!-- Photo -->
      <div class="form-groupe">
        <label for="photo">Photo d'identité *</label>
        <input type="file" id="photo" name="photo" accept="image/*"
               onchange="previewPhoto(this)">
        <img id="apercu_photo" src="" alt="Aperçu" style="display:none; margin-top:10px; width:100px; height:100px; object-fit:cover; border-radius:8px; border:2px solid #4caf50;">
        <span class="erreur" id="err_photo"></span>
      </div>

      <div class="form-groupe">
        <label for="description">Description * (expérience, niveau éducatif…)</label>
        <textarea id="description" name="description" rows="3"
                  placeholder="Expérimenté en récolte des olives depuis 5 ans..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        <span class="erreur" id="err_description"></span>
      </div>

      <div class="form-groupe">
        <label for="pseudo">Pseudo * (lettres uniquement)</label>
        <input type="text" id="pseudo" name="pseudo" placeholder="MonPseudo"
               value="<?= htmlspecialchars($_POST['pseudo'] ?? '') ?>">
        <span class="erreur" id="err_pseudo"></span>
      </div>

      <div class="form-ligne">
        <div class="form-groupe">
          <label for="password">Mot de passe * <small style="color:#757575;">(8+ car., finit par $ ou #)</small></label>
          <input type="password" id="password" name="password" placeholder="azerty12#">
          <span class="erreur" id="err_password"></span>
        </div>
        <div class="form-groupe">
          <label for="confirm_password">Confirmer le mot de passe *</label>
          <input type="password" id="confirm_password" name="confirm_password" placeholder="Répétez">
          <span class="erreur" id="err_confirm_password"></span>
        </div>
      </div>

      <button type="submit" class="btn btn-orange" style="width:100%;">Créer mon compte</button>

      <p style="text-align:center; margin-top:15px; font-size:0.9rem; color:#616161;">
        Déjà inscrit ? <a href="connexion.php" style="color:#2e7d32;">Se connecter</a>
      </p>
    </form>
    <?php endif; ?>
  </div>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
<script src="js/validation.js"></script>
</body>
</html>
