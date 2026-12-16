/* Alertas de stock: campana con contador, aviso en pantalla y notificación del navegador. */
(function () {
  const INTERVALO_MS = 5 * 60 * 1000;
  const CLAVE_VISTAS = 'almacenatec_alertas_stock_vistas';
  const ETIQUETAS = { agotado: 'Agotado', critico: 'En mínimo', bajo: 'Por agotarse' };

  let config = null;
  let alertas = [];

  const css = `
    .stock-bell{position:relative;background:none;border:1.5px solid #E2E8F0;border-radius:8px;width:36px;height:34px;display:inline-flex;align-items:center;justify-content:center;color:#1B396A;cursor:pointer;font-size:17px}
    .stock-bell:hover{background:#F4F6F9}
    .stock-bell.has-alerts{color:#9B2247;border-color:rgba(155,34,71,.35)}
    .stock-bell.has-alerts i{animation:stockBellRing 1.6s ease-in-out 2}
    .stock-bell-count{position:absolute;top:-6px;right:-6px;background:#9B2247;color:#fff;border-radius:10px;font-size:10px;font-weight:700;min-width:18px;height:18px;padding:0 5px;display:flex;align-items:center;justify-content:center}
    .stock-panel{position:absolute;top:44px;right:0;width:330px;max-height:420px;overflow:auto;background:#fff;border:1px solid #E2E8F0;border-radius:10px;box-shadow:0 12px 32px rgba(22,26,29,.16);z-index:1060;display:none;text-align:left}
    .stock-panel.open{display:block}
    .stock-panel-head{padding:12px 14px;border-bottom:1px solid #E2E8F0;font-family:'Poppins',sans-serif;font-weight:700;font-size:13px;color:#1B396A;display:flex;justify-content:space-between;align-items:center}
    .stock-panel-item{display:block;padding:10px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#161A1D;font-size:12.5px}
    .stock-panel-item:hover{background:#F8FAFC}
    .stock-panel-item strong{display:block;font-size:13px}
    .stock-panel-item small{color:#475569}
    .stock-panel-foot{padding:10px 14px;display:flex;flex-direction:column;gap:6px;font-size:12px}
    .stock-panel-foot a,.stock-panel-foot button{color:#1B396A;font-weight:600;text-decoration:none;background:none;border:none;padding:0;text-align:left;cursor:pointer;font-size:12px}
    .stock-pill{display:inline-block;font-size:10px;font-weight:700;text-transform:uppercase;padding:2px 8px;border-radius:10px;margin-left:6px;vertical-align:middle}
    .stock-pill.agotado{background:rgba(155,34,71,.12);color:#9B2247}
    .stock-pill.critico{background:#fee2e2;color:#dc2626}
    .stock-pill.bajo{background:#fef3c7;color:#b45309}
    .stock-toast{position:fixed;right:20px;bottom:20px;width:340px;background:#fff;border-left:4px solid #9B2247;border-radius:10px;box-shadow:0 12px 32px rgba(22,26,29,.2);padding:14px 16px;z-index:1080;font-size:13px;animation:stockToastIn .3s ease}
    .stock-toast h6{font-family:'Poppins',sans-serif;font-weight:700;font-size:14px;color:#9B2247;margin:0 0 6px}
    .stock-toast ul{margin:0 0 8px;padding-left:18px;color:#161A1D}
    .stock-toast-close{position:absolute;top:8px;right:10px;background:none;border:none;font-size:18px;color:#807E82;cursor:pointer}
    .stock-toast a{font-weight:600;color:#1B396A;text-decoration:none}
    @keyframes stockBellRing{0%,100%{transform:rotate(0)}15%{transform:rotate(14deg)}30%{transform:rotate(-12deg)}45%{transform:rotate(8deg)}60%{transform:rotate(-6deg)}}
    @keyframes stockToastIn{from{transform:translateY(20px);opacity:0}to{transform:none;opacity:1}}
    @media (max-width:520px){.stock-panel{width:calc(100vw - 32px);right:-60px}.stock-toast{left:12px;right:12px;width:auto}}
  `;

  function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  function formatoCantidad(n) {
    return Number(n).toLocaleString('es-MX', { maximumFractionDigits: 2 });
  }

  function detalle(p) {
    const unidad = p.unidad_abrev || p.unidad || 'pzas';
    let texto = `Quedan ${formatoCantidad(Math.max(0, p.stock_actual))} ${unidad} · mínimo ${formatoCantidad(p.stock_minimo)}`;
    if (p.dias_restantes !== null) texto += ` · ~${p.dias_restantes} días`;
    return texto;
  }

  function crearCampana() {
    const topbar = document.querySelector('.topbar');
    if (!topbar) return null;
    const destino = topbar.lastElementChild;
    const wrap = document.createElement('div');
    wrap.style.position = 'relative';
    wrap.innerHTML = `
      <button type="button" class="stock-bell" title="Alertas de stock" aria-label="Alertas de stock">
        <i class="bi bi-bell"></i>
      </button>
      <div class="stock-panel" role="dialog" aria-label="Alertas de stock"></div>`;
    destino.insertBefore(wrap, destino.firstChild);

    const boton = wrap.querySelector('.stock-bell');
    const panel = wrap.querySelector('.stock-panel');
    boton.addEventListener('click', e => {
      e.stopPropagation();
      panel.classList.toggle('open');
    });
    document.addEventListener('click', e => {
      if (!wrap.contains(e.target)) panel.classList.remove('open');
    });
    return { boton, panel };
  }

  function pintarCampana(campana) {
    if (!campana) return;
    const { boton, panel } = campana;
    boton.querySelector('.stock-bell-count')?.remove();
    boton.classList.toggle('has-alerts', alertas.length > 0);
    if (alertas.length > 0) {
      boton.insertAdjacentHTML('beforeend', `<span class="stock-bell-count">${alertas.length}</span>`);
    }

    let html = `<div class="stock-panel-head"><span><i class="bi bi-bell me-1"></i> Alertas de stock</span><span>${alertas.length}</span></div>`;
    if (alertas.length === 0) {
      html += `<div class="stock-panel-item"><small>Todo el inventario está por encima del mínimo.</small></div>`;
    } else {
      for (const p of alertas) {
        html += `<a class="stock-panel-item" href="${config.inventarioUrl}?buscar=${encodeURIComponent(p.codigo_barras || p.descripcion)}">
          <strong>${escapeHtml(p.descripcion)}<span class="stock-pill ${p.estado}">${ETIQUETAS[p.estado]}</span></strong>
          <small>${escapeHtml(detalle(p))}</small></a>`;
      }
    }
    html += `<div class="stock-panel-foot"><a href="${config.inventarioUrl}"><i class="bi bi-clipboard-data me-1"></i> Ver inventario completo</a>`;
    if ('Notification' in window && Notification.permission === 'default') {
      html += `<button type="button" class="stock-activar-notif"><i class="bi bi-bell-fill me-1"></i> Activar notificaciones del navegador</button>`;
    }
    html += `</div>`;
    panel.innerHTML = html;

    panel.querySelector('.stock-activar-notif')?.addEventListener('click', e => {
      e.stopPropagation();
      Notification.requestPermission().then(() => {
        pintarCampana(campana);
        notificarNavegador(alertas);
      });
    });
  }

  function leerVistas() {
    try { return JSON.parse(sessionStorage.getItem(CLAVE_VISTAS)) || {}; } catch (e) { return {}; }
  }

  function nuevasAlertas() {
    const vistas = leerVistas();
    const nuevas = alertas.filter(p => vistas[p.id] !== p.estado);
    const actuales = {};
    for (const p of alertas) actuales[p.id] = p.estado;
    sessionStorage.setItem(CLAVE_VISTAS, JSON.stringify(actuales));
    return nuevas;
  }

  function mostrarAviso(nuevas) {
    document.querySelector('.stock-toast')?.remove();
    const lista = nuevas.slice(0, 4).map(p =>
      `<li><strong>${escapeHtml(p.descripcion)}</strong> — ${ETIQUETAS[p.estado].toLowerCase()} (${formatoCantidad(Math.max(0, p.stock_actual))} ${escapeHtml(p.unidad_abrev || p.unidad || 'pzas')})</li>`
    ).join('');
    const extra = nuevas.length > 4 ? `<div style="color:#475569;margin-bottom:8px">y ${nuevas.length - 4} más…</div>` : '';
    const toast = document.createElement('div');
    toast.className = 'stock-toast';
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
      <button type="button" class="stock-toast-close" aria-label="Cerrar">&times;</button>
      <h6><i class="bi bi-exclamation-triangle-fill me-1"></i> ${nuevas.length === 1 ? 'Producto por agotarse' : nuevas.length + ' productos por agotarse'}</h6>
      <ul>${lista}</ul>${extra}
      <a href="${config.inventarioUrl}">Ver inventario <i class="bi bi-arrow-right"></i></a>`;
    toast.querySelector('.stock-toast-close').addEventListener('click', () => toast.remove());
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 15000);
  }

  function notificarNavegador(nuevas) {
    if (!nuevas.length || !('Notification' in window) || Notification.permission !== 'granted') return;
    const titulo = nuevas.length === 1 ? 'Producto por agotarse' : `${nuevas.length} productos por agotarse`;
    const cuerpo = nuevas.slice(0, 3).map(p => `${p.descripcion}: ${ETIQUETAS[p.estado].toLowerCase()} (${formatoCantidad(Math.max(0, p.stock_actual))})`).join('\n');
    try {
      const n = new Notification('AlmacenaTec — ' + titulo, { body: cuerpo, tag: 'almacenatec-stock' });
      n.onclick = () => { window.focus(); location.href = config.inventarioUrl; };
    } catch (e) { /* algunos navegadores solo permiten notificaciones desde un service worker */ }
  }

  async function revisar(campana) {
    try {
      const res = await fetch(config.endpoint + '?solo_alertas=1', { credentials: 'same-origin' });
      const data = await res.json();
      if (!data.ok) return;
      const orden = { agotado: 0, critico: 1, bajo: 2 };
      alertas = (data.productos || []).sort((a, b) => orden[a.estado] - orden[b.estado]);
      pintarCampana(campana);
      const nuevas = nuevasAlertas();
      if (nuevas.length) {
        mostrarAviso(nuevas);
        notificarNavegador(nuevas);
      }
      document.dispatchEvent(new CustomEvent('alertas-stock', { detail: alertas }));
    } catch (e) {
      console.error('alertas_stock:', e);
    }
  }

  window.AlertasStock = {
    init(opciones) {
      config = opciones;
      const style = document.createElement('style');
      style.textContent = css;
      document.head.appendChild(style);
      const campana = crearCampana();
      revisar(campana);
      setInterval(() => revisar(campana), INTERVALO_MS);
    }
  };
})();
