<?php
declare(strict_types=1);

/**
 * Classe ConnexionBDD (Singleton)
 * ---------------------------------
 * Hna kan-creyiw connexion wa7da ghir l MySQL b PDO.
 * Singleton = ma-kaynch plus d'une instance, bach ma-nfta7ouch 3 connections
 * bla fayda f kol page.
 *
 * Les options lli mhtajin :
 *  - ERRMODE_EXCEPTION : les erreurs kay-tlanciw des exceptions (try/catch).
 *  - FETCH_ASSOC       : les resultats kay-rj3o 3la chkel tableau associatif.
 *  - EMULATE_PREPARES  : false => vraies requetes preparees natives dyal MySQL.
 */
class ConnexionBDD
{
    private static ?PDO $instance = null;

    // Parametres dyal connexion (XAMPP par defaut : root sans mot de passe)
    private const DB_HOST = '127.0.0.1';
    private const DB_NAME = 'gestion_stock_db';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHARSET = 'utf8mb4';

    /**
     * Constructeur prive : mn3o l creation dyal l'objet men l exterieur.
     */
    private function __construct()
    {
    }

    /**
     * Constructeur de copie prive : mn3o le clonage dyal l'instance.
     */
    private function __clone()
    {
    }

    /**
     * Kat-rj3 l'instance wa7da dyal PDO (kat-creyiha ghir l mara l lwla).
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                self::DB_HOST,
                self::DB_NAME,
                self::DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
            } catch (PDOException $e) {
                // Ma-khasnache n-affichiw l message technique l l'utilisateur.
                error_log('Erreur de connexion BDD : ' . $e->getMessage());
                die('Impossible de se connecter à la base de données. Vérifiez que MySQL est démarré dans XAMPP.');
            }
        }

        return self::$instance;
    }
}

/**
 * Fonction utilitaire e()
 * ------------------------
 * Kat-echappi ay valeur dynamique bach n7miw men XSS.
 * Kol ma-kat-affichi chi haja f HTML, khassek t-dirha f e().
 */
function e(?string $valeur): string
{
    return htmlspecialchars($valeur ?? '', ENT_QUOTES, 'UTF-8');
}
