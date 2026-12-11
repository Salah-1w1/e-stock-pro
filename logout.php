<?php
declare(strict_types=1);

require_once __DIR__ . '/config/init.php';

// N-mse7 kolchi men la session
$_SESSION = [];

// N-mse7 cookie dyal session men navigateur
if (ini_get('session.use_cookies')) {
    $parametres = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $parametres['path'],
        $parametres['domain'],
        (bool) $parametres['secure'],
        (bool) $parametres['httponly']
    );
}

session_destroy();

header('Location: login.php');
exit;
