(function () {
  'use strict';

  if (typeof tawfeerData === 'undefined') return;

  const money = (n) => Number(n || 0).toFixed(2) + ' ' + tawfeerData.currency;
  const state = {
    cart: null,
    searchTimer: null,
    storeOpen: tawfeerData.storeOpen !== false,
  };

  function storeClosedMessage() {
    return tawfeerData.storeMessage || tawfeerData.i18n.storeClosed || 'الطلب متاح في مواعيد العمل فقط.';
  }

  function assertStoreOpen() {
    if (state.storeOpen) return true;
    alert(storeClosedMessage());
    return false;
  }

  function syncStoreOpen(open) {
    state.storeOpen = open !== false;
    document.body.classList.toggle('tf-store-closed', !state.storeOpen);
    const placeBtn = document.getElementById('tf-place-order');
    if (placeBtn) placeBtn.disabled = !state.storeOpen;
    const checkoutBtn = document.getElementById('tf-checkout-btn');
    if (checkoutBtn) {
      if (state.storeOpen) checkoutBtn.removeAttribute('aria-disabled');
      else checkoutBtn.setAttribute('aria-disabled', 'true');
    }
  }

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
      const inCart = wrap.querySelector('.tf-qty__in-cart');
      const controls = wrap.querySelector('.tf-qty__controls');
      const label = wrap.querySelector('[data-qty]');
      if (!add) return;
      if (qty > 0) {
        add.hidden = true;
        if (inCart) inCart.hidden = false;
        else if (controls) controls.hidden = false;
        if (label) label.textContent = String(qty);
      } else {
        add.hidden = false;
        if (inCart) inCart.hidden = true;
        else if (controls) controls.hidden = true;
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
      const hideMobileCart = document.body.classList.contains('tawfeer-checkout');
      if (!hideMobileCart && cart.count > 0) {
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
            <div class="tf-cart-line__info">
              <strong>${item.name}</strong>
              <div>${money(item.price)}${item.unit ? ' / ' + item.unit : ''}</div>
              <div class="tf-cart-line__actions">
                <button type="button" class="tf-qty__remove" data-cart-remove aria-label="حذف من السلة">${icon('trash-2')}</button>
                <div class="tf-qty__controls tf-qty__controls--cart">
                  <button type="button" data-cart-dec aria-label="تقليل">${icon('minus')}</button>
                  <span>${item.qty}</span>
                  <button type="button" data-cart-inc aria-label="زيادة">${icon('plus')}</button>
                </div>
              </div>
            </div>
            <strong class="tf-cart-line__total">${money(item.line)}</strong>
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
      if (typeof json.data.store_open !== 'undefined') {
        syncStoreOpen(json.data.store_open);
      }
      renderCart();
    }
  }

  async function setQty(productId, qty) {
    const json = await api('tawfeer_update_cart', { product_id: productId, qty: qty });
    if (json && json.success) {
      state.cart = json.data;
      if (typeof json.data.store_open !== 'undefined') {
        syncStoreOpen(json.data.store_open);
      }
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
    const remove = e.target.closest('[data-remove]');
    if (remove) {
      const wrap = remove.closest('[data-qty-wrap]');
      if (wrap) setQty(wrap.getAttribute('data-product-id'), 0);
      return;
    }
    const cartInc = e.target.closest('[data-cart-inc]');
    if (cartInc) {
      const line = cartInc.closest('.tf-cart-line');
      if (line) setQty(line.getAttribute('data-product-id'), currentQty(line.getAttribute('data-product-id')) + 1);
      return;
    }
    const checkoutBtn = e.target.closest('#tf-checkout-btn');
    if (checkoutBtn && !state.storeOpen) {
      e.preventDefault();
      alert(storeClosedMessage());
      return;
    }
    const cartDec = e.target.closest('[data-cart-dec]');
    if (cartDec) {
      const line = cartDec.closest('.tf-cart-line');
      if (line) setQty(line.getAttribute('data-product-id'), Math.max(0, currentQty(line.getAttribute('data-product-id')) - 1));
      return;
    }
    const cartRemove = e.target.closest('[data-cart-remove]');
    if (cartRemove) {
      const line = cartRemove.closest('.tf-cart-line');
      if (line) setQty(line.getAttribute('data-product-id'), 0);
      return;
    }
    if (
      e.target.closest('#tf-cart-toggle') ||
      e.target.closest('#tf-mobile-open-cart') ||
      e.target.closest('[data-open-cart]')
    ) {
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

  function normalizePhone(value) {
    let phone = String(value || '').replace(/\D+/g, '');
    if (phone.indexOf('2001') === 0) {
      phone = phone.slice(2);
    } else if (phone.indexOf('201') === 0 && phone.length === 12) {
      phone = '0' + phone.slice(2);
    } else if (phone.indexOf('1') === 0 && phone.length === 10) {
      phone = '0' + phone;
    }
    return phone;
  }

  function isValidPhone(value) {
    return /^01[0125][0-9]{8}$/.test(normalizePhone(value));
  }

  function setPhoneFeedback(input, stateName, message) {
    if (!input) return;
    const wrap = input.closest('.tf-field--phone') || input.parentElement;
    const status = wrap ? wrap.querySelector('[data-phone-status], #tf-phone-status') : null;
    const hint = wrap ? wrap.querySelector('[data-phone-hint], #tf-phone-hint') : null;
    if (!status || !hint) return;

    input.classList.remove('is-ok', 'is-error');
    status.classList.remove('is-ok', 'is-error');
    hint.classList.remove('is-ok', 'is-error');

    if (!stateName) {
      status.hidden = true;
      status.innerHTML = '';
      hint.hidden = true;
      hint.textContent = '';
      return;
    }

    const ok = stateName === 'ok';
    input.classList.add(ok ? 'is-ok' : 'is-error');
    status.classList.add(ok ? 'is-ok' : 'is-error');
    status.hidden = false;
    status.innerHTML = icon(ok ? 'circle-check' : 'circle-x');
    hint.hidden = false;
    hint.classList.add(ok ? 'is-ok' : 'is-error');
    hint.textContent = message;
    refreshIcons(status);
  }

  function validatePhoneInput(input, showEmpty) {
    if (!input) return false;
    const raw = input.value.trim();
    const phone = normalizePhone(raw);

    if (!raw) {
      if (showEmpty) {
        setPhoneFeedback(input, 'error', 'اكتب رقم الموبايل (11 رقم يبدأ بـ 0)');
      } else {
        setPhoneFeedback(input, '', '');
      }
      return false;
    }

    if (isValidPhone(phone)) {
      setPhoneFeedback(input, 'ok', 'الرقم صحيح');
      return true;
    }

    setPhoneFeedback(input, 'error', 'اكتب الرقم بشكل صحيح');
    return false;
  }

  function bindPhoneInput(input) {
    if (!input) return;
    input.addEventListener('input', () => {
      const digits = input.value.replace(/\D+/g, '').slice(0, 11);
      if (input.value !== digits) input.value = digits;
      validatePhoneInput(input, false);
    });
    input.addEventListener('blur', () => {
      if (input.value.trim()) validatePhoneInput(input, true);
    });
    if (input.value.trim()) validatePhoneInput(input, false);
  }

  document.querySelectorAll('.tf-phone-input, #tf-checkout-phone').forEach(bindPhoneInput);

  function setFormMsg(el, type, text) {
    if (!el) return;
    el.hidden = false;
    el.className = 'tf-form__msg ' + (type === 'ok' ? 'is-ok' : 'is-error');
    el.textContent = text;
  }

  const form = document.getElementById('tf-checkout-form');
  if (form) {
    const accountFields = document.getElementById('tf-checkout-account-fields');
    const password = form.querySelector('[name="password"]');
    const confirm = form.querySelector('[name="password_confirm"]');

    function syncCheckoutMode() {
      const mode = form.querySelector('[name="checkout_mode"]:checked');
      const isAccount = !!(mode && mode.value === 'account');
      if (accountFields) {
        accountFields.hidden = !isAccount;
      }
      if (password) {
        password.required = isAccount;
        if (!isAccount) password.value = '';
      }
      if (confirm) {
        confirm.required = isAccount;
        if (!isAccount) confirm.value = '';
      }
    }

    form.querySelectorAll('[name="checkout_mode"]').forEach((input) => {
      input.addEventListener('change', syncCheckoutMode);
    });
    syncCheckoutMode();

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msg = document.getElementById('tf-checkout-msg');
      const btn = document.getElementById('tf-place-order');
      if (!assertStoreOpen()) {
        setFormMsg(msg, 'error', storeClosedMessage());
        return;
      }
      const phoneInput = form.querySelector('#tf-checkout-phone, [name="phone"]');
      if (!validatePhoneInput(phoneInput, true)) {
        if (phoneInput) phoneInput.focus();
        return;
      }
      const mode = form.querySelector('[name="checkout_mode"]:checked');
      const isAccount = !!(mode && mode.value === 'account');
      if (isAccount && password && confirm) {
        if (String(password.value || '').length < 6) {
          setFormMsg(msg, 'error', 'كلمة المرور لازم تكون 6 حروف على الأقل');
          password.focus();
          return;
        }
        if (password.value !== confirm.value) {
          setFormMsg(msg, 'error', 'تأكيد كلمة المرور غير متطابق');
          confirm.focus();
          return;
        }
      }
      const data = Object.fromEntries(new FormData(form).entries());
      if (!data.checkout_mode) data.checkout_mode = 'guest';
      if (btn) btn.disabled = true;
      const json = await api('tawfeer_place_order', data);
      if (btn) btn.disabled = false;
      if (json && json.success) {
        setFormMsg(msg, 'ok', json.data.message || 'تم بنجاح');
        state.cart = { items: [], count: 0, subtotal: 0, shipping: 0, total: 0 };
        renderCart();
        const waUrl = json.data && json.data.whatsapp_url ? String(json.data.whatsapp_url) : '';
        if (waUrl) {
          // Same-tab open so WhatsApp appears immediately (no popup block / no extra click).
          window.location.assign(waUrl);
          return;
        }
        window.location.href = json.data.redirect;
      } else {
        setFormMsg(msg, 'error', (json && json.data && json.data.message) || tawfeerData.i18n.error);
      }
    });
  }

  const loginForm = document.getElementById('tf-login-form');
  if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msg = document.getElementById('tf-login-msg');
      const btn = document.getElementById('tf-login-submit');
      const phoneInput = loginForm.querySelector('[name="phone"]');
      if (!validatePhoneInput(phoneInput, true)) {
        if (phoneInput) phoneInput.focus();
        return;
      }
      const data = Object.fromEntries(new FormData(loginForm).entries());
      if (btn) btn.disabled = true;
      const json = await api('tawfeer_login', data);
      if (btn) btn.disabled = false;
      if (json && json.success) {
        setFormMsg(msg, 'ok', json.data.message || 'تم تسجيل الدخول');
        window.location.href = json.data.redirect || tawfeerData.ordersUrl;
      } else {
        setFormMsg(msg, 'error', (json && json.data && json.data.message) || tawfeerData.i18n.error);
        if (json && json.data && json.data.redirect) {
          window.setTimeout(() => {
            window.location.href = json.data.redirect;
          }, 900);
        }
      }
    });
  }

  const registerForm = document.getElementById('tf-register-form');
  if (registerForm) {
    registerForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msg = document.getElementById('tf-register-msg');
      const btn = document.getElementById('tf-register-submit');
      const phoneInput = registerForm.querySelector('[name="phone"]');
      if (!validatePhoneInput(phoneInput, true)) {
        if (phoneInput) phoneInput.focus();
        return;
      }
      const data = Object.fromEntries(new FormData(registerForm).entries());
      if (String(data.password || '').length < 6) {
        setFormMsg(msg, 'error', 'كلمة المرور لازم تكون 6 حروف على الأقل');
        return;
      }
      if (data.password !== data.password_confirm) {
        setFormMsg(msg, 'error', 'تأكيد كلمة المرور غير متطابق');
        return;
      }
      if (btn) btn.disabled = true;
      const json = await api('tawfeer_register', data);
      if (btn) btn.disabled = false;
      if (json && json.success) {
        setFormMsg(msg, 'ok', json.data.message || 'تم إنشاء الحساب');
        window.location.href = json.data.redirect || tawfeerData.ordersUrl;
      } else {
        setFormMsg(msg, 'error', (json && json.data && json.data.message) || tawfeerData.i18n.error);
        if (json && json.data && json.data.redirect) {
          window.setTimeout(() => {
            window.location.href = json.data.redirect;
          }, 900);
        }
      }
    });
  }

  const accountForm = document.getElementById('tf-account-form');
  if (accountForm) {
    accountForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msg = document.getElementById('tf-account-msg');
      const btn = document.getElementById('tf-account-submit');
      const phoneInput = accountForm.querySelector('[name="phone"]');
      if (!validatePhoneInput(phoneInput, true)) {
        if (phoneInput) phoneInput.focus();
        return;
      }
      const data = Object.fromEntries(new FormData(accountForm).entries());
      const changingPass = !!(data.current_password || data.password || data.password_confirm);
      if (changingPass) {
        if (!data.current_password) {
          setFormMsg(msg, 'error', 'اكتب كلمة المرور الحالية');
          return;
        }
        if (String(data.password || '').length < 6) {
          setFormMsg(msg, 'error', 'كلمة المرور الجديدة لازم تكون 6 حروف على الأقل');
          return;
        }
        if (data.password !== data.password_confirm) {
          setFormMsg(msg, 'error', 'تأكيد كلمة المرور غير متطابق');
          return;
        }
      }
      if (btn) btn.disabled = true;
      const json = await api('tawfeer_update_account', data);
      if (btn) btn.disabled = false;
      if (json && json.success) {
        setFormMsg(msg, 'ok', json.data.message || 'تم الحفظ');
        accountForm.querySelector('[name="current_password"]').value = '';
        accountForm.querySelector('[name="password"]').value = '';
        accountForm.querySelector('[name="password_confirm"]').value = '';
      } else {
        setFormMsg(msg, 'error', (json && json.data && json.data.message) || tawfeerData.i18n.error);
      }
    });
  }

  async function doLogout(trigger) {
    if (trigger) trigger.disabled = true;
    const json = await api('tawfeer_logout', {});
    window.location.href = (json && json.data && json.data.redirect) || tawfeerData.homeUrl;
  }

  const logoutBtn = document.getElementById('tf-logout-btn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', () => doLogout(logoutBtn));
  }

  const accountMenu = document.getElementById('tf-account-menu');
  const accountToggle = document.getElementById('tf-account-toggle');
  const accountDropdown = document.getElementById('tf-account-dropdown');

  function closeAccountMenu() {
    if (!accountMenu || !accountToggle || !accountDropdown) return;
    accountMenu.classList.remove('is-open');
    accountToggle.setAttribute('aria-expanded', 'false');
    accountDropdown.hidden = true;
  }

  function openAccountMenu() {
    if (!accountMenu || !accountToggle || !accountDropdown) return;
    accountMenu.classList.add('is-open');
    accountToggle.setAttribute('aria-expanded', 'true');
    accountDropdown.hidden = false;
  }

  if (accountToggle && accountDropdown) {
    accountToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      if (accountMenu.classList.contains('is-open')) {
        closeAccountMenu();
      } else {
        openAccountMenu();
      }
    });
    accountDropdown.addEventListener('click', (e) => {
      const logout = e.target.closest('[data-logout]');
      if (logout) {
        e.preventDefault();
        doLogout(logout);
      }
    });
    document.addEventListener('click', (e) => {
      if (!e.target.closest('#tf-account-menu')) {
        closeAccountMenu();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeAccountMenu();
    });
  }

  function initTfSlider(root) {
    const viewport = root.querySelector('[data-tf-viewport]');
    const prev = root.querySelector('[data-tf-prev]');
    const next = root.querySelector('[data-tf-next]');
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

    const syncNavMetrics = () => {
      const slide = embla.slideNodes()[0];
      if (!slide) return;
      const rootRect = root.getBoundingClientRect();
      const slideRect = slide.getBoundingClientRect();
      root.style.setProperty('--tf-nav-top', Math.max(0, slideRect.top - rootRect.top) + 'px');
      root.style.setProperty('--tf-nav-height', Math.max(0, slideRect.height) + 'px');
    };

    const sync = () => {
      const canPrev = embla.canScrollPrev();
      const canNext = embla.canScrollNext();
      root.classList.toggle('is-overflow', canPrev || canNext);
      prev.hidden = !canPrev;
      next.hidden = !canNext;
      prev.disabled = !canPrev;
      next.disabled = !canNext;
      prev.setAttribute('aria-disabled', canPrev ? 'false' : 'true');
      next.setAttribute('aria-disabled', canNext ? 'false' : 'true');
      syncNavMetrics();
    };

    prev.addEventListener('click', () => embla.scrollPrev());
    next.addEventListener('click', () => embla.scrollNext());

    embla.on('init', sync);
    embla.on('reInit', sync);
    embla.on('select', sync);
    embla.on('scroll', sync);
    embla.on('settle', sync);
    embla.on('resize', syncNavMetrics);
    embla.on('pointerDown', () => root.classList.add('is-dragging'));
    embla.on('pointerUp', () => root.classList.remove('is-dragging'));
    window.addEventListener('resize', syncNavMetrics, { passive: true });

    const activeSlide = viewport.querySelector('.is-active');
    if (activeSlide) {
      const slides = embla.slideNodes();
      const index = slides.indexOf(activeSlide);
      if (index > 0) {
        embla.scrollTo(index, true);
      }
    }

    sync();
  }

  document.querySelectorAll('[data-tf-slider]').forEach(initTfSlider);

  const orderWa = document.getElementById('tf-order-whatsapp');
  if (orderWa && orderWa.getAttribute('data-auto-wa') === '1' && orderWa.href) {
    window.setTimeout(() => {
      window.location.assign(orderWa.href);
    }, 300);
  }

  syncStoreOpen(state.storeOpen);
  refreshIcons();
  refreshCart();
})();
