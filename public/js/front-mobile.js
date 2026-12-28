(function () {
  'use strict';

  var root = document.documentElement;
  var opener = null;

  function lock(on) {
    root.classList.toggle('jf-m-locked', on);
  }

  function focusables(panel) {
    return Array.prototype.filter.call(
      panel.querySelectorAll('a[href], button, input, select, textarea, summary'),
      function (el) { return el.tabIndex >= 0 && !el.disabled && el.offsetParent !== null; }
    );
  }

  function setExpanded(id, on) {
    document.querySelectorAll('[data-jf-m-open="' + id + '"]').forEach(function (el) {
      el.setAttribute('aria-expanded', on ? 'true' : 'false');
    });
  }

  function openPanel(panel, trigger) {
    opener = trigger;
    panel.classList.add('is-open');
    setExpanded(panel.id, true);
    lock(true);
    var first = panel.querySelector('[data-jf-m-close]:not([tabindex="-1"])') || focusables(panel)[0];
    if (first) first.focus({ preventScroll: true });
  }

  function closePanel(panel) {
    panel.classList.remove('is-open');
    if (window.location.hash === '#' + panel.id) {
      history.replaceState(null, '', window.location.pathname + window.location.search);
    }
    setExpanded(panel.id, false);
    lock(false);
    if (opener) opener.focus({ preventScroll: true });
    opener = null;
  }

  document.addEventListener('click', function (event) {
    var target = event.target;
    if (!target.closest) return;

    var open = target.closest('[data-jf-m-open]');
    if (open) {
      var panel = document.getElementById(open.getAttribute('data-jf-m-open'));
      if (panel) {
        event.preventDefault();
        openPanel(panel, open);
      }
      return;
    }

    var close = target.closest('[data-jf-m-close]');
    if (close) {
      var owner = close.closest('[data-jf-m-panel]');
      if (owner) {
        event.preventDefault();
        closePanel(owner);
      }
      return;
    }

    var sheetClose = target.closest('[data-jf-m-sheet-close]');
    if (sheetClose) {
      var sheet = sheetClose.closest('details');
      if (sheet) {
        sheet.open = false;
        var summary = sheet.querySelector('summary');
        if (summary) summary.focus({ preventScroll: true });
      }
      return;
    }

    if (target.matches && target.matches('details[data-jf-m-sheet][open]')) {
      target.open = false;
      return;
    }

    var back = target.closest('[data-jf-m-back]');
    if (back && document.referrer && window.history.length > 1) {
      try {
        var from = new URL(document.referrer);
        if (from.origin === window.location.origin && from.pathname !== window.location.pathname) {
          event.preventDefault();
          window.history.back();
        }
      } catch (e) {
        /* 来源地址无法解析时按链接跳转 */
      }
    }
  });

  document.addEventListener('keydown', function (event) {
    var panel = document.querySelector('[data-jf-m-panel].is-open');
    if (event.key === 'Escape') {
      if (panel) closePanel(panel);
      document.querySelectorAll('details[data-jf-m-sheet][open]').forEach(function (sheet) { sheet.open = false; });
      return;
    }
    if (event.key !== 'Tab' || !panel) return;
    var items = focusables(panel);
    if (!items.length) return;
    var first = items[0];
    var last = items[items.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  document.querySelectorAll('details[data-jf-m-sheet]').forEach(function (sheet) {
    sheet.addEventListener('toggle', function () {
      lock(!!document.querySelector('details[data-jf-m-sheet][open], [data-jf-m-panel].is-open'));
    });
  });

  document.querySelectorAll('.jf-m-chips').forEach(function (bar) {
    var active = bar.querySelector(':scope > .is-active');
    if (!active || bar.scrollWidth <= bar.clientWidth) return;
    var box = bar.getBoundingClientRect();
    var item = active.getBoundingClientRect();
    bar.scrollLeft += item.left - box.left - (box.width - item.width) / 2;
  });

  function track(selector, name) {
    var el = document.querySelector(selector);
    if (!el) return;
    var sync = function () {
      if (el.offsetHeight) root.style.setProperty(name, el.offsetHeight + 'px');
    };
    sync();
    if (window.ResizeObserver) new ResizeObserver(sync).observe(el);
  }

  track('.jf-m-actionbar', '--jf-m-actionbar-h');
  track('.jalen-ve-bar', '--jf-m-ve-h');

  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    document.querySelectorAll('[data-jf-m-panel].is-open').forEach(closePanel);
  });
})();
