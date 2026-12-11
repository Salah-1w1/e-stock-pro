<?php
declare(strict_types=1);

require_once __DIR__ . '/config/init.php';
exigerAdmin();

$manager = new StockManager();

$idBrut = valeurPost('id');
if ($idBrut === '') {
    $idBrut = valeurGet('id');
}
$id = filter_var($idBrut, FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    ajouterFlash('error', 'Identifiant de produit invalide.');
    header('Location: index.php');
    exit;
}

$produit = $manager->getProduitById((int) $id);

if ($produit === null) {
    ajouterFlash('error', 'Le produit demandé est introuvable.');
    header('Location: index.php');
    exit;
}

$categories = $manager->getCategories();
$erreurs = [];

$donnees = [
    'libelle'      => $produit->getLibelle(),
    'prix'         => number_format($produit->getPrix(), 2, '.', ''),
    'quantite'     => (string) $produit->getQuantite(),
    'seuil_alerte' => (string) $produit->getSeuilAlerte(),
    'categorie_id' => $produit->getCategorieId() !== null ? (string) $produit->getCategorieId() : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();

    $donnees = [
        'libelle'      => valeurPost('libelle'),
        'prix'         => valeurPost('prix'),
        'quantite'     => valeurPost('quantite'),
        'seuil_alerte' => valeurPost('seuil_alerte'),
        'categorie_id' => valeurPost('categorie_id'),
    ];

    // ---------- Validation cote serveur ----------
    if ($donnees['libelle'] === '' || mb_strlen($donnees['libelle']) > 100) {
        $erreurs[] = 'Le libellé est obligatoire (100 caractères maximum).';
    }

    $prixNormalise = str_replace(',', '.', $donnees['prix']);
    if ($prixNormalise === '' || !is_numeric($prixNormalise) || (float) $prixNormalise <= 0) {
        $erreurs[] = 'Le prix doit être un nombre supérieur à 0.';
    } elseif ((float) $prixNormalise > 99999999.99) {
        $erreurs[] = 'Le prix est trop élevé (maximum 99 999 999.99 DH).';
    }

    $quantite = filter_var($donnees['quantite'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0],
    ]);
    if ($quantite === false) {
        $erreurs[] = 'La quantité doit être un nombre entier positif ou nul.';
    }

    $seuil = filter_var($donnees['seuil_alerte'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0],
    ]);
    if ($seuil === false) {
        $erreurs[] = 'Le seuil d’alerte doit être un nombre entier positif ou nul.';
    }

    // ---------- Categorie (optionnelle) ----------
    $categorieId = null;
    $nomCategorie = null;

    if ($donnees['categorie_id'] !== '') {
        $idCategorie = filter_var($donnees['categorie_id'], FILTER_VALIDATE_INT);

        if ($idCategorie === false || $idCategorie <= 0) {
            $erreurs[] = 'La catégorie sélectionnée est invalide.';
        } else {
            foreach ($categories as $categorie) {
                if ((int) $categorie['id'] === (int) $idCategorie) {
                    $categorieId = (int) $idCategorie;
                    $nomCategorie = (string) $categorie['libelle'];
                    break;
                }
            }

            if ($categorieId === null) {
                $erreurs[] = 'La catégorie sélectionnée n’existe pas.';
            }
        }
    }

    // ---------- Mise a jour ----------
    if ($erreurs === []) {
        try {
            $produit->setLibelle($donnees['libelle']);
            $produit->setPrix((float) $prixNormalise);
            $produit->setQuantite((int) $quantite);
            $produit->setSeuilAlerte((int) $seuil);
            $produit->setCategorie($nomCategorie);
            $produit->setCategorieId($categorieId);

            $manager->modifierProduit($produit);

            ajouterFlash('success', 'Le produit a été modifié avec succès.');
            header('Location: index.php');
            exit;
        } catch (InvalidArgumentException $e) {
            $erreurs[] = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Erreur modification produit : ' . $e->getMessage());

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $erreurs[] = 'Ce produit existe déjà (doublon).';
            } else {
                $erreurs[] = 'Erreur lors de la mise à jour en base de données.';
            }
        }
    }
}

$pageTitle = 'Modifier un produit';
$pageActive = 'index';
require __DIR__ . '/templates/header.php';
?>

<div class="page-head">
    <div>
        <h1>Modifier un produit</h1>
        <p class="subtitle">Mettez à jour les informations du produit #<?= (int) $produit->getId() ?>.</p>
    </div>
    <div class="page-actions">
        <a href="index.php" class="btn btn-light">Retour au tableau de bord</a>
    </div>
</div>

<section class="card form-card">
    <div class="card-head">
        <h2><?= e($produit->getLibelle()) ?></h2>
    </div>

    <div class="form-body">
        <?php if ($erreurs !== []): ?>
            <div class="error-summary">
                <strong>Veuillez corriger les erreurs suivantes :</strong>
                <ul>
                    <?php foreach ($erreurs as $erreur): ?>
                        <li><?= e($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="modifier.php?id=<?= (int) $produit->getId() ?>">
            <?= champCsrf() ?>
            <input type="hidden" name="id" value="<?= (int) $produit->getId() ?>">

            <div class="form-grid">
                <div class="form-group full">
                    <label for="libelle">Libellé du produit <span class="required">*</span></label>
                    <input
                        type="text"
                        id="libelle"
                        name="libelle"
                        class="form-control"
                        value="<?= e($donnees['libelle']) ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="prix">Prix unitaire (DH) <span class="required">*</span></label>
                    <input
                        type="number"
                        id="prix"
                        name="prix"
                        class="form-control"
                        value="<?= e($donnees['prix']) ?>"
                        min="0.01"
                        step="0.01"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="categorie_id">Catégorie</label>
                    <select id="categorie_id" name="categorie_id" class="form-control">
                        <option value="">-- Non classé --</option>
                        <?php foreach ($categories as $categorie): ?>
                            <option
                                value="<?= (int) $categorie['id'] ?>"
                                <?= $donnees['categorie_id'] === (string) $categorie['id'] ? 'selected' : '' ?>
                            >
                                <?= e((string) $categorie['libelle']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantite">Quantité en stock <span class="required">*</span></label>
                    <input
                        type="number"
                        id="quantite"
                        name="quantite"
                        class="form-control"
                        value="<?= e($donnees['quantite']) ?>"
                        min="0"
                        step="1"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="seuil_alerte">Seuil d'alerte <span class="required">*</span></label>
                    <input
                        type="number"
                        id="seuil_alerte"
                        name="seuil_alerte"
                        class="form-control"
                        value="<?= e($donnees['seuil_alerte']) ?>"
                        min="0"
                        step="1"
                        required
                    >
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                <a href="index.php" class="btn btn-light">Annuler</a>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/templates/footer.php'; ?>
