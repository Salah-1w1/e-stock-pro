<?php
declare(strict_types=1);

/**
 * Fichier d'initialisation : kay-tcharge f kol page.
 *  - Connexion BDD + helper e()
 *  - Autoload dyal les classes
 *  - Demarrage securise dyal la session
 *  - Helpers dyal auth, CSRF w les messages flash
 */

require_once __DIR__ . '/database.php';

/**
 * Autoload : mnin n-appeliw new Produit(), PHP kay-charji classes/Produit.php
 * b la main, bla ma n-ketbo des require f kol page.
 */
spl_autoload_register(static function (string $classe): void {
    $fichier = dirname(__DIR__) . '/classes/' . $classe . '.php';
    if (is_file($fichier)) {
        require_once $fichier;
    }
});

// Session : cookies HttpOnly + SameSite bach nzido la securite
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Wach l'utilisateur connecte ?
 */
function estConnecte(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

/**
 * Kat-rj3 les infos dyal l'utilisateur connecte (wla null).
 */
function utilisateurConnecte(): ?array
{
    return estConnecte() ? $_SESSION['user'] : null;
}

/**
 * Wach l'utilisateur connecte howa ADMIN ?
 */
function estAdmin(): bool
{
    return estConnecte() && ($_SESSION['user']['role'] ?? '') === 'ADMIN';
}

/**
 * Kat-bloqui les pages lli khassin connexion.
 * Ila ma-kanch connecte => redirect l login.php (PRG + exit).
 */
function exigerConnexion(): void
{
    if (!estConnecte()) {
        ajouterFlash('error', 'Veuillez vous connecter pour accéder à cette page.');
        header('Location: login.php');
        exit;
    }
}

/**
 * Kat-bloqui les pages lli khassin role ADMIN.
 * GESTIONNAIRE ila 7awel y-dkhol => redirect l index.php.
 */
function exigerAdmin(): void
{
    exigerConnexion();

    if (!estAdmin()) {
        ajouterFlash('error', 'Accès refusé : cette action est réservée à l’administrateur.');
        header('Location: index.php');
        exit;
    }
}

/**
 * Kat-rj3 (w kat-creyi ila khass) token CSRF dyal la session.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Champ hidden CSRF jahz l les formulaires.
 */
function champCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Verification dyal token CSRF f kol POST.
 */
function verifierCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Requête invalide : jeton CSRF manquant ou incorrect.');
    }
}

/**
 * Kat-zid message flash lli kay-tafficha f la page li mn b3d (apres redirect).
 */
function ajouterFlash(string $type, string $message): void
{
    if (!in_array($type, ['success', 'error', 'info'], true)) {
        $type = 'info';
    }

    $_SESSION['flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Kat-rj3 les messages flash w kat-mse7hom (bach ma-yb9awch y-bano f reload).
 */
function recupererFlashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($flashes) ? $flashes : [];
}

/**
 * Kat-jib valeur texte men $_POST b securite (kat-t7ayed les tableaux).
 */
function valeurPost(string $cle): string
{
    $valeur = $_POST[$cle] ?? '';

    return is_scalar($valeur) ? trim((string) $valeur) : '';
}

/**
 * Kat-jib valeur texte men $_GET b securite (kat-t7ayed les tableaux).
 */
function valeurGet(string $cle): string
{
    $valeur = $_GET[$cle] ?? '';

    return is_scalar($valeur) ? trim((string) $valeur) : '';
}
