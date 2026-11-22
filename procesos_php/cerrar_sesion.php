<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Utiliza el botón Cerrar sesión.');
}

$csrf = $_POST['csrf'] ?? '';

$tokenValido = is_string($csrf) && (
    (
        !empty($_SESSION['csrf_admin']) &&
        hash_equals($_SESSION['csrf_admin'], $csrf)
    ) ||
    (
        !empty($_SESSION['csrf_mesas']) &&
        hash_equals($_SESSION['csrf_mesas'], $csrf)
    )
);

if (!$tokenValido) {
    http_response_code(403);
    exit('Recarga la página y vuelve a intentar cerrar sesión.');
}

// Vaciar los datos de la sesión.
$_SESSION = [];

// Eliminar la cookie de sesión.
if (ini_get('session.use_cookies')) {
    $cookie = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookie['path'],
        $cookie['domain'],
        $cookie['secure'],
        $cookie['httponly']
    );
}

session_destroy();

// Respuesta para mesas.js.
if (($_POST['respuesta'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true]);
    exit;
}

// Regreso para el formulario del administrador.
header('Location: ../login.php', true, 303);
exit;