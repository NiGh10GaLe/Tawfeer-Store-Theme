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

  function syncStoreOpen(open, message) {
    state.storeOpen = open !== false;
    if (typeof message === 'string' && message) tawfeerData.storeMessage = message;
    document.body.classList.toggle('tf-store-closed', !state.storeOpen);
    document.querySelectorAll('[data-tf-store-notice]').forEach((notice) => {
      notice.hidden = state.storeOpen;
      const text = notice.querySelector('[data-tf-store-notice-text]');
      if (text && !state.storeOpen) text.textContent = storeClosedMessage();
    });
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
        syncStoreOpen(json.data.store_open, json.data.store_message);
      }
      renderCart();
    }
  }

  async function setQty(productId, qty) {
    const json = await api('tawfeer_update_cart', { product_id: productId, qty: qty });
    if (json && json.success) {
      state.cart = json.data;
      if (typeof json.data.store_open !== 'undefined') {
        syncStoreOpen(json.data.store_open, json.data.store_message);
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

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  function searchAllUrl(q) {
    const url = new URL(tawfeerData.homeUrl, window.location.origin);
    url.searchParams.set('q', q);
    return url.pathname + url.search;
  }

  function bindSearch(input, results, rootSelector) {
    if (!input || !results) return;
    let searchId = 0;
    input.addEventListener('input', () => {
      clearTimeout(state.searchTimer);
      const q = input.value.trim();
      const id = ++searchId;
      if (q.length < 2) {
        results.hidden = true;
        results.innerHTML = '';
        return;
      }
      results.innerHTML = '<div class="tf-search__state"><span class="tf-feed__spinner" aria-hidden="true"></span><span>جاري البحث...</span></div>';
      results.hidden = false;
      state.searchTimer = setTimeout(async () => {
        let json = null;
        try {
          json = await api('tawfeer_search', { q }, 'GET');
        } catch (err) {
          json = null;
        }
        if (id !== searchId) return;
        const items = json?.data?.items || [];
        const safeQ = escapeHtml(q);
        if (!json || !json.success) {
          results.innerHTML = '<div class="tf-search__state">' + icon('wifi-off') + '<span>' + tawfeerData.i18n.error + '</span></div>';
        } else if (!items.length) {
          results.innerHTML = `
            <div class="tf-search__state tf-search__state--empty">
              ${icon('search-x')}
              <div>
                <strong>${tawfeerData.i18n.searchEmpty} لـ «${safeQ}»</strong>
                <small>جرّب كلمة تانية أو جزء من اسم المنتج.</small>
              </div>
            </div>`;
        } else {
          results.innerHTML = items.map((item) => `
            <a class="tf-search__item${item.stock === false ? ' is-out' : ''}" href="${item.url}">
              <span class="tf-search__thumb">${item.thumb_html || (item.thumb ? '<img src="' + item.thumb + '" alt="" loading="lazy" decoding="async">' : icon('package'))}</span>
              <span class="tf-search__info">
                <strong>${item.name}</strong>
                ${item.unit || item.stock === false ? `<small>${item.unit ? '<span>' + item.unit + '</span>' : ''}${item.stock === false ? '<em>غير متوفر</em>' : ''}</small>` : ''}
              </span>
              <span class="tf-search__price">${money(item.price)}</span>
            </a>
          `).join('') + `
            <a class="tf-search__all" href="${searchAllUrl(q)}">
              <span>عرض كل النتائج لـ «${safeQ}»</span>
              ${icon('arrow-left')}
            </a>`;
        }
        results.hidden = false;
        refreshIcons(results);
      }, 220);
    });
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && input.value.trim().length >= 2) {
        e.preventDefault();
        window.location.href = searchAllUrl(input.value.trim());
      }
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

  function initProductFeed(feed) {
    const grid = feed.querySelector('[data-tf-feed-grid]');
    const sentinel = feed.querySelector('[data-tf-feed-sentinel]');
    const loader = feed.querySelector('[data-tf-feed-loader]');
    const more = feed.querySelector('[data-tf-feed-more]');
    const end = feed.querySelector('[data-tf-feed-end]');
    const summary = feed.querySelector('[data-tf-feed-summary]');
    const sortForm = document.querySelector('[data-tf-sort]');
    const sortSelect = sortForm ? sortForm.querySelector('select[name="sort"]') : null;
    const searchForm = document.querySelector('[data-tf-feed-search]');
    const searchInput = searchForm ? searchForm.querySelector('input[name="q"]') : null;
    const searchClear = searchForm ? searchForm.querySelector('[data-tf-feed-search-clear]') : null;
    if (!grid || !sentinel) return;

    const term = feed.getAttribute('data-term') || '0';
    const baseUrl = feed.getAttribute('data-base-url') || window.location.pathname;
    let sort = feed.getAttribute('data-sort') || 'random';
    let seed = feed.getAttribute('data-seed') || '';
    let q = feed.getAttribute('data-q') || '';
    let page = Number(feed.getAttribute('data-page')) || 1;
    let maxPages = Number(feed.getAttribute('data-max-pages')) || 1;
    let loading = false;
    let requestId = 0;
    let observer = null;
    let searchTimer = null;

    feed.classList.add('is-enhanced');

    const hasMore = () => page < maxPages;

    function watch() {
      if (!observer) {
        if (more) more.hidden = !hasMore();
        return;
      }
      // Re-observing re-fires the callback if the sentinel is still on screen (short pages, fast scroll).
      observer.unobserve(sentinel);
      observer.observe(sentinel);
    }

    function syncEnd() {
      if (end) end.hidden = hasMore() || page <= 1;
      if (!hasMore()) {
        if (observer) observer.unobserve(sentinel);
        if (more) more.hidden = true;
      }
    }

    function appendCards(html, replace) {
      const tpl = document.createElement('template');
      tpl.innerHTML = html;
      const cards = tpl.content.querySelectorAll('.tf-card');
      if (replace && !cards.length) {
        grid.replaceChildren(tpl.content);
        refreshIcons(grid);
        return;
      }
      const seen = new Set(
        replace ? [] : Array.from(grid.querySelectorAll('.tf-card[data-product-id]')).map((el) => el.getAttribute('data-product-id'))
      );
      const frag = document.createDocumentFragment();
      cards.forEach((card) => {
        const id = card.getAttribute('data-product-id');
        if (id && seen.has(id)) return;
        if (id) seen.add(id);
        frag.appendChild(card);
      });
      if (replace) grid.replaceChildren(frag);
      else grid.appendChild(frag);
      refreshIcons(grid);
      syncQtyUI();
    }

    // Carry search and sort over when the visitor switches category from the strip.
    function syncFilterLinks() {
      document.querySelectorAll('.tf-cats a.tf-tab, .tf-cats a.tf-cat-chip').forEach((link) => {
        const url = new URL(link.href, window.location.origin);
        url.searchParams.delete('q');
        url.searchParams.delete('sort');
        url.searchParams.delete('seed');
        if (q) url.searchParams.set('q', q);
        if (sort !== 'random') url.searchParams.set('sort', sort);
        link.href = url.pathname + url.search;
      });
    }

    function syncUrl() {
      const url = new URL(baseUrl, window.location.origin);
      if (q) url.searchParams.set('q', q);
      if (sort !== 'random') url.searchParams.set('sort', sort);
      window.history.replaceState(null, '', url.pathname + url.search);
      syncFilterLinks();
    }

    function syncSortLabel() {
      if (!sortSelect) return;
      const opt = sortSelect.querySelector('option[value="random"]');
      if (!opt) return;
      const label = q ? opt.getAttribute('data-search-label') : opt.getAttribute('data-label');
      if (label) opt.textContent = label;
    }

    async function fetchPage(target) {
      const payload = { term, sort, page: target };
      if (sort === 'random' && seed) payload.seed = seed;
      if (q) payload.q = q;
      for (let attempt = 0; attempt < 2; attempt++) {
        try {
          const json = await api('tawfeer_load_products', payload, 'GET');
          if (json && json.success) return json.data;
        } catch (err) {
          // Retried once below.
        }
        await new Promise((r) => setTimeout(r, 700));
      }
      return null;
    }

    async function load(target, replace) {
      const id = ++requestId;
      loading = true;
      if (loader) loader.hidden = false;
      if (more) more.hidden = true;
      if (end) end.hidden = true;
      if (replace) feed.classList.add('is-sorting');

      const data = await fetchPage(target);
      if (id !== requestId) return;

      loading = false;
      if (loader) loader.hidden = true;
      feed.classList.remove('is-sorting');

      if (!data) {
        if (observer) observer.unobserve(sentinel);
        if (more) more.hidden = false;
        return;
      }

      page = Number(data.page) || target;
      maxPages = Number(data.max_pages) || page;
      if (data.seed) seed = String(data.seed);
      feed.setAttribute('data-page', String(page));
      feed.setAttribute('data-sort', sort);
      feed.setAttribute('data-seed', seed);
      feed.setAttribute('data-q', q);
      if (summary && replace) {
        summary.textContent = data.summary || '';
        summary.hidden = !q;
      }
      appendCards(data.html || '', replace);
      syncEnd();
      if (hasMore()) watch();
    }

    function loadNext() {
      if (loading || !hasMore()) return;
      load(page + 1, false);
    }

    function reload(scrollToFeed) {
      syncUrl();
      if (scrollToFeed) {
        const top = feed.getBoundingClientRect().top + window.scrollY - 120;
        if (window.scrollY > top) window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
      }
      page = 0;
      maxPages = 1;
      load(1, true);
    }

    function applySort(next) {
      sort = next;
      // A fresh shuffle each time the visitor picks random again.
      if (sort === 'random') seed = String(Math.floor(Math.random() * 999999) + 1);
      reload(true);
    }

    function applySearch(next) {
      next = next.trim().slice(0, 80);
      if (next.length === 1) return;
      if (next === q) return;
      q = next;
      if (searchClear) searchClear.hidden = !q;
      syncSortLabel();
      reload(false);
    }

    if (more) {
      more.addEventListener('click', () => {
        if (page < 1) load(1, true);
        else loadNext();
      });
    }

    if (sortForm && sortSelect) {
      sortForm.addEventListener('submit', (e) => e.preventDefault());
      sortSelect.addEventListener('change', () => {
        const field = sortSelect.closest('.tf-sort__field');
        if (field) field.classList.toggle('is-custom', sortSelect.value !== 'random');
        applySort(sortSelect.value);
      });
    }

    if (searchForm && searchInput) {
      searchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        clearTimeout(searchTimer);
        applySearch(searchInput.value);
        searchInput.blur();
      });
      searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        if (searchClear) searchClear.hidden = !searchInput.value;
        searchTimer = setTimeout(() => applySearch(searchInput.value), 350);
      });
      if (searchClear) {
        searchClear.addEventListener('click', () => {
          clearTimeout(searchTimer);
          searchInput.value = '';
          applySearch('');
          searchInput.focus();
        });
      }
    }

    if ('IntersectionObserver' in window) {
      observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) loadNext();
      }, { rootMargin: '0px 0px 800px 0px' });
    }

    syncFilterLinks();
    syncEnd();
    if (hasMore()) watch();
  }

  document.querySelectorAll('[data-tf-feed]').forEach(initProductFeed);

  const topbar = document.querySelector('[data-tf-topbar]');
  if (topbar) {
    const close = topbar.querySelector('[data-tf-topbar-close]');
    if (close) {
      close.addEventListener('click', () => {
        try {
          localStorage.setItem('tf-topbar-closed', topbar.getAttribute('data-key') || '1');
        } catch (err) {
          // Storage blocked: the bar just comes back on the next page.
        }
        document.documentElement.classList.add('tf-topbar-off');
      });
    }
  }

  syncStoreOpen(state.storeOpen);
  refreshIcons();
  refreshCart();
})();
