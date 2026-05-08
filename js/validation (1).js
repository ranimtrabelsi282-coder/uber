/* ============================================
   UBER-CUEILLETTE - Validation JavaScript
   ============================================ */

// ---- Utilitaires ----

function afficherErreur(champId, message) {
  var champ = document.getElementById(champId);
  var erreur = document.getElementById('err_' + champId);
  if (champ) champ.style.borderColor = '#c62828';
  if (erreur) erreur.textContent = message;
}

function effacerErreur(champId) {
  var champ = document.getElementById(champId);
  var erreur = document.getElementById('err_' + champId);
  if (champ) champ.style.borderColor = '#ddd';
  if (erreur) erreur.textContent = '';
}

function validerCIN(cin) {
  return /^\d{8}$/.test(cin);
}

function validerEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function validerPseudo(pseudo) {
  return /^[a-zA-Z]+$/.test(pseudo);
}

function validerMotDePasse(mdp) {
  // Au moins 8 caractères (lettres ou chiffres), finit par $ ou #
  return /^[a-zA-Z0-9]{7,}[$#]$/.test(mdp);
}

// ---- Validation inscription agriculteur ----

function validerInscriptionAgriculteur() {
  var ok = true;
  var champs = ['nom', 'prenom', 'CIN', 'email', 'adresse', 'pseudo', 'password', 'confirm_password'];
  champs.forEach(function(c) { effacerErreur(c); });

  var nom = document.getElementById('nom').value.trim();
  if (nom === '') { afficherErreur('nom', 'Le nom est obligatoire.'); ok = false; }

  var prenom = document.getElementById('prenom').value.trim();
  if (prenom === '') { afficherErreur('prenom', 'Le prénom est obligatoire.'); ok = false; }

  var cin = document.getElementById('CIN').value.trim();
  if (!validerCIN(cin)) { afficherErreur('CIN', 'Le CIN doit contenir exactement 8 chiffres.'); ok = false; }

  var email = document.getElementById('email').value.trim();
  if (!validerEmail(email)) { afficherErreur('email', 'Adresse email invalide.'); ok = false; }

  var adresse = document.getElementById('adresse').value.trim();
  if (adresse === '') { afficherErreur('adresse', "L'adresse est obligatoire."); ok = false; }

  var pseudo = document.getElementById('pseudo').value.trim();
  if (!validerPseudo(pseudo)) { afficherErreur('pseudo', 'Le pseudo doit contenir uniquement des lettres.'); ok = false; }

  var mdp = document.getElementById('password').value;
  if (!validerMotDePasse(mdp)) {
    afficherErreur('password', 'Le mot de passe doit avoir au moins 8 caractères (lettres/chiffres) et se terminer par $ ou #.');
    ok = false;
  }

  var conf = document.getElementById('confirm_password').value;
  if (conf !== mdp) { afficherErreur('confirm_password', 'Les mots de passe ne correspondent pas.'); ok = false; }

  return ok;
}

// ---- Validation inscription ouvrier ----

function validerInscriptionOuvrier() {
  var ok = true;
  var champs = ['nom', 'prenom', 'CIN', 'email', 'description', 'pseudo', 'password', 'confirm_password'];
  champs.forEach(function(c) { effacerErreur(c); });

  var nom = document.getElementById('nom').value.trim();
  if (nom === '') { afficherErreur('nom', 'Le nom est obligatoire.'); ok = false; }

  var prenom = document.getElementById('prenom').value.trim();
  if (prenom === '') { afficherErreur('prenom', 'Le prénom est obligatoire.'); ok = false; }

  var cin = document.getElementById('CIN').value.trim();
  if (!validerCIN(cin)) { afficherErreur('CIN', 'Le CIN doit contenir exactement 8 chiffres.'); ok = false; }

  var email = document.getElementById('email').value.trim();
  if (!validerEmail(email)) { afficherErreur('email', 'Adresse email invalide.'); ok = false; }

  var desc = document.getElementById('description').value.trim();
  if (desc === '') { afficherErreur('description', 'La description est obligatoire.'); ok = false; }

  var pseudo = document.getElementById('pseudo').value.trim();
  if (!validerPseudo(pseudo)) { afficherErreur('pseudo', 'Le pseudo doit contenir uniquement des lettres.'); ok = false; }

  var mdp = document.getElementById('password').value;
  if (!validerMotDePasse(mdp)) {
    afficherErreur('password', 'Le mot de passe doit avoir au moins 8 caractères (lettres/chiffres) et se terminer par $ ou #.');
    ok = false;
  }

  var conf = document.getElementById('confirm_password').value;
  if (conf !== mdp) { afficherErreur('confirm_password', 'Les mots de passe ne correspondent pas.'); ok = false; }

  // Vérifier photo
  var photo = document.getElementById('photo');
  if (photo && photo.files.length === 0) {
    afficherErreur('photo', 'La photo est obligatoire.');
    ok = false;
  }

  return ok;
}

// ---- Validation connexion ----

function validerConnexion() {
  var ok = true;
  effacerErreur('pseudo');
  effacerErreur('password');

  var pseudo = document.getElementById('pseudo').value.trim();
  if (pseudo === '') { afficherErreur('pseudo', 'Le pseudo est obligatoire.'); ok = false; }

  var mdp = document.getElementById('password').value;
  if (mdp === '') { afficherErreur('password', 'Le mot de passe est obligatoire.'); ok = false; }

  return ok;
}

// ---- Validation ajout d'offre ----

function validerOffre() {
  var ok = true;
  var champs = ['id_type_fruit', 'id_gouvernorat', 'adresse', 'date_debut', 'date_fin', 'nombre_ouvriers', 'prix_journee', 'date_limite'];
  champs.forEach(function(c) { effacerErreur(c); });

  var fruit = document.getElementById('id_type_fruit').value;
  if (fruit === '') { afficherErreur('id_type_fruit', 'Choisissez un type de fruit.'); ok = false; }

  var gouv = document.getElementById('id_gouvernorat').value;
  if (gouv === '') { afficherErreur('id_gouvernorat', 'Choisissez un gouvernorat.'); ok = false; }

  var adresse = document.getElementById('adresse').value.trim();
  if (adresse === '') { afficherErreur('adresse', "L'adresse est obligatoire."); ok = false; }

  var debut = document.getElementById('date_debut').value;
  var fin   = document.getElementById('date_fin').value;
  var limite = document.getElementById('date_limite').value;
  var auj = new Date().toISOString().split('T')[0];

  if (debut === '') { afficherErreur('date_debut', 'La date de début est obligatoire.'); ok = false; }
  if (fin   === '') { afficherErreur('date_fin',   'La date de fin est obligatoire.'); ok = false; }

  if (debut && fin && fin <= debut) {
    afficherErreur('date_fin', 'La date de fin doit être après la date de début.');
    ok = false;
  }

  if (limite === '') { afficherErreur('date_limite', 'La date limite est obligatoire.'); ok = false; }
  if (limite && debut && limite >= debut) {
    afficherErreur('date_limite', 'La date limite doit être avant la date de début.');
    ok = false;
  }

  var nb = parseInt(document.getElementById('nombre_ouvriers').value);
  if (isNaN(nb) || nb < 1) { afficherErreur('nombre_ouvriers', 'Nombre d\'ouvriers invalide (min 1).'); ok = false; }

  var prix = parseFloat(document.getElementById('prix_journee').value);
  if (isNaN(prix) || prix <= 0) { afficherErreur('prix_journee', 'Le prix doit être supérieur à 0.'); ok = false; }

  return ok;
}

// ---- Confirmation suppression ----

function confirmerSuppression(message) {
  return confirm(message || 'Êtes-vous sûr de vouloir supprimer ?');
}

// ---- Aperçu photo ----

function previewPhoto(input) {
  var apercu = document.getElementById('apercu_photo');
  if (input.files && input.files[0] && apercu) {
    var reader = new FileReader();
    reader.onload = function(e) {
      apercu.src = e.target.result;
      apercu.style.display = 'block';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

// ---- Filtres offres (tri dynamique) ----

function appliquerFiltres() {
  var fruit = document.getElementById('filtre_fruit') ? document.getElementById('filtre_fruit').value : '';
  var gouv  = document.getElementById('filtre_gouv')  ? document.getElementById('filtre_gouv').value  : '';

  var offres = document.querySelectorAll('.carte-offre');
  offres.forEach(function(o) {
    var f = o.getAttribute('data-fruit') || '';
    var g = o.getAttribute('data-gouv')  || '';
    var ok = true;
    if (fruit && f !== fruit) ok = false;
    if (gouv  && g !== gouv)  ok = false;
    o.style.display = ok ? '' : 'none';
  });
}
