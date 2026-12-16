(function () {
  function copyLabels(btn) {
    var script = document.querySelector('script[data-copy-ok]');
    return {
      ok: (btn && btn.getAttribute('data-copy-ok')) || (script && script.getAttribute('data-copy-ok')) || 'Copied',
      fail: (btn && btn.getAttribute('data-copy-fail')) || (script && script.getAttribute('data-copy-fail')) || 'Copy failed',
    };
  }

  function feedback(btn, ok) {
    if (!btn) return;
    var labels = copyLabels(btn);
    var original = btn.getAttribute('data-label') || btn.textContent;
    btn.setAttribute('data-label', original);
    btn.textContent = ok ? labels.ok : labels.fail;
    btn.disabled = true;
    window.setTimeout(function () {
      btn.textContent = original;
      btn.disabled = false;
    }, 1600);
  }

  function resolveTarget(root) {
    var sel = root.getAttribute('data-copy-target');
    if (!sel) return null;
    return document.querySelector(sel);
  }

  function readText(el) {
    if (!el) return '';
    if (typeof el.value === 'string') return el.value;
    return el.textContent || '';
  }

  function copyViaSelection(el, text) {
    if (el && (el.tagName === 'TEXTAREA' || el.tagName === 'INPUT')) {
      el.focus();
      el.select();
      try {
        return document.execCommand('copy');
      } finally {
        if (typeof el.setSelectionRange === 'function') {
          el.setSelectionRange(0, 0);
        }
        el.blur();
      }
    }

    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    try {
      return document.execCommand('copy');
    } finally {
      document.body.removeChild(ta);
    }
  }

  function copyText(el, text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text).catch(function () {
        if (!copyViaSelection(el, text)) {
          throw new Error('copy failed');
        }
      });
    }

    return new Promise(function (resolve, reject) {
      if (copyViaSelection(el, text)) {
        resolve();
      } else {
        reject(new Error('execCommand failed'));
      }
    });
  }

  document.addEventListener('click', function (event) {
    var btn = event.target.closest('[data-copy]');
    if (!btn) return;
    event.preventDefault();
    var el = resolveTarget(btn);
    var text = readText(el).trim();
    if (!text) {
      feedback(btn, false);
      return;
    }
    copyText(el, text).then(function () {
      feedback(btn, true);
    }).catch(function () {
      feedback(btn, false);
    });
  });
})();
