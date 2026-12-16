/* Borrado de registros (solo admin): consulta qué se borrará, pide confirmación y elimina. */
(function () {
  const NOMBRES = {
    activo: 'el activo', salida: 'la salida', requisicion: 'la requisición', orden: 'la orden de compra',
    factura: 'la factura', compra: 'la compra', producto: 'el producto'
  };

  function url() {
    const s = document.querySelector('script[src*="eliminar_registro.js"]');
    return s ? s.src.replace(/js\/eliminar_registro\.js.*$/, 'handlers/eliminar_registro.php') : '../handlers/eliminar_registro.php';
  }

  async function enviar(tipo, id, confirmar) {
    const body = new URLSearchParams({ tipo, id });
    if (confirmar) body.append('confirmar', '1');
    const res = await fetch(url(), { method: 'POST', body, credentials: 'same-origin' });
    const texto = await res.text();
    try { return JSON.parse(texto); } catch (e) { return { ok: false, error: 'Respuesta inesperada del servidor.' }; }
  }

  const estilo = document.createElement('style');
  estilo.textContent = `
    .btn-eliminar-admin{display:inline-flex;align-items:center;justify-content:center;gap:4px;padding:4px 10px;border-radius:6px;
      font-size:12px;font-weight:600;border:none;cursor:pointer;background:rgba(155,34,71,.08);color:#9B2247;transition:all .2s}
    .btn-eliminar-admin:hover{background:#9B2247;color:#fff}`;
  document.head.appendChild(estilo);

  /** HTML del botón. alTerminar es el nombre de una función global que recarga la tabla. */
  window.botonEliminar = function (tipo, id, etiqueta, alTerminar) {
    const limpio = String(etiqueta ?? '').replace(/['"\\<>&`]/g, '');
    const cb = alTerminar ? `, ${alTerminar}` : '';
    return `<button type="button" class="btn-eliminar-admin" title="Eliminar (solo administrador)" onclick="event.stopPropagation(); eliminarRegistro('${tipo}', ${Number(id)}, '${limpio}'${cb})"><i class="bi bi-trash"></i></button>`;
  };

  /**
   * eliminarRegistro('orden', 12, 'OC-0012', () => recargar())
   */
  window.eliminarRegistro = async function (tipo, id, etiqueta, alTerminar) {
    const previa = await enviar(tipo, id, false);
    if (!previa.ok) { alert('❌ ' + previa.error); return; }

    const lineas = Object.entries(previa.resumen).map(([que, n]) => `   • ${que}: ${n}`).join('\n');
    const msg = `⚠️ ¿Eliminar definitivamente ${NOMBRES[tipo] || 'el registro'}${etiqueta ? ' "' + etiqueta + '"' : ''}?\n\n` +
      `Se afectará lo siguiente:\n${lineas}\n\nEsta acción no se puede deshacer.`;
    const pregunta = window.Avisos
      ? await Avisos.confirmar(msg, { peligro: true, titulo: 'Eliminar definitivamente', aceptar: 'Sí, eliminar' })
      : confirm(msg);
    if (!pregunta) return;

    const r = await enviar(tipo, id, true);
    if (!r.ok) { alert('❌ ' + r.error); return; }
    if (typeof alTerminar === 'function') alTerminar(r);
    else location.reload();
  };
})();
