<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Uber-Cueillette - Accueil</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="navbar">
  <a href="index.php" class="logo">🌿 Uber<span>-Cueillette</span></a>
  <nav>
    <?php if (isset($_SESSION['agriculteur_id'])): ?>
      <a href="agriculteur/tableau_bord.php">Tableau de bord</a>
      <a href="deconnexion.php" class="btn-deconnexion">Déconnexion</a>
    <?php elseif (isset($_SESSION['ouvrier_id'])): ?>
      <a href="ouvrier/tableau_bord.php">Tableau de bord</a>
      <a href="deconnexion.php" class="btn-deconnexion">Déconnexion</a>
    <?php else: ?>
      <a href="connexion.php">Se connecter</a>
      <a href="inscription_agriculteur.php">Agriculteur</a>
      <a href="inscription_ouvrier.php">Ouvrier</a>
    <?php endif; ?>
  </nav>
</div>

<div class="conteneur">

  <div class="hero">
    <h1>🌾 Uber-Cueillette</h1>
    <p>La plateforme qui connecte les agriculteurs tunisiens avec les ouvriers de récolte. Olives, agrumes, tomates… trouvez votre chantier ou votre équipe facilement.</p>
    <div class="hero-boutons">
      <a href="inscription_agriculteur.php" class="btn btn-blanc">Je suis Agriculteur</a>
      <a href="inscription_ouvrier.php" class="btn btn-transparent">Je suis Ouvrier</a>
    </div>
  </div>

  <div class="carte">
    <h2 class="carte-titre">🍋 Fruits disponibles à la récolte</h2>
    <div class="grille-3">
      <div class="carte-fruit"><div class="emoji">🫒</div><h3>Olives</h3><p>Récolte automne/hiver</p></div>
      <div class="carte-fruit"><div class="emoji">🍊</div><h3>Agrumes</h3><p>Oranges, mandarines, citrons</p></div>
      <div class="carte-fruit"><div class="emoji">🍅</div><h3>Tomates</h3><p>Récolte estivale</p></div>
      <div class="carte-fruit"><div class="emoji">🌴</div><h3>Dattes</h3><p>Récolte automne dans le Sud</p></div>
      <div class="carte-fruit"><div class="emoji">🍎</div><h3>Pommes</h3><p>Vergers du Nord-Ouest</p></div>
      <div class="carte-fruit"><div class="emoji">🍑</div><h3>Pêches</h3><p>Récolte d'été</p></div>
    </div>
  </div>

  <div class="carte">
    <h2 class="carte-titre">💡 Comment ça marche ?</h2>
    <div class="grille-2">
      <div class="bloc-agriculteur">
        <h3 class="titre-agriculteur">🚜 Pour les Agriculteurs</h3>
        <ol class="liste-etapes">
          <li>Créez votre compte agriculteur</li>
          <li>Publiez vos offres de récolte</li>
          <li>Consultez les candidatures</li>
          <li>Acceptez ou refusez les ouvriers</li>
          <li>Notez les ouvriers après la récolte</li>
        </ol>
        <a href="inscription_agriculteur.php" class="btn btn-vert">S'inscrire comme Agriculteur</a>
      </div>
      <div class="bloc-ouvrier">
        <h3 class="titre-ouvrier">👷 Pour les Ouvriers</h3>
        <ol class="liste-etapes">
          <li>Créez votre profil ouvrier</li>
          <li>Consultez les offres disponibles</li>
          <li>Filtrez par fruit ou gouvernorat</li>
          <li>Postulez en un clic</li>
          <li>Suivez vos chantiers et vos gains</li>
        </ol>
        <a href="inscription_ouvrier.php" class="btn btn-orange">S'inscrire comme Ouvrier</a>
      </div>
    </div>
  </div>

</div>

<footer>
  © 2025 <span>Uber-Cueillette</span> — La plateforme de récolte en Tunisie
</footer>

</body>
</html>
