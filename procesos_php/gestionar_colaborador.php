<?php
require __DIR__ . '/verificar_admin.php';

function volverColaboradores(string $mensaje): void
{
    $_SESSION['mensaje_admin'] = $mensaje;
    $buscar = is_string($_POST['buscar'] ?? null) ? trim($_POST['buscar']) : '';
    $puesto = filter_var($_POST['puesto'] ?? 0, FILTER_VALIDATE_INT);
    if (!in_array($puesto, [0, 2, 3, 4, 5, 6], true)) {
        $puesto = 0;
    }
    $parametros = http_build_query([
        'vista' => 'colaboradores', 'buscar' => $buscar, 'puesto' => $puesto
    ]);
    header('Location: ../admin.php?' . $parametros, true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin.php?vista=colaboradores', true, 303);
    exit;
}

$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || empty($_SESSION['csrf_admin']) ||
    !hash_equals($_SESSION['csrf_admin'], $csrf)) {
    volverColaboradores('El formulario expiró. Recarga el panel e intenta nuevamente.');
}

$id = filter_var(
    $_POST['id_colaborador'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$accion = $_POST['accion'] ?? '';
if (!$id || !in_array($accion, ['activar', 'inactivar', 'eliminar'], true)) {
    volverColaboradores('La acción recibida no es válida.');
}
if ($id === (int) $administrador['id']) {
    volverColaboradores('No puedes inactivar ni eliminar tu propia cuenta desde este panel.');
}
if ($accion === 'eliminar' && ($_POST['confirmar_eliminacion'] ?? '') !== '1') {
    volverColaboradores('Confirma la eliminación con el botón Eliminar. Activa JavaScript si no aparece la advertencia.');
}

try {
    // Toda la operación se confirma junta o se revierte completa.
    mysqli_begin_transaction($conection);
    $consulta = mysqli_prepare(
        $conection,
        'SELECT id_status_colab, id_tipo_usuario FROM colaborador WHERE id = ? FOR UPDATE'
    );
    mysqli_stmt_bind_param($consulta, 'i', $id);
    mysqli_stmt_execute($consulta);
    $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
    mysqli_stmt_close($consulta);

    // Los pendientes se gestionan únicamente desde Solicitudes.
    if (!$usuario || (int) $usuario['id_tipo_usuario'] === 1 ||
        !in_array((int) $usuario['id_status_colab'], [2, 3], true)) {
        mysqli_rollback($conection);
        volverColaboradores('La cuenta ya no existe o no se puede administrar desde esta lista.');
    }

    if ($accion === 'eliminar') {
        // Conservar las mesas y las uniones, retirando únicamente su responsable.
        $consulta = mysqli_prepare($conection, 'UPDATE mesa SET id_colaborador = NULL WHERE id_colaborador = ?');
        mysqli_stmt_bind_param($consulta, 'i', $id);
        mysqli_stmt_execute($consulta);
        mysqli_stmt_close($consulta);

        $consulta = mysqli_prepare($conection, 'UPDATE union_mesa SET id_colaborador = NULL WHERE id_colaborador = ?');
        mysqli_stmt_bind_param($consulta, 'i', $id);
        mysqli_stmt_execute($consulta);
        mysqli_stmt_close($consulta);

        $consulta = mysqli_prepare($conection, 'DELETE FROM colaborador WHERE id = ?');
        mysqli_stmt_bind_param($consulta, 'i', $id);
        mysqli_stmt_execute($consulta);
        mysqli_stmt_close($consulta);
        $mensaje = 'Cuenta eliminada permanentemente. Las mesas y uniones se conservaron.';
    } else {
        $estadoEsperado = $accion === 'activar' ? 2 : 3;
        if ((int) $usuario['id_status_colab'] !== $estadoEsperado) {
            mysqli_rollback($conection);
            volverColaboradores('La cuenta ya cambió de condición. Revisa sus botones antes de intentar nuevamente.');
        }
        $estadoNuevo = $accion === 'activar' ? 3 : 2;
        $consulta = mysqli_prepare($conection, 'UPDATE colaborador SET id_status_colab = ? WHERE id = ?');
        mysqli_stmt_bind_param($consulta, 'ii', $estadoNuevo, $id);
        mysqli_stmt_execute($consulta);
        mysqli_stmt_close($consulta);
        $mensaje = $accion === 'activar'
            ? 'Cuenta activada. El colaborador ya puede acceder.'
            : 'Cuenta inactivada. El colaborador ya no tiene acceso.';
    }

    mysqli_commit($conection);
    volverColaboradores($mensaje);
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($conection);
    error_log('Error al administrar colaborador: ' . $error->getMessage());
    if ((int) $error->getCode() === 1048) {
        volverColaboradores('No se eliminó la cuenta. Ejecuta primero el archivo ajuste_union_mesa.sql para conservar las uniones sin su responsable.');
    }
    if ((int) $error->getCode() === 1451) {
        volverColaboradores('No se eliminó la cuenta porque tiene otros registros relacionados. Puedes inactivarla para bloquear su acceso.');
    }
    volverColaboradores('No se pudo completar la acción. No se guardaron cambios. Intenta nuevamente.');
}