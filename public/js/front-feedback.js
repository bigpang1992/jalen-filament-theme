(function () {
  'use strict';

  var script = document.querySelector('[data-jf-feedback-script]');
  var text = script ? script.dataset : {};
  var labels = {};
  try { labels = JSON.parse(text.labels || '{}'); } catch (e) { labels = {}; }
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function fill(template, values) {
    return String(template || '').replace(/:([a-zA-Z]+)/g, function (all, key) {
      return Object.prototype.hasOwnProperty.call(values, key) ? values[key] : all;
    });
  }

  function fieldName(control) {
    return (control.getAttribute('name') || '').split('[')[0];
  }

  function labelFor(control) {
    var name = fieldName(control);
    var custom = control.closest('label');
    if (custom && control.closest('[data-jf-checkout]')) {
      var own = Array.prototype.filter.call(custom.childNodes, function (n) { return n.nodeType === 3; })
        .map(function (n) { return n.textContent.trim(); }).join(' ').trim();
      if (own && control.type !== 'radio' && control.type !== 'checkbox') {
        return document.documentElement.lang.indexOf('en') === 0 ? own.toLowerCase() : own;
      }
    }
    return labels[name] || text.fallback;
  }

  function reveal(el) {
    for (var node = el.parentElement; node; node = node.parentElement) {
      if (node.tagName === 'DETAILS') node.open = true;
    }
  }

  function focusField(el, keepSummary) {
    if (!el) return;
    reveal(el);
    var summary = keepSummary ? document.querySelector('[data-jf-summary]') : null;
    var header = document.querySelector('.jf-header');
    var offset = header && getComputedStyle(header).position === 'sticky' ? header.offsetHeight : 0;
    if (summary && el.getBoundingClientRect().bottom - summary.getBoundingClientRect().top < window.innerHeight - offset - 60) {
      var top = summary.getBoundingClientRect().top + window.scrollY - offset - 16;
      window.scrollTo({ top: Math.max(0, top), behavior: reduced ? 'auto' : 'smooth' });
    } else {
      el.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'center' });
    }
    el.focus({ preventScroll: true });
  }

  function remove(alert) {
    var box = alert.parentElement;
    alert.remove();
    if (box && box.classList.contains('jf-feedback') && !box.children.length) box.remove();
  }

  function setupAlert(alert) {
    var close = alert.querySelector('[data-jf-dismiss]');
    if (close) {
      close.hidden = false;
      close.addEventListener('click', function () { remove(alert); });
    }
    if (!alert.hasAttribute('data-jf-autohide')) return;
    var timer;
    var stop = function () { window.clearTimeout(timer); };
    var start = function () {
      stop();
      timer = window.setTimeout(function () {
        alert.classList.add('is-leaving');
        window.setTimeout(function () { remove(alert); }, 260);
      }, 6000);
    };
    alert.addEventListener('mouseenter', stop);
    alert.addEventListener('mouseleave', start);
    alert.addEventListener('focusin', stop);
    alert.addEventListener('focusout', start);
    start();
  }

  function clearField(control) {
    var ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    var errorId = ids.filter(function (id) { return id.indexOf('jf-error-') === 0; })[0];
    if (!errorId) return;
    var error = document.getElementById(errorId);
    if (error) error.remove();
    document.querySelectorAll('[aria-describedby~="' + errorId + '"]').forEach(function (el) {
      if (el.id) {
        dropSummaryItem(el.id);
        dropLiveError(el.id);
      }
      var rest = el.getAttribute('aria-describedby').split(/\s+/).filter(function (id) { return id && id !== errorId; });
      rest.length ? el.setAttribute('aria-describedby', rest.join(' ')) : el.removeAttribute('aria-describedby');
      el.removeAttribute('aria-invalid');
      el.classList.remove('jf-invalid');
    });
  }

  function clearSummary() {
    var old = document.querySelector('[data-jf-summary]');
    if (old) remove(old);
  }

  function clearLiveError() {
    var live = document.querySelector('[data-jf-live-error]');
    if (live) live.remove();
  }

  function dropLiveError(id) {
    var live = document.querySelector('[data-jf-live-error]');
    if (live && live.getAttribute('data-jf-live-error') === id) live.remove();
  }

  function dropSummaryItem(id) {
    var summary = document.querySelector('[data-jf-summary]');
    var link = summary && summary.querySelector('[data-jf-jump][href="#' + id + '"]');
    if (!link) return;
    link.parentElement.remove();
    var left = summary.querySelectorAll('.jf-alert__list li').length;
    if (!left) { remove(summary); return; }
    summary.querySelector('.jf-alert__title').textContent = left === 1 ? text.summaryOne : fill(text.summary, { count: left });
  }

  function messageFor(control) {
    var v = control.validity;
    var attribute = labelFor(control);
    var type = control.type;
    if (v.valueMissing) {
      if (type === 'checkbox') return fill(text.accepted, { attribute: attribute });
      if (type === 'file') return fill(text.upload, { attribute: attribute });
      if (type === 'radio' || control.tagName === 'SELECT') return fill(text.choose, { attribute: attribute });
      return fill(text.required, { attribute: attribute });
    }
    if (v.typeMismatch && type === 'email') return text.email;
    if (v.tooShort) return fill(text.minLength, { attribute: attribute, min: control.minLength });
    if (v.tooLong) return fill(text.maxLength, { attribute: attribute, max: control.maxLength });
    if (v.rangeUnderflow) return fill(text.min, { attribute: attribute, min: control.min });
    if (v.rangeOverflow) return fill(text.max, { attribute: attribute, max: control.max });
    return fill(text.invalid, { attribute: attribute });
  }

  function showField(control, message) {
    var name = fieldName(control) || 'field';
    var slug = name.replace(/[^a-z0-9_-]/gi, '-');
    var errorId = 'jf-error-' + slug;
    var stale = document.getElementById(errorId);
    if (stale) stale.remove();
    if (!control.id) control.id = 'jf-field-' + slug;
    var group = control.type === 'radio' && control.form
      ? Array.prototype.filter.call(control.form.elements, function (el) { return el.name === control.name; })
      : [control];
    group.forEach(function (el) {
      el.setAttribute('aria-invalid', 'true');
      el.setAttribute('aria-describedby', ((el.getAttribute('aria-describedby') || '') + ' ' + errorId).trim());
      el.classList.add('jf-invalid');
    });
    var span = document.createElement('span');
    span.className = 'jf-field-error';
    span.id = errorId;
    span.setAttribute('aria-hidden', 'true');
    span.textContent = message;
    var last = group[group.length - 1];
    var anchor = (last.type === 'radio' || last.type === 'checkbox') ? (last.closest('label') || last) : last;
    anchor.insertAdjacentElement('afterend', span);
  }

  function summaryBox() {
    var old = document.querySelector('[data-jf-summary]');
    var box = old ? old.parentElement : document.querySelector('[data-jf-feedback]');
    if (old) old.remove();
    if (!box) {
      box = document.createElement('div');
      box.className = 'jf-feedback jf-feedback--wide';
      box.setAttribute('data-jf-feedback', '');
      var page = document.querySelector('#jf-main .jf-forum-page');
      if (page) {
        box.classList.remove('jf-feedback--wide');
        page.prepend(box);
        return box;
      }
      var host = document.querySelector('.jf-forum-mall') || document.getElementById('jf-main');
      var crumb = host.querySelector(':scope > .jf-mall-crumb');
      crumb ? crumb.insertAdjacentElement('afterend', box) : host.prepend(box);
    }
    return box;
  }

  function showSummary(items) {
    var box = summaryBox();
    var alert = document.createElement('div');
    alert.className = 'jf-alert jf-alert--error jf-alert--summary';
    alert.setAttribute('role', 'alert');
    alert.setAttribute('data-jf-alert', 'error');
    alert.setAttribute('data-jf-summary', '');
    alert.tabIndex = -1;
    alert.innerHTML = '<svg class="jf-alert__icon" viewBox="0 0 20 20" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10" cy="10" r="8"/><path d="M10 6v4.8M10 13.8v.1"/></svg>'
      + '<div class="jf-alert__body"><p class="jf-alert__text jf-alert__title"></p><ul class="jf-alert__list"></ul></div>'
      + '<button class="jf-alert__close" type="button" data-jf-dismiss hidden><svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m4 4 8 8M12 4l-8 8"/></svg></button>';
    alert.querySelector('.jf-alert__title').textContent = items.length === 1 ? text.summaryOne : fill(text.summary, { count: items.length });
    alert.querySelector('[data-jf-dismiss]').setAttribute('aria-label', text.close);
    var list = alert.querySelector('ul');
    items.forEach(function (item) {
      var li = document.createElement('li');
      var a = document.createElement('a');
      a.href = '#' + item.control.id;
      a.setAttribute('data-jf-jump', '');
      a.textContent = item.message;
      li.appendChild(a);
      list.appendChild(li);
    });
    box.appendChild(alert);
    setupAlert(alert);
  }

  var pending = null;
  document.addEventListener('invalid', function (event) {
    var control = event.target;
    var form = control.form;
    if (!form || (form.getAttribute('method') || '').toLowerCase() !== 'post' || !control.name || !control.closest('#jf-main')) return;
    event.preventDefault();
    if (!pending) {
      pending = [];
      window.setTimeout(function () {
        var items = pending;
        pending = null;
        clearLiveError();
        if (items.length > 1) {
          showSummary(items);
        } else {
          clearSummary();
        }
        focusField(items[0].control, items.length > 1);
      }, 0);
    }
    var name = fieldName(control);
    if (pending.some(function (item) { return fieldName(item.control) === name; })) return;
    clearField(control);
    var message = messageFor(control);
    showField(control, message);
    pending.push({ control: control, message: message });
  }, true);

  document.addEventListener('input', function (event) {
    if (event.target.classList && event.target.classList.contains('jf-invalid')) clearField(event.target);
  });
  document.addEventListener('change', function (event) {
    if (event.target.classList && event.target.classList.contains('jf-invalid')) clearField(event.target);
  });
  document.addEventListener('click', function (event) {
    var link = event.target.closest && event.target.closest('[data-jf-jump]');
    if (!link) return;
    var target = document.getElementById(link.getAttribute('href').slice(1));
    if (!target) return;
    event.preventDefault();
    focusField(target);
  });

  document.querySelectorAll('[data-jf-alert]').forEach(setupAlert);

  setupCheckout();

  var first = document.querySelector('#jf-main .jf-invalid');
  if (first) {
    window.requestAnimationFrame(function () { focusField(first, true); });
  }

  function toggle(wrapper, on) {
    if (!wrapper) return;
    wrapper.hidden = !on;
    var input = wrapper.querySelector('input');
    if (!input) return;
    input.required = on;
    input.disabled = !on;
    if (!on) clearField(input);
  }

  function setupCheckout() {
    var root = document.querySelector('[data-jf-checkout]');
    if (!root) return;
    var form = root.querySelector('#jf-mall-place');
    if (!form) return;
    if (window.location.search) {
      window.history.replaceState(window.history.state, '', window.location.pathname + window.location.hash);
    }
    var storeKey = 'jf-checkout-draft';
    var keep = ['address_id', 'name', 'phone', 'email', 'city', 'street', 'notes', 'pickup_store_id', 'payment_method', 'invoice_type', 'invoice_title', 'invoice_tax_no'];

    try {
      var draft = JSON.parse(window.sessionStorage.getItem(storeKey) || 'null');
      window.sessionStorage.removeItem(storeKey);
      if (draft && !form.querySelector('.jf-invalid')) {
        keep.forEach(function (name) {
          if (!(name in draft)) return;
          var el = form.elements[name];
          if (!el) return;
          if (el.tagName === 'SELECT' && !Array.prototype.some.call(el.options, function (o) { return o.value === draft[name]; })) return;
          el.value = draft[name];
        });
      }
    } catch (e) { /* 隐私模式下忽略草稿 */ }

    var saveDraft = function () {
      var data = {};
      keep.forEach(function (name) {
        var el = form.elements[name];
        if (el && el.value !== undefined) data[name] = el.value;
      });
      try { window.sessionStorage.setItem(storeKey, JSON.stringify(data)); } catch (e) { /* 隐私模式下忽略草稿 */ }
    };
    root.querySelectorAll('form[method="get"]').forEach(function (offer) {
      offer.addEventListener('submit', saveDraft);
    });
    var delivery = root.querySelector('#jf-mall-delivery');
    if (delivery) delivery.addEventListener('change', saveDraft, true);

    var address = form.querySelector('[data-jf-address]');
    var saved = form.querySelector('[data-jf-address-saved]');
    var syncAddress = function () {
      var manual = !address || address.value === '';
      if (saved) saved.hidden = manual;
      form.querySelectorAll('[data-jf-address-new]').forEach(function (w) { toggle(w, manual); });
    };
    if (address) address.addEventListener('change', syncAddress);
    syncAddress();

    var invoice = form.querySelector('[data-jf-invoice]');
    if (!invoice) return;
    var syncInvoice = function () {
      var checked = invoice.querySelector('input[name="invoice_type"]:checked');
      var type = checked ? checked.value : 'none';
      invoice.querySelector('[data-jf-invoice-fields]').hidden = type === 'none';
      toggle(invoice.querySelector('[data-jf-invoice-title]'), type !== 'none');
      toggle(invoice.querySelector('[data-jf-invoice-tax]'), type === 'company');
    };
    invoice.addEventListener('change', syncInvoice);
    syncInvoice();
  }
})();
