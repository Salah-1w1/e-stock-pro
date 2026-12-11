<?php
declare(strict_types=1);

/**
 * Classe StockManager (DAO - Data Access Object)
 * ----------------------------------------------
 * Hna kay-tjme3 kolchi lli kay-khass la base de donnees :
 * lecture, CRUD, statistiques, w export CSV.
 *
 * Les pages (controleurs) ma-kay-diroch SQL direct : kay-3ayto 3la had la classe.
 * Kol requete fiha donnee dyal l'utilisateur kat-tdar b requete preparee.
 */
class StockManager
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? ConnexionBDD::getInstance();
    }

    /**
     * Kat-jib list dyal les produits (objets Produit).
     * Filtrage optionnel b categorie w recherche b libelle.
     *
     * @return Produit[]
     */
    public function getAllProduits(?int $categorieId = null, ?string $recherche = null): array
    {
        $sql = 'SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte,
                       p.categorie_id, c.libelle AS categorie
                FROM produits p
                LEFT JOIN categories c ON c.id = p.categorie_id
                WHERE 1 = 1';

        $parametres = [];

        if ($categorieId !== null && $categorieId > 0) {
            $sql .= ' AND p.categorie_id = :categorie_id';
            $parametres[':categorie_id'] = $categorieId;
        }

        $recherche = $recherche !== null ? trim($recherche) : '';
        if ($recherche !== '') {
            $sql .= ' AND p.libelle LIKE :recherche';
            $parametres[':recherche'] = '%' . $recherche . '%';
        }

        $sql .= ' ORDER BY p.libelle ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametres);

        $produits = [];
        foreach ($stmt->fetchAll() as $ligne) {
            $produits[] = $this->hydraterProduit($ligne);
        }

        return $produits;
    }

    /**
     * Kat-jib produit wa7ed b id (wla null ila ma-kaynch).
     */
    public function getProduitById(int $id): ?Produit
    {
        $sql = 'SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte,
                       p.categorie_id, c.libelle AS categorie
                FROM produits p
                LEFT JOIN categories c ON c.id = p.categorie_id
                WHERE p.id = :id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $ligne = $stmt->fetch();

        return $ligne === false ? null : $this->hydraterProduit($ligne);
    }

    /**
     * Les 3 KPIs dyal tableau de bord (b requetes d'agregation SQL).
     *
     * @return array{valeur_totale: float, nb_references: int, nb_alertes: int}
     */
    public function getStatistiques(): array
    {
        $sql = 'SELECT
                    COALESCE(SUM(prix * quantite), 0) AS valeur_totale,
                    COUNT(*) AS nb_references,
                    COALESCE(SUM(CASE WHEN quantite <= seuil_alerte THEN 1 ELSE 0 END), 0) AS nb_alertes
                FROM produits';

        $ligne = $this->pdo->query($sql)->fetch();

        return [
            'valeur_totale' => (float) ($ligne['valeur_totale'] ?? 0),
            'nb_references' => (int) ($ligne['nb_references'] ?? 0),
            'nb_alertes'    => (int) ($ligne['nb_alertes'] ?? 0),
        ];
    }

    /**
     * Kat-zid produit jdid (INSERT b requete preparee).
     */
    public function ajouterProduit(Produit $produit): bool
    {
        $sql = 'INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id)
                VALUES (:libelle, :prix, :quantite, :seuil_alerte, :categorie_id)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':libelle', $produit->getLibelle(), PDO::PARAM_STR);
        $stmt->bindValue(':prix', $produit->getPrix());
        $stmt->bindValue(':quantite', $produit->getQuantite(), PDO::PARAM_INT);
        $stmt->bindValue(':seuil_alerte', $produit->getSeuilAlerte(), PDO::PARAM_INT);
        $stmt->bindValue(
            ':categorie_id',
            $produit->getCategorieId(),
            $produit->getCategorieId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );

        return $stmt->execute();
    }

    /**
     * Kat-modifi produit kamel (UPDATE). Khass l'ADMIN f les pages.
     */
    public function modifierProduit(Produit $produit): bool
    {
        if ($produit->getId() === null) {
            return false;
        }

        $sql = 'UPDATE produits
                SET libelle = :libelle,
                    prix = :prix,
                    quantite = :quantite,
                    seuil_alerte = :seuil_alerte,
                    categorie_id = :categorie_id
                WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':libelle', $produit->getLibelle(), PDO::PARAM_STR);
        $stmt->bindValue(':prix', $produit->getPrix());
        $stmt->bindValue(':quantite', $produit->getQuantite(), PDO::PARAM_INT);
        $stmt->bindValue(':seuil_alerte', $produit->getSeuilAlerte(), PDO::PARAM_INT);
        $stmt->bindValue(
            ':categorie_id',
            $produit->getCategorieId(),
            $produit->getCategorieId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $stmt->bindValue(':id', $produit->getId(), PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Kat-zid wla kat-n9es la quantite dyal produit.
     * Kat-rj3 false ila la quantite ghat-wli negative.
     */
    public function modifierQuantite(int $idProduit, int $delta): bool
    {
        $produit = $this->getProduitById($idProduit);

        if ($produit === null) {
            return false;
        }

        $nouvelleQuantite = $produit->getQuantite() + $delta;

        if ($nouvelleQuantite < 0) {
            return false;
        }

        $sql = 'UPDATE produits SET quantite = :quantite WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':quantite' => $nouvelleQuantite,
            ':id'       => $idProduit,
        ]);
    }

    /**
     * Kat-supprimi produit (DELETE). Khass l'ADMIN f les pages.
     */
    public function supprimerProduit(int $idProduit): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM produits WHERE id = :id');
        $stmt->execute([':id' => $idProduit]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Kat-jib les categories (l select dyal les filtres w les formulaires).
     *
     * @return array<int, array{id: int, libelle: string}>
     */
    public function getCategories(): array
    {
        $stmt = $this->pdo->query('SELECT id, libelle FROM categories ORDER BY libelle ASC');

        return $stmt->fetchAll();
    }

    /**
     * Kat-generi fichier CSV dyal l'inventaire w kat-3tih l navigateur.
     * IMPORTANT : ma-khasnch ykon chi output HTML 9bel les headers.
     */
    public function exporterStockCSV(string $filename): void
    {
        // Netoyage dyal nom dyal fichier bach n7miw men header injection
        $filename = preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) ?? 'inventaire.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $sortie = fopen('php://output', 'w');

        if ($sortie === false) {
            return;
        }

        // BOM UTF-8 bach Excel y-affichi les accents mzyan
        fwrite($sortie, "\xEF\xBB\xBF");

        fputcsv($sortie, ['ID', 'Libelle', 'Prix', 'Quantite', 'Statut', 'Categorie'], ';');

        foreach ($this->getAllProduits() as $produit) {
            fputcsv($sortie, [
                $produit->getId(),
                $produit->getLibelle(),
                number_format($produit->getPrix(), 2, '.', ''),
                $produit->getQuantite(),
                $produit->getStatut(),
                $produit->getCategorie() ?? 'Non classe',
            ], ';');
        }

        fclose($sortie);
    }

    /**
     * Kat-7awel ligne dyal la BDD l objet Produit.
     */
    private function hydraterProduit(array $ligne): Produit
    {
        $produit = new Produit(
            (string) $ligne['libelle'],
            (float) $ligne['prix'],
            (int) $ligne['quantite'],
            (int) $ligne['seuil_alerte'],
            $ligne['categorie'] !== null ? (string) $ligne['categorie'] : null,
            $ligne['categorie_id'] !== null ? (int) $ligne['categorie_id'] : null
        );
        $produit->setId((int) $ligne['id']);

        return $produit;
    }
}
