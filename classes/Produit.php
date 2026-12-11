<?php
declare(strict_types=1);

/**
 * Classe Produit
 * ---------------
 * Kat-methil produit wa7ed f l'inventaire.
 * Les attributs kolhom private => encapsulation.
 * L'acces kay-tdar ghir b les getters/setters, w les setters kay-valident les valeurs.
 */
class Produit
{
    private ?int $id = null;
    private string $libelle;
    private float $prix;
    private int $quantite;
    private int $seuilAlerte;
    private ?string $categorie;
    private ?int $categorieId;

    public function __construct(
        string $libelle,
        float $prix,
        int $quantite,
        int $seuilAlerte = 5,
        ?string $categorie = null,
        ?int $categorieId = null
    ) {
        $this->setLibelle($libelle);
        $this->setPrix($prix);
        $this->setQuantite($quantite);
        $this->setSeuilAlerte($seuilAlerte);
        $this->setCategorie($categorie);
        $this->setCategorieId($categorieId);
    }

    // ---------- Getters ----------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function getSeuilAlerte(): int
    {
        return $this->seuilAlerte;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function getCategorieId(): ?int
    {
        return $this->categorieId;
    }

    // ---------- Setters (m3a validation) ----------

    public function setId(?int $id): void
    {
        if ($id !== null && $id <= 0) {
            throw new InvalidArgumentException('L identifiant du produit est invalide.');
        }

        $this->id = $id;
    }

    public function setLibelle(string $libelle): void
    {
        $libelle = trim($libelle);

        if ($libelle === '' || mb_strlen($libelle) > 100) {
            throw new InvalidArgumentException('Le libellé est obligatoire (100 caractères maximum).');
        }

        $this->libelle = $libelle;
    }

    public function setPrix(float $prix): void
    {
        if (!is_finite($prix) || $prix < 0) {
            throw new InvalidArgumentException('Le prix doit etre un nombre positif.');
        }

        $this->prix = round($prix, 2);
    }

    public function setQuantite(int $quantite): void
    {
        if ($quantite < 0) {
            throw new InvalidArgumentException('La quantité ne peut pas être négative.');
        }

        $this->quantite = $quantite;
    }

    public function setSeuilAlerte(int $seuilAlerte): void
    {
        if ($seuilAlerte < 0) {
            throw new InvalidArgumentException('Le seuil d alerte ne peut pas etre negatif.');
        }

        $this->seuilAlerte = $seuilAlerte;
    }

    public function setCategorie(?string $categorie): void
    {
        if ($categorie === null) {
            $this->categorie = null;
            return;
        }

        $categorie = trim($categorie);
        if ($categorie === '' || mb_strlen($categorie) > 50) {
            throw new InvalidArgumentException('Le libellé de la catégorie est invalide.');
        }

        $this->categorie = $categorie;
    }

    public function setCategorieId(?int $categorieId): void
    {
        if ($categorieId !== null && $categorieId <= 0) {
            throw new InvalidArgumentException('L’identifiant de la catégorie est invalide.');
        }

        $this->categorieId = $categorieId;
    }

    // ---------- Logique metier ----------

    /**
     * Produit f alerte ila la quantite <= seuil d alerte.
     */
    public function estEnAlerte(): bool
    {
        return $this->quantite <= $this->seuilAlerte;
    }

    /**
     * Statut lli kay-tkhdem f l'export CSV.
     */
    public function getStatut(): string
    {
        return $this->estEnAlerte() ? 'ALERTE STOCK' : 'EN STOCK';
    }

    /**
     * Methode magique __toString : kat-rj3 description textuelle dyal produit.
     */
    public function __toString(): string
    {
        return sprintf(
            'Produit #%s - %s - %.2f DH - Quantite : %d',
            $this->id !== null ? (string) $this->id : 'N/A',
            $this->libelle,
            $this->prix,
            $this->quantite
        );
    }
}
