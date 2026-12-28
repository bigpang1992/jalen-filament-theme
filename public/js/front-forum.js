(function () {
  'use strict';

  var reply = document.querySelector('[data-forum-reply]');
  if (reply) {
    var quoteInput = reply.querySelector('input[name="quote_id"]');
    var quoting = reply.querySelector('[data-forum-quoting]');
    var body = reply.querySelector('textarea[name="body"]');

    document.querySelectorAll('[data-forum-quote]').forEach(function (link) {
      link.addEventListener('click', function (event) {
        event.preventDefault();
        quoteInput.value = link.getAttribute('data-forum-quote');
        quoting.querySelector('b').textContent = link.getAttribute('data-forum-author');
        quoting.hidden = false;
        reply.scrollIntoView({ behavior: 'smooth', block: 'center' });
        body.focus({ preventScroll: true });
      });
    });

    reply.querySelector('[data-forum-unquote]').addEventListener('click', function () {
      quoteInput.value = '';
      quoting.hidden = true;
    });
  }

  document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-forum-confirm');
    if (message && !window.confirm(message)) {
      event.preventDefault();
      return;
    }
    var form = event.target;
    if (event.defaultPrevented || !form.matches('.jf-forum-compose form, [data-forum-reply]')) {
      return;
    }
    if (form.dataset.forumSubmitting) {
      event.preventDefault();
      return;
    }
    form.dataset.forumSubmitting = '1';
    window.setTimeout(function () { delete form.dataset.forumSubmitting; }, 5000);
  });

  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-forum-submitting]').forEach(function (form) {
      delete form.dataset.forumSubmitting;
    });
  });

  var board = document.querySelector('[data-forum-board]');
  if (board) {
    board.addEventListener('change', function () {
      window.location.href = board.value;
    });
  }

  var menu = document.querySelector('.jf-forum-menu');
  if (menu) {
    document.addEventListener('click', function (event) {
      if (menu.open && !menu.contains(event.target)) {
        menu.open = false;
      }
    });
  }
})();
