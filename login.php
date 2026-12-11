<?php
declare(strict_types=1);

require_once __DIR__ . '/config/init.php';

// Ila kan connecte deja, ma-3ndouch 3lach y-b9a f login
if (estConnecte()) {
    header('Location: index.php');
    exit;
}

$erreurs = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    // Validation cote serveur
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Veuillez saisir une adresse email valide.';
    }

    if ($motDePasse === '') {
        $erreurs[] = 'Veuillez saisir votre mot de passe.';
    }

    if ($erreurs === []) {
        try {
            $utilisateur = Utilisateur::getParEmail($email);

            if ($utilisateur !== null && $utilisateur->verifierMotDePasse($motDePasse)) {
                // Securite : n-regeneriw l'ID dyal session bac y-tbeddel
                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'id'     => $utilisateur->getId(),
                    'nom'    => $utilisateur->getNom(),
                    'prenom' => $utilisateur->getPrenom(),
                    'email'  => $utilisateur->getEmail(),
                    'role'   => $utilisateur->getRole(),
                ];

                ajouterFlash('success', 'Bienvenue ' . $utilisateur->getPrenom() . ' !');
                header('Location: index.php');
                exit;
            }

            $erreurs[] = 'Email ou mot de passe incorrect.';
        } catch (PDOException $e) {
            error_log('Erreur login : ' . $e->getMessage());
            $erreurs[] = 'Erreur de connexion à la base de données.';
        }
    }
}

$pageTitle = 'Connexion';
require __DIR__ . '/templates/header.php';
?>

<section class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-head">
            <h1>Connexion</h1>
            <p>Accédez à votre espace de gestion de stock</p>
        </div>

        <?php foreach ($erreurs as $erreur): ?>
            <div class="alert alert-error"><?= e($erreur) ?></div>
        <?php endforeach; ?>

        <form method="post" action="login.php">
            <?= champCsrf() ?>

            <div class="form-group">
                <label for="email">Adresse email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="<?= e($email) ?>"
                    placeholder="exemple@estock.ma"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="mot_de_passe">Mot de passe</label>
                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    class="form-control"
                    placeholder="Votre mot de passe"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">Se connecter</button>
        </form>

        <div class="demo-box">
            <p><strong>Comptes de démonstration</strong></p>
            <p>Admin : <code>admin@estock.ma</code> / <code>password</code></p>
            <p>Gestionnaire : <code>stock@estock.ma</code> / <code>password</code></p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/templates/footer.php'; ?>
