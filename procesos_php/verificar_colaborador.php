<?php
// Comprobación compartida por la pantalla y sus dos procesadores.
session_start();

function errorMesas(string $mensaje, int $codigo = 400): void
{
    global $esApiMesas;

    if (empty($esApiMesas) && $codigo === 401) {
        header('Location: login.php', true, 303);
        exit;
    }

    http_response_code($codigo);
    if (!empty($esApiMesas)) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE);
    } else {
        echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    }
    exit;
}

$idSesion = filter_var(
    $_SESSION['id_colaborador'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$idSesion) {
    errorMesas('Inicia sesión nuevamente para consultar las mesas.', 401);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require __DIR__ . '/../conection.php';
    mysqli_set_charset($conection, 'utf8mb4');
    // Hora local de Cancún; afecta únicamente esta conexión.
    mysqli_query($conection, "SET time_zone = '-05:00'");

    $consulta = mysqli_prepare(
        $conection,
        'SELECT id, nombre, id_tipo_usuario FROM colaborador
         WHERE id = ? AND id_status_colab = 3
           AND id_tipo_usuario IN (1, 2, 3, 4, 5, 6, 7)'
    );
    mysqli_stmt_bind_param($consulta, 'i', $idSesion);
    mysqli_stmt_execute($consulta);
    $colaboradorActual = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
    mysqli_stmt_close($consulta);
} catch (mysqli_sql_exception $error) {
    error_log('Error de acceso a mesas: ' . $error->getMessage());
    errorMesas('No se pudo verificar el acceso a las mesas.', 500);
}

if (!$colaboradorActual) {
    errorMesas('Necesitas una cuenta de colaborador activa.', 403);
}

if (empty($_SESSION['csrf_mesas'])) {
    $_SESSION['csrf_mesas'] = bin2hex(random_bytes(32));
}

// L’Alsace es el restaurante 1 en tu base actual.
$idRestaurante = 1;
header('Cache-Control: no-store');