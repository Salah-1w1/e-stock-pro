<?php
declare(strict_types=1);

/**
 * Classe abstraite Personne
 * --------------------------
 * Hya la classe mama (parent) dyal les utilisateurs.
 * Kat-encapsuli les informations de base : nom, prenom, email.
 *
 * Abstract = ma-n9drch n-crey objet mbered menha (new Personne => erreur),
 * ghir les classes filles lli kay-wrto menha.
 */
abstract class Personne
{
    // protected : y-ban f les classes filles, walakin machi men l exterieur
    protected string $nom;
    protected string $prenom;
    protected string $email;

    public function __construct(string $nom, string $prenom, string $email)
    {
        $this->setNom($nom);
        $this->setPrenom($prenom);
        $this->setEmail($email);
    }

    // ---------- Getters ----------

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getNomComplet(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }

    // ---------- Setters (m3a validation) ----------

    public function setNom(string $nom): void
    {
        $nom = trim($nom);

        if ($nom === '' || mb_strlen($nom) > 50) {
            throw new InvalidArgumentException('Le nom est obligatoire (50 caractères maximum).');
        }

        $this->nom = $nom;
    }

    public function setPrenom(string $prenom): void
    {
        $prenom = trim($prenom);

        if ($prenom === '' || mb_strlen($prenom) > 50) {
            throw new InvalidArgumentException('Le prénom est obligatoire (50 caractères maximum).');
        }

        $this->prenom = $prenom;
    }

    public function setEmail(string $email): void
    {
        $email = mb_strtolower(trim($email));

        if ($email === '' || mb_strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('L’adresse email n’est pas valide.');
        }

        $this->email = $email;
    }
}
