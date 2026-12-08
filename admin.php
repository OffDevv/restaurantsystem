<?php
require __DIR__ . '/procesos_php/verificar_admin.php';

function texto($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function nombrePuesto($id, $nombre): string
{
    $nombres = [1 => 'Administrador', 2 => 'Supervisor', 3 => 'Gerente', 4 => 'Capitán', 5 => 'Hostess', 6 => 'Mesero', 7 => 'Garrotero'];
    return $nombres[$id] ?? $nombre;
}

if (empty($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}

$tipoActual = (int) $administrador['id_tipo_usuario'];
$cargoActual = $tipoActual === 1 ? 'Administrador' : 'Supervisor';

$vistaGet = $_GET['vista'] ?? '';
if ($vistaGet === 'colaboradores') {
    $vista = 'colaboradores';
} elseif ($vistaGet === 'registros') {
    $vista = 'registros';
} elseif ($vistaGet === 'contrasena') {
    $vista = 'contrasena';
} else {
    $vista = 'nuevo';
}

$mensaje = $_SESSION['mensaje_admin'] ?? '';
unset($_SESSION['mensaje_admin']);
$error = '';
$nombre = '';
$numeroTexto = '';
$puestoAlta = '';
$colaboradorCambio = null;

// El mismo admin.php recibe los formularios (crear cuenta y cambiar contraseña).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionPost = $_POST['accion'] ?? '';
    $csrf = $_POST['csrf'] ?? '';
    $password = $_POST['contrasena'] ?? '';
    $confirmacion = $_POST['confirmar_contrasena'] ?? '';

    if ($accionPost === 'cambiar_contrasena') {
        // ---------- CAMBIAR CONTRASEÑA DE UN COLABORADOR EXISTENTE ----------
        $vista = 'contrasena';
        $idCambio = filter_var($_POST['id_colaborador'] ?? null, FILTER_VALIDATE_INT);

        if (!is_string($csrf) || !hash_equals($_SESSION['csrf_admin'], $csrf)) {
            $error = 'El formulario expiró. Recarga el panel e intenta nuevamente.';
        } elseif ($idCambio === false || $idCambio === null) {
            $error = 'El colaborador seleccionado no es válido.';
        } elseif ($idCambio === (int) $administrador['id']) {
            $error = 'Tu cuenta actual no se puede modificar desde aquí.';
        } elseif (!is_string($password) || !is_string($confirmacion) || strpos($password, "\0") !== false || preg_match('/^.{8,}$/usD', $password) !== 1 || trim($password) === '') {
            $error = 'Escribe una contraseña válida de al menos 8 caracteres.';
                    } elseif (strlen($password) > 72) {
            $error = 'La contraseña es demasiado larga. Utiliza una más corta.';
        } elseif ($password !== $confirmacion) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $consulta = mysqli_prepare($conection,
                    'UPDATE colaborador SET contrasena = ?
                     WHERE id = ? AND id_tipo_usuario <> 1 AND id_status_colab IN (2, 3)');
                mysqli_stmt_bind_param($consulta, 'si', $hash, $idCambio);
                mysqli_stmt_execute($consulta);
                $filas = mysqli_stmt_affected_rows($consulta);
                mysqli_stmt_close($consulta);

                $_SESSION['mensaje_admin'] = $filas === 1
                    ? 'Contraseña actualizada correctamente.'
                    : 'No se encontró al colaborador o no se puede modificar.';
                header('Location: admin.php?vista=colaboradores', true, 303);
                exit;
            } catch (mysqli_sql_exception $e) {
                error_log('Error al cambiar contraseña: ' . $e->getMessage());
                $error = 'No se pudo cambiar la contraseña. Intenta nuevamente.';
            }
        }
    } else {
        // ---------- CREAR COLABORADOR ----------
        $vista = 'nuevo';
        $nombre = is_string($_POST['nombre'] ?? null) ? trim($_POST['nombre']) : '';
        $numeroTexto = is_string($_POST['num_colab'] ?? null) ? trim($_POST['num_colab']) : '';
        $numero = filter_var($numeroTexto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        $puestoAlta = filter_var($_POST['id_tipo_usuario'] ?? null, FILTER_VALIDATE_INT);
        $puestosPermitidos = $tipoActual === 1 ? [1, 2, 3, 4, 5, 6, 7] : [2, 3, 4, 5, 6, 7];

        if (!is_string($csrf) || !hash_equals($_SESSION['csrf_admin'], $csrf)) {
            $error = 'El formulario expiró. Recarga el panel e intenta nuevamente.';
        } elseif ($accionPost !== 'crear_colaborador') {
            $error = 'La acción recibida no es válida.';
        } elseif (preg_match('/^.{1,35}$/uD', $nombre) !== 1) {
            $error = 'Escribe un nombre válido de hasta 35 caracteres.';
        } elseif ($numero === false) {
            $error = 'Escribe un número de colaborador válido.';
        } elseif (!in_array($puestoAlta, $puestosPermitidos, true)) {
            $error = 'No puedes registrar una cuenta con ese puesto.';
        } elseif (!is_string($password) || !is_string($confirmacion) || strpos($password, "\0") !== false || preg_match('/^.{8,}$/usD', $password) !== 1 || trim($password) === '') {
            $error = 'Escribe una contraseña válida de al menos 8 caracteres.';
        } elseif (strlen($password) > 72) {
            $error = 'La contraseña es demasiado larga. Utiliza una más corta.';
        } elseif ($password !== $confirmacion) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $estadoNuevo = 3;
                $consulta = mysqli_prepare($conection,
                    'INSERT INTO colaborador (contrasena, nombre, num_colab, id_tipo_usuario, id_status_colab)
                     VALUES (?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($consulta, 'ssiii', $hash, $nombre, $numero, $puestoAlta, $estadoNuevo);
                mysqli_stmt_execute($consulta);
                mysqli_stmt_close($consulta);
                                $_SESSION['mensaje_admin'] = 'Cuenta creada correctamente. El colaborador ya puede iniciar sesión.';
                // La lista conserva la protección original de las cuentas administradoras.
                header('Location: admin.php' . ($puestoAlta === 1 ? '' : '?vista=colaboradores'), true, 303);
                exit;
            } catch (mysqli_sql_exception $e) {
                error_log('Error al crear colaborador: ' . $e->getMessage());
                $error = (int) $e->getCode() === 1062
                    ? 'Ese número de colaborador ya está registrado.'
                    : 'No se pudo crear la cuenta. Revisa los datos e intenta nuevamente.';
            }
        }
    }
}

// Carga del colaborador al que se le cambiará la contraseña.
if ($vista === 'contrasena') {
    $idObjetivo = filter_var($_POST['id_colaborador'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
    if ($idObjetivo !== false && $idObjetivo !== null && $idObjetivo !== (int) $administrador['id']) {
        try {
            $consulta = mysqli_prepare($conection,
                'SELECT id, nombre, num_colab FROM colaborador
                 WHERE id = ? AND id_tipo_usuario <> 1 AND id_status_colab IN (2, 3)');
            mysqli_stmt_bind_param($consulta, 'i', $idObjetivo);
            mysqli_stmt_execute($consulta);
            $colaboradorCambio = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta)) ?: null;
            mysqli_stmt_close($consulta);
        } catch (mysqli_sql_exception $e) {
            error_log('Error al consultar colaborador: ' . $e->getMessage());
        }
    }
    if ($colaboradorCambio === null) {
        $_SESSION['mensaje_admin'] = 'No se encontró al colaborador o no se puede modificar.';
        header('Location: admin.php?vista=colaboradores', true, 303);
        exit;
    }
}

$buscar = is_string($_GET['buscar'] ?? null) ? trim($_GET['buscar']) : '';
$puesto = filter_var($_GET['puesto'] ?? 0, FILTER_VALIDATE_INT);
if (!in_array($puesto, [0, 2, 3, 4, 5, 6, 7], true)) {
      $puesto = 0;
}

if ($vista === 'colaboradores') {
    $titulo = 'Colaboradores registrados';
} elseif ($vista === 'registros') {
    $titulo = 'Registros de mesas';
} elseif ($vista === 'contrasena') {
    $titulo = 'Cambiar contraseña';
} else {
    $titulo = 'Nuevo colaborador';
}
$enSeccionColaboradores = in_array($vista, ['colaboradores', 'contrasena'], true);
$usuarios = null;
$cantidad = 0;

try {
    $resultadoPuestos = mysqli_query($conection,
        'SELECT id, tipo_usuario_ FROM tipo_usuario WHERE id IN (1, 2, 3, 4, 5, 6, 7) ORDER BY id');
    $puestos = mysqli_fetch_all($resultadoPuestos, MYSQLI_ASSOC);

    if ($vista === 'colaboradores') {
        $patron = '%' . $buscar . '%';
        $consulta = mysqli_prepare($conection,
            'SELECT c.id, c.nombre, c.num_colab, c.id_tipo_usuario,
                    c.id_status_colab, t.tipo_usuario_
             FROM colaborador AS c
             INNER JOIN tipo_usuario AS t ON t.id = c.id_tipo_usuario
             WHERE c.id_tipo_usuario <> 1
               AND c.id_status_colab IN (2, 3)
               AND (? = 0 OR c.id_tipo_usuario = ?)
               AND (c.nombre LIKE ? OR CAST(c.num_colab AS CHAR) LIKE ?)
             ORDER BY c.id DESC');
        mysqli_stmt_bind_param($consulta, 'iiss', $puesto, $puesto, $patron, $patron);
        mysqli_stmt_execute($consulta);
        $usuarios = mysqli_stmt_get_result($consulta);
        $cantidad = mysqli_num_rows($usuarios);
        mysqli_stmt_close($consulta);
    }
} catch (mysqli_sql_exception $e) {
      error_log('Error al consultar colaboradores: ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudo cargar el panel. Intenta nuevamente.');
}

// Consulta de lectura: no crea vistas SQL ni modifica los registros.
$registros = [];
$totalRegistros = 0;
$totalPax = 0;
$porPagina = 50;
$pagina = 1;
$totalPaginas = 1;
if ($vista === 'registros') {
    $zonaRegistros = new DateTimeZone('America/Cancun');
    $hoyRegistros = new DateTimeImmutable('today', $zonaRegistros);
    $fechaRegistros = is_string($_GET['fecha'] ?? null) ? $_GET['fecha'] : $hoyRegistros->format('Y-m-d');
    $diaRegistros = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaRegistros, $zonaRegistros);
    if (!$diaRegistros || $diaRegistros->format('Y-m-d') !== $fechaRegistros) {
        $diaRegistros = $hoyRegistros;
        $fechaRegistros = $diaRegistros->format('Y-m-d');
        $error = 'La fecha recibida no es válida. Se muestran los registros de hoy.';
    }
    $inicioRegistros = $diaRegistros->format('Y-m-d 00:00:00');
    $finRegistros = $diaRegistros->modify('+1 day')->format('Y-m-d 00:00:00');
    $paginaPedida = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    try {
        // El intervalo permite aprovechar idx_log_entrada, incluido el cambio de día.
        $consulta = mysqli_prepare($conection,
            'SELECT COUNT(*) AS total, COALESCE(SUM(pax), 0) AS comensales
             FROM log_mesa WHERE hora_entrada >= ? AND hora_entrada < ?');
        mysqli_stmt_bind_param($consulta, 'ss', $inicioRegistros, $finRegistros);
        mysqli_stmt_execute($consulta);
        $resumenRegistros = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);
        $totalRegistros = (int) $resumenRegistros['total'];
        $totalPax = (int) $resumenRegistros['comensales'];
        $totalPaginas = max(1, (int) ceil($totalRegistros / $porPagina));
        $pagina = min($totalPaginas, $paginaPedida ?: 1);
        $desplazamiento = ($pagina - 1) * $porPagina;
        $consulta = mysqli_prepare($conection,
                    'SELECT l.habitacion, l.pax, l.hora_entrada, l.hora_salida,
                    m1.num_mesa AS mesa1, m2.num_mesa AS mesa2,
                    c.nombre AS colaborador, c.num_colab
             FROM log_mesa AS l
             LEFT JOIN mesa AS m1 ON m1.id = l.id_mesa1
             LEFT JOIN mesa AS m2 ON m2.id = l.id_mesa2
             LEFT JOIN colaborador AS c ON c.id = l.id_colaborador
             WHERE l.hora_entrada >= ? AND l.hora_entrada < ?
             ORDER BY l.hora_entrada DESC, l.id DESC LIMIT ? OFFSET ?');
        mysqli_stmt_bind_param($consulta, 'ssii', $inicioRegistros, $finRegistros, $porPagina, $desplazamiento);
        mysqli_stmt_execute($consulta);
        $registros = mysqli_fetch_all(mysqli_stmt_get_result($consulta), MYSQLI_ASSOC);
        mysqli_stmt_close($consulta);
    } catch (mysqli_sql_exception $e) {
        error_log('Error al consultar registros de mesas: ' . $e->getMessage());
        http_response_code(500);
        $error = 'No se pudieron consultar los registros. Intenta nuevamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= texto($titulo) ?> | Administración</title>
  <link rel="stylesheet" href="styles/admin.css?v=diseno2">
  <script src="scriptsjs/admin_colaboradores.js?v=restaurado1" defer></script>
</head>
<body>
<div class="panel-admin">
  <aside class="barra-lateral" aria-label="Administración del personal">
    <a class="marca" href="view_colaborador.php" aria-label="Volver al panel de mesas">
      <img src="images/logo.png" alt="Valentín Imperial Riviera Maya">
    </a>
    <p class="etiqueta-menu">ADMINISTRACIÓN</p>
    <nav aria-label="Secciones de administración">
      <a href="admin.php" class="enlace-menu <?= $vista === 'nuevo' ? 'seleccionado' : '' ?>" <?= $vista === 'nuevo' ? 'aria-current="page"' : '' ?>>Nuevo colaborador</a>
      <a href="admin.php?vista=colaboradores" class="enlace-menu <?= $enSeccionColaboradores ? 'seleccionado' : '' ?>" <?= $enSeccionColaboradores ? 'aria-current="page"' : '' ?>>Colaboradores</a>
      <a href="admin.php?vista=registros" class="enlace-menu <?= $vista === 'registros' ? 'seleccionado' : '' ?>" <?= $vista === 'registros' ? 'aria-current="page"' : '' ?>>Registros</a>
    </nav>
    <div class="perfil">
      <div class="datos-perfil">
        <strong><?= texto($administrador['nombre']) ?></strong>
        <span><?= texto($cargoActual) ?></span>
      </div>
      <form action="procesos_php/cerrar_sesion.php" method="POST">
        <input type="hidden" name="csrf" value="<?= texto($_SESSION['csrf_admin']) ?>">
        <button class="salir" type="submit">Cerrar sesión</button>
      </form>
          </div>
  </aside>

  <main class="contenido-admin">
    <header class="barra-superior">
      <p>Administración <span aria-hidden="true">/</span> <?= $vista === 'nuevo' ? 'Nuevo colaborador' : ($vista === 'registros' ? 'Registros' : 'Colaboradores') ?><?= $vista === 'contrasena' ? ' / Cambiar contraseña' : '' ?></p>
      <span class="distintivo"><?= texto($cargoActual) ?></span>
    </header>
    <section class="encabezado" aria-labelledby="titulo">
      <p class="antetitulo">GESTIÓN DEL EQUIPO</p>
      <h1 id="titulo"><?= texto($titulo) ?></h1>
      <p><?php
        if ($vista === 'registros') {
            echo 'Consulta los servicios por fecha de entrada, con sus mesas, habitación y responsable.';
        } elseif ($vista === 'colaboradores') {
            echo 'Consulta al personal y administra sus accesos.';
        } elseif ($vista === 'contrasena') {
            echo 'Define y confirma la nueva contraseña del colaborador seleccionado.';
        } else {
            echo 'Agrega a una persona al equipo y prepara su acceso a la plataforma.';
        }
      ?></p>
    </section>

    <?php if ($mensaje !== ''): $esAltaReciente = strpos((string) $mensaje, 'Cuenta creada correctamente.') === 0; ?>
      <div class="mensaje <?= $esAltaReciente ? 'mensaje-exito' : 'mensaje-info' ?>" role="status" aria-live="polite">
        
        <div><strong><?= $esAltaReciente ? 'Colaborador creado' : 'Colaborador eliminado' ?></strong><p><?= texto($mensaje) ?></p></div>
      </div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="mensaje mensaje-error" role="alert">
        <span class="simbolo-aviso" aria-hidden="true">!</span>
        <div><strong>Revisa los datos del formulario</strong><p><?= texto($error) ?></p></div>
      </div>
    <?php endif; ?>

    <?php if ($vista === 'nuevo'): ?>
      <section class="tarjeta" aria-labelledby="titulo-registro">
        <div class="cabecera-tarjeta">
                    <div><h2 id="titulo-registro">Datos del nuevo colaborador</h2><p>Todos los campos son obligatorios.</p></div>
          <span class="estado estado-activo">Se crea activa</span>
        </div>
        <form class="formulario" action="admin.php" method="POST">
          <input type="hidden" name="csrf" value="<?= texto($_SESSION['csrf_admin']) ?>">
          <input type="hidden" name="accion" value="crear_colaborador">
          <div class="campos">
            <div class="campo campo-completo">
              <label for="nombre">Nombre del colaborador</label>
              <input type="text" id="nombre" name="nombre" maxlength="35" value="<?= texto($nombre) ?>" placeholder="Nombre y apellidos" autocomplete="off" aria-describedby="ayuda-nombre" required>
              <small id="ayuda-nombre">Hasta 35 caracteres.</small>
            </div>
            <div class="campo">
              <label for="numero">Número de colaborador</label>
              <input type="text" id="numero" name="num_colab" inputmode="numeric" pattern="[0-9]+" maxlength="10" value="<?= texto($numeroTexto) ?>" placeholder="Ej. 12345678" autocomplete="off" aria-describedby="ayuda-numero" required>
              <small id="ayuda-numero">Hasta 10 dígitos.</small>
            </div>
            <div class="campo">
              <label for="puesto-alta">Puesto</label>
              <select id="puesto-alta" name="id_tipo_usuario" aria-describedby="ayuda-puesto" required>
                <option value="">Elige un cargo</option>
                <?php foreach ($puestos as $cargo): ?>
                  <?php if ((int) $cargo['id'] === 1 && $tipoActual !== 1) continue; ?>
                  <option value="<?= (int) $cargo['id'] ?>" <?= (string) $puestoAlta === (string) $cargo['id'] ? 'selected' : '' ?>><?= texto(nombrePuesto((int) $cargo['id'], $cargo['tipo_usuario_'])) ?></option>
                <?php endforeach; ?>
              </select>
              <small id="ayuda-puesto">Selecciona el puesto que desempeña.</small>
            </div>
            <div class="campo">
              <label for="password">Contraseña de acceso</label>
              <input type="password" id="password" name="contrasena" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="ayuda-clave" required>
              <small id="ayuda-clave">Mínimo 8 caracteres.</small>
            </div>
            <div class="campo">
              <label for="confirmar-password">Repetir contraseña</label>
              <input type="password" id="confirmar-password" name="confirmar_contrasena" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="ayuda-confirmacion" required>
              <small id="ayuda-confirmacion">Debe coincidir con la contraseña de acceso.</small>
            </div>
          </div>
          <div class="pie-formulario">
            <p>La cuenta quedará activa y podrá iniciar sesión al completar el registro.</p>
            <div class="botones-formulario">
              <a class="boton boton-secundario" href="admin.php?vista=colaboradores">Ver colaboradores</a>
              <button class="boton aceptar" type="submit">Crear colaborador</button>
            </div>
          </div>
        </form>
      </section>

    <?php elseif ($vista === 'contrasena'): ?>
            <?php $textoConfirmar = '¿Seguro que quieres cambiar la contraseña de ' . $colaboradorCambio['nombre'] . '? La contraseña anterior dejará de funcionar.'; ?>
      <section class="tarjeta" aria-labelledby="titulo-cambio">
        <div class="cabecera-tarjeta"><div><h2 id="titulo-cambio">Credenciales de acceso</h2><p>Comprueba el destinatario antes de guardar.</p></div></div>
        <form class="formulario" action="admin.php" method="POST" onsubmit="return confirm(<?= texto(json_encode($textoConfirmar, JSON_UNESCAPED_UNICODE)) ?>);">
          <input type="hidden" name="csrf" value="<?= texto($_SESSION['csrf_admin']) ?>">
          <input type="hidden" name="accion" value="cambiar_contrasena">
          <input type="hidden" name="id_colaborador" value="<?= (int) $colaboradorCambio['id'] ?>">
          <div class="campos">
            <div class="campo campo-completo">
              <label for="colaborador-destino">Colaborador</label>
              <input type="text" id="colaborador-destino" value="<?= texto($colaboradorCambio['nombre']) ?> · N.º <?= texto($colaboradorCambio['num_colab']) ?>" disabled>
            </div>
            <div class="campo">
              <label for="nueva-password">Nueva contraseña</label>
              <input type="password" id="nueva-password" name="contrasena" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="ayuda-nueva-clave" required>
              <small id="ayuda-nueva-clave">Mínimo 8 caracteres. Límite: 72 bytes.</small>
            </div>
            <div class="campo">
              <label for="confirmar-nueva-password">Repetir contraseña</label>
              <input type="password" id="confirmar-nueva-password" name="confirmar_contrasena" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="ayuda-repetir-clave" required>
              <small id="ayuda-repetir-clave">Escribe exactamente la misma contraseña.</small>
                          </div>
          </div>
          <div class="pie-formulario">
            <p>Al guardar, la contraseña anterior dejará de funcionar.</p>
            <div class="botones-formulario">
              <a class="boton boton-secundario" href="admin.php?vista=colaboradores">Cancelar</a>
              <button class="boton aceptar" type="submit">Guardar nueva contraseña</button>
            </div>
          </div>
        </form>
      </section>

    <?php elseif ($vista === 'registros'): ?>
      <section class="tarjeta" aria-label="Registros de asignaciones de mesas">
        <form class="filtros" action="admin.php" method="GET">
          <input type="hidden" name="vista" value="registros">
          <div class="campo campo-buscar">
            <label for="fecha-registros">Fecha de entrada</label>
            <input type="date" id="fecha-registros" name="fecha" value="<?= texto($fechaRegistros) ?>" required>
          </div>
          <div class="campo campo-puesto">
            <label for="resumen-registros">Resumen del día</label>
            <input id="resumen-registros" value="<?= $totalRegistros ?> servicios · <?= $totalPax ?> comensales registrados" disabled>
          </div>
          <button class="boton boton-filtrar" type="submit">Consultar</button>
        </form>
        <div class="contenedor-tabla">
          <table role="table">
            <thead role="rowgroup"><tr role="row">
              <th scope="col" role="columnheader">Mesas y habitación</th>
              <th scope="col" role="columnheader">Personas</th>
              <th scope="col" role="columnheader">Servicio</th>
              <th scope="col" role="columnheader">Colaborador</th>
            </tr></thead>
            <tbody role="rowgroup">
              <?php if (!$registros): ?>
                <tr role="row"><td colspan="4" class="sin-resultados" role="cell"><?= $error !== '' ? 'Consulta no disponible.' : 'No hay registros con entrada en la fecha seleccionada.' ?></td></tr>
              <?php endif; ?>
              <?php foreach ($registros as $registro): ?>
                <tr role="row">
                  <td data-etiqueta="Mesas y habitación" role="cell">
                    <div class="nombre-cuenta"><strong><?= $registro['mesa2'] !== null ? 'Mesas ' : 'Mesa ' ?><?= texto($registro['mesa1'] ?? 'No disponible') ?><?= $registro['mesa2'] !== null ? ' + ' . texto($registro['mesa2']) : '' ?></strong></div>
                    Habitación: <?= texto($registro['habitacion'] ?? 'No registrada') ?>
                  </td>
                  <td data-etiqueta="Personas" role="cell"><span class="numero-cuenta"><?= (int) $registro['pax'] ?> pax</span></td>
                  <td data-etiqueta="Servicio" role="cell">

                    Entrada: <time datetime="<?= texto(str_replace(' ', 'T', $registro['hora_entrada'])) ?>"><?= texto($registro['hora_entrada']) ?></time><br>
                    Salida: <?php if ($registro['hora_salida'] !== null): ?><time datetime="<?= texto(str_replace(' ', 'T', $registro['hora_salida'])) ?>"><?= texto($registro['hora_salida']) ?></time><?php else: ?>Sin registrar<?php endif; ?>
                  </td>
                                    <td data-etiqueta="Colaborador" role="cell">
                    <?= texto($registro['colaborador'] ?? 'Cuenta no disponible') ?>
                    <?php if ($registro['num_colab'] !== null): ?><br>N.º colaborador: <?= texto($registro['num_colab']) ?><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="pie-tabla">
          <span>Página <?= $pagina ?> de <?= $totalPaginas ?> · <?= $totalRegistros ?> servicios en el día</span>
          <?php if ($pagina > 1): ?><a href="<?= texto('admin.php?' . http_build_query(['vista'=>'registros','fecha'=>$fechaRegistros,'pagina'=>$pagina-1])) ?>">Anterior</a><?php endif; ?>
          <?php if ($pagina < $totalPaginas): ?><a href="<?= texto('admin.php?' . http_build_query(['vista'=>'registros','fecha'=>$fechaRegistros,'pagina'=>$pagina+1])) ?>">Siguiente</a><?php endif; ?>
        </div>
      </section>

    <?php else: ?>
      <section class="tarjeta" aria-label="Lista de colaboradores">
        <form class="filtros" action="admin.php" method="GET">
          <input type="hidden" name="vista" value="colaboradores">
          <div class="campo campo-buscar">
            <label for="buscar">Buscar colaborador</label>
            <input type="search" id="buscar" name="buscar" value="<?= texto($buscar) ?>" placeholder="Nombre o número de colaborador">
          </div>
          <div class="campo campo-puesto">
            <label for="puesto">Puesto</label>
            <select id="puesto" name="puesto">
              <option value="0">Todos los puestos</option>
              <?php foreach ($puestos as $cargo): ?>
                <?php if ((int) $cargo['id'] === 1) continue; ?>
                <option value="<?= (int) $cargo['id'] ?>" <?= $puesto === (int) $cargo['id'] ? 'selected' : '' ?>><?= texto(nombrePuesto((int) $cargo['id'], $cargo['tipo_usuario_'])) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="boton boton-filtrar" type="submit">Filtrar</button>
        </form>
        <div class="contenedor-tabla">
          <table role="table">
            <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Nombre del colaborador</th><th scope="col" role="columnheader">N.º colaborador</th><th scope="col" role="columnheader">Puesto</th><th scope="col" role="columnheader">Acciones</th></tr></thead>
            <tbody role="rowgroup">
              <?php if ($cantidad === 0): ?><tr role="row"><td colspan="4" class="sin-resultados" role="cell">No hay colaboradores que coincidan con esta consulta.</td></tr><?php endif; ?>
              <?php while ($usuario = mysqli_fetch_assoc($usuarios)): ?>
                <?php $esCuentaPropia = (int) $usuario['id'] === (int) $administrador['id']; $activaVisual = (int) $usuario['id_status_colab'] === 3; ?>
                <tr role="row">
                  <td data-etiqueta="Nombre del colaborador" role="cell"><div class="nombre-cuenta"><strong><?= texto($usuario['nombre']) ?></strong><span class="estado <?= $activaVisual ? 'estado-activo' : 'estado-inactivo' ?>"><?= $activaVisual ? 'Activa' : 'Inactiva' ?></span></div></td>
                  <td data-etiqueta="N.º colaborador" role="cell"><span class="numero-cuenta"><?= texto($usuario['num_colab']) ?></span></td>
                  <td data-etiqueta="Puesto" role="cell"><?= texto(nombrePuesto((int) $usuario['id_tipo_usuario'], $usuario['tipo_usuario_'])) ?></td>
                  <td data-etiqueta="Acciones" role="cell">
                    <form class="acciones acciones-colaborador" action="procesos_php/gestionar_colaborador.php" method="POST" data-nombre="<?= texto($usuario['nombre']) ?>">
                      <input type="hidden" name="csrf" value="<?= texto($_SESSION['csrf_admin']) ?>">
                      <input type="hidden" name="id_colaborador" value="<?= (int) $usuario['id'] ?>">
                      <input type="hidden" name="buscar" value="<?= texto($buscar) ?>">
                      <input type="hidden" name="puesto" value="<?= $puesto ?>">
                      <input type="hidden" name="confirmar_eliminacion" value="0">
                      <?php if (!$esCuentaPropia): ?>
                        <a class="boton boton-contrasena" href="admin.php?vista=contrasena&amp;id=<?= (int) $usuario['id'] ?>" aria-label="Cambiar contraseña de <?= texto($usuario['nombre']) ?>">Cambiar contraseña</a>
                      <?php endif; ?>
                      <?php if ((int) $usuario['id_status_colab'] === 3): ?>
                        <button type="submit" name="accion" value="inactivar" class="boton aceptar" aria-label="Inactivar a <?= texto($usuario['nombre']) ?>" <?= $esCuentaPropia ? 'disabled' : '' ?>>Desactivar</button>
                      <?php else: ?>
                        <button type="submit" name="accion" value="activar" class="boton aceptar" aria-label="Activar a <?= texto($usuario['nombre']) ?>" <?= $esCuentaPropia ? 'disabled' : '' ?>>Activar</button>
                      <?php endif; ?>
                      <button type="submit" name="accion" value="eliminar" class="boton rechazar" aria-label="Eliminar a <?= texto($usuario['nombre']) ?>" <?= $esCuentaPropia ? 'disabled' : '' ?>>Eliminar</button>
                    </form>
                    <?php if ($esCuentaPropia): ?><small class="nota-cuenta">Tu cuenta actual no se puede modificar desde aquí.</small><?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
                <div class="pie-tabla"><span><?= $cantidad ?> resultado<?= $cantidad === 1 ? '' : 's' ?> en esta consulta</span><span>Últimos registros primero</span></div>
      </section>
      <footer class="ayuda"><strong>Control de acceso del personal</strong><p>Desactivar conserva la cuenta y bloquea el acceso. Activar lo restablece. Eliminar es permanente.</p><noscript>Activa JavaScript para confirmar la eliminación de una cuenta.</noscript></footer>
    <?php endif; ?>
  </main>
</div>
</body>
</html>