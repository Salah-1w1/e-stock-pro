<?php
declare(strict_types=1);

/**
 * Classe Utilisateur (fille dyal Personne)
 * -----------------------------------------
 * Kat-writ men Personne (nom, prenom, email) w kat-zid :
 *  - motDePasse : kay-tkhzzen hache b password_hash()
 *  - role       : ADMIN wla GESTIONNAIRE
 */
class Utilisateur extends Personne
{
    public const ROLE_ADMIN = 'ADMIN';
    public const ROLE_GESTIONNAIRE = 'GESTIONNAIRE';

    private int $id = 0;
    private string $motDePasse;
    private string $role;

    /**
     * @param bool $motDePasseDejaHache true mnin les donnees kay-jiw men la BDD
     *                                  (bach ma-n3awdouch n-hashiw le hash).
     */
    public function __construct(
        string $nom,
        string $prenom,
        string $email,
        string $motDePasse,
        string $role = self::ROLE_GESTIONNAIRE,
        bool $motDePasseDejaHache = false
    ) {
        parent::__construct($nom, $prenom, $email);
        $this->setMotDePasse($motDePasse, $motDePasseDejaHache);
        $this->setRole($role);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        if ($id < 0) {
            throw new InvalidArgumentException('L’identifiant utilisateur est invalide.');
        }

        $this->id = $id;
    }

    public function getMotDePasse(): string
    {
        return $this->motDePasse;
    }

    /**
     * Hashage dyal mot de passe b password_hash (algorithme par defaut).
     */
    public function setMotDePasse(string $motDePasse, bool $dejaHache = false): void
    {
        if ($dejaHache) {
            $this->motDePasse = $motDePasse;
            return;
        }

        if (strlen($motDePasse) < 6) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 6 caractères.');
        }

        $this->motDePasse = password_hash($motDePasse, PASSWORD_DEFAULT);
    }

    /**
     * Verification dyal mot de passe en clair contre le hash stocke.
     */
    public function verifierMotDePasse(string $motDePasse): bool
    {
        return password_verify($motDePasse, $this->motDePasse);
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $role = strtoupper(trim($role));

        if (!in_array($role, [self::ROLE_ADMIN, self::ROLE_GESTIONNAIRE], true)) {
            throw new InvalidArgumentException('Le rôle doit être ADMIN ou GESTIONNAIRE.');
        }

        $this->role = $role;
    }

    public function estAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Kat-jib utilisateur men la BDD b l email (requete preparee).
     * Kat-rj3 null ila ma-kaynch.
     */
    public static function getParEmail(string $email): ?self
    {
        $pdo = ConnexionBDD::getInstance();

        $sql = 'SELECT id, nom, prenom, email, mot_de_passe, role
                FROM utilisateurs
                WHERE email = :email
                LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        $ligne = $stmt->fetch();

        if ($ligne === false) {
            return null;
        }

        $utilisateur = new self(
            (string) $ligne['nom'],
            (string) $ligne['prenom'],
            (string) $ligne['email'],
            (string) $ligne['mot_de_passe'],
            (string) $ligne['role'],
            true
        );
        $utilisateur->setId((int) $ligne['id']);

        return $utilisateur;
    }
}
