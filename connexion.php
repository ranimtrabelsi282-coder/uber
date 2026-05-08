<?php
/* ============================================
   UBER-CUEILLETTE - Connexion
   ============================================ */
session_start();
require_once 'config.php';

// Déjà connecté → rediriger
if (isset($_SESSION['agriculteur_id'])) {
    header('Location: agriculteur/tableau_bord.php'); exit;
}
if (isset($_SESSION['ouvrier_id'])) {
    header('Location: ouvrier/tableau_bord.php'); exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim($_POST['pseudo'] ?? '');
    $mdp    = trim($_POST['password'] ?? '');
    $role   = $_POST['role'] ?? '';

    if ($pseudo === '' || $mdp === '') {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {
        $conn = connexionBD();

        if ($role === 'agriculteur') {
            $stmt = $conn->prepare("SELECT id_agriculteur, nom, prenom FROM agriculteur WHERE pseudo=? AND password=?");
            $stmt->bind_param("ss", $pseudo, $mdp);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($id, $nom, $prenom);
                $stmt->fetch();
                $_SESSION['agriculteur_id']  = $id;
                $_SESSION['agriculteur_nom'] = $nom . ' ' . $prenom;
                header('Location: agriculteur/tableau_bord.php'); exit;
            } else {
                $erreur = 'Pseudo ou mot de passe incorrect.';
            }
        } elseif ($role === 'ouvrier') {
            $stmt = $conn->prepare("SELECT id_ouvrier, nom, prenom FROM ouvrier WHERE pseudo=? AND password=?");
            $stmt->bind_param("ss", $pseudo, $mdp);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($id, $nom, $prenom);
                $stmt->fetch();
                $_SESSION['ouvrier_id']  = $id;
                $_SESSION['ouvrier_nom'] = $nom . ' ' . $prenom;
                header('Location: ouvrier/tableau_bord.php'); exit;
            } else {
                $erreur = 'Pseudo ou mot de passe incorrect.';
            }
        } else {
            $erreur = 'Veuillez choisir votre rôle.';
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
  <title>Connexion - Uber-Cueillette</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="navbar">
  <a href="index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="index.php">Accueil</a>
    <a href="inscription_agriculteur.php">S'inscrire</a>
  </nav>
</div>

<div class="conteneur" style="max-width:480px;">
  <div class="carte">
    <h2 class="carte-titre">🔑 Connexion</h2>

    <?php if ($erreur): ?>
      <div class="message message-erreur"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" onsubmit="return validerConnexion()">

      <!-- Choix du rôle -->
      <div class="form-groupe">
        <label>Je suis :</label>
        <div style="display:flex; gap:20px; margin-top:8px;">
          <label style="font-weight:normal; cursor:pointer;">
            <input type="radio" name="role" value="agriculteur" required> 🚜 Agriculteur
          </label>
          <label style="font-weight:normal; cursor:pointer;">
            <input type="radio" name="role" value="ouvrier"> 👷 Ouvrier
          </label>
        </div>
      </div>

      <div class="form-groupe">
        <label for="pseudo">Pseudo</label>
        <input type="text" id="pseudo" name="pseudo" placeholder="Votre pseudo"
               value="<?= htmlspecialchars($_POST['pseudo'] ?? '') ?>">
        <span class="erreur" id="err_pseudo"></span>
      </div>

      <div class="form-groupe">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" placeholder="Votre mot de passe">
        <span class="erreur" id="err_password"></span>
      </div>

      <button type="submit" class="btn btn-vert" style="width:100%;">Se connecter</button>
    </form>

    <div style="text-align:center; margin-top:20px; font-size:0.9rem; color:#616161;">
      Pas encore inscrit ?
      <a href="inscription_agriculteur.php" style="color:#2e7d32;">Agriculteur</a> |
      <a href="inscription_ouvrier.php" style="color:#2e7d32;">Ouvrier</a>
    </div>
  </div>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
<script src="js/validation.js"></script>
</body>
</html>
