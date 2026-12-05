(function () {
  'use strict';

  function textOf(el) {
    return el ? String(el.textContent || '').replace(/\s+/g, ' ').trim() : '';
  }

  function rebuildOrdersList() {
    var table = document.querySelector('body.edit-php.post-type-tawfeer_order table.wp-list-table');
    if (!table || table.dataset.tfRebuilt === '1') {
      return;
    }

    var tbody = table.tBodies && table.tBodies[0];
    if (!tbody) {
      return;
    }

    var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
    if (!rows.length) {
      return;
    }

    var mount = document.createElement('div');
    mount.className = 'tf-orders-cards';
    mount.setAttribute('dir', 'rtl');

    var proxies = [];

    rows.forEach(function (tr) {
      if (tr.classList.contains('no-items') || tr.classList.contains('inline-edit-row')) {
        var empty = document.createElement('div');
        empty.className = 'tf-orders-card tf-orders-card--empty';
        empty.textContent = textOf(tr) || 'لا توجد طلبات';
        mount.appendChild(empty);
        return;
      }

      var title = tr.querySelector('.column-title');
      var customer = tr.querySelector('.column-customer');
      var phone = tr.querySelector('.column-phone');
      var total = tr.querySelector('.column-total');
      var status = tr.querySelector('.column-status');
      var date = tr.querySelector('.column-date');
      var actions = title ? title.querySelector('.row-actions') : null;
      var titleLink = title ? title.querySelector('a.row-title') : null;
      var statusSelect = status ? status.querySelector('select.tawfeer-status-select') : null;
      var originalCb = tr.querySelector('.check-column input[type="checkbox"]');

      var card = document.createElement('article');
      card.className = 'tf-orders-card';

      var head = document.createElement('div');
      head.className = 'tf-orders-card__head';

      if (originalCb) {
        var cbWrap = document.createElement('div');
        cbWrap.className = 'tf-orders-card__cb';
        var proxy = document.createElement('input');
        proxy.type = 'checkbox';
        proxy.className = 'tf-orders-card__proxy';
        proxy.checked = !!originalCb.checked;
        proxy.setAttribute('aria-label', originalCb.getAttribute('aria-label') || 'تحديد الطلب');
        proxy.addEventListener('change', function () {
          originalCb.checked = proxy.checked;
          originalCb.dispatchEvent(new Event('change', { bubbles: true }));
        });
        originalCb.addEventListener('change', function () {
          proxy.checked = originalCb.checked;
        });
        proxies.push({ proxy: proxy, original: originalCb });
        cbWrap.appendChild(proxy);
        head.appendChild(cbWrap);
      }

      var titleWrap = document.createElement('div');
      titleWrap.className = 'tf-orders-card__title-wrap';
      if (titleLink) {
        var link = document.createElement('a');
        link.href = titleLink.href;
        link.className = 'tf-orders-card__title';
        link.textContent = textOf(titleLink);
        titleWrap.appendChild(link);
      } else {
        var strong = document.createElement('strong');
        strong.className = 'tf-orders-card__title';
        strong.textContent = textOf(title);
        titleWrap.appendChild(strong);
      }
      head.appendChild(titleWrap);
      card.appendChild(head);

      function addRow(label, nodeOrHtml, className) {
        var row = document.createElement('div');
        row.className = 'tf-orders-card__row' + (className ? ' ' + className : '');
        var lab = document.createElement('span');
        lab.className = 'tf-orders-card__label';
        lab.textContent = label;
        var val = document.createElement('div');
        val.className = 'tf-orders-card__value';
        if (typeof nodeOrHtml === 'string') {
          val.textContent = nodeOrHtml;
        } else if (nodeOrHtml) {
          val.appendChild(nodeOrHtml);
        }
        row.appendChild(lab);
        row.appendChild(val);
        card.appendChild(row);
      }

      addRow('العميل', textOf(customer));
      if (phone) {
        var phoneVal = document.createElement('div');
        phoneVal.innerHTML = phone.innerHTML;
        addRow('الهاتف', phoneVal);
      }
      addRow('الإجمالي', textOf(total), 'is-total');
      if (statusSelect) {
        addRow('الحالة', statusSelect);
      } else {
        addRow('الحالة', textOf(status));
      }
      addRow('التاريخ', textOf(date));

      if (actions) {
        var actionsWrap = document.createElement('div');
        actionsWrap.className = 'tf-orders-card__actions';
        Array.prototype.slice.call(actions.querySelectorAll('a')).forEach(function (a) {
          var btn = a.cloneNode(true);
          var isTrash = (a.parentElement && a.parentElement.classList.contains('trash')) || /trash|سلة/.test(a.textContent || '');
          btn.className = 'tf-orders-card__btn' + (isTrash ? ' is-trash' : ' is-view');
          actionsWrap.appendChild(btn);
        });
        card.appendChild(actionsWrap);
      }

      mount.appendChild(card);
    });

    // Keep original inputs in the form/table for bulk actions; only hide visually.
    table.classList.add('tf-orders-table-source');
    table.dataset.tfRebuilt = '1';
    table.parentNode.insertBefore(mount, table);

    // Sync "select all" with card proxies.
    var selectAll = table.querySelector('thead input[type="checkbox"]') ||
      document.querySelector('#cb-select-all-1, #cb-select-all-2');
    if (selectAll) {
      selectAll.addEventListener('change', function () {
        proxies.forEach(function (item) {
          item.proxy.checked = selectAll.checked;
          item.original.checked = selectAll.checked;
        });
      });
    }
  }

  document.addEventListener('DOMContentLoaded', rebuildOrdersList);
})();
