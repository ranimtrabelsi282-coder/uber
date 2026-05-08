<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['agriculteur_id'])) {
    header('Location: ../connexion.php'); exit;
}

$id_agri = $_SESSION['agriculteur_id'];
$conn    = connexionBD();
$succes  = '';
$erreur  = '';

$fruits       = $conn->query("SELECT * FROM type_fruit ORDER BY libelle");
$gouvernorats = $conn->query("SELECT * FROM gouvernorat ORDER BY libelle");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_fruit = intval($_POST['id_type_fruit'] ?? 0);
    $id_gouv  = intval($_POST['id_gouvernorat'] ?? 0);
    $adresse  = trim($_POST['adresse'] ?? '');
    $date_deb = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $nb       = intval($_POST['nombre_ouvriers'] ?? 0);
    $prix     = floatval($_POST['prix_journee'] ?? 0);
    $date_lim = $_POST['date_limite'] ?? '';

    if ($id_fruit == 0 || $id_gouv == 0 || $adresse === '' || $date_deb === '' || $date_fin === '' || $nb < 1 || $prix <= 0 || $date_lim === '') {
        $erreur = "Tous les champs sont obligatoires.";
    } elseif ($date_fin <= $date_deb) {
        $erreur = "La date de fin doit être après la date de début.";
    } elseif ($date_lim >= $date_deb) {
        $erreur = "La date limite doit être avant la date de début.";
    } else {
        $stmt = $conn->prepare("INSERT INTO offre (id_type_fruit, id_gouvernorat, adresse, date_debut, date_fin, nombre_ouvriers, prix_journee, date_limite, id_agriculteur) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("iisssiidi", $id_fruit, $id_gouv, $adresse, $date_deb, $date_fin, $nb, $prix, $date_lim, $id_agri);
        if ($stmt->execute()) {
            $succes = "Offre publiée avec succès !";
        } else {
            $erreur = "Erreur lors de la publication.";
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
  <title>Ajouter une offre - Uber-Cueillette</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="navbar">
  <a href="../index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <a href="tableau_bord.php">Accueil</a>
    <a href="mes_offres.php">Mes Offres</a>
    <a href="ajouter_offre.php" class="active">+ Offre</a>
    <a href="profil.php">Mon Profil</a>
    <a href="../deconnexion.php" class="btn-deconnexion">Déconnexion</a>
  </nav>
</div>

<div class="conteneur conteneur-etroit">
  <div class="carte">
    <h2 class="carte-titre">➕ Publier une offre de récolte</h2>

    <?php if ($succes): ?>
      <div class="message message-succes">
        <?= htmlspecialchars($succes) ?>
        <br>
        <a href="mes_offres.php" class="btn btn-vert btn-succes">Voir mes offres</a>
        <a href="ajouter_offre.php" class="btn btn-contour btn-succes">Ajouter une autre offre</a>
      </div>
    <?php else: ?>

      <?php if ($erreur): ?>
        <div class="message message-erreur"><?= htmlspecialchars($erreur) ?></div>
      <?php endif; ?>

      <form method="POST" onsubmit="return validerOffre()">

        <div class="form-ligne">
          <div class="form-groupe">
            <label for="id_type_fruit">Type de fruit *</label>
            <select id="id_type_fruit" name="id_type_fruit">
              <option value="">-- Choisir --</option>
              <?php
              $fruits->data_seek(0);
              while ($f = $fruits->fetch_assoc()):
              ?>
                <option value="<?= $f['id_type_fruit'] ?>"
                  <?= (($_POST['id_type_fruit'] ?? '') == $f['id_type_fruit']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($f['libelle']) ?>
                </option>
              <?php endwhile; ?>
            </select>
            <span class="erreur" id="err_id_type_fruit"></span>
          </div>

          <div class="form-groupe">
            <label for="id_gouvernorat">Gouvernorat *</label>
            <select id="id_gouvernorat" name="id_gouvernorat">
              <option value="">-- Choisir --</option>
              <?php
              $gouvernorats->data_seek(0);
              while ($g = $gouvernorats->fetch_assoc()):
              ?>
                <option value="<?= $g['id_gouvernorat'] ?>"
                  <?= (($_POST['id_gouvernorat'] ?? '') == $g['id_gouvernorat']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($g['libelle']) ?>
                </option>
              <?php endwhile; ?>
            </select>
            <span class="erreur" id="err_id_gouvernorat"></span>
          </div>
        </div>

        <div class="form-groupe">
          <label for="adresse">Adresse du site de récolte *</label>
          <input type="text" id="adresse" name="adresse"
                 placeholder="Ferme El Baraka, Route de Nabeul km5"
                 value="<?= htmlspecialchars($_POST['adresse'] ?? '') ?>">
          <span class="erreur" id="err_adresse"></span>
        </div>

        <div class="form-ligne">
          <div class="form-groupe">
            <label for="date_debut">Date de début *</label>
            <input type="date" id="date_debut" name="date_debut"
                   value="<?= htmlspecialchars($_POST['date_debut'] ?? '') ?>">
            <span class="erreur" id="err_date_debut"></span>
          </div>
          <div class="form-groupe">
            <label for="date_fin">Date de fin *</label>
            <input type="date" id="date_fin" name="date_fin"
                   value="<?= htmlspecialchars($_POST['date_fin'] ?? '') ?>">
            <span class="erreur" id="err_date_fin"></span>
          </div>
        </div>

        <div class="form-ligne">
          <div class="form-groupe">
            <label for="nombre_ouvriers">Nombre d'ouvriers *</label>
            <input type="number" id="nombre_ouvriers" name="nombre_ouvriers"
                   min="1" placeholder="10"
                   value="<?= htmlspecialchars($_POST['nombre_ouvriers'] ?? '') ?>">
            <span class="erreur" id="err_nombre_ouvriers"></span>
          </div>
          <div class="form-groupe">
            <label for="prix_journee">Prix à la journée (DT) *</label>
            <input type="number" id="prix_journee" name="prix_journee"
                   min="1" step="0.5" placeholder="35"
                   value="<?= htmlspecialchars($_POST['prix_journee'] ?? '') ?>">
            <span class="erreur" id="err_prix_journee"></span>
          </div>
        </div>

        <div class="form-groupe">
          <label for="date_limite">Date limite de candidature *
            <small class="label-info">(avant la date de début)</small>
          </label>
          <input type="date" id="date_limite" name="date_limite"
                 value="<?= htmlspecialchars($_POST['date_limite'] ?? '') ?>">
          <span class="erreur" id="err_date_limite"></span>
        </div>

        <div class="form-actions">
          <a href="mes_offres.php" class="btn btn-gris">Annuler</a>
          <button type="submit" class="btn btn-vert">Publier l'offre</button>
        </div>

      </form>
    <?php endif; ?>
  </div>
</div>

<footer>© 2025 <span>Uber-Cueillette</span></footer>
<script src="../js/validation.js"></script>
</body>
</html>
