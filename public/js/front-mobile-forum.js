(function () {
  'use strict';

  var entry = document.querySelector('[data-jf-m-forum-reply]');
  var reply = document.querySelector('[data-forum-reply]');
  var body = reply && reply.querySelector('textarea[name="body"]');
  if (!entry || !body) return;

  entry.addEventListener('click', function (event) {
    event.preventDefault();
    (reply.closest('#reply') || reply).scrollIntoView({ block: 'start' });
    body.focus({ preventScroll: true });
  });
})();
