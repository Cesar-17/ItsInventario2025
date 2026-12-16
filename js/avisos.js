/*
 * Avisos de AlmacenaTec: reemplazan los cuadros grises del navegador.
 *   alert(msg)                      → notificación en la esquina (se adivina si es éxito, error o aviso)
 *   Avisos.exito / error / atencion / info (msg, titulo?)
 *   await Avisos.confirmar(msg, { titulo, aceptar, cancelar, peligro, extra })  → true / false ('extra' si se pulsa el tercer botón)
 *   await Avisos.pedir(msg, valorInicial, { titulo, aceptar, placeholder }) → texto / null
 * Si la página se recarga o cambia justo después de un aviso, el aviso se vuelve a mostrar en la siguiente.
 */
(function () {
  if (window.Avisos) return;

  const CLAVE = 'almacenatec_avisos_pendientes';
  const TIPOS = {
    exito:    { icono: 'bi-check-circle-fill',        titulo: 'Listo',    color: '#15803d', fondo: '#dcfce7' },
    error:    { icono: 'bi-x-octagon-fill',           titulo: 'Error',    color: '#b91c1c', fondo: '#fee2e2' },
    atencion: { icono: 'bi-exclamation-triangle-fill', titulo: 'Atención', color: '#b45309', fondo: '#fef3c7' },
    info:     { icono: 'bi-info-circle-fill',         titulo: 'Aviso',    color: '#1B396A', fondo: 'rgba(27,57,106,.1)' },
    pregunta: { icono: 'bi-question-circle-fill',     titulo: '¿Confirmas?', color: '#1B396A', fondo: 'rgba(27,57,106,.1)' },
    peligro:  { icono: 'bi-trash3-fill',              titulo: '¿Seguro?', color: '#9B2247', fondo: 'rgba(155,34,71,.1)' },
  };

  const css = `
  .av-pila{position:fixed;top:18px;right:18px;z-index:20000;display:flex;flex-direction:column;gap:10px;width:min(380px,calc(100vw - 36px));pointer-events:none}
  .av-toast{pointer-events:auto;position:relative;display:flex;gap:12px;align-items:flex-start;background:#fff;border-radius:12px;padding:14px 40px 16px 14px;
    box-shadow:0 14px 38px rgba(22,26,29,.18),0 2px 6px rgba(22,26,29,.08);border-left:5px solid var(--av-color);overflow:hidden;
    font-family:'Inter',system-ui,sans-serif;animation:avEntra .28s cubic-bezier(.2,.9,.3,1.2)}
  .av-toast.sale{animation:avSale .22s ease forwards}
  .av-icono{flex:0 0 36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--av-fondo);color:var(--av-color);font-size:18px}
  .av-texto{flex:1;min-width:0}
  .av-titulo{font-family:'Poppins','Inter',sans-serif;font-weight:700;font-size:14px;color:#161A1D;margin-bottom:2px}
  .av-msg{font-size:13.5px;color:#475569;line-height:1.45;word-wrap:break-word}
  .av-cerrar{position:absolute;top:8px;right:8px;width:26px;height:26px;border:none;background:transparent;border-radius:6px;color:#94A3B8;font-size:18px;line-height:1;cursor:pointer}
  .av-cerrar:hover{background:#F1F5F9;color:#161A1D}
  .av-barra{position:absolute;left:0;bottom:0;height:3px;background:var(--av-color);opacity:.35;animation:avBarra linear forwards}
  .av-toast:hover .av-barra{animation-play-state:paused}
  .av-fondo{position:fixed;inset:0;z-index:20001;background:rgba(15,23,42,.45);backdrop-filter:blur(2px);display:flex;align-items:center;justify-content:center;padding:18px;animation:avFondo .18s ease}
  .av-dialogo{background:#fff;border-radius:16px;width:min(440px,100%);box-shadow:0 24px 60px rgba(15,23,42,.3);padding:26px 24px 20px;text-align:center;
    font-family:'Inter',system-ui,sans-serif;animation:avDialogo .24s cubic-bezier(.2,.9,.3,1.2)}
  .av-dialogo .av-icono{width:58px;height:58px;flex-basis:58px;font-size:28px;margin:0 auto 14px}
  .av-dialogo .av-titulo{font-size:18px;margin-bottom:6px}
  .av-dialogo .av-msg{font-size:14px;margin-bottom:18px}
  .av-dialogo input{width:100%;border:1.5px solid #E2E8F0;border-radius:8px;padding:9px 12px;font-size:14px;margin:-6px 0 18px;font-family:inherit}
  .av-dialogo input:focus{outline:none;border-color:#1B396A;box-shadow:0 0 0 3px rgba(27,57,106,.12)}
  .av-botones{display:flex;gap:10px;justify-content:center}
  .av-botones button{flex:1;max-width:180px;border:none;border-radius:9px;padding:10px 16px;font-size:14px;font-weight:600;cursor:pointer;font-family:inherit;transition:filter .15s,background .15s}
  .av-btn-no{background:#F1F5F9;color:#334155}.av-btn-no:hover{background:#E2E8F0}
  .av-btn-si{background:var(--av-color);color:#fff}.av-btn-si:hover{filter:brightness(.9)}
  .av-btn-extra{background:#fff;color:#9B2247;border:1.5px solid rgba(155,34,71,.35)!important}.av-btn-extra:hover{background:rgba(155,34,71,.06)}
  .av-botones.tres{flex-wrap:wrap}.av-botones.tres button{max-width:none;min-width:120px}
  .av-botones button:focus-visible{outline:3px solid rgba(27,57,106,.35);outline-offset:2px}
  @keyframes avEntra{from{opacity:0;transform:translateX(40px)}to{opacity:1;transform:none}}
  @keyframes avSale{to{opacity:0;transform:translateX(40px);height:0;margin:0;padding-top:0;padding-bottom:0}}
  @keyframes avBarra{from{width:100%}to{width:0}}
  @keyframes avFondo{from{opacity:0}to{opacity:1}}
  @keyframes avDialogo{from{opacity:0;transform:scale(.92) translateY(10px)}to{opacity:1;transform:none}}
  @media print{.av-pila,.av-fondo{display:none!important}}`;

  function prepararEstilos() {
    if (document.getElementById('av-estilos')) return;
    const s = document.createElement('style');
    s.id = 'av-estilos';
    s.textContent = css;
    (document.head || document.documentElement).appendChild(s);
  }

  function html(texto) {
    return String(texto == null ? '' : texto)
      .replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
      .replace(/\n/g, '<br>');
  }

  /** Quita el emoji del inicio y adivina el tipo por el texto. */
  function interpretar(msg) {
    let texto = String(msg == null ? '' : msg).trim();
    let tipo = 'info';
    if (/^(✅|✔|🗑|👍)/u.test(texto) || /correctamente|guardad[oa]|actualizad[oa]|eliminad[oa]|registrad[oa]|listo/i.test(texto)) tipo = 'exito';
    if (/^(⚠|❗)/u.test(texto) || /^(debe|selecciona|introduce|ingresa|escribe|marca|permite|completa|no hay|solo hay|no se puede)/i.test(texto)) tipo = 'atencion';
    if (/^(❌|⛔|🚫)/u.test(texto) || /\berror\b|no se pudo|falló|fallo|no tienes permis|no encontr/i.test(texto)) tipo = 'error';
    texto = texto.replace(/^(?:[☀-➿\u{1F300}-\u{1FAFF}️‍]+\s*)+/u, '');
    texto = texto.replace(/^(error|aviso|atención)\s*:\s*/i, m => (tipo === 'error' && /error/i.test(m)) ? '' : m);
    return { tipo, texto };
  }

  // ── Pendientes (sobreviven a una recarga inmediata) ──
  function leerPendientes() {
    try { return JSON.parse(sessionStorage.getItem(CLAVE) || '[]'); } catch (e) { return []; }
  }
  function guardarPendientes(lista) {
    try { lista.length ? sessionStorage.setItem(CLAVE, JSON.stringify(lista)) : sessionStorage.removeItem(CLAVE); } catch (e) {}
  }

  let pila = null;
  function obtenerPila() {
    if (pila && document.body.contains(pila)) return pila;
    pila = document.createElement('div');
    pila.className = 'av-pila';
    pila.setAttribute('aria-live', 'polite');
    document.body.appendChild(pila);
    return pila;
  }

  function cuandoHayaBody(fn) {
    if (document.body) fn();
    else document.addEventListener('DOMContentLoaded', fn, { once: true });
  }

  function notificar(tipo, mensaje, titulo, opciones) {
    opciones = opciones || {};
    const t = TIPOS[tipo] || TIPOS.info;
    const duracion = opciones.duracion || (tipo === 'error' ? 8000 : tipo === 'atencion' ? 6500 : 4500);
    const id = Date.now() + '-' + Math.random().toString(36).slice(2);
    // Se guarda por si la página se va enseguida (location.reload() después de alert)
    if (!opciones.restaurado) {
      const lista = leerPendientes();
      lista.push({ id, tipo, mensaje, titulo: titulo || '', hora: Date.now() });
      guardarPendientes(lista.slice(-5));
    }
    const quitarPendiente = () => guardarPendientes(leerPendientes().filter(a => a.id !== id));

    cuandoHayaBody(() => {
      prepararEstilos();
      const el = document.createElement('div');
      el.className = 'av-toast';
      el.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
      el.style.setProperty('--av-color', t.color);
      el.style.setProperty('--av-fondo', t.fondo);
      el.innerHTML = `<div class="av-icono"><i class="bi ${t.icono}"></i></div>
        <div class="av-texto"><div class="av-titulo">${html(titulo || t.titulo)}</div><div class="av-msg">${html(mensaje)}</div></div>
        <button type="button" class="av-cerrar" aria-label="Cerrar">&times;</button>
        <div class="av-barra" style="animation-duration:${duracion}ms"></div>`;
      let cerrado = false;
      const cerrar = () => {
        if (cerrado) return;
        cerrado = true;
        quitarPendiente();
        el.classList.add('sale');
        setTimeout(() => el.remove(), 230);
      };
      el.querySelector('.av-cerrar').addEventListener('click', cerrar);
      el.querySelector('.av-barra').addEventListener('animationend', cerrar);
      obtenerPila().appendChild(el);
      // Visto: si el usuario alcanzó a leerlo (1.5 s), ya no se repite tras recargar
      setTimeout(quitarPendiente, 1500);
    });
  }

  function dialogo(tipo, mensaje, opciones) {
    opciones = opciones || {};
    const t = TIPOS[tipo];
    return new Promise(resolve => {
      cuandoHayaBody(() => {
        prepararEstilos();
        const previo = document.activeElement;
        const fondo = document.createElement('div');
        fondo.className = 'av-fondo';
        const conCampo = opciones.campo;
        fondo.innerHTML = `<div class="av-dialogo" role="dialog" aria-modal="true" style="--av-color:${t.color};--av-fondo:${t.fondo}">
            <div class="av-icono"><i class="bi ${opciones.icono || t.icono}"></i></div>
            <div class="av-titulo">${html(opciones.titulo || t.titulo)}</div>
            <div class="av-msg">${html(mensaje)}</div>
            ${conCampo ? `<input type="text" class="av-campo" placeholder="${html(opciones.placeholder || '')}">` : ''}
            <div class="av-botones${opciones.extra ? ' tres' : ''}">
              <button type="button" class="av-btn-no">${html(opciones.cancelar || 'Cancelar')}</button>
              ${opciones.extra ? `<button type="button" class="av-btn-extra">${html(opciones.extra)}</button>` : ''}
              <button type="button" class="av-btn-si">${html(opciones.aceptar || 'Aceptar')}</button>
            </div></div>`;
        const campo = fondo.querySelector('.av-campo');
        if (campo) campo.value = opciones.valor == null ? '' : String(opciones.valor);
        const terminar = valor => {
          document.removeEventListener('keydown', teclas, true);
          fondo.remove();
          if (previo && previo.focus) try { previo.focus(); } catch (e) {}
          resolve(valor);
        };
        const aceptar = () => terminar(conCampo ? campo.value : true);
        const cancelar = () => terminar(conCampo ? null : false);
        const teclas = e => {
          if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cancelar(); }
          else if (e.key === 'Enter' && (conCampo ? document.activeElement === campo : true) && !e.isComposing) {
            if (document.activeElement && /av-btn-(no|extra)/.test(document.activeElement.className)) return;
            e.preventDefault(); e.stopPropagation(); aceptar();
          }
        };
        fondo.querySelector('.av-btn-si').addEventListener('click', aceptar);
        fondo.querySelector('.av-btn-no').addEventListener('click', cancelar);
        const extra = fondo.querySelector('.av-btn-extra');
        if (extra) extra.addEventListener('click', () => terminar('extra'));
        fondo.addEventListener('mousedown', e => { if (e.target === fondo) cancelar(); });
        document.addEventListener('keydown', teclas, true);
        document.body.appendChild(fondo);
        setTimeout(() => {
          if (campo) { campo.focus(); campo.select(); }
          else fondo.querySelector(tipo === 'peligro' ? '.av-btn-no' : '.av-btn-si').focus();
        }, 30);
      });
    });
  }

  window.Avisos = {
    exito:    (m, titulo, o) => notificar('exito', m, titulo, o),
    error:    (m, titulo, o) => notificar('error', m, titulo, o),
    atencion: (m, titulo, o) => notificar('atencion', m, titulo, o),
    info:     (m, titulo, o) => notificar('info', m, titulo, o),
    /** Igual que alert(): adivina el tipo por el texto. */
    mostrar(m) { const r = interpretar(m); notificar(r.tipo, r.texto); },
    /** Ventana Sí/No. Con { peligro: true } usa rojo y enfoca "Cancelar". */
    confirmar(mensaje, opciones) {
      opciones = opciones || {};
      const r = interpretar(mensaje);
      return dialogo(opciones.peligro ? 'peligro' : 'pregunta', r.texto, opciones);
    },
    /** Ventana con un campo de texto. Devuelve el texto o null si se cancela. */
    pedir(mensaje, valor, opciones) {
      return dialogo('pregunta', mensaje, Object.assign({ campo: true, valor, icono: 'bi-pencil-square', titulo: 'Escribe el dato' }, opciones || {}));
    },
  };

  // Todos los alert() de la aplicación pasan a ser notificaciones
  window.alert = function (m) { window.Avisos.mostrar(m); };

  // Los que quedaron pendientes de la página anterior (aviso justo antes de recargar)
  const pendientes = leerPendientes().filter(a => Date.now() - a.hora < 15000);
  guardarPendientes([]);
  pendientes.forEach(a => notificar(a.tipo, a.mensaje, a.titulo, { restaurado: true }));

  // ── Aviso que dejó un formulario al regresar (includes/formulario.php) ──────────────
  // Muestra el mensaje y vuelve a llenar los campos con lo que el usuario ya había capturado.
  function campoDeFormulario(el) {
    return el && /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName) && el.type !== 'file' && el.type !== 'password';
  }

  /** Convierte { detalle: ['a','b'], x: '1', g: { k: 'v' } } en pares [nombre, valor[] ]. */
  function aplanar(datos) {
    const salida = [];
    (function rec(valor, nombre) {
      if (Array.isArray(valor) && valor.every(v => v === null || typeof v !== 'object')) {
        salida.push([nombre + '[]', valor.map(String)]);
        valor.forEach((v, i) => salida.push([nombre + '[' + i + ']', [String(v)]]));
      } else if (valor && typeof valor === 'object') {
        Object.keys(valor).forEach(k => rec(valor[k], nombre + '[' + k + ']'));
      } else {
        salida.push([nombre, [valor === null || valor === undefined ? '' : String(valor)]]);
      }
    })(datos, '');
    // el primer nivel no lleva corchetes: "[folio]" → "folio", "[detalle][0]" → "detalle[0]"
    return salida.map(([n, v]) => [n.replace(/^\[([^\]]*)\]/, '$1'), v]);
  }

  function avisarCambio(el) {
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function ponerValor(el, valor) {
    if (el.type === 'checkbox' || el.type === 'radio') {
      const marcar = el.value === valor || (el.value === 'on' && valor === 'on');
      if (el.checked !== marcar) { el.checked = marcar; avisarCambio(el); }
      return true;
    }
    if (el.tagName === 'SELECT' && el.multiple) return false;
    if (el.value === valor) return true;
    el.value = valor;
    if (el.tagName === 'SELECT' && el.value !== valor) return false;   // la opción aún no existe
    avisarCambio(el);
    return true;
  }

  function restaurarFormulario(datos) {
    if (!datos || typeof datos !== 'object' || !Object.keys(datos).length) return;
    // Filas dinámicas (detalles): la página puede reconstruirlas ella misma
    if (typeof window.restaurarFilas === 'function') {
      try { window.restaurarFilas(datos); } catch (e) { console.error(e); }
    }
    const pares = aplanar(datos);
    const presentes = new Set(pares.map(p => p[0]));
    const pendientes = [];

    // El formulario al que pertenecen los datos: el que tiene más campos con esos nombres
    let formulario = null, mejor = 0;
    document.querySelectorAll('form').forEach(f => {
      let n = 0;
      Array.from(f.elements).forEach(el => { if (presentes.has(el.name)) n++; });
      if (n > mejor) { mejor = n; formulario = f; }
    });
    const ambito = formulario || document;
    const buscar = nombre => Array.from(ambito.querySelectorAll('[name]')).filter(el => el.name === nombre && campoDeFormulario(el));

    pares.forEach(([nombre, valores]) => {
      let campos = buscar(nombre);
      if (!campos.length) return;
      const esLista = nombre.endsWith('[]');
      if (esLista && !campos.some(c => c.type === 'checkbox')) {
        // Faltan renglones: se agregan con la función de la página si la hay (p. ej. addDetalle)
        let intentos = 0;
        while (campos.length < valores.length && typeof window.addDetalle === 'function' && intentos++ < 200) {
          try { window.addDetalle(); } catch (e) { break; }
          const nuevos = buscar(nombre);
          if (nuevos.length === campos.length) break;
          campos = nuevos;
        }
        campos.forEach((c, i) => { if (i < valores.length && !ponerValor(c, valores[i])) pendientes.push([c, valores[i]]); });
        return;
      }
      if (campos[0].type === 'radio') {
        campos.forEach(c => ponerValor(c, valores[0]));
      } else if (campos[0].type === 'checkbox') {
        campos.forEach(c => ponerValor(c, valores.includes(c.value) || (valores[0] === 'on' && c.value === 'on') ? c.value : '\u0000'));
      } else if (campos[0].tagName === 'SELECT' && campos[0].multiple) {
        Array.from(campos[0].options).forEach(o => { o.selected = valores.includes(o.value); });
        avisarCambio(campos[0]);
      } else if (!ponerValor(campos[0], valores[0])) {
        pendientes.push([campos[0], valores[0]]);
      }
    });

    // Casillas que el usuario había dejado sin marcar (no llegan en el envío)
    if (formulario) {
      Array.from(formulario.elements).forEach(el => {
        if (el.type === 'checkbox' && el.name && !presentes.has(el.name) && !el.disabled && el.checked) {
          el.checked = false; avisarCambio(el);
        }
      });
    }

    // Listas que se llenan después (p. ej. jefes según el departamento): otro intento
    if (pendientes.length) {
      [300, 1200].forEach(ms => setTimeout(() => {
        pendientes.forEach(([c, v]) => { if (c.value !== v) ponerValor(c, v); });
      }, ms));
    }
  }

  const avisoFormulario = window.AVISO_FORMULARIO;
  if (avisoFormulario && avisoFormulario.mensaje !== undefined) {
    delete window.AVISO_FORMULARIO;
    const listo = () => setTimeout(() => {
      // Los datos solo se vuelven a poner en la misma pantalla del formulario
      const mismaPantalla = !avisoFormulario.ruta || avisoFormulario.ruta === location.pathname;
      if (mismaPantalla) { try { restaurarFormulario(avisoFormulario.datos); } catch (e) { console.error(e); } }
      if (avisoFormulario.mensaje) {
        const tipo = TIPOS[avisoFormulario.tipo] ? avisoFormulario.tipo : 'info';
        notificar(tipo, avisoFormulario.mensaje, tipo === 'error' ? 'No se pudo guardar' : undefined,
                  tipo === 'error' ? { duracion: 12000 } : undefined);
      }
    }, 0);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', listo, { once: true });
    else listo();
  }
})();
