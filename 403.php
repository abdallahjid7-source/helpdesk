<?php
if (!defined('APP_NOM')) { require_once __DIR__ . '/includes/init.php'; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accès refusé — <?= e(APP_NOM) ?></title>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="ecran-auth__formulaire" style="min-height:100vh;">
  <div class="carte-connexion texte-centre">
    <h1>403</h1>
    <h3>Accès refusé</h3>
    <p class="texte-muet">Votre rôle ne vous permet pas d'accéder à cette page.</p>
    <a href="<?= url('dashboard.php') ?>" class="btn btn-primaire">Retour au tableau de bord</a>
  </div>
</div>
</body>
</html>
