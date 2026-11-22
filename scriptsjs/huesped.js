const planoHuesped = document.getElementById('plano-huesped');
const tarjetaDisponibilidad = document.querySelector('.tarjeta-disponibilidad');
const conexionHuesped = document.getElementById('conexion-huesped');
const botonesPiso = document.querySelectorAll('[data-piso]');

let pisoSeleccionado = 'baja';
let disponibilidad = null;
let datosVigentes = false;
let consultando = false;

function escribirConexion(mensaje, error = false) {
  conexionHuesped.textContent = mensaje;
  conexionHuesped.classList.toggle('es-error', error);
}

function formatearFecha(fecha) {
  if (!fecha) return 'Sin cambios registrados';
  const [dia, hora] = fecha.split(' ');
  const [anio, mes, numeroDia] = dia.split('-');
  return `${numeroDia}/${mes}/${anio}, ${hora}`;
}

function crearParte(contenedor, clase, texto = '') {
  const parte = document.createElement('span');
  parte.className = clase;
  parte.textContent = texto;
  contenedor.appendChild(parte);
  return parte;
}

function dibujarPlano(piso) {
  planoHuesped.replaceChildren();
  const nombrePiso = pisoSeleccionado === 'baja' ? 'planta baja' : 'planta alta';
  const prefijo = datosVigentes ? '' : 'Última información disponible: ';
  planoHuesped.setAttribute('aria-label',
    `${prefijo}${nombrePiso}, ${piso.disponibles} de ${piso.total} mesas disponibles.`);

  for (const mesa of piso.mesas) {
    const figura = document.createElement('div');
    figura.className = mesa.unida ? 'union-publica'
      : `mesa-publica ${mesa.disponible ? 'disponible' : 'no-disponible'}`;
    figura.style.setProperty('--x', `${mesa.x}%`);
    figura.style.setProperty('--y', `${mesa.y}%`);
    figura.setAttribute('aria-hidden', 'true');

    if (mesa.unida) {
      const superficie = crearParte(figura, 'superficie-unida');
      crearParte(superficie, '', '×');
      crearParte(superficie, '', '×');
      for (let i = 1; i <= 8; i++) crearParte(figura, `silla-unida asiento-${i}`);
    } else {
      crearParte(figura, 'superficie');
      for (const esquina of ['si', 'sd', 'ii', 'id']) crearParte(figura, `silla ${esquina}`);
      crearParte(figura, 'simbolo-publico', mesa.disponible ? '✓' : '×');
    }
    planoHuesped.appendChild(figura);
  }
}

function mostrarDisponibilidad() {
  const nombrePiso = pisoSeleccionado === 'baja' ? 'Planta baja' : 'Planta alta';
  document.getElementById('titulo-piso').textContent = nombrePiso;
  document.getElementById('piso-tarjeta').textContent = nombrePiso.toUpperCase();
  botonesPiso.forEach(boton => {
    boton.setAttribute('aria-pressed', String(boton.dataset.piso === pisoSeleccionado));
  });

  document.querySelectorAll('.luz').forEach(luz => luz.classList.remove('encendida'));
  tarjetaDisponibilidad.dataset.nivel = 'sin-datos';
  document.getElementById('aviso-sin-mesas').hidden = true;
  document.body.classList.toggle('sin-actualizar', !datosVigentes);

  if (!disponibilidad) {
    document.getElementById('estado-disponibilidad').textContent = 'Información no disponible';
    document.getElementById('disponibles-piso').textContent = '—';
    document.getElementById('total-piso').textContent = '—';
    document.getElementById('disponibles-restaurante').textContent = '—';
    document.getElementById('ultima-actualizacion').textContent = '—';
    planoHuesped.replaceChildren();
    planoHuesped.setAttribute('aria-label', `Información no disponible para ${nombrePiso.toLowerCase()}`);
    const aviso = document.createElement('p');
    aviso.className = 'mensaje-interior';
    aviso.textContent = 'No pudimos consultar las mesas. La página volverá a intentarlo automáticamente.';
    planoHuesped.appendChild(aviso);
    return;
  }

  const piso = disponibilidad.pisos[pisoSeleccionado];
  document.getElementById('disponibles-piso').textContent = piso.disponibles;
  document.getElementById('total-piso').textContent = piso.total;
  document.getElementById('disponibles-restaurante').textContent = disponibilidad.disponibles_restaurante;
  document.getElementById('ultima-actualizacion').textContent = formatearFecha(piso.ultima_actualizacion);
  dibujarPlano(piso);

  if (!datosVigentes) {
    document.getElementById('estado-disponibilidad').textContent = 'Información sin actualizar';
    return;
  }
  if (piso.total === 0) {
    document.getElementById('estado-disponibilidad').textContent = 'Sin mesas registradas en este piso';
    return;
  }

  // Se calcula con mesas disponibles del piso, sin redondear antes de comparar.
  const porcentaje = piso.disponibles / piso.total * 100;
  let nivel;
  let mensaje;
  if (porcentaje > 50) {
    nivel = 'verde';
    mensaje = 'Disponibilidad ideal para asistir';
  } else if (porcentaje >= 20) {
    nivel = 'amarilla';
    mensaje = 'Disponibilidad limitada';
  } else {
    nivel = 'roja';
    mensaje = 'Disponibilidad baja';
  }
  tarjetaDisponibilidad.dataset.nivel = nivel;
  document.querySelector(`.luz-${nivel}`).classList.add('encendida');
  document.getElementById('estado-disponibilidad').textContent = mensaje;
  document.getElementById('aviso-sin-mesas').hidden = piso.disponibles !== 0;
}

async function consultarDisponibilidad() {
  if (consultando) return;
  consultando = true;
  planoHuesped.setAttribute('aria-busy', 'true');
  const controlador = new AbortController();
  const limite = setTimeout(() => controlador.abort(), 15000);

  try {
    const respuesta = await fetch('procesos_php/consultar_disponibilidad.php', {
      cache: 'no-store',
      signal: controlador.signal
    });
    if (!respuesta.ok) throw new Error('La consulta no está disponible.');
    const datos = await respuesta.json();
    if (!datos.ok || !datos.pisos ||
      !Array.isArray(datos.pisos.baja?.mesas) || !Array.isArray(datos.pisos.alta?.mesas)) {
      throw new Error('No se recibió la disponibilidad esperada.');
    }

    disponibilidad = datos;
    datosVigentes = true;
    mostrarDisponibilidad();
    escribirConexion('Información consultada correctamente.');
  } catch {
    datosVigentes = false;
    mostrarDisponibilidad();
    escribirConexion(disponibilidad
      ? 'No pudimos actualizar. Se muestra la última información disponible; la disponibilidad actual no está confirmada.'
      : 'No pudimos obtener información. Volveremos a intentarlo automáticamente.', true);
  } finally {
    clearTimeout(limite);
    consultando = false;
    planoHuesped.setAttribute('aria-busy', 'false');
  }
}

botonesPiso.forEach(boton => {
  boton.addEventListener('click', () => {
    pisoSeleccionado = boton.dataset.piso;
    mostrarDisponibilidad();
  });
});

// Una consulta por minuto mientras la página está visible, sin consultas superpuestas.
setInterval(() => {
  if (!document.hidden) consultarDisponibilidad();
}, 60000);

document.addEventListener('visibilitychange', () => {
  if (!document.hidden) consultarDisponibilidad();
});

consultarDisponibilidad();