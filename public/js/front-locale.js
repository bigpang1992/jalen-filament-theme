(function () {
  function closeLocale(el) {
    if (el && el.hasAttribute('open')) {
      el.removeAttribute('open');
    }
  }

  function bind(el) {
    document.addEventListener('click', function (event) {
      if (!el.contains(event.target)) {
        closeLocale(el);
      }
    });

    el.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        closeLocale(el);
        var trigger = el.querySelector('.jf-locale__trigger');
        if (trigger) {
          trigger.focus();
        }
      }
    });

    el.addEventListener('toggle', function () {
      if (!el.open) {
        return;
      }
      document.querySelectorAll('[data-jf-locale][open]').forEach(function (other) {
        if (other !== el) {
          closeLocale(other);
        }
      });
    });
  }

  document.querySelectorAll('[data-jf-locale]').forEach(bind);
})();
