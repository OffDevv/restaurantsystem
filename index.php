<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Consulta la disponibilidad de mesas de L’Alsace, restaurante francés de Valentín Imperial Riviera Maya.">
    <title>L’Alsace · Disponibilidad de mesas</title>
    <link rel="stylesheet" href="styles/huesped.css">
    <script src="scriptsjs/huesped.js" defer></script>
</head>
<body>
    <main class="vista-huesped">
        <aside class="resumen-huesped" aria-labelledby="nombre-restaurante">
            <a href="login.php"><img class="logo-huesped" src="images/logo.png" alt="Valentín Imperial Riviera Maya"></a>
            <header class="titulo-restaurante">
                <p class="antetitulo">CONSULTA DE DISPONIBILIDAD</p>
                <h1 id="nombre-restaurante">L’Alsace</h1>
                <p class="especialidad">Restaurante francés</p>
                <p class="bienvenida">Consulta las mesas disponibles antes de tu visita.</p>
            </header>

            <div class="selector-piso" role="group" aria-label="Seleccionar piso">
                <button type="button" data-piso="baja" aria-pressed="true" aria-controls="plano-huesped">Planta baja</button>
                <button type="button" data-piso="alta" aria-pressed="false" aria-controls="plano-huesped">Planta alta</button>
            </div>

            <section class="tarjeta-disponibilidad" aria-labelledby="estado-disponibilidad">
                <p class="piso-tarjeta" id="piso-tarjeta">PLANTA BAJA</p>
                <div class="semaforo" aria-hidden="true">
                    <span class="luz luz-roja"></span>
                    <span class="luz luz-amarilla"></span>
                    <span class="luz luz-verde"></span>
                </div>
                <h2 id="estado-disponibilidad">Consultando disponibilidad…</h2>
                <div class="conteo-principal">
                    <strong id="disponibles-piso">—</strong>
                    <span>de <span id="total-piso">—</span> mesas<br>disponibles en este piso</span>
                </div>
                <p id="aviso-sin-mesas" class="aviso-sin-mesas" hidden>En este momento no hay mesas disponibles en este piso.</p>
                <p class="total-restaurante">Disponibles en el restaurante: <strong id="disponibles-restaurante">—</strong></p>
            </section>

            <p id="conexion-huesped" class="conexion-huesped" role="status">Cargando información…</p>
            <p class="frecuencia">La información se consulta automáticamente cada minuto.</p>
            <p class="marca-pie">© Valentín Imperial Riviera Maya</p>
        </aside>

        <section class="zona-mesas-huesped" aria-labelledby="titulo-piso">
            <header class="encabezado-plano">
                <div>
                    <p class="antetitulo">DISPONIBILIDAD DE MESAS</p>
                    <h2 id="titulo-piso">Planta baja</h2>
                </div>
                <ul class="leyenda-huesped" aria-label="Leyenda del plano">
                    <li><span class="icono-leyenda disponible" aria-hidden="true">✓</span>Disponible</li>
                    <li><span class="icono-leyenda no-disponible" aria-hidden="true">×</span>No disponible</li>
                </ul>
            </header>
<div class="marco-huesped">
    <p class="ultima-huesped">
        Último cambio en este piso:
        <strong id="ultima-actualizacion">—</strong>
    </p>

    <div id="plano-huesped"
         class="plano-huesped"
         role="img"
         aria-label="Cargando disponibilidad de planta baja"
         aria-busy="true">
        <p class="mensaje-interior">Cargando las mesas…</p>
    </div>

    <!-- Fuera del área que JavaScript vuelve a dibujar -->
    <div class="entrada-plano" aria-label="Entrada al piso">
        <span>Entrada/escaleras</span>
    </div>
</div>
            <p class="nota-plano">Los colores muestran si una mesa está disponible. Las mesas unidas cuentan como dos mesas físicas.</p>
            <footer class="aviso-visita">
                La disponibilidad puede cambiar antes de tu llegada.<br>
                Esta consulta no constituye una reservación.
            </footer>
        </section>
    </main>
    <noscript>Activa JavaScript en tu navegador para consultar la disponibilidad actualizada.</noscript>
</body>
</html>