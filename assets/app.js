// =====================================================
// E-Commerce Frontend App
// assets/app.js
//
// Patrones: Module Pattern (CartStore), Observer
// Gestión de estado del carrito con sessionStorage
// SEGURIDAD: esc() previene XSS al insertar en DOM
// =====================================================

'use strict';

// ── Prevenir XSS ─────────────────────────────────────
const esc = t => String(t)
  .replace(/&/g,'&amp;').replace(/</g,'&lt;')
  .replace(/>/g,'&gt;').replace(/"/g,'&quot;');

// ── Patrón Module: CartStore ─────────────────────────
// Encapsula el estado del carrito con acceso controlado
const CartStore = (() => {

  const KEY = 'ecommerce_cart';
  let items  = JSON.parse(sessionStorage.getItem(KEY) || '[]');

  const save    = ()  => sessionStorage.setItem(KEY, JSON.stringify(items));
  const count   = ()  => items.reduce((acc, i) => acc + i.cantidad, 0);
  const total   = ()  => items.reduce((acc, i) => acc + i.precio * i.cantidad, 0);

  // Observer: notifica cambios
  const listeners = [];
  const notify    = () => listeners.forEach(fn => fn(count()));

  return {
    subscribe: (fn) => listeners.push(fn),

    getItems: () => [...items],

    add(producto, cantidad = 1) {
      const existing = items.find(i => i.id === producto.id);
      if (existing) {
        existing.cantidad += cantidad;
      } else {
        items.push({ ...producto, cantidad });
      }
      save();
      notify();
    },

    updateQty(id, cantidad) {
      if (cantidad <= 0) {
        this.remove(id);
        return;
      }
      const item = items.find(i => i.id === id);
      if (item) { item.cantidad = cantidad; save(); notify(); }
    },

    remove(id) {
      items = items.filter(i => i.id !== id);
      save();
      notify();
    },

    clear() {
      items = [];
      save();
      notify();
    },

    getTotal: () => total(),
    getCount: () => count(),
  };
})();

// ── Actualizar badge del carrito ─────────────────────
function updateCartBadge(count) {
  document.querySelectorAll('.cart-count').forEach(el => {
    el.textContent = count;
  });
}

CartStore.subscribe(updateCartBadge);
updateCartBadge(CartStore.getCount());

// ── Toast de notificación ────────────────────────────
function toast(msg, duration = 2800) {
  const t = document.createElement('div');
  t.className   = 'toast';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), duration);
}

// ════════════════════════════════════════════════════
// CATÁLOGO (index.html)
// ════════════════════════════════════════════════════

const CATEGORIAS = { 1:'Electrónica', 2:'Ropa', 3:'Hogar' };

/**
 * Renderiza la tarjeta de un producto.
 * Sanitiza todos los datos antes de insertarlos en el DOM.
 *
 * @param {Object} p Datos del producto
 * @returns {HTMLElement}
 */
function renderCard(p) {
  const card = document.createElement('article');
  card.className = 'product-card' + (p.tiene_stock ? '' : ' sin-stock');

  card.innerHTML = `
    <img class="card-img"
         src="${esc(p.imagen_url)}"
         alt="${esc(p.nombre)}"
         loading="lazy"
         onerror="this.src='img/placeholder.jpg'">
    <div class="card-body">
      <div class="card-cat">${esc(CATEGORIAS[p.categoria_id] || 'Producto')}</div>
      <h2 class="card-name">${esc(p.nombre)}</h2>
      <p  class="card-desc">${esc(p.descripcion)}</p>
      <div class="card-footer">
        <div class="card-price">
          $${parseFloat(p.precio).toFixed(2)}
          <small>MXN</small>
        </div>
        <button class="btn-add" data-id="${p.id}" ${p.tiene_stock ? '' : 'disabled'}>
          ${p.tiene_stock ? '+ Agregar' : 'Agotado'}
        </button>
      </div>
    </div>`;

  card.querySelector('.btn-add')?.addEventListener('click', (e) => {
    e.stopPropagation();
    CartStore.add(p);
    toast(`"${p.nombre}" agregado al carrito ✓`);
  });

  return card;
}

/**
 * Carga y renderiza productos desde la API.
 *
 * @param {string} busqueda   Texto de búsqueda
 * @param {string} categoriaId ID de categoría o ''
 */
async function cargarProductos(busqueda = '', categoriaId = '') {
  const grid = document.getElementById('productos-grid');
  if (!grid) return;

  grid.innerHTML = `
    <div class="state-msg">
      <div class="icon">⏳</div>
      <p>Cargando productos...</p>
    </div>`;

  try {
    const params = new URLSearchParams();
    if (busqueda)    params.set('q',   busqueda);
    if (categoriaId) params.set('cat', categoriaId);

    const res  = await fetch(`api/productos.php?${params}`);
    const data = await res.json();

    grid.innerHTML = '';

    if (!data.productos?.length) {
      grid.innerHTML = `
        <div class="state-msg">
          <div class="icon">🔍</div>
          <p>No se encontraron productos.</p>
        </div>`;
      return;
    }

    data.productos.forEach(p => grid.appendChild(renderCard(p)));

  } catch (e) {
    grid.innerHTML = `
      <div class="state-msg">
        <div class="icon">⚠️</div>
        <p>Error cargando productos. Verifica tu conexión.</p>
      </div>`;
    console.error('Error al cargar productos:', e);
  }
}

// ── Inicializar catálogo ─────────────────────────────
if (document.getElementById('productos-grid')) {
  cargarProductos();

  // Búsqueda con debounce (espera 400ms después de dejar de escribir)
  let debounce;
  document.getElementById('buscador')?.addEventListener('input', e => {
    clearTimeout(debounce);
    const cat = document.querySelector('.filter-btn.active')?.dataset.cat || '';
    debounce = setTimeout(() => cargarProductos(e.target.value, cat), 400);
  });

  // Filtros de categoría
  document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const busqueda = document.getElementById('buscador')?.value || '';
      cargarProductos(busqueda, btn.dataset.cat || '');
    });
  });
}

// ════════════════════════════════════════════════════
// CARRITO (cart.html)
// ════════════════════════════════════════════════════

/**
 * Renderiza la lista de items del carrito.
 */
function renderCart() {
  const container = document.getElementById('cart-items');
  const emptyMsg  = document.getElementById('cart-empty');
  const summaryEl = document.getElementById('order-summary');
  if (!container) return;

  const items = CartStore.getItems();

  if (!items.length) {
    container.innerHTML  = '';
    if (emptyMsg)  emptyMsg.style.display  = 'block';
    if (summaryEl) summaryEl.style.display = 'none';
    return;
  }

  if (emptyMsg)  emptyMsg.style.display  = 'none';
  if (summaryEl) summaryEl.style.display = 'block';

  // Renderizar items
  container.innerHTML = items.map(item => `
    <div class="cart-item" data-id="${item.id}">
      <img class="item-img"
           src="${esc(item.imagen_url)}"
           alt="${esc(item.nombre)}"
           onerror="this.src='img/placeholder.jpg'">
      <div class="item-info">
        <div class="item-name">${esc(item.nombre)}</div>
        <div class="item-price">$${parseFloat(item.precio).toFixed(2)} MXN c/u</div>
        <div class="item-qty">
          <button class="qty-btn" data-action="dec" data-id="${item.id}">−</button>
          <span class="qty-val">${item.cantidad}</span>
          <button class="qty-btn" data-action="inc" data-id="${item.id}">+</button>
        </div>
      </div>
      <div class="item-total">$${(item.precio * item.cantidad).toFixed(2)}</div>
      <button class="item-remove" data-id="${item.id}" title="Eliminar">✕</button>
    </div>`
  ).join('');

  // Event listeners de cantidad y eliminar
  container.querySelectorAll('.qty-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const id   = parseInt(btn.dataset.id);
      const item = CartStore.getItems().find(i => i.id === id);
      if (!item) return;
      const delta = btn.dataset.action === 'inc' ? 1 : -1;
      CartStore.updateQty(id, item.cantidad + delta);
      renderCart();
      updateSummary();
    });
  });

  container.querySelectorAll('.item-remove').forEach(btn => {
    btn.addEventListener('click', () => {
      CartStore.remove(parseInt(btn.dataset.id));
      renderCart();
      updateSummary();
    });
  });

  updateSummary();
}

/**
 * Actualiza el resumen de orden (subtotal, total).
 */
function updateSummary() {
  const items    = CartStore.getItems();
  const subtotal = CartStore.getTotal();
  const envio    = subtotal > 0 ? 0 : 0;   // Envío gratis demo

  const el = (id) => document.getElementById(id);
  if (el('summary-items'))    el('summary-items').textContent    = items.reduce((s,i)=>s+i.cantidad,0) + ' producto(s)';
  if (el('summary-subtotal')) el('summary-subtotal').textContent = '$' + subtotal.toFixed(2) + ' MXN';
  if (el('summary-envio'))    el('summary-envio').textContent    = envio === 0 ? 'Gratis' : '$' + envio.toFixed(2);
  if (el('summary-total'))    el('summary-total').textContent    = '$' + (subtotal + envio).toFixed(2) + ' MXN';
}

// ── Inicializar carrito ──────────────────────────────
if (document.getElementById('cart-items')) {
  renderCart();

  // Toggle métodos de pago
  document.querySelectorAll('.pay-method').forEach(pm => {
    pm.addEventListener('click', () => {
      document.querySelectorAll('.pay-method').forEach(p => p.classList.remove('selected'));
      pm.classList.add('selected');
      pm.querySelector('input').checked = true;

      const metodo = pm.querySelector('input').value;
      document.getElementById('card-fields').style.display    = metodo === 'tarjeta' ? 'block' : 'none';
      document.getElementById('transfer-info').style.display  = metodo === 'transferencia' ? 'block' : 'none';
    });
  });
}

// ── Enviar checkout ──────────────────────────────────
document.getElementById('btn-checkout')?.addEventListener('click', async () => {
  const btn    = document.getElementById('btn-checkout');
  const items  = CartStore.getItems();

  if (!items.length) {
    toast('Tu carrito está vacío.'); return;
  }

  // Recoger datos del formulario
  const nombre = document.getElementById('nombre')?.value.trim();
  const email  = document.getElementById('email')?.value.trim();
  const metodo = document.querySelector('.pay-method.selected input')?.value || 'tarjeta';

  if (!nombre || !email) {
    toast('Completa tus datos de contacto.'); return;
  }

  // Datos específicos del método de pago
  const datosPago = {};
  if (metodo === 'tarjeta') {
    datosPago.numero = document.getElementById('card-num')?.value.trim();
    datosPago.nombre = document.getElementById('card-name')?.value.trim();
    datosPago.expiry = document.getElementById('card-exp')?.value.trim();
    datosPago.cvv    = document.getElementById('card-cvv')?.value.trim();

    if (!datosPago.numero || !datosPago.nombre) {
      toast('Completa los datos de tu tarjeta.'); return;
    }
  }

  // Estado de carga
  btn.classList.add('loading');
  btn.disabled = true;
  document.getElementById('checkout-result').style.display = 'none';

  const payload = {
    cliente:     { nombre, email },
    items:       items.map(i => ({ producto_id: i.id, cantidad: i.cantidad })),
    metodo_pago: metodo,
    datos_pago:  datosPago,
  };

  try {
    const res  = await fetch('api/checkout.php', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify(payload),
    });
    const data = await res.json();

    const panel = document.getElementById('checkout-result');
    panel.style.display = 'block';

    if (data.ok) {
      panel.className = 'result result-ok';
      panel.innerHTML = `
        <div class="result-title">✓ ¡Orden confirmada!</div>
        <div class="result-detail">
          <strong>Orden #${esc(String(data.orden_id))}</strong> · ${esc(data.total_fmt)}<br>
          ${esc(data.mensaje)}
          <div class="result-ref">${esc(data.referencia)}</div>
        </div>`;
      CartStore.clear();
      renderCart();
    } else {
      panel.className = 'result result-error';
      panel.innerHTML = `
        <div class="result-title">✕ Error al procesar</div>
        <div class="result-detail">${esc(data.error || 'Error desconocido.')}</div>`;
    }

  } catch (e) {
    const panel = document.getElementById('checkout-result');
    panel.style.display = 'block';
    panel.className     = 'result result-error';
    panel.innerHTML     = `<div class="result-title">✕ Error de conexión</div><div class="result-detail">${esc(e.message)}</div>`;
  } finally {
    btn.classList.remove('loading');
    btn.disabled = false;
  }
});
