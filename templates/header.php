<?php
/**
 * Header commun : <head>, barre de navigation w les messages flash.
 * Les pages khasshom y-3ayto 3la had fichier apres avoir defini $pageTitle / $pageActive.
 */
$utilisateur = utilisateurConnecte();
$pageActive = $pageActive ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'E-Stock Pro') ?> | E-Stock Pro</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="container header-inner">
        <a href="<?= $utilisateur !== null ? 'index.php' : 'login.php' ?>" class="brand">
            E-Stock Pro
        </a>

        <?php if ($utilisateur !== null): ?>
            <nav class="main-nav">
                <a href="index.php" class="<?= $pageActive === 'index' ? 'active' : '' ?>">
                    Tableau de bord
                </a>
                <?php if (estAdmin()): ?>
                    <a href="ajouter.php" class="<?= $pageActive === 'ajouter' ? 'active' : '' ?>">
                        Ajouter un produit
                    </a>
                <?php endif; ?>
                <a href="export.php" class="nav-export">Exporter CSV</a>
            </nav>

            <div class="user-menu">
                <span class="user-info">
                    Connecté : <?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?>
                    (<?= e((string) $utilisateur['role']) ?>)
                </span>
                <a href="logout.php">Déconnexion</a>
            </div>
        <?php endif; ?>
    </div>
</header>

<main class="container page-content">
    <?php foreach (recupererFlashes() as $flash): ?>
        <div class="alert alert-<?= e((string) $flash['type']) ?>">
            <?= e((string) $flash['message']) ?>
        </div>
    <?php endforeach; ?>
