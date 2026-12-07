<?php
$esApiMesas = false;
require __DIR__ . '/procesos_php/verificar_colaborador.php';

$cargos = [1 => 'Administrador', 2 => 'Supervisor', 3 => 'Gerente', 4 => 'Capitán', 5 => 'Hostess', 6 => 'Mesero'];
$tipoUsuario = (int) ($colaboradorActual['id_tipo_usuario'] ?? 0);
$cargoActual = $cargos[$tipoUsuario] ?? 'Colaborador';
$puedeAdministrar = in_array($tipoUsuario, [1, 2, 3], true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-mesas" content="<?= htmlspecialchars($_SESSION['csrf_mesas'], ENT_QUOTES, 'UTF-8') ?>">
    <title>L’Alsace · Panel de mesas</title>
    <link rel="stylesheet" href="styles/colaborador.css">
    <link rel="stylesheet" href="styles/asignacion.css?v=habitacion-botones-1">
    <script src="scriptsjs/mesas.js?v=habitacion-botones-1" defer></script>
</head>
<body class="panel-costado">
    <main class="pantalla-mesas">
        <aside class="panel-lateral" aria-label="Panel de control del restaurante">
            <div class="cabecera-lateral">
                <a class="marca-lateral" href="view_colaborador.php" aria-label="Panel de mesas de L’Alsace">
                    <img class="logo-mesas" src="images/logo.png" alt="Valentín Imperial Riviera Maya">
                </a>
                <header class="titulo-mesas">
                    <span class="antetitulo-lateral">OPERACIÓN DEL RESTAURANTE</span>
                    <h1>L’Alsace</h1>
                    <p>Panel de mesas</p>
                </header>
            </div>

            <section class="bloque-lateral disponibilidad-general" aria-labelledby="titulo-disponibilidad">
                <h2 id="titulo-disponibilidad">Disponibilidad del restaurante</h2>
                <p class="alcance-disponibilidad">Ambos pisos · 52 mesas físicas</p>
                <p class="porcentaje-general"><strong id="porcentaje-disponibilidad">—</strong><span>%</span></p>
                <p class="detalle-disponibilidad"><strong id="libres-total">—</strong> de 52 mesas libres</p>
                <div id="barra-disponibilidad" class="barra-disponibilidad" role="progressbar" aria-label="Mesas libres de las 52 inventariadas" aria-valuemin="0" aria-valuemax="52">
                    <span id="avance-disponibilidad"></span>
                </div>
                <p id="texto-disponibilidad" class="texto-disponibilidad">Consultando disponibilidad…</p>
            </section>

            <div class="bloque-lateral filtros-mesas">
                <div class="campo-filtro">
                    <label for="piso">Piso</label>
                    <select id="piso">
                        <option value="baja">Planta baja</option>
                        <option value="alta">Planta alta</option>
                    </select>
                </div>
                <div class="campo-filtro">
                    <label for="estacion">Estación</label>
                    <select id="estacion">
                        <option value="0">Todas las estaciones</option>
                        <option value="1">Estación 1</option>
                        <option value="2">Estación 2</option>
                        <option value="3">Estación 3</option>
                    </select>
                </div>
            </div>

            <section class="bloque-lateral estados-lateral" aria-labelledby="titulo-estados">
                <h2 id="titulo-estados">Estados de <span class="nombre-piso">planta baja</span></h2>
                <div class="resumen-mesas" aria-label="Mesas físicas por estado en el piso seleccionado">
                    <div>
                        <span><i class="muestra libre" aria-hidden="true">✓</i>Libres</span>
                        <strong id="libres-piso">—</strong>
                    </div>
                    <div>
                        <span><i class="muestra ocupada" aria-hidden="true">×</i>Ocupadas</span>
                        <strong id="ocupadas-piso">—</strong>
                    </div>
                    <div>
                        <span><i class="muestra limpieza" aria-hidden="true">≈</i>Limpieza</span>
                        <strong id="limpieza-piso">—</strong>
                    </div>
                    <div>
                        <span><i class="muestra reservada" aria-hidden="true">R</i>Reservadas</span>
                        <strong id="reservadas-piso">—</strong>
                    </div>
                </div>
            </section>

            <section class="bloque-lateral sesion-lateral" aria-label="Sesión y acciones">
                <div class="usuario-lateral">
                    <span>SESIÓN ACTIVA</span>
                    <strong><?= htmlspecialchars($colaboradorActual['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars($cargoActual, ENT_QUOTES, 'UTF-8') ?></small>
                </div>
                <div class="acciones-lateral">
                    <?php if ($puedeAdministrar): ?>
                        <a class="acceso-administracion" href="admin.php">Administración</a>
                    <?php endif; ?>
                    <button id="actualizar" type="button">Actualizar</button>
                    <button id="cerrarsesion" type="button">Cerrar sesión</button>
                </div>
            </section>
            <p class="derechos-mesas">© Valentín Imperial Riviera Maya</p>
        </aside>

        <section class="zona-plano" aria-labelledby="titulo-plano">
            <header class="barra-plano">
                <div>
                    <p class="antetitulo-plano">DISTRIBUCIÓN DE MESAS</p>
                    <h2 id="titulo-plano"><span class="nombre-piso">planta baja</span></h2>
                </div>
                <p id="instruccion-plano">Selecciona una mesa para atenderla.</p>
            </header>
            <p id="mensaje-plano" class="mensaje-plano" role="status">Cargando mesas…</p>
            <div class="marco-plano">
                <p class="hora-plano">Último cambio del restaurante: <strong id="hora-actualizacion">—</strong></p>
                <div id="plano" class="plano" role="group" aria-label="Mesas de planta baja" aria-busy="true"></div>
            <div class="entrada-plano">
    <span>Entrada/Escaleras</span>
</div>
            </div>
            
            

        </section>
    </main>

    <dialog id="dialogo-mesa" class="dialogo-mesa" aria-labelledby="titulo-dialogo">
        <h2 id="titulo-dialogo">Asignar mesa</h2>
        <p id="detalle-mesa" class="detalle-mesa"></p>
        <div id="paso-confirmar">
            <p id="pregunta-mesa"></p>
            <div class="botones-dialogo">
                <button id="confirmar-mesa" class="boton-principal" type="button">Sí, asignar</button>
                <button class="cancelar-mesa boton-secundario" type="button">No, cancelar</button>
            </div>
        </div>
        <form id="paso-habitacion" class="formulario-asignacion" hidden>
            <p class="paso-asignacion">Paso 1 de 2 · Habitación</p>
            <label for="habitacion">Número de habitación</label>
            <input type="text" id="habitacion" name="habitacion"
                   inputmode="numeric" pattern="[0-9]{1,20}" maxlength="20"
                   autocomplete="off" placeholder="Ej. 0042" required>
            <div class="botones-dialogo">
                <button type="submit" class="boton-principal">Continuar</button>
                <button type="button" class="cancelar-mesa boton-secundario">Cancelar</button>
            </div>
        </form>
        <div id="paso-pax" class="formulario-asignacion" hidden>
            <p class="paso-asignacion">Paso 2 de 2 · Personas</p>
            <p id="resumen-habitacion" class="resumen-asignacion"></p>
            <p id="ayuda-pax" class="ayuda-asignacion">Toca la cantidad de personas para asignar la mesa.</p>
            <div class="opciones-pax" role="group" aria-label="Cantidad de personas">
                <button type="button" data-pax="1" aria-label="Asignar 1 persona">1</button>
                <button type="button" data-pax="2" aria-label="Asignar 2 personas">2</button>
                <button type="button" data-pax="3" aria-label="Asignar 3 personas">3</button>
                <button type="button" data-pax="4" aria-label="Asignar 4 personas">4</button>
            </div>
            <div class="botones-dialogo">
                <button id="volver-habitacion" type="button" class="boton-secundario">Volver</button>
                <button type="button" class="cancelar-mesa boton-secundario">Cancelar</button>
            </div>
        </div>
        <p id="mensaje-dialogo" class="mensaje-dialogo" role="status"></p>
    </dialog>
</body>
</html>
