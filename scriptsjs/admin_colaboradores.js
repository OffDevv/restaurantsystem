// La confirmación solo es necesaria para eliminar permanentemente.
document.querySelectorAll('.acciones-colaborador').forEach(formulario => {
  formulario.addEventListener('submit', evento => {
    const confirmacion = formulario.querySelector('[name="confirmar_eliminacion"]');
    confirmacion.value = '0';
    if (evento.submitter?.value !== 'eliminar') return;

    const nombre = formulario.dataset.nombre;
    const aceptar = window.confirm(
      `¿Realmente quieres eliminar permanentemente a "${nombre}"?\n\n` +
      'Esta acción no se puede deshacer. La cuenta será eliminada; los registros de mesas y uniones se conservarán sin esta cuenta asociada.'
    );
    if (!aceptar) {
      evento.preventDefault();
      return;
    }
    confirmacion.value = '1';
  });
});
