<?php
declare(strict_types=1);

require_once __DIR__ . '/config/init.php';
exigerConnexion();

$manager = new StockManager();

/* ============================================================
   Traitement dyal les boutons + / - (POST + PRG)
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajuster') {
    verifierCsrf();

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $delta = filter_var($_POST['delta'] ?? null, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0 || $delta === false || $delta === 0) {
        ajouterFlash('error', 'Requête invalide.');
    } else {
        try {
            $ok = $manager->modifierQuantite((int) $id, (int) $delta);
            if ($ok) {
                ajouterFlash('success', 'Quantité mise à jour avec succès.');
            } else {
                ajouterFlash('error', 'Impossible de modifier la quantité (produit introuvable ou stock insuffisant).');
            }
        } catch (PDOException $e) {
            error_log('Erreur ajustement quantite : ' . $e->getMessage());
            ajouterFlash('error', 'Erreur lors de la mise à jour de la quantité.');
        }
    }

    // PRG : redirect m3a nafs les filtres
    $parametres = [];

    $categorieRetour = filter_var(valeurPost('categorie'), FILTER_VALIDATE_INT);
    if ($categorieRetour !== false && $categorieRetour > 0) {
        $parametres['categorie'] = (int) $categorieRetour;
    }

    $rechercheRetour = valeurPost('recherche');
    if ($rechercheRetour !== '') {
        $parametres['recherche'] = $rechercheRetour;
    }

    $url = 'index.php';
    if ($parametres !== []) {
        $url .= '?' . http_build_query($parametres);
    }

    header('Location: ' . $url);
    exit;
}

/* ============================================================
   Filtres (GET) : recherche + categorie
   ============================================================ */
$categories = $manager->getCategories();

$categorieId = null;
if (isset($_GET['categorie']) && $_GET['categorie'] !== '') {
    $valeur = filter_var($_GET['categorie'], FILTER_VALIDATE_INT);
    if ($valeur !== false && $valeur > 0) {
        $categorieId = (int) $valeur;
    }
}

$recherche = '';
if (isset($_GET['recherche']) && is_string($_GET['recherche'])) {
    $recherche = trim($_GET['recherche']);
    if (mb_strlen($recherche) > 100) {
        $recherche = mb_substr($recherche, 0, 100);
    }
}

$produits = $manager->getAllProduits($categorieId, $recherche);
$stats = $manager->getStatistiques();

$pageTitle = 'Tableau de bord';
$pageActive = 'index';
require __DIR__ . '/templates/header.php';
?>

<div class="page-head">
    <div>
        <h1>Tableau de bord</h1>
        <p class="subtitle">Vue d'ensemble de votre inventaire et des alertes de stock.</p>
    </div>
    <div class="page-actions">
        <?php if (estAdmin()): ?>
            <a href="ajouter.php" class="btn btn-primary">+ Ajouter un produit</a>
        <?php endif; ?>
        <a href="export.php" class="btn btn-success">Exporter l'inventaire en CSV</a>
    </div>
</div>

<!-- ================= KPIs ================= -->
<section class="kpi-grid">
    <article class="kpi-card">
        <p class="kpi-label">Valeur totale du stock</p>
        <p class="kpi-number">
            <?= number_format((float) $stats['valeur_totale'], 2, ',', ' ') ?>
            <span>DH</span>
        </p>
    </article>

    <article class="kpi-card">
        <p class="kpi-label">Nombre de références</p>
        <p class="kpi-number"><?= (int) $stats['nb_references'] ?></p>
    </article>

    <article class="kpi-card">
        <p class="kpi-label">Produits en alerte critique</p>
        <p class="kpi-number <?= (int) $stats['nb_alertes'] > 0 ? 'danger' : '' ?>">
            <?= (int) $stats['nb_alertes'] ?>
        </p>
    </article>
</section>

<!-- ================= Catalogue ================= -->
<section class="card">
    <div class="card-head">
        <h2>Catalogue des produits</h2>
        <span class="count-pill"><?= count($produits) ?> produit(s)</span>
    </div>

    <!-- Recherche + filtre par categorie -->
    <form method="get" action="index.php" class="filters">
        <input
            type="search"
            name="recherche"
            class="form-control"
            value="<?= e($recherche) ?>"
            placeholder="Rechercher un produit par son libellé..."
            aria-label="Rechercher un produit"
        >

        <select name="categorie" class="form-control" aria-label="Filtrer par catégorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $categorie): ?>
                <option
                    value="<?= (int) $categorie['id'] ?>"
                    <?= $categorieId === (int) $categorie['id'] ? 'selected' : '' ?>
                >
                    <?= e((string) $categorie['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary">Filtrer</button>

        <?php if ($recherche !== '' || $categorieId !== null): ?>
            <a href="index.php" class="btn btn-light">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Produit</th>
                    <th>Catégorie</th>
                    <th>Prix</th>
                    <th>Quantité</th>
                    <th>Seuil</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($produits === []): ?>
                <tr>
                    <td colspan="8" class="empty-state">
                        Aucun produit ne correspond à votre recherche.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($produits as $produit): ?>
                <?php $enAlerte = $produit->estEnAlerte(); ?>
                <tr class="<?= $enAlerte ? 'ligne-alerte' : '' ?>">
                    <td>#<?= (int) $produit->getId() ?></td>

                    <td><?= e($produit->getLibelle()) ?></td>

                    <td><?= e($produit->getCategorie() ?? 'Non classé') ?></td>

                    <td><?= number_format($produit->getPrix(), 2, ',', ' ') ?> DH</td>

                    <td>
                        <div class="qty-control">
                            <form method="post" action="index.php" class="inline-form">
                                <?= champCsrf() ?>
                                <input type="hidden" name="action" value="ajuster">
                                <input type="hidden" name="id" value="<?= (int) $produit->getId() ?>">
                                <input type="hidden" name="delta" value="-1">
                                <input type="hidden" name="categorie" value="<?= $categorieId ?? '' ?>">
                                <input type="hidden" name="recherche" value="<?= e($recherche) ?>">
                                <button
                                    type="submit"
                                    class="qty-btn"
                                    title="Diminuer la quantité"
                                    aria-label="Diminuer la quantité de <?= e($produit->getLibelle()) ?>"
                                    <?= $produit->getQuantite() <= 0 ? 'disabled' : '' ?>
                                >-</button>
                            </form>

                            <span class="qty-value"><?= (int) $produit->getQuantite() ?></span>

                            <form method="post" action="index.php" class="inline-form">
                                <?= champCsrf() ?>
                                <input type="hidden" name="action" value="ajuster">
                                <input type="hidden" name="id" value="<?= (int) $produit->getId() ?>">
                                <input type="hidden" name="delta" value="1">
                                <input type="hidden" name="categorie" value="<?= $categorieId ?? '' ?>">
                                <input type="hidden" name="recherche" value="<?= e($recherche) ?>">
                                <button
                                    type="submit"
                                    class="qty-btn"
                                    title="Augmenter la quantité"
                                    aria-label="Augmenter la quantité de <?= e($produit->getLibelle()) ?>"
                                >+</button>
                            </form>
                        </div>
                    </td>

                    <td><?= (int) $produit->getSeuilAlerte() ?></td>

                    <td>
                        <span class="badge <?= $enAlerte ? 'badge-alerte' : 'badge-ok' ?>">
                            <?= $enAlerte ? 'ALERTE STOCK' : 'EN STOCK' ?>
                        </span>
                    </td>

                    <td>
                        <?php if (estAdmin()): ?>
                            <div class="actions-cell">
                                <a href="modifier.php?id=<?= (int) $produit->getId() ?>" class="btn btn-light btn-sm">
                                    Modifier
                                </a>

                                <form
                                    method="post"
                                    action="supprimer.php"
                                    class="inline-form"
                                    onsubmit="return confirm('Supprimer ce produit ? Cette action est définitive.');"
                                >
                                    <?= champCsrf() ?>
                                    <input type="hidden" name="id" value="<?= (int) $produit->getId() ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <span class="muted">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/templates/footer.php'; ?>
