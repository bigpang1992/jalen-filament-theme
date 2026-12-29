(function () {
  var root = document.querySelector('[data-jf-cs]');
  if (!root) {
    return;
  }

  var panel = root.querySelector('[id$="cs-panel"]');
  var log = root.querySelector('[data-jf-cs-log]');
  var form = root.querySelector('[data-jf-cs-form]');
  var input = root.querySelector('[data-jf-cs-input]');
  var toggle = root.querySelector('[data-jf-cs-toggle]');
  var closeBtn = root.querySelector('[data-jf-cs-close]');
  var sendBtn = form ? form.querySelector('button[type="submit"]') : null;
  var sid = '';
  var pollTimer = 0;
  var opened = false;
  var busy = false;
  var lastLinks = [];

  function headers() {
    return {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': root.getAttribute('data-csrf') || '',
      'X-Requested-With': 'XMLHttpRequest',
    };
  }

  function addMsg(role, body, extraClass) {
    var el = document.createElement('div');
    el.className = 'jf-cs__msg jf-cs__msg--' + role + (extraClass ? (' ' + extraClass) : '');
    el.textContent = body;
    log.appendChild(el);
    log.scrollTop = log.scrollHeight;
  }

  function appendLinks(links) {
    if (!links || !links.length) {
      return;
    }
    var wrap = document.createElement('div');
    wrap.className = 'jf-cs__links';
    var count = 0;
    links.forEach(function (link) {
      if (!link || !link.url || !link.label) {
        return;
      }
      var a = document.createElement('a');
      a.className = 'jf-cs__link';
      a.href = link.url;
      a.textContent = link.label;
      wrap.appendChild(a);
      count += 1;
    });
    if (count > 0) {
      log.appendChild(wrap);
      log.scrollTop = log.scrollHeight;
    }
  }

  function renderHistory(rows) {
    log.innerHTML = '';
    if (!rows || !rows.length) {
      addMsg('system', root.getAttribute('data-welcome') || '');
    } else {
      rows.forEach(function (row) {
        addMsg(row.role || 'assistant', row.body || '');
      });
    }
    appendLinks(lastLinks);
  }

  function request(url, options) {
    return fetch(url, options).then(function (res) {
      return res.json().then(function (data) {
        return { ok: res.ok, status: res.status, data: data };
      }).catch(function () {
        return { ok: false, status: res.status, data: {} };
      });
    });
  }

  function setBusy(next) {
    busy = next;
    if (sendBtn) {
      sendBtn.disabled = next;
    }
    if (input) {
      input.disabled = next;
    }
  }

  function openSession() {
    return request(root.getAttribute('data-session'), {
      method: 'POST',
      headers: headers(),
      credentials: 'same-origin',
      body: '{}',
    }).then(function (res) {
      if (!res.ok) {
        addMsg('system', res.status === 429 ? root.getAttribute('data-rate') : root.getAttribute('data-failed'));
        return;
      }
      sid = res.data.sid || '';
      renderHistory(res.data.history || []);
    }).catch(function () {
      addMsg('system', root.getAttribute('data-failed') || '');
    });
  }

  function poll() {
    if (!opened || busy) {
      return;
    }
    var url = root.getAttribute('data-history') + (sid ? ('?sid=' + encodeURIComponent(sid)) : '');
    request(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (res) {
      if (res.ok && res.data.history) {
        sid = res.data.sid || sid;
        renderHistory(res.data.history);
      }
    }).catch(function () {});
  }

  function setOpen(next) {
    opened = next;
    panel.hidden = !next;
    toggle.setAttribute('aria-expanded', next ? 'true' : 'false');
    if (next) {
      if (!sid) {
        openSession();
      }
      pollTimer = window.setInterval(poll, 8000);
      input.focus();
    } else if (pollTimer) {
      window.clearInterval(pollTimer);
      pollTimer = 0;
    }
  }

  toggle.addEventListener('click', function () {
    setOpen(panel.hidden);
  });
  closeBtn.addEventListener('click', function () {
    setOpen(false);
  });

  if (input && form) {
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.dispatchEvent(new Event('submit', { cancelable: true }));
        }
      }
    });
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (busy) {
      return;
    }
    var question = (input.value || '').trim();
    if (!question) {
      return;
    }
    setBusy(true);
    addMsg('user', question);
    addMsg('system', root.getAttribute('data-sending') || '', 'jf-cs__msg--pending');
    input.value = '';
    request(root.getAttribute('data-ask'), {
      method: 'POST',
      headers: headers(),
      credentials: 'same-origin',
      body: JSON.stringify({ question: question, sid: sid || null }),
    }).then(function (res) {
      if (!res.ok) {
        addMsg('system', res.status === 429 ? root.getAttribute('data-rate') : (res.data.message || root.getAttribute('data-failed')));
        return;
      }
      sid = res.data.sid || sid;
      lastLinks = res.data.links || [];
      renderHistory(res.data.history || []);
    }).catch(function () {
      addMsg('system', root.getAttribute('data-failed') || '');
    }).then(function () {
      setBusy(false);
    });
  });
})();
