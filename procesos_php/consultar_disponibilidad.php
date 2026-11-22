<?php
// Consulta pública de solo lectura: no requiere sesión ni devuelve datos del personal.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Esta consulta solo permite GET.']);
    exit;
}

// Posiciones del croquis; los números se utilizan únicamente dentro del servidor.
$posiciones = [
    '60' => [13, 10],
    '15' => [13, 24],
    '14' => [13, 38],
    '12' => [13, 52],
    '11' => [13, 66],
    '10' => [13, 80],
    '50' => [29, 24],
    '23' => [29, 38],
    '22' => [29, 52],
    '21' => [29, 66],
    '20' => [29, 80],
    '51' => [45, 20],
    '52' => [61, 20],
    '33' => [46, 49],
    '32' => [46, 63],
    '31' => [46, 77],
    '30' => [46, 91],
    'B2' => [62, 59],
    'B1' => [64, 73],
    '40' => [68, 90],
    '53' => [84, 39],
    '43' => [84, 53],
    '42' => [84, 67],
    '41' => [84, 81],
    '80' => [9, 11],
    '81' => [23, 11],
    '82' => [37, 11],
    '83' => [51, 11],
    '84' => [65, 11],
    '85' => [79, 11],
    '90' => [93, 11],
    '86' => [23, 26],
    '87' => [37, 26],
    '88' => [51, 26],
    '89' => [65, 26],
    '74' => [9, 40],
    '73' => [9, 53],
    '72' => [9, 66],
    '77' => [23, 66],
    '71' => [9, 79],
    '76' => [23, 79],
    '70' => [9, 92],
    '75' => [23, 92],
    '91' => [93, 40],
    '92' => [93, 53],
    '99' => [79, 53],
    '93' => [93, 66],
    '98' => [79, 66],
    '94' => [93, 79],
    '97' => [79, 79],
    '95' => [93, 92],
    '96' => [79, 92],
];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require __DIR__ . '/../conection.php';
    mysqli_set_charset($conection, 'utf8mb4');
    $idRestaurante = 1;

    // Una sola lectura conserva la coherencia entre el plano, contadores y fechas.
    // No se consultan pax, contraseñas, nombres ni datos de colaboradores.
    $consulta = mysqli_prepare($conection,
        'SELECT m.id, m.num_mesa, m.estacion, m.id_status_mesa, m.fecha_actualizacion,
                u.id AS id_union, destino.num_mesa AS num_destino
         FROM mesa AS m
         LEFT JOIN union_mesa AS u
           ON u.fecha_separacion IS NULL
          AND (u.id_mesa1 = m.id OR u.id_mesa2 = m.id)
         LEFT JOIN mesa AS destino ON destino.id = u.id_mesa1
         WHERE m.id_restaurante = ? ORDER BY m.id');
    mysqli_stmt_bind_param($consulta, 'i', $idRestaurante);
    mysqli_stmt_execute($consulta);
    $resultado = mysqli_stmt_get_result($consulta);

    $pisos = [
        'baja' => ['total' => 0, 'disponibles' => 0, 'ultima_actualizacion' => null, 'mesas' => []],
        'alta' => ['total' => 0, 'disponibles' => 0, 'ultima_actualizacion' => null, 'mesas' => []]
    ];
    $mesasContadas = [];
    $unionesDibujadas = [];

    while ($fila = mysqli_fetch_assoc($resultado)) {
        $id = (int) $fila['id'];
        if (isset($mesasContadas[$id])) continue;
        $mesasContadas[$id] = true;

        $estacion = (int) $fila['estacion'];
        if ($estacion < 1 || $estacion > 6) {
            throw new RuntimeException('Hay mesas con estaciones fuera del croquis.');
        }
        $piso = $estacion <= 3 ? 'baja' : 'alta';
        $enUnion = $fila['id_union'] !== null;
        $disponible = (int) $fila['id_status_mesa'] === 1 && !$enUnion;
        $pisos[$piso]['total']++;
        if ($disponible) $pisos[$piso]['disponibles']++;

        $fecha = $fila['fecha_actualizacion'];
        $anterior = $pisos[$piso]['ultima_actualizacion'];
        if ($fecha !== null && ($anterior === null || strcmp($fecha, $anterior) > 0)) {
            $pisos[$piso]['ultima_actualizacion'] = $fecha;
        }

        if ($enUnion) {
            $clave = $piso . '-' . $fila['id_union'];
            if (isset($unionesDibujadas[$clave])) continue;
            $unionesDibujadas[$clave] = true;
            $numero = $fila['num_destino'];
        } else {
            $numero = $fila['num_mesa'];
        }
        if (!isset($posiciones[$numero])) {
            throw new RuntimeException('Falta una posición en el croquis público.');
        }

        // Al navegador solo se envían posición, forma y disponibilidad.
        $pisos[$piso]['mesas'][] = [
            'x' => $posiciones[$numero][0],
            'y' => $posiciones[$numero][1],
            'unida' => $enUnion,
            'disponible' => $disponible
        ];
    }
    mysqli_stmt_close($consulta);
    mysqli_close($conection);

    echo json_encode([
        'ok' => true,
        'pisos' => $pisos,
        'disponibles_restaurante' => $pisos['baja']['disponibles'] + $pisos['alta']['disponibles']
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('Error en disponibilidad pública: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'mensaje' => 'No se pudo consultar la disponibilidad. Intenta nuevamente más tarde.'
    ], JSON_UNESCAPED_UNICODE);
}