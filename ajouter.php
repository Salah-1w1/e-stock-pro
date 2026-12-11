<?php
declare(strict_types=1);

require_once __DIR__ . '/config/init.php';
exigerAdmin();

$manager = new StockManager();
$categories = $manager->getCategories();

$erreurs = [];
$donnees = [
    'libelle'      => '',
    'prix'         => '',
    'quantite'     => '0',
    'seuil_alerte' => '5',
    'categorie_id' => '',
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

    // ---------- Enregistrement ----------
    if ($erreurs === []) {
        try {
            $produit = new Produit(
                $donnees['libelle'],
                (float) $prixNormalise,
                (int) $quantite,
                (int) $seuil,
                $nomCategorie,
                $categorieId
            );

            $manager->ajouterProduit($produit);

            ajouterFlash('success', 'Le produit a été ajouté avec succès.');
            header('Location: index.php');
            exit;
        } catch (InvalidArgumentException $e) {
            $erreurs[] = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Erreur ajout produit : ' . $e->getMessage());

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $erreurs[] = 'Ce produit existe déjà (doublon).';
            } else {
                $erreurs[] = 'Erreur lors de l’enregistrement en base de données.';
            }
        }
    }
}

$pageTitle = 'Ajouter un produit';
$pageActive = 'ajouter';
require __DIR__ . '/templates/header.php';
?>

<div class="page-head">
    <div>
        <h1>Ajouter un produit</h1>
        <p class="subtitle">Renseignez les informations du nouveau produit.</p>
    </div>
    <div class="page-actions">
        <a href="index.php" class="btn btn-light">Retour au tableau de bord</a>
    </div>
</div>

<section class="card form-card">
    <div class="card-head">
        <h2>Nouveau produit</h2>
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

        <form method="post" action="ajouter.php">
            <?= champCsrf() ?>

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
                        placeholder="Ex. : Laptop HP ProBook 450 G9"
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
                        placeholder="0.00"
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
                    <label for="quantite">Quantité initiale <span class="required">*</span></label>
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
                    <p class="help-text">Le produit passe en alerte quand la quantité est inférieure ou égale à ce seuil.</p>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Enregistrer le produit</button>
                <a href="index.php" class="btn btn-light">Annuler</a>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/templates/footer.php'; ?>
