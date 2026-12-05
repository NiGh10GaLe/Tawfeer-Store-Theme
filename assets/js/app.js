(function () {
  'use strict';

  if (typeof tawfeerData === 'undefined') return;

  const money = (n) => Number(n || 0).toFixed(2) + ' ' + tawfeerData.currency;
  const state = { cart: null, searchTimer: null };

  function icon(name, className) {
    const cls = className ? 'tf-icon ' + className : 'tf-icon';
    return '<i data-lucide="' + name + '" class="' + cls + '" aria-hidden="true"></i>';
  }

  function refreshIcons(root) {
    if (typeof lucide === 'undefined' || typeof lucide.createIcons !== 'function') return;
    lucide.createIcons({
      attrs: { 'stroke-width': 2 },
      root: root || document,
    });
  }

  async function api(action, payload = {}, method = 'POST') {
    const body = new FormData();
    body.append('action', action);
    body.append('nonce', tawfeerData.nonce);
    Object.keys(payload).forEach((k) => body.append(k, payload[k]));

    const opts = { method, credentials: 'same-origin' };
    let url = tawfeerData.ajaxUrl;
    if (method === 'GET') {
      const q = new URLSearchParams({ action, nonce: tawfeerData.nonce, ...payload });
      url += '?' + q.toString();
      const res = await fetch(url, { credentials: 'same-origin' });
      return res.json();
    }
    opts.body = body;
    const res = await fetch(url, opts);
    return res.json();
  }

  function openCart() {
    const drawer = document.getElementById('tf-cart-drawer');
    if (!drawer) return;
    drawer.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');
  }

  function closeCart() {
    const drawer = document.getElementById('tf-cart-drawer');
    if (!drawer) return;
    drawer.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
  }

  function syncQtyUI() {
    const map = {};
    (state.cart?.items || []).forEach((item) => { map[item.id] = item.qty; });

    document.querySelectorAll('[data-qty-wrap]').forEach((wrap) => {
      const id = Number(wrap.getAttribute('data-product-id'));
      const qty = map[id] || 0;
      const add = wrap.querySelector('[data-add]');
      const controls = wrap.querySelector('.tf-qty__controls');
      const label = wrap.querySelector('[data-qty]');
      if (!add || !controls) return;
      if (qty > 0) {
        add.hidden = true;
        controls.hidden = false;
        if (label) label.textContent = String(qty);
      } else {
        add.hidden = false;
        controls.hidden = true;
      }
    });
  }

  function renderCart() {
    const cart = state.cart || { items: [], count: 0, subtotal: 0, shipping: 0, total: 0 };
    const badge = document.getElementById('tf-cart-badge');
    const itemsEl = document.getElementById('tf-cart-items');
    const subtotal = document.getElementById('tf-cart-subtotal');
    const shipping = document.getElementById('tf-cart-shipping');
    const total = document.getElementById('tf-cart-total');
    const mobile = document.getElementById('tf-mobile-cart');
    const mobileCount = document.getElementById('tf-mobile-count');
    const mobileTotal = document.getElementById('tf-mobile-total');

    if (badge) badge.textContent = String(cart.count || 0);
    if (subtotal) subtotal.textContent = money(cart.subtotal);
    if (shipping) shipping.textContent = money(cart.shipping);
    if (total) total.textContent = money(cart.total);

    if (mobile) {
      if (cart.count > 0) {
        mobile.hidden = false;
        if (mobileCount) mobileCount.textContent = cart.count + ' ' + tawfeerData.i18n.items;
        if (mobileTotal) mobileTotal.textContent = money(cart.total);
      } else {
        mobile.hidden = true;
      }
    }

    if (itemsEl) {
      if (!cart.items.length) {
        itemsEl.innerHTML = '<div class="tf-empty">' + icon('shopping-basket', 'tf-empty__icon') + '<p class="tf-muted">' + tawfeerData.i18n.emptyCart + '</p></div>';
      } else {
        itemsEl.innerHTML = cart.items.map((item) => `
          <div class="tf-cart-line" data-product-id="${item.id}">
            ${item.thumb_html || (item.thumb ? '<img src="' + item.thumb + '" alt="" loading="lazy" decoding="async">' : '')}
            <div>
              <strong>${item.name}</strong>
              <div>${money(item.price)}${item.unit ? ' / ' + item.unit : ''}</div>
              <div class="tf-qty__controls" style="margin-top:8px;max-width:140px;">
                <button type="button" data-cart-dec aria-label="تقليل">${icon('minus')}</button>
                <span>${item.qty}</span>
                <button type="button" data-cart-inc aria-label="زيادة">${icon('plus')}</button>
              </div>
            </div>
            <strong>${money(item.line)}</strong>
          </div>
        `).join('');
      }
    }

    const coItems = document.getElementById('tf-checkout-items');
    if (coItems) {
      coItems.innerHTML = cart.items.length
        ? cart.items.map((item) => `<div class="tf-summary-row"><span>${item.name} × ${item.qty}</span><strong>${money(item.line)}</strong></div>`).join('')
        : '<div class="tf-empty">' + icon('shopping-basket', 'tf-empty__icon') + '<p class="tf-muted">' + tawfeerData.i18n.emptyCart + '</p></div>';
      const a = document.getElementById('tf-co-subtotal');
      const b = document.getElementById('tf-co-shipping');
      const c = document.getElementById('tf-co-total');
      if (a) a.textContent = money(cart.subtotal);
      if (b) b.textContent = money(cart.shipping);
      if (c) c.textContent = money(cart.total);
    }

    syncQtyUI();
    refreshIcons(itemsEl || document);
    if (coItems) refreshIcons(coItems);
  }

  async function refreshCart() {
    const json = await api('tawfeer_get_cart', {}, 'POST');
    if (json && json.success) {
      state.cart = json.data;
      renderCart();
    }
  }

  async function setQty(productId, qty) {
    const json = await api('tawfeer_update_cart', { product_id: productId, qty: qty });
    if (json && json.success) {
      state.cart = json.data;
      renderCart();
    } else {
      alert((json && json.data && json.data.message) || tawfeerData.i18n.error);
    }
  }

  function currentQty(productId) {
    const item = (state.cart?.items || []).find((i) => Number(i.id) === Number(productId));
    return item ? Number(item.qty) : 0;
  }

  document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add]');
    if (add) {
      const wrap = add.closest('[data-qty-wrap]');
      if (wrap) setQty(wrap.getAttribute('data-product-id'), currentQty(wrap.getAttribute('data-product-id')) + 1);
      return;
    }
    const inc = e.target.closest('[data-inc]');
    if (inc) {
      const wrap = inc.closest('[data-qty-wrap]');
      if (wrap) setQty(wrap.getAttribute('data-product-id'), currentQty(wrap.getAttribute('data-product-id')) + 1);
      return;
    }
    const dec = e.target.closest('[data-dec]');
    if (dec) {
      const wrap = dec.closest('[data-qty-wrap]');
      if (wrap) setQty(wrap.getAttribute('data-product-id'), Math.max(0, currentQty(wrap.getAttribute('data-product-id')) - 1));
      return;
    }
    const cartInc = e.target.closest('[data-cart-inc]');
    if (cartInc) {
      const line = cartInc.closest('.tf-cart-line');
      if (line) setQty(line.getAttribute('data-product-id'), currentQty(line.getAttribute('data-product-id')) + 1);
      return;
    }
    const cartDec = e.target.closest('[data-cart-dec]');
    if (cartDec) {
      const line = cartDec.closest('.tf-cart-line');
      if (line) setQty(line.getAttribute('data-product-id'), Math.max(0, currentQty(line.getAttribute('data-product-id')) - 1));
      return;
    }
    if (e.target.closest('#tf-cart-toggle') || e.target.closest('#tf-mobile-open-cart')) {
      openCart();
      return;
    }
    if (e.target.closest('[data-close-cart]')) {
      closeCart();
    }
  });

  function bindSearch(input, results, rootSelector) {
    if (!input || !results) return;
    input.addEventListener('input', () => {
      clearTimeout(state.searchTimer);
      const q = input.value.trim();
      if (q.length < 2) {
        results.hidden = true;
        results.innerHTML = '';
        return;
      }
      state.searchTimer = setTimeout(async () => {
        const json = await api('tawfeer_search', { q }, 'GET');
        const items = json?.data?.items || [];
        if (!items.length) {
          results.innerHTML = '<div class="tf-search__item"><div class="tf-inline-icon">' + icon('search-x') + '<span>' + tawfeerData.i18n.searchEmpty + '</span></div></div>';
        } else {
          results.innerHTML = items.map((item) => `
            <a class="tf-search__item" href="${item.url}">
              ${item.thumb_html || (item.thumb ? '<img src="' + item.thumb + '" alt="" loading="lazy" decoding="async">' : '')}
              <div><strong>${item.name}</strong><small>${item.unit || ''}</small></div>
              <span>${money(item.price)}</span>
            </a>
          `).join('');
        }
        results.hidden = false;
        refreshIcons(results);
      }, 220);
    });
    document.addEventListener('click', (e) => {
      if (!e.target.closest(rootSelector)) {
        results.hidden = true;
      }
    });
  }

  bindSearch(
    document.getElementById('tf-search-input'),
    document.getElementById('tf-search-results'),
    '#tf-search'
  );
  bindSearch(
    document.getElementById('tf-search-input-modal'),
    document.getElementById('tf-search-results-modal'),
    '#tf-search-modal'
  );

  const searchModal = document.getElementById('tf-search-modal');
  const searchToggle = document.getElementById('tf-search-toggle');
  const searchModalInput = document.getElementById('tf-search-input-modal');

  function openSearchModal() {
    if (!searchModal) return;
    searchModal.classList.add('is-open');
    searchModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('tf-search-open');
    if (searchToggle) searchToggle.setAttribute('aria-expanded', 'true');
    window.setTimeout(() => {
      if (searchModalInput) searchModalInput.focus();
    }, 40);
  }

  function closeSearchModal() {
    if (!searchModal) return;
    searchModal.classList.remove('is-open');
    searchModal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('tf-search-open');
    if (searchToggle) searchToggle.setAttribute('aria-expanded', 'false');
    const modalResults = document.getElementById('tf-search-results-modal');
    if (modalResults) {
      modalResults.hidden = true;
    }
  }

  if (searchToggle) {
    searchToggle.addEventListener('click', openSearchModal);
  }
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-close-search]')) {
      closeSearchModal();
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && searchModal && searchModal.classList.contains('is-open')) {
      closeSearchModal();
    }
  });

  const form = document.getElementById('tf-checkout-form');
  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msg = document.getElementById('tf-checkout-msg');
      const btn = document.getElementById('tf-place-order');
      const data = Object.fromEntries(new FormData(form).entries());
      if (btn) btn.disabled = true;
      const json = await api('tawfeer_place_order', data);
      if (btn) btn.disabled = false;
      if (json && json.success) {
        if (msg) {
          msg.hidden = false;
          msg.className = 'tf-form__msg is-ok';
          msg.textContent = json.data.message || 'تم بنجاح';
        }
        state.cart = { items: [], count: 0, subtotal: 0, shipping: 0, total: 0 };
        renderCart();
        window.location.href = json.data.redirect;
      } else {
        if (msg) {
          msg.hidden = false;
          msg.className = 'tf-form__msg is-error';
          msg.textContent = (json && json.data && json.data.message) || tawfeerData.i18n.error;
        }
      }
    });
  }

  function initCatSlider(root) {
    const viewport = root.querySelector('[data-cat-viewport]');
    const prev = root.querySelector('[data-cat-prev]');
    const next = root.querySelector('[data-cat-next]');
    if (!viewport || !prev || !next || typeof EmblaCarousel !== 'function') return;

    const embla = EmblaCarousel(viewport, {
      direction: 'rtl',
      align: 'start',
      dragFree: true,
      containScroll: 'trimSnaps',
      slidesToScroll: 'auto',
      skipSnaps: true,
      watchDrag: true,
      duration: 28,
    });

    const sync = () => {
      const canPrev = embla.canScrollPrev();
      const canNext = embla.canScrollNext();
      const overflow = canPrev || canNext;
      root.classList.toggle('is-overflow', overflow);
      prev.hidden = !overflow;
      next.hidden = !overflow;
      prev.disabled = !canPrev;
      next.disabled = !canNext;
      prev.setAttribute('aria-disabled', canPrev ? 'false' : 'true');
      next.setAttribute('aria-disabled', canNext ? 'false' : 'true');
    };

    prev.addEventListener('click', () => embla.scrollPrev());
    next.addEventListener('click', () => embla.scrollNext());

    embla.on('init', sync);
    embla.on('reInit', sync);
    embla.on('select', sync);
    embla.on('scroll', sync);
    embla.on('settle', sync);
    embla.on('pointerDown', () => root.classList.add('is-dragging'));
    embla.on('pointerUp', () => root.classList.remove('is-dragging'));

    sync();
  }

  document.querySelectorAll('[data-cat-slider]').forEach(initCatSlider);

  refreshIcons();
  refreshCart();
})();
