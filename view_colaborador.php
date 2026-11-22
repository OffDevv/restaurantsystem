<?php
$esApiMesas = false;
require __DIR__ . '/procesos_php/verificar_colaborador.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-mesas" content="<?= htmlspecialchars($_SESSION['csrf_mesas'], ENT_QUOTES, 'UTF-8') ?>">
    <title>L’Alsace · Panel de mesas</title>
    <link rel="stylesheet" href="styles/colaborador.css">
    <script src="scriptsjs/mesas.js" defer></script>
</head>
<body>
    <main class="pantalla-mesas">
        <aside class="panel-lateral">
            <a href="admin.php"><img class="logo-mesas" src="images/logo.png" alt="Valentín Imperial Riviera Maya"></a>
            <header class="titulo-mesas">
                <h1>L’Alsace:</h1>
                <p>PANEL HOSTESS</p>
            </header>
            <div class="filtros-mesas">
                <label for="piso">Piso</label>
                <select id="piso">
                    <option value="baja">Planta baja</option>
                    <option value="alta">Planta alta</option>
                </select>
                <label for="estacion">Estación</label>
                <select id="estacion">
                    <option value="0">Todas las estaciones</option>
                    <option value="1">Estación 1</option>
                    <option value="2">Estación 2</option>
                    <option value="3">Estación 3</option>
                </select>
            </div>
            <section class="resumen-mesas" aria-label="Resumen de disponibilidad">
                <div><span>Disponibles en el restaurante:</span><strong id="libres-total">—</strong></div>
                <div><span>Disponibles en <span class="nombre-piso">planta baja</span>:</span><strong id="libres-piso">—</strong></div>
                <div><span>Ocupadas en <span class="nombre-piso">planta baja</span>:</span><strong id="ocupadas-piso">—</strong></div>
            </section>
            <ul class="leyenda-mesas" aria-label="Estados de mesa">
                <li><span class="muestra libre" aria-hidden="true">✓</span>Libre</li>
                <li><span class="muestra ocupada" aria-hidden="true">×</span>Ocupada</li>
                <li><span class="muestra limpieza" aria-hidden="true">≈</span>Limpieza</li>
                <li><span class="muestra reservada" aria-hidden="true">R</span>Reservada</li>
            </ul>
            <p class="usuario-mesas">Sesión: <?= htmlspecialchars($colaboradorActual['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="derechos-mesas">© Valentín Imperial Riviera Maya</p>
        </aside>

        <section class="zona-plano" aria-labelledby="instruccion-plano">
            <div class="barra-plano">
                <p id="instruccion-plano">Selecciona una mesa libre para asignar personas.</p>
                <button id="actualizar" type="button">Actualizar</button>
                <button id="cerrarsesion" type="button">Cerrar sesion</button>
            </div>
            <p id="mensaje-plano" class="mensaje-plano" role="status">Cargando mesas…</p>
            <div class="marco-plano">
                <p class="hora-plano">Última actualización: <span id="hora-actualizacion">—</span></p>
                <div id="plano" class="plano" role="group" aria-label="Mesas de planta baja" aria-busy="true"></div>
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
        <div id="paso-pax" hidden>
            <p>Selecciona la cantidad de personas:</p>
            <div class="opciones-pax">
                <button type="button" data-pax="1" aria-label="Asignar 1 persona">1</button>
                <button type="button" data-pax="2" aria-label="Asignar 2 personas">2</button>
                <button type="button" data-pax="3" aria-label="Asignar 3 personas">3</button>
                <button type="button" data-pax="4" aria-label="Asignar 4 personas">4</button>
            </div>
            <button class="cancelar-mesa boton-secundario" type="button">Cancelar</button>
        </div>
        <p id="mensaje-dialogo" class="mensaje-dialogo" role="status"></p>
    </dialog>
</body>
</html>