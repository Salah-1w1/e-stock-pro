<?php
declare(strict_types=1);

require_once __DIR__ . '/config/init.php';
exigerAdmin();

// La suppression kat-tdar ghir b POST (machi b lien GET)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

verifierCsrf();

$id = filter_var(valeurPost('id'), FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    ajouterFlash('error', 'Identifiant de produit invalide.');
    header('Location: index.php');
    exit;
}

try {
    $manager = new StockManager();
    $supprime = $manager->supprimerProduit((int) $id);

    if ($supprime) {
        ajouterFlash('success', 'Le produit a été supprimé avec succès.');
    } else {
        ajouterFlash('error', 'Le produit demandé est introuvable.');
    }
} catch (PDOException $e) {
    error_log('Erreur suppression produit : ' . $e->getMessage());
    ajouterFlash('error', 'Erreur lors de la suppression du produit.');
}

header('Location: index.php');
exit;
