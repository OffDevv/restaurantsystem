// Posiciones originales del croquis: [porcentaje horizontal, porcentaje vertical].
// Las mesas se identifican por su número visible; los cambios usan el ID de la base.
const posiciones = {
  '60': [13, 10],
  '15': [13, 24], '14': [13, 38], '12': [13, 52],
  '11': [13, 66], '10': [13, 80],
  '50': [29, 24], '23': [29, 38], '22': [29, 52],
  '21': [29, 66], '20': [29, 80],
  '51': [45, 20], '52': [61, 20],
  '33': [46, 49], '32': [46, 63], '31': [46, 77], '30': [46, 91],
  'B2': [62, 59], 'B1': [64, 73], '40': [68, 90],
  '53': [84, 39], '43': [84, 53], '42': [84, 67], '41': [84, 81],
  '80': [9, 11], '81': [23, 11], '82': [37, 11], '83': [51, 11],
  '84': [65, 11], '85': [79, 11], '90': [93, 11],
  '86': [23, 26], '87': [37, 26], '88': [51, 26], '89': [65, 26],
  '74': [9, 40], '73': [9, 53], '72': [9, 66], '77': [23, 66],
  '71': [9, 79], '76': [23, 79], '70': [9, 92], '75': [23, 92],
  '91': [93, 40], '92': [93, 53], '99': [79, 53],
  '93': [93, 66], '98': [79, 66], '94': [93, 79], '97': [79, 79],
  '95': [93, 92], '96': [79, 92]
};

const simbolos = { 1: '✓', 2: '×', 3: '≈', 4: 'R' };
const plano = document.getElementById('plano');
const filtroPiso = document.getElementById('piso');
const filtroEstacion = document.getElementById('estacion');
const actualizar = document.getElementById('actualizar');
const mensajePlano = document.getElementById('mensaje-plano');
const dialogo = document.getElementById('dialogo-mesa');
const pasoConfirmar = document.getElementById('paso-confirmar');
const pasoPax = document.getElementById('paso-pax');
const pasoHabitacion = document.getElementById('paso-habitacion');
const campoHabitacion = document.getElementById('habitacion');
const mensajeDialogo = document.getElementById('mensaje-dialogo');
const confirmarMesa = document.getElementById('confirmar-mesa');
const csrf = document.querySelector('meta[name="csrf-mesas"]').content;

// Reutilizar el recuadro actual sin modificar view_colaborador.php.
const reservarMesa = document.createElement('button');
reservarMesa.id = 'reservar-mesa';
reservarMesa.type = 'button';
reservarMesa.className = 'boton-secundario';
reservarMesa.textContent = 'Reservar mesa';
reservarMesa.hidden = true;
confirmarMesa.insertAdjacentElement('afterend', reservarMesa);

let mesas = [];
let uniones = [];
let mesaSeleccionada = null;
let segundaMesa = null;
let unionSeleccionada = null;
let modoDialogo = 'mesa';
let guardando = false;
let cargando = false;
let arrastre = null;
let ultimoArrastre = { id: null, hasta: 0 };

document.getElementById('instruccion-plano').textContent =
  'Toca una mesa para atenderla. Arrastra una mesa libre sobre otra de la misma estación para unirlas.';

function informar(texto, esError = false) {
  mensajePlano.textContent = texto;
  mensajePlano.classList.toggle('es-error', esError);
}

function esPlantaAlta(mesa) {
  return mesa.estacion >= 4 && mesa.estacion <= 6;
}

function estaLibre(mesa) {
  return mesa.id_status_mesa === 1 && !mesa.en_union;
}

function puedeSeleccionarse(mesa) {
  return !mesa.en_union && [1, 2, 3, 4].includes(mesa.id_status_mesa);
}

function ponerPosicion(boton, numero) {
  const posicion = posiciones[numero];
  boton.style.setProperty('--x', `${posicion[0]}%`);
  boton.style.setProperty('--y', `${posicion[1]}%`);
}

function agregarSilla(boton, clase, ocupada = null) {
  const silla = document.createElement('span');
  silla.className = clase;
  silla.setAttribute('aria-hidden', 'true');
  if (ocupada !== null) silla.classList.add(ocupada ? 'asiento-ocupado' : 'asiento-vacio');
  boton.appendChild(silla);
}

function dibujarMesa(mesa, fueraEstacion) {
  const boton = document.createElement('button');
  boton.type = 'button';
  boton.className = `mesa estado-${mesa.id_status_mesa}`;
  boton.dataset.id = mesa.id;
  ponerPosicion(boton, mesa.num_mesa);
  boton.classList.toggle('fuera-estacion', fueraEstacion);
  boton.classList.toggle('arrastrable', estaLibre(mesa) && !fueraEstacion);
  boton.disabled = fueraEstacion || !puedeSeleccionarse(mesa);

  let descripcion = `Mesa ${mesa.num_mesa}, estación ${mesa.estacion}, ${mesa.statusm}`;
  if (mesa.en_union) descripcion += ', pertenece a una unión activa';
  if (mesa.pax && !mesa.en_union) descripcion += `, ${mesa.pax} personas`;
  if (fueraEstacion) descripcion += ', fuera de la estación seleccionada';
  boton.setAttribute('aria-label', descripcion);
  boton.title = descripcion;

  const superficie = document.createElement('span');
  superficie.className = 'superficie';
  superficie.setAttribute('aria-hidden', 'true');
  boton.appendChild(superficie);

  ['si', 'sd', 'ii', 'id'].forEach((esquina, indice) => {
    const ocupada = mesa.id_status_mesa === 2 && !mesa.en_union
      ? indice < Number(mesa.pax) : null;
    agregarSilla(boton, `silla ${esquina}`, ocupada);
  });

  const numero = document.createElement('span');
  numero.className = 'numero-mesa';
  numero.textContent = mesa.num_mesa;
  boton.appendChild(numero);

  const simbolo = document.createElement('span');
  simbolo.className = 'simbolo-mesa';
  simbolo.textContent = simbolos[mesa.id_status_mesa] || '?';
  simbolo.setAttribute('aria-hidden', 'true');
  boton.appendChild(simbolo);

  if (mesa.en_union || (mesa.id_status_mesa === 2 && mesa.pax)) {
    const etiqueta = document.createElement('span');
    etiqueta.className = 'pax-mesa';
    etiqueta.textContent = mesa.en_union ? 'Unida' : `${mesa.pax} pax`;
    boton.appendChild(etiqueta);
  }

  boton.addEventListener('click', evento => {
    if (evento.detail !== 0 && ultimoArrastre.id === mesa.id && performance.now() < ultimoArrastre.hasta) return;
    seleccionarMesa(mesa, boton);
  });
  if (estaLibre(mesa) && !fueraEstacion) prepararArrastre(boton, mesa);
  plano.appendChild(boton);
}

function dibujarUnion(union, mesa1, mesa2, fueraEstacion) {
  const boton = document.createElement('button');
  boton.type = 'button';
  boton.className = 'mesa-unida';
  boton.dataset.union = union.id;
  boton.disabled = fueraEstacion;
  boton.classList.toggle('fuera-estacion', fueraEstacion);
  ponerPosicion(boton, mesa1.num_mesa);
  const descripcion = `Mesas ${mesa1.num_mesa} y ${mesa2.num_mesa}, estación ${mesa1.estacion}, ocupadas, ${union.pax} personas`;
  boton.setAttribute('aria-label', descripcion);
  boton.title = descripcion;

  const superficie = document.createElement('span');
  superficie.className = 'superficie-unida';
  for (const mesa of [mesa1, mesa2]) {
    const numero = document.createElement('span');
    numero.textContent = mesa.num_mesa;
    superficie.appendChild(numero);
  }
  boton.appendChild(superficie);

  for (let indice = 0; indice < 8; indice++) {
    agregarSilla(boton, `silla-unida asiento-${indice + 1}`, indice < Number(union.pax));
  }
  const etiqueta = document.createElement('span');
  etiqueta.className = 'pax-union';
  etiqueta.textContent = `${union.pax} pax`;
  boton.appendChild(etiqueta);
  boton.addEventListener('click', () => seleccionarUnion(union, mesa1, mesa2, boton));
  plano.appendChild(boton);
}

function dibujarMesas() {
  const alta = filtroPiso.value === 'alta';
  const estacion = Number(filtroEstacion.value);
  const mesasPiso = mesas.filter(mesa => esPlantaAlta(mesa) === alta);
  const nombrePiso = alta ? 'planta alta' : 'planta baja';
  const grupos = [];
  const idsUnidos = new Set();

  for (const union of uniones) {
    const mesa1 = mesasPiso.find(mesa => mesa.id === union.id_mesa1);
    const mesa2 = mesasPiso.find(mesa => mesa.id === union.id_mesa2);
    if (!mesa1 || !mesa2 || !posiciones[mesa1.num_mesa] || !posiciones[mesa2.num_mesa]) continue;
    grupos.push({ union, mesa1, mesa2 });
    idsUnidos.add(mesa1.id);
    idsUnidos.add(mesa2.id);
  }

  plano.replaceChildren();
  plano.setAttribute('aria-label', `Mesas de ${nombrePiso}`);
  document.querySelectorAll('.nombre-piso').forEach(elemento => elemento.textContent = nombrePiso);
  // Indicador global: siempre usa las 52 mesas físicas, sin aplicar los filtros.
  const libresTotal = mesas.filter(estaLibre).length;
  const porcentaje = libresTotal / 52 * 100;
  const nivel = porcentaje > 50 ? 'ideal' : porcentaje >= 20 ? 'limitada' : 'baja';
  const textos = {
    ideal: 'Disponibilidad ideal para asistir',
    limitada: 'Disponibilidad limitada',
    baja: 'Disponibilidad baja'
  };
  document.getElementById('libres-total').textContent = libresTotal;
  document.getElementById('porcentaje-disponibilidad').textContent =
    porcentaje.toLocaleString('es-MX', { maximumFractionDigits: 1 });
  document.querySelector('.disponibilidad-general').dataset.nivel = nivel;
  document.getElementById('avance-disponibilidad').style.width = `${porcentaje}%`;
  const barra = document.getElementById('barra-disponibilidad');
  barra.setAttribute('aria-valuenow', libresTotal);
  barra.setAttribute('aria-valuetext', `${libresTotal} de 52 mesas libres`);
  document.getElementById('texto-disponibilidad').textContent = textos[nivel];
  document.getElementById('libres-piso').textContent = mesasPiso.filter(estaLibre).length;
  document.getElementById('ocupadas-piso').textContent = mesasPiso.filter(mesa => mesa.id_status_mesa === 2).length;
  document.getElementById('limpieza-piso').textContent = mesasPiso.filter(mesa => mesa.id_status_mesa === 3).length;
  document.getElementById('reservadas-piso').textContent = mesasPiso.filter(mesa => mesa.id_status_mesa === 4).length;

  for (const mesa of mesasPiso) {
    if (!posiciones[mesa.num_mesa] || idsUnidos.has(mesa.id)) continue;
    dibujarMesa(mesa, estacion !== 0 && mesa.estacion !== estacion);
  }
  for (const grupo of grupos) {
    dibujarUnion(grupo.union, grupo.mesa1, grupo.mesa2,
      estacion !== 0 && grupo.mesa1.estacion !== estacion);
  }
}

// Arrastre nativo del navegador: funciona con mouse y pantalla táctil.
function buscarDestino(x, y, origen) {
  const elemento = document.elementFromPoint(x, y);
  const boton = elemento ? elemento.closest('.mesa') : null;
  if (!boton || boton.disabled) return null;
  const mesa = mesas.find(mesa => mesa.id === Number(boton.dataset.id));
  if (!mesa || mesa.id === origen.id || !estaLibre(mesa) || mesa.estacion !== origen.estacion) return null;
  return { mesa, boton };
}

function limpiarArrastre() {
  if (!arrastre) return;
  const anterior = arrastre;
  arrastre = null;
  anterior.boton.style.removeProperty('transform');
  anterior.boton.classList.remove('arrastrando');
  plano.querySelectorAll('.destino-union').forEach(boton => boton.classList.remove('destino-union'));
  if (anterior.boton.hasPointerCapture(anterior.puntero)) {
    anterior.boton.releasePointerCapture(anterior.puntero);
  }
  filtroPiso.disabled = false;
  filtroEstacion.disabled = false;
  actualizar.disabled = cargando || guardando;
}

function prepararArrastre(boton, mesa) {
  boton.addEventListener('pointerdown', evento => {
    if (!evento.isPrimary || evento.button !== 0 || cargando || guardando || dialogo.open || arrastre) return;
    arrastre = { boton, mesa, puntero: evento.pointerId, x: evento.clientX, y: evento.clientY, moviendo: false };
    boton.setPointerCapture(evento.pointerId);
    filtroPiso.disabled = true;
    filtroEstacion.disabled = true;
    actualizar.disabled = true;
  });

  boton.addEventListener('pointermove', evento => {
    if (!arrastre || arrastre.boton !== boton || arrastre.puntero !== evento.pointerId) return;
    const dx = evento.clientX - arrastre.x;
    const dy = evento.clientY - arrastre.y;
    if (!arrastre.moviendo && Math.hypot(dx, dy) < 8) return;
    arrastre.moviendo = true;
    if (evento.cancelable) evento.preventDefault();
    boton.classList.add('arrastrando');
    boton.style.transform = `translate(-50%, -50%) translate(${dx}px, ${dy}px)`;
    plano.querySelectorAll('.destino-union').forEach(elemento => elemento.classList.remove('destino-union'));
    const destino = buscarDestino(evento.clientX, evento.clientY, mesa);
    if (destino) destino.boton.classList.add('destino-union');
  });

  boton.addEventListener('pointerup', evento => {
    if (!arrastre || arrastre.boton !== boton || arrastre.puntero !== evento.pointerId) return;
    const seArrastro = arrastre.moviendo;
    const destino = seArrastro ? buscarDestino(evento.clientX, evento.clientY, mesa) : null;
    limpiarArrastre();
    if (!seArrastro) return;
    ultimoArrastre = { id: mesa.id, hasta: performance.now() + 350 };
    if (destino) {
      proponerUnion(destino.mesa, mesa, destino.boton);
    } else {
      informar('Sin cambios: suelta sobre otra mesa libre de la misma estación.');
    }
  });

  for (const nombre of ['pointercancel', 'lostpointercapture']) {
    boton.addEventListener(nombre, () => {
      if (arrastre && arrastre.boton === boton) limpiarArrastre();
    });
  }
}
window.addEventListener('blur', limpiarArrastre);

function configurarPax(minimo) {
  pasoPax.querySelectorAll('[data-pax]').forEach((boton, indice) => {
    const numero = minimo + indice;
    boton.dataset.pax = numero;
    boton.textContent = numero;
    boton.setAttribute('aria-label', `Asignar ${numero} persona${numero === 1 ? '' : 's'}`);
  });
  document.getElementById('ayuda-pax').textContent = minimo === 5
    ? 'Toca de 5 a 8 personas para asignar las mesas unidas.'
    : 'Toca de 1 a 4 personas para asignar la mesa.';
}

function prepararDialogo() {
  pasoConfirmar.hidden = false;
  pasoHabitacion.hidden = true;
  pasoPax.hidden = true;
  pasoHabitacion.reset();
  campoHabitacion.setCustomValidity('');
  mensajeDialogo.textContent = '';
  reservarMesa.hidden = modoDialogo !== 'mesa' || mesaSeleccionada.id_status_mesa !== 1;
  dialogo.showModal();
}

function seleccionarMesa(mesa, boton) {
  if (cargando || guardando || dialogo.open || !puedeSeleccionarse(mesa)) return;
  modoDialogo = 'mesa';
  unionSeleccionada = null;
  mesaSeleccionada = mesa;
  segundaMesa = null;
  configurarPax(1);
  boton.classList.add('seleccionada');
  document.getElementById('titulo-dialogo').textContent = `Mesa ${mesa.num_mesa}`;
  document.getElementById('detalle-mesa').textContent =
    `Estación ${mesa.estacion} · ${esPlantaAlta(mesa) ? 'Planta alta' : 'Planta baja'} · ${mesa.statusm}`;
  const pregunta = document.getElementById('pregunta-mesa');
  if (mesa.id_status_mesa === 1 || mesa.id_status_mesa === 4) {
    pregunta.textContent = mesa.id_status_mesa === 4
      ? `¿Llegaron los comensales de la mesa ${mesa.num_mesa}? Captura la habitación y los pax para iniciar el servicio.`
      : `¿Quieres asignar la mesa ${mesa.num_mesa}?`;
    confirmarMesa.textContent = 'Sí, asignar';
  } else if (mesa.id_status_mesa === 2) {
    pregunta.textContent = `¿Quieres finalizar el servicio de la mesa ${mesa.num_mesa}? Pasará a limpieza.`;
    confirmarMesa.textContent = 'Sí, finalizar';
    if (mesa.pax) document.getElementById('detalle-mesa').textContent += ` · ${mesa.pax} pax`;
  } else {
    pregunta.textContent = `¿La mesa ${mesa.num_mesa} ya está limpia y preparada para recibir personas?`;
    confirmarMesa.textContent = 'Marcar disponible';
  }
  prepararDialogo();
}

function proponerUnion(destino, origen, boton) {
  if (dialogo.open || guardando || cargando) return;
  modoDialogo = 'unir';
  unionSeleccionada = null;
  mesaSeleccionada = destino;
  segundaMesa = origen;
  boton.classList.add('seleccionada');
  configurarPax(5);
  document.getElementById('titulo-dialogo').textContent = `Mesas ${destino.num_mesa} + ${origen.num_mesa}`;
  document.getElementById('detalle-mesa').textContent =
    `Estación ${destino.estacion} · ${esPlantaAlta(destino) ? 'Planta alta' : 'Planta baja'} · De 5 a 8 pax`;
  document.getElementById('pregunta-mesa').textContent = `¿Quieres unir las mesas ${destino.num_mesa} y ${origen.num_mesa}?`;
  confirmarMesa.textContent = 'Sí, unir';
  prepararDialogo();
}

function seleccionarUnion(union, mesa1, mesa2, boton) {
  if (cargando || guardando || dialogo.open) return;
  modoDialogo = 'separar';
  unionSeleccionada = union;
  mesaSeleccionada = mesa1;
  segundaMesa = mesa2;
  boton.classList.add('seleccionada');
  document.getElementById('titulo-dialogo').textContent = `Mesas ${mesa1.num_mesa} + ${mesa2.num_mesa}`;
  document.getElementById('detalle-mesa').textContent = `Estación ${mesa1.estacion} · ${union.pax} pax · Servicio unido`;
  document.getElementById('pregunta-mesa').textContent =
    '¿Quieres finalizar el servicio y separar las mesas? Confirma cuando los comensales se hayan retirado y las mesas estén separadas. Ambas pasarán a limpieza.';
  confirmarMesa.textContent = 'Finalizar servicio y separar';
  prepararDialogo();
}

reservarMesa.addEventListener('click', () => {
  if (guardando || !mesaSeleccionada || mesaSeleccionada.id_status_mesa !== 1) return;
  modoDialogo = 'reservar';
  reservarMesa.hidden = true;
  document.getElementById('pregunta-mesa').textContent =
    `¿Quieres marcar la mesa ${mesaSeleccionada.num_mesa} como reservada? Los pax se asignarán cuando lleguen los comensales.`;
  confirmarMesa.textContent = 'Sí, reservar';
  confirmarMesa.focus();
});

confirmarMesa.addEventListener('click', () => {
  if (guardando || !mesaSeleccionada) return;
  if (modoDialogo === 'separar') {
    guardarMesa('separar');
  } else if (modoDialogo === 'reservar') {
    guardarMesa('reservar');
  } else if (modoDialogo === 'unir' || [1, 4].includes(mesaSeleccionada.id_status_mesa)) {
    pasoConfirmar.hidden = true;
    pasoHabitacion.hidden = false;
    campoHabitacion.focus();
  } else if (mesaSeleccionada.id_status_mesa === 2) {
    guardarMesa('finalizar');
  } else if (mesaSeleccionada.id_status_mesa === 3) {
    guardarMesa('marcar_disponible');
  }
});

document.querySelectorAll('.cancelar-mesa').forEach(boton => {
  boton.addEventListener('click', () => { if (!guardando) dialogo.close(); });
});
dialogo.addEventListener('cancel', evento => { if (guardando) evento.preventDefault(); });
dialogo.addEventListener('close', () => {
  mesaSeleccionada = null;
  segundaMesa = null;
  unionSeleccionada = null;
  modoDialogo = 'mesa';
  plano.querySelectorAll('.seleccionada').forEach(boton => boton.classList.remove('seleccionada'));
});

async function leerRespuesta(respuesta) {
  let datos;
  try {
    datos = await respuesta.json();
  } catch {
    throw new Error('El servidor no devolvió datos válidos. Revisa las rutas de los archivos PHP.');
  }
  if (!respuesta.ok || !datos.ok) throw new Error(datos.mensaje || 'No se pudo completar la operación.');
  return datos;
}

async function cargarMesas(mensajeExito = '') {
  if (cargando || guardando || arrastre) return;
  cargando = true;
  actualizar.disabled = true;
  plano.setAttribute('aria-busy', 'true');
  informar('Consultando mesas…');
  try {
    const respuesta = await fetch('procesos_php/consultar_mesas.php', { cache: 'no-store' });
    const datos = await leerRespuesta(respuesta);
    mesas = datos.mesas;
    uniones = datos.uniones || [];
    dibujarMesas();
    document.getElementById('hora-actualizacion').textContent = datos.hora;
    const sinPosicion = mesas.filter(mesa => !posiciones[mesa.num_mesa]);
    if (sinPosicion.length) {
      informar('Hay mesas sin posición configurada: ' + sinPosicion.map(mesa => mesa.num_mesa).join(', '), true);
    } else {
      informar(mensajeExito || 'Datos actualizados. Puedes seleccionar o unir mesas libres.');
    }
  } catch (error) {
    informar(mensajeExito
      ? `${mensajeExito} No se pudo refrescar el plano. Pulsa Actualizar.`
      : `No se pudo actualizar el plano: ${error.message} Se conserva la última consulta disponible.`, true);
  } finally {
    cargando = false;
    actualizar.disabled = false;
    plano.setAttribute('aria-busy', 'false');
  }
}

async function guardarMesa(accion, pax = null) {
  if (guardando || !mesaSeleccionada ||
    (accion === 'unir' && !segundaMesa) ||
    (accion === 'separar' && !unionSeleccionada)) return;
  const numeroMesa = mesaSeleccionada.num_mesa;
  const numeroSegunda = segundaMesa ? segundaMesa.num_mesa : '';
  const datos = new URLSearchParams({ accion, csrf });
  if (accion === 'separar') {
    datos.set('id_union', unionSeleccionada.id);
  } else if (accion === 'unir') {
    datos.set('id_mesa1', mesaSeleccionada.id);
    datos.set('id_mesa2', segundaMesa.id);
  } else {
    datos.set('id_mesa', mesaSeleccionada.id);
  }
  const habitacion = campoHabitacion.value.trim();
  if (accion === 'asignar' || accion === 'unir') {
    datos.set('pax', pax);
    datos.set('habitacion', habitacion);
  }

  guardando = true;
  actualizar.disabled = true;
  dialogo.querySelectorAll('button, input').forEach(boton => boton.disabled = true);
  mensajeDialogo.textContent = 'Guardando cambio…';
  let guardado = false;
  try {
    const respuesta = await fetch('procesos_php/actualizar_mesa.php', { method: 'POST', body: datos });
    await leerRespuesta(respuesta);
    guardado = true;
  } catch (error) {
    mensajeDialogo.textContent = `${error.message} Si se interrumpió la conexión, cancela y actualiza antes de repetir.`;
  } finally {
    guardando = false;
    actualizar.disabled = false;
    dialogo.querySelectorAll('button, input').forEach(boton => boton.disabled = false);
  }
  if (guardado) {
    let mensaje;
    if (accion === 'separar') mensaje = `Mesas ${numeroMesa} y ${numeroSegunda} separadas. Ambas están en limpieza.`;
    else if (accion === 'reservar') mensaje = `La mesa ${numeroMesa} quedó reservada.`;
    else if (accion === 'unir') mensaje = `Mesas ${numeroMesa} y ${numeroSegunda} unidas para ${pax} personas. Habitación ${habitacion}.`;
    else if (accion === 'asignar') mensaje = `Mesa ${numeroMesa} asignada a ${pax} persona${pax === 1 ? '' : 's'}. Habitación ${habitacion}.`;
    else if (accion === 'finalizar') mensaje = `Servicio finalizado. La mesa ${numeroMesa} está en limpieza.`;
    else mensaje = `La mesa ${numeroMesa} ya está disponible.`;
    dialogo.close();
    await cargarMesas(mensaje);
  }
}

pasoHabitacion.addEventListener('submit', evento => {
  evento.preventDefault();
  if (guardando) return;
  const habitacion = campoHabitacion.value.trim();
  campoHabitacion.setCustomValidity(/^[0-9]{1,20}$/.test(habitacion)
    ? '' : 'Escribe el número de habitación, usando de 1 a 20 dígitos.');
  if (!campoHabitacion.reportValidity()) return;
  campoHabitacion.value = habitacion;
  document.getElementById('resumen-habitacion').textContent = `Habitación ${habitacion}`;
  pasoHabitacion.hidden = true;
  pasoPax.hidden = false;
  mensajeDialogo.textContent = '';
  pasoPax.querySelector('[data-pax]').focus();
});

pasoPax.querySelectorAll('[data-pax]').forEach(boton => {
  boton.addEventListener('click', () => {
    if (guardando) return;
    guardarMesa(modoDialogo === 'unir' ? 'unir' : 'asignar', Number(boton.dataset.pax));
  });
});

campoHabitacion.addEventListener('input', () => campoHabitacion.setCustomValidity(''));
document.getElementById('volver-habitacion').addEventListener('click', () => {
  if (guardando) return;
  pasoPax.hidden = true;
  pasoHabitacion.hidden = false;
  mensajeDialogo.textContent = '';
  campoHabitacion.focus();
});

filtroPiso.addEventListener('change', () => {
  limpiarArrastre();
  const estaciones = filtroPiso.value === 'alta' ? [4, 5, 6] : [1, 2, 3];
  filtroEstacion.replaceChildren(new Option('Todas las estaciones', '0'));
  for (const numero of estaciones) filtroEstacion.add(new Option(`Estación ${numero}`, String(numero)));
  dibujarMesas();
});
filtroEstacion.addEventListener('change', () => { limpiarArrastre(); dibujarMesas(); });
actualizar.addEventListener('click', () => cargarMesas());
cargarMesas();


const cerrarSesion = document.getElementById('cerrarsesion');
cerrarSesion.addEventListener('click', async () => {
  if (guardando) {
    informar('Espera a que termine de guardarse el cambio.', true);
    return;
  }

  cerrarSesion.disabled = true;

  try {
    const respuesta = await fetch('procesos_php/cerrar_sesion.php', {
      method: 'POST',
      body: new URLSearchParams({
        csrf,
        respuesta: 'json'
      })
    });

    if (!respuesta.ok) {
      throw new Error('No se pudo cerrar la sesión. Recarga e intenta nuevamente.');
    }

    const datos = await respuesta.json();

    if (!datos.ok) {
      throw new Error('No se pudo confirmar el cierre de sesión.');
    }

    window.location.replace('login.php');

  } catch (error) {
    informar(error.message, true);
    cerrarSesion.disabled = false;
  }
});