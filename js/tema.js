/* Aplica la apariencia elegida por el admin: colores, tipos de letra y nombres de columnas.
   Los colores originales están escritos directamente en el CSS y en estilos en línea,
   así que se reemplazan donde aparezcan (reglas CSS, atributos style y nodos nuevos). */
(function () {
  const T = window.TEMA_APARIENCIA;
  if (!T) return;

  const hexARgb = h => [1, 3, 5].map(i => parseInt(h.substr(i, 2), 16));
  const rgbAHex = c => '#' + c.map(v => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('').toUpperCase();
  const mezclar = (a, b, t) => a.map((v, i) => v + (b[i] - v) * t);

  // Colores originales -> nuevos (incluye tonos derivados que también se usan en el sistema)
  const pares = [];
  for (const k of Object.keys(T.originales)) pares.push([T.originales[k], T.colores[k]]);
  const p1 = hexARgb(T.colores.primario), a1 = hexARgb(T.colores.acento);
  if (T.colores.primario !== T.originales.primario) {
    pares.push(['#274D8C', rgbAHex(mezclar(p1, [255, 255, 255], 0.15))]); // principal claro
    pares.push(['#040F28', rgbAHex(mezclar(p1, [0, 0, 0], 0.75))]);       // degradado del inicio de sesión
  }
  if (T.colores.acento !== T.originales.acento) {
    pares.push(['#611232', rgbAHex(mezclar(a1, [0, 0, 0], 0.35))]);       // guinda oscuro
  }

  const porHex = {}, porRgb = {};
  for (const [o, n] of pares) {
    if (o.toUpperCase() === n.toUpperCase()) continue;
    porHex[o.toUpperCase()] = n;
    porRgb[hexARgb(o).join(',')] = hexARgb(n).join(', ');
  }

  const fuentes = {};
  for (const k of Object.keys(T.fuentesOriginales)) {
    if (T.fuentes[k] !== T.fuentesOriginales[k]) fuentes[T.fuentesOriginales[k].toLowerCase()] = T.fuentes[k];
  }

  const hayColores = Object.keys(porHex).length > 0;
  const hayFuentes = Object.keys(fuentes).length > 0;

  // Un solo paso por texto, para que un color nuevo no se vuelva a reemplazar
  const reColor = /#([0-9a-fA-F]{6})\b|rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/g;
  const reFuente = /(["']?)\b(Inter|Poppins)\b\1/g;

  function transformar(texto) {
    if (!texto) return texto;
    let r = texto;
    if (hayColores) {
      r = r.replace(reColor, (m, hex, R, G, B) => {
        if (hex) return porHex['#' + hex.toUpperCase()] || m;
        const n = porRgb[`${R},${G},${B}`];
        return n ? m.replace(/\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}/, '(' + n) : m;
      });
    }
    if (hayFuentes) {
      r = r.replace(reFuente, (m, q, nombre) => {
        const n = fuentes[nombre.toLowerCase()];
        return n ? `"${n}"` : m;
      });
    }
    return r;
  }

  // ── Hojas de estilo (las propias del sistema; Bootstrap y CDNs se omiten) ──
  const hojasHechas = new WeakSet();
  function procesarReglas(reglas) {
    for (const regla of reglas) {
      if (regla.cssRules && regla.cssRules.length) procesarReglas(regla.cssRules);
      if (regla.style) {
        const antes = regla.style.cssText;
        const despues = transformar(antes);
        if (despues !== antes) regla.style.cssText = despues;
      }
    }
  }
  function procesarHojas() {
    if (!hayColores && !hayFuentes) return;
    for (const hoja of document.styleSheets) {
      if (hojasHechas.has(hoja)) continue;
      if (hoja.ownerNode && hoja.ownerNode.hasAttribute && hoja.ownerNode.hasAttribute('data-tema-ignorar')) continue;
      const href = hoja.href || '';
      if (/bootstrap(-grid)?\.min\.css|bootstrap-icons|fonts\.googleapis/i.test(href)) { hojasHechas.add(hoja); continue; }
      let reglas;
      try { reglas = hoja.cssRules; } catch (e) { hojasHechas.add(hoja); continue; } // otro dominio
      if (!reglas) continue;
      hojasHechas.add(hoja);
      procesarReglas(reglas);
    }
  }

  // ── Estilos en línea ──
  const escritos = new WeakMap();
  function procesarElemento(el) {
    if (!hayColores && !hayFuentes) return;
    const s = el.getAttribute && el.getAttribute('style');
    if (!s || escritos.get(el) === s) return;
    if (el.closest && el.closest('[data-tema-ignorar]')) return;
    const n = transformar(s);
    escritos.set(el, n);
    if (n !== s) el.setAttribute('style', n);
  }

  // ── Nombres de columnas ──
  const columnas = T.columnas || {};
  const hayColumnas = Object.keys(columnas).length > 0;
  function textoTh(th) { return (th.textContent || '').replace(/\s+/g, ' ').trim(); }
  function procesarTh(th) {
    if (!hayColumnas || th.dataset.temaOriginal || th.closest('[data-tema-ignorar]')) return;
    const original = textoTh(th);
    const nuevo = columnas[original];
    if (!nuevo) return;
    th.dataset.temaOriginal = original;
    let puesto = false;
    for (const nodo of [...th.childNodes]) {
      if (nodo.nodeType === Node.TEXT_NODE && nodo.textContent.trim()) {
        if (!puesto) { nodo.textContent = (nodo.previousSibling ? ' ' : '') + nuevo; puesto = true; }
        else nodo.remove();
      }
    }
    if (!puesto) th.appendChild(document.createTextNode(' ' + nuevo));
  }

  function procesarArbol(raiz) {
    if (raiz.nodeType !== 1) return;
    procesarElemento(raiz);
    raiz.querySelectorAll('[style]').forEach(procesarElemento);
    if (raiz.tagName === 'STYLE') procesarHojas();
    if (raiz.tagName === 'TH') procesarTh(raiz);
    raiz.querySelectorAll('thead th, th').forEach(procesarTh);
  }

  function mostrar() {
    const o = document.getElementById('tema-ocultar');
    if (o) o.remove();
  }

  // ── Enlace "Apariencia" en el menú del admin ──
  function enlaceAdmin() {
    // El menú único (includes/menu.php) ya trae Apariencia: solo se agrega si falta
    if (!T.admin || document.querySelector('a[data-tema-enlace], a.sidebar-link[href*="apariencia.php"]')) return;
    const usuarios = document.querySelector('a.sidebar-link[href*="main_usuarios.php"]');
    if (!usuarios) return;
    const a = document.createElement('a');
    a.href = T.base + 'usuarios/apariencia.php';
    a.className = 'sidebar-link' + (location.pathname.endsWith('/usuarios/apariencia.php') ? ' active' : '');
    a.dataset.temaEnlace = '1';
    a.innerHTML = '<i class="bi bi-palette"></i> Apariencia';
    usuarios.after(a);
  }

  procesarHojas(); // las hojas del <head> ya están cargadas cuando corre este script

  document.addEventListener('DOMContentLoaded', () => {
    procesarHojas();
    procesarArbol(document.body);
    enlaceAdmin();
    mostrar();
    new MutationObserver(cambios => {
      for (const c of cambios) {
        if (c.type === 'attributes') procesarElemento(c.target);
        else c.addedNodes.forEach(procesarArbol);
      }
    }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] });
  });
  window.addEventListener('load', () => { procesarHojas(); mostrar(); });
  setTimeout(mostrar, 2500); // por si algo falla, nunca dejar la página oculta
})();
