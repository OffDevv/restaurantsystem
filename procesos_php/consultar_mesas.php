<?php
$esApiMesas = true;
require __DIR__ . '/verificar_colaborador.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    errorMesas('Utiliza GET para consultar las mesas.', 405);
}

try {
    // Una consulta obtiene mesas, uniones y fechas de la misma lectura.
    $consulta = mysqli_prepare($conection,
        'SELECT m.id, m.num_mesa, m.estacion, m.pax, m.id_status_mesa,
                s.statusm, m.hora_entrada, m.fecha_actualizacion,
                u.id AS id_union, u.pax AS pax_union, u.id_mesa1, u.id_mesa2,
                u.fecha_union
         FROM mesa AS m
         INNER JOIN status_mesa AS s ON s.id = m.id_status_mesa
         LEFT JOIN union_mesa AS u
           ON u.fecha_separacion IS NULL
          AND (u.id_mesa1 = m.id OR u.id_mesa2 = m.id)
         WHERE m.id_restaurante = ? ORDER BY m.id');
    mysqli_stmt_bind_param($consulta, 'i', $idRestaurante);
    mysqli_stmt_execute($consulta);
    $resultado = mysqli_stmt_get_result($consulta);
    $mesas = [];
    $uniones = [];
    $ultimaActualizacion = null;

    while ($fila = mysqli_fetch_assoc($resultado)) {
        $fecha = $fila['fecha_actualizacion'];
        if ($fecha !== null && ($ultimaActualizacion === null || strcmp($fecha, $ultimaActualizacion) > 0)) {
            $ultimaActualizacion = $fecha;
        }

        $mesas[] = [
            'id' => (int) $fila['id'],
            'num_mesa' => $fila['num_mesa'],
            'estacion' => (int) $fila['estacion'],
            'pax' => $fila['pax'] === null ? null : (int) $fila['pax'],
            'id_status_mesa' => (int) $fila['id_status_mesa'],
            'statusm' => $fila['statusm'],
            'hora_entrada' => $fila['hora_entrada'],
            'en_union' => $fila['id_union'] !== null
        ];

        if ($fila['id_union'] !== null) {
            $idUnion = (int) $fila['id_union'];
            $uniones[$idUnion] = [
                'id' => $idUnion,
                'id_mesa1' => (int) $fila['id_mesa1'],
                'id_mesa2' => (int) $fila['id_mesa2'],
                'pax' => $fila['pax_union'] === null ? null : (int) $fila['pax_union'],
                'fecha_union' => $fila['fecha_union']
            ];
        }
    }
    mysqli_stmt_close($consulta);

    echo json_encode([
        'ok' => true,
        'mesas' => $mesas,
        'uniones' => array_values($uniones),
        'hora' => $ultimaActualizacion === null
            ? 'Sin cambios registrados' : substr($ultimaActualizacion, 11, 8)
    ], JSON_UNESCAPED_UNICODE);
} catch (mysqli_sql_exception $error) {
    error_log('Error al consultar mesas: ' . $error->getMessage());
    errorMesas('No se pudieron consultar las mesas. Intenta actualizar nuevamente.', 500);
}