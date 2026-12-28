(function () {
  'use strict';

  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function setupGallery(gallery) {
    var track = gallery.querySelector('[data-jf-m-gallery-track]');
    var thumbs = gallery.querySelector('[data-jf-m-gallery-thumbs]');
    if (!track || !thumbs) return;
    var slides = Array.prototype.slice.call(track.querySelectorAll('[data-jf-m-gallery-slide]'));
    var buttons = Array.prototype.slice.call(thumbs.querySelectorAll('[data-jf-m-gallery-go]'));
    var now = gallery.querySelector('[data-jf-m-gallery-now]');
    var current = 0;
    var frame = 0;
    thumbs.hidden = false;

    function offsetOf(slide) {
      var box = track.getBoundingClientRect();
      var item = slide.getBoundingClientRect();
      return item.left - box.left;
    }

    function mark(index) {
      current = index;
      if (now) now.textContent = String(index + 1);
      buttons.forEach(function (button, i) {
        var active = i === index;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      var active = buttons[index];
      if (active && thumbs.scrollWidth > thumbs.clientWidth) {
        var bar = thumbs.getBoundingClientRect();
        var thumb = active.getBoundingClientRect();
        thumbs.scrollLeft += thumb.left - bar.left - (bar.width - thumb.width) / 2;
      }
    }

    function sync() {
      frame = 0;
      var best = 0;
      var distance = Infinity;
      slides.forEach(function (slide, i) {
        var d = Math.abs(offsetOf(slide));
        if (d < distance) {
          distance = d;
          best = i;
        }
      });
      if (best !== current) mark(best);
    }

    track.addEventListener('scroll', function () {
      if (!frame) frame = window.requestAnimationFrame(sync);
    }, { passive: true });

    thumbs.addEventListener('click', function (event) {
      var button = event.target.closest('[data-jf-m-gallery-go]');
      if (!button) return;
      var index = Number(button.getAttribute('data-jf-m-gallery-go'));
      var slide = slides[index];
      if (!slide) return;
      track.scrollBy({ left: offsetOf(slide), behavior: reduced ? 'auto' : 'smooth' });
      mark(index);
    });

    sync();
  }

  function setupStepper(stepper) {
    var input = stepper.querySelector('input[type="number"]');
    if (!input) return;
    var min = input.min === '' ? 0 : Number(input.min);
    var max = input.max === '' ? 99 : Number(input.max);
    var buttons = Array.prototype.slice.call(stepper.querySelectorAll('[data-jf-m-step]'));

    function value() {
      var n = parseInt(input.value, 10);
      return isNaN(n) ? min : n;
    }

    function refresh() {
      buttons.forEach(function (button) {
        var next = value() + Number(button.getAttribute('data-jf-m-step'));
        button.disabled = next < min || next > max;
      });
    }

    buttons.forEach(function (button) {
      button.hidden = false;
      button.addEventListener('click', function () {
        input.value = String(Math.min(max, Math.max(min, value() + Number(button.getAttribute('data-jf-m-step')))));
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
    input.addEventListener('input', refresh);
    refresh();
  }

  function setupSku(form) {
    var hint = form.querySelector('[data-jf-m-sku-hint]');
    if (!hint) return;
    var refresh = function () { hint.hidden = !!form.querySelector('input[name="sku_id"]:checked'); };
    form.addEventListener('change', refresh);
    refresh();
  }

  function setupCart(form) {
    var boxes = Array.prototype.slice.call(document.querySelectorAll('input[form="' + form.id + '"][name="keys[]"]'));
    var checkout = document.querySelector('[data-jf-m-cart-checkout]');
    var dirty = function () { return boxes.some(function (box) { return box.checked !== box.defaultChecked; }); };
    var timer = 0;

    boxes.forEach(function (box) {
      box.addEventListener('change', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
          if (dirty()) form.submit();
        }, 400);
      });
    });

    if (!checkout) return;
    checkout.addEventListener('click', function (event) {
      if (!dirty()) return;
      event.preventDefault();
      window.clearTimeout(timer);
      fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
        .then(function (response) {
          if (!response.ok) throw new Error(String(response.status));
          window.location.href = checkout.href;
        })
        .catch(function () { form.submit(); });
    });
  }

  document.querySelectorAll('[data-jf-m-gallery]').forEach(setupGallery);
  document.querySelectorAll('[data-jf-m-stepper]').forEach(setupStepper);
  document.querySelectorAll('[data-jf-m-autosubmit]').forEach(function (form) {
    form.addEventListener('change', function () { form.submit(); });
  });

  var buy = document.getElementById('jf-mall-buy-form');
  if (buy) setupSku(buy);
  var cart = document.getElementById('jf-mall-cart-select');
  if (cart) setupCart(cart);
})();
