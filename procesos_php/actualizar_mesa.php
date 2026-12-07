<?php
$esApiMesas = true;
require __DIR__ . '/verificar_colaborador.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    errorMesas('Utiliza los botones del plano para modificar una mesa.', 405);
}

$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !hash_equals($_SESSION['csrf_mesas'], $csrf)) {
    errorMesas('El formulario expiró. Recarga la página.', 403);
}

$accion = $_POST['accion'] ?? '';
$acciones = ['asignar', 'finalizar', 'marcar_disponible', 'unir', 'separar', 'reservar'];
if (!in_array($accion, $acciones, true)) {
    errorMesas('La acción recibida no es válida.');
}

$idMesa = null;
$idMesa2 = null;
$idUnion = null;
$idUnionNueva = null;
if ($accion === 'separar') {
    $idUnion = filter_var($_POST['id_union'] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]);
    if (!$idUnion) errorMesas('Selecciona una unión válida.');
} else {
    $campoMesa = $accion === 'unir' ? 'id_mesa1' : 'id_mesa';
    $idMesa = filter_var($_POST[$campoMesa] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]);
    if (!$idMesa) errorMesas('Selecciona una mesa válida.');

    if ($accion === 'unir') {
        $idMesa2 = filter_var($_POST['id_mesa2'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]);
        if (!$idMesa2 || $idMesa === $idMesa2) {
            errorMesas('Debes seleccionar dos mesas distintas.');
        }
    }
}

$pax = null;
$habitacion = null;
if ($accion === 'asignar' || $accion === 'unir') {
    $habitacion = $_POST['habitacion'] ?? '';
    if (!is_string($habitacion)) {
        errorMesas('Ingresa un número de habitación válido.');
    }
    $habitacion = trim($habitacion);
    if (preg_match('/^[0-9]{1,20}$/D', $habitacion) !== 1) {
        errorMesas('La habitación debe contener de 1 a 20 dígitos.');
    }

    $minimo = $accion === 'unir' ? 5 : 1;
    $maximo = $accion === 'unir' ? 8 : 4;
    $pax = filter_var($_POST['pax'] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => $minimo, 'max_range' => $maximo]]);
    if (!$pax) errorMesas("Selecciona de $minimo a $maximo personas.");
}

function cancelarCambio(string $mensaje, int $codigo = 409): void
{
    global $conection;
    mysqli_rollback($conection);
    errorMesas($mensaje, $codigo);
}

$transaccion = false;
try {
    mysqli_begin_transaction($conection);
    $transaccion = true;

    if ($accion === 'separar') {
        // Los IDs de las mesas se obtienen de la base, no del navegador.
        $consulta = mysqli_prepare($conection,
            'SELECT id_mesa1, id_mesa2 FROM union_mesa WHERE id = ?');
        mysqli_stmt_bind_param($consulta, 'i', $idUnion);
        mysqli_stmt_execute($consulta);
        $datosUnion = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);
        if (!$datosUnion) cancelarCambio('No se encontró la unión.', 404);
        $idMesa = (int) $datosUnion['id_mesa1'];
        $idMesa2 = (int) $datosUnion['id_mesa2'];
        if ($idMesa === $idMesa2) cancelarCambio('La unión no tiene dos mesas distintas.');
    }

    // Todos los cambios bloquean primero las mesas en el mismo orden.
    $segundaMesa = in_array($accion, ['unir', 'separar'], true) ? $idMesa2 : $idMesa;
    $consulta = mysqli_prepare($conection,
        'SELECT id, estacion, id_status_mesa FROM mesa
         WHERE id IN (?, ?) AND id_restaurante = ?
         ORDER BY id FOR UPDATE');
    mysqli_stmt_bind_param($consulta, 'iii', $idMesa, $segundaMesa, $idRestaurante);
    mysqli_stmt_execute($consulta);
    $resultado = mysqli_stmt_get_result($consulta);
    $seleccionadas = [];
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $seleccionadas[(int) $fila['id']] = $fila;
    }
    mysqli_stmt_close($consulta);

    if (!isset($seleccionadas[$idMesa]) ||
        (in_array($accion, ['unir', 'separar'], true) && !isset($seleccionadas[$idMesa2]))) {
        cancelarCambio('No se encontraron las mesas en este restaurante.', 404);
    }

    $mesa = $seleccionadas[$idMesa];
    $idColaborador = (int) $colaboradorActual['id'];

    if ($accion === 'separar') {
        // Volver a comprobar y bloquear la unión después de bloquear las mesas.
        $consulta = mysqli_prepare($conection,
            'SELECT id FROM union_mesa
             WHERE id = ? AND fecha_separacion IS NULL
               AND id_mesa1 = ? AND id_mesa2 = ? FOR UPDATE');
        mysqli_stmt_bind_param($consulta, 'iii', $idUnion, $idMesa, $idMesa2);
        mysqli_stmt_execute($consulta);
        $unionActiva = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);
        if (!$unionActiva) cancelarCambio('La unión ya se cerró o cambió. Actualiza el plano.');
        if ((int) $mesa['id_status_mesa'] !== 2 || (int) $seleccionadas[$idMesa2]['id_status_mesa'] !== 2) {
            cancelarCambio('Las mesas cambiaron de estado. Actualiza el plano.');
        }

        // Conservar habitación, pax, fecha de inicio y responsable del servicio terminado.
        $consulta = mysqli_prepare($conection,
            'UPDATE union_mesa SET fecha_separacion = NOW()
             WHERE id = ? AND fecha_separacion IS NULL');
        mysqli_stmt_bind_param($consulta, 'i', $idUnion);
        mysqli_stmt_execute($consulta);
        mysqli_stmt_close($consulta);

        // Las mesas vuelven a manejarse individualmente y pasan a limpieza.
        $consulta = mysqli_prepare($conection,
            'UPDATE mesa SET pax = NULL, habitacion = NULL, id_status_mesa = 3,
             hora_entrada = NULL, hora_salida = NULL, id_colaborador = NULL
             WHERE id IN (?, ?) AND id_restaurante = ?');
        mysqli_stmt_bind_param($consulta, 'iii', $idMesa, $idMesa2, $idRestaurante);
        $mensaje = 'Servicio finalizado y unión cerrada. Ambas mesas están en limpieza.';
    } else {
        $consulta = mysqli_prepare($conection,
            'SELECT id FROM union_mesa
             WHERE fecha_separacion IS NULL
               AND (id_mesa1 IN (?, ?) OR id_mesa2 IN (?, ?)) LIMIT 1');
        mysqli_stmt_bind_param($consulta, 'iiii', $idMesa, $segundaMesa, $idMesa, $segundaMesa);
        mysqli_stmt_execute($consulta);
        $unionActiva = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);
        if ($unionActiva) cancelarCambio('Una mesa pertenece a una unión activa. Actualiza el plano.');

        if ($accion === 'unir') {
            $mesa2 = $seleccionadas[$idMesa2];
            if ((int) $mesa['estacion'] !== (int) $mesa2['estacion']) {
                cancelarCambio('Solo se pueden unir mesas de la misma estación.');
            }
            if ((int) $mesa['id_status_mesa'] !== 1 || (int) $mesa2['id_status_mesa'] !== 1) {
                cancelarCambio('Ambas mesas deben seguir libres. Actualiza el plano.');
            }
            $consulta = mysqli_prepare($conection,
                'INSERT INTO union_mesa
                 (pax, habitacion, fecha_union, fecha_separacion, id_colaborador, id_mesa1, id_mesa2)
                 VALUES (?, ?, NOW(), NULL, ?, ?, ?)');
            mysqli_stmt_bind_param($consulta, 'isiii', $pax, $habitacion, $idColaborador, $idMesa, $idMesa2);
            mysqli_stmt_execute($consulta);
            $idUnionNueva = (int) mysqli_insert_id($conection);
            mysqli_stmt_close($consulta);

            $consulta = mysqli_prepare($conection,
                'UPDATE mesa SET pax = NULL, habitacion = NULL, id_status_mesa = 2,
                 hora_entrada = NULL, hora_salida = NULL, id_colaborador = NULL
                 WHERE id IN (?, ?) AND id_restaurante = ?');
            mysqli_stmt_bind_param($consulta, 'iii', $idMesa, $idMesa2, $idRestaurante);
            $mensaje = 'Las mesas quedaron unidas y asignadas correctamente.';
        } else {
            $estado = (int) $mesa['id_status_mesa'];
            $estadosRequeridos = ['finalizar' => 2, 'marcar_disponible' => 3, 'reservar' => 1];
            if ($accion === 'asignar') {
                if (!in_array($estado, [1, 4], true)) {
                    cancelarCambio('Solo se pueden asignar mesas libres o reservadas. Actualiza el plano.');
                }
            } elseif ($estado !== $estadosRequeridos[$accion]) {
                cancelarCambio('La mesa cambió de estado. Actualiza el plano.');
            }

            if ($accion === 'asignar') {
                $consulta = mysqli_prepare($conection,
                    'UPDATE mesa SET pax = ?, habitacion = ?, id_status_mesa = 2,
                     hora_entrada = NOW(), hora_salida = NULL, id_colaborador = ?
                     WHERE id = ? AND id_restaurante = ?');
                mysqli_stmt_bind_param($consulta, 'isiii', $pax, $habitacion, $idColaborador, $idMesa, $idRestaurante);
                $mensaje = 'Mesa asignada correctamente.';
            } elseif ($accion === 'finalizar') {
                $consulta = mysqli_prepare($conection,
                    'UPDATE mesa SET pax = NULL, habitacion = NULL, id_status_mesa = 3, hora_salida = NOW()
                     WHERE id = ? AND id_restaurante = ?');
                mysqli_stmt_bind_param($consulta, 'ii', $idMesa, $idRestaurante);
                $mensaje = 'Servicio finalizado. La mesa está en limpieza.';
            } elseif ($accion === 'reservar') {
                // No se registran pax ni inicio de servicio hasta que lleguen los comensales.
                $consulta = mysqli_prepare($conection,
                    'UPDATE mesa SET pax = NULL, habitacion = NULL, id_status_mesa = 4,
                     hora_entrada = NULL, hora_salida = NULL, id_colaborador = NULL
                     WHERE id = ? AND id_restaurante = ?');
                mysqli_stmt_bind_param($consulta, 'ii', $idMesa, $idRestaurante);
                $mensaje = 'La mesa quedó reservada.';
            } else {
                $consulta = mysqli_prepare($conection,
                    'UPDATE mesa SET pax = NULL, habitacion = NULL, id_status_mesa = 1
                     WHERE id = ? AND id_restaurante = ?');
                mysqli_stmt_bind_param($consulta, 'ii', $idMesa, $idRestaurante);
                $mensaje = 'La mesa ya está disponible.';
            }
        }
    }

    mysqli_stmt_execute($consulta);
    mysqli_stmt_close($consulta);

    // Guardar una sola fila al confirmar una asignación, antes del COMMIT.
    // Tomar los datos ya guardados para conservar habitación, hora, pax y responsable.
    if ($accion === 'asignar' || $accion === 'unir') {
        if ($accion === 'asignar') {
            $consulta = mysqli_prepare($conection,
                'INSERT INTO log_mesa (pax, habitacion, hora_entrada, id_mesa1, id_colaborador)
                 SELECT pax, habitacion, hora_entrada, id, id_colaborador
                 FROM mesa WHERE id = ? AND id_restaurante = ?');
            mysqli_stmt_bind_param($consulta, 'ii', $idMesa, $idRestaurante);
        } else {
            $consulta = mysqli_prepare($conection,
                'INSERT INTO log_mesa
                 (pax, habitacion, hora_entrada, id_mesa1, id_mesa2, id_union_mesa, id_colaborador)
                 SELECT pax, habitacion, fecha_union, id_mesa1, id_mesa2, id, id_colaborador
                 FROM union_mesa WHERE id = ? AND fecha_separacion IS NULL');
            mysqli_stmt_bind_param($consulta, 'i', $idUnionNueva);
        }
        mysqli_stmt_execute($consulta);
        $logsGuardados = mysqli_stmt_affected_rows($consulta);
        mysqli_stmt_close($consulta);
        if ($logsGuardados !== 1) {
            cancelarCambio('No se pudo registrar la asignación. Intenta nuevamente.', 500);
        }
    }

    mysqli_commit($conection);
    $transaccion = false;
    echo json_encode(['ok' => true, 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE);
} catch (mysqli_sql_exception $error) {
    if ($transaccion) mysqli_rollback($conection);
    error_log('Error al actualizar mesas: ' . $error->getMessage());
    errorMesas('No se pudo guardar el cambio. Actualiza el plano antes de intentarlo nuevamente.', 500);
}