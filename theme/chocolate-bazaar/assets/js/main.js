/* Chocolate Bazaar - رفتارهای قالب */
(function () {
  'use strict';

  var body = document.body;
  var PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
  var ARABIC = '٠١٢٣٤٥٦٧٨٩';

  function toLatin(t) {
    return String(t || '').replace(/[۰-۹٠-٩]/g, function (c) {
      var i = PERSIAN.indexOf(c);
      if (i < 0) { i = ARABIC.indexOf(c); }
      return String(i);
    });
  }

  /* ---------- منو و فیلتر موبایل (کشو) ---------- */
  var overlay = document.getElementById('cbt-overlay');
  var targets = { menu: document.getElementById('cbt-drawer'), filters: document.getElementById('cbt-filters') };
  var openEl = null;

  function openPanel(key) {
    var el = targets[key];
    if (!el) { return; }
    closePanel();
    el.classList.add('is-open');
    openEl = el;
    if (overlay) { overlay.hidden = false; }
    body.classList.add('cbt-lock');
  }

  function closePanel() {
    if (openEl) { openEl.classList.remove('is-open'); openEl = null; }
    if (overlay) { overlay.hidden = true; }
    body.classList.remove('cbt-lock');
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-cb-open]');
    if (opener) { e.preventDefault(); openPanel(opener.getAttribute('data-cb-open')); return; }
    if (e.target.closest('[data-cb-close]') || e.target === overlay) { closePanel(); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closePanel(); } });
  window.addEventListener('resize', function () { if (window.innerWidth > 900) { closePanel(); } });

  /* ---------- سایه‌ی هدر هنگام اسکرول ---------- */
  var header = document.getElementById('cbt-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-stuck', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- دکمه‌های انتخاب وزن/گزینه (به‌جای لیست کشویی) ---------- */
  function buildPills(table) {
    Array.prototype.forEach.call(table.querySelectorAll('select'), function (sel) {
      var holder = sel.parentNode.querySelector('.cbt-pills');
      if (!holder) {
        holder = document.createElement('div');
        holder.className = 'cbt-pills';
        sel.parentNode.insertBefore(holder, sel.nextSibling);
      }
      holder.innerHTML = '';
      Array.prototype.forEach.call(sel.options, function (opt) {
        if (!opt.value) { return; }
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'cbt-pill' + (opt.value === sel.value ? ' is-active' : '');
        b.textContent = opt.textContent;
        b.disabled = opt.disabled;
        b.addEventListener('click', function () {
          sel.value = (sel.value === opt.value) ? '' : opt.value;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
          if (window.jQuery) { window.jQuery(sel).trigger('change'); }
          buildPills(table);
        });
        holder.appendChild(b);
      });
    });
    table.classList.add('cbt-has-pills');
  }

  function initVariations() {
    Array.prototype.forEach.call(document.querySelectorAll('table.variations'), buildPills);
  }

  /* ---------- دکمه‌های + و - تعداد ---------- */
  function initQty(ctx) {
    Array.prototype.forEach.call((ctx || document).querySelectorAll('.quantity'), function (q) {
      var input = q.querySelector('input.qty');
      if (!input || q.getAttribute('data-cbt') === '1' || input.type === 'hidden') { return; }
      q.setAttribute('data-cbt', '1');

      function mk(txt, label, dir) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'cbt-qty-btn';
        b.textContent = txt;
        b.setAttribute('aria-label', label);
        b.addEventListener('click', function () {
          var step = parseFloat(input.step) || 1;
          var min = input.min === '' ? 0 : parseFloat(input.min);
          var max = input.max === '' ? Infinity : parseFloat(input.max);
          var val = (parseFloat(input.value) || 0) + dir * step;
          input.value = Math.max(min, Math.min(max, val));
          input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        return b;
      }
      q.insertBefore(mk('−', 'کم کردن', -1), q.firstChild);
      q.appendChild(mk('+', 'زیاد کردن', 1));
    });
  }

  /* ---------- صحنه‌ی هیرو: با کلیک روی کره، محصولات چند دور دورش می‌چرخند و بعد سر جایشان برمی‌گردند ---------- */
  function initScene() {
    var scene = document.querySelector('[data-cbt-scene]');
    if (!scene) { return; }
    var hit = scene.querySelector('.cbt-scene__hit');
    if (!hit) { return; }
    var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var running = false;
    function orbit() {
      if (running || still) { return; }
      running = true;
      scene.classList.add('is-orbit');
      setTimeout(function () { scene.classList.remove('is-orbit'); running = false; }, 3000);
    }
    hit.addEventListener('click', orbit);
    hit.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); orbit(); } });
  }

  function init() {
    initVariations();
    initQty();
    initScene();
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }

  if (window.jQuery) {
    var $ = window.jQuery;
    $(document).on('woocommerce_update_variation_values reset_data found_variation', 'form.variations_form', initVariations);
    $(document.body).on('updated_cart_totals updated_checkout', function () { initQty(); });
  }

  /* ---------- هدر هوشمند: با اسکرول به پایین ردیف لوگو/جستجو/سبد بالا می‌رود؛ با اسکرول به بالا برمی‌گردد ---------- */
  var main = document.getElementById('cbt-header-main');
  if (header && main) {
    var nav = header.querySelector('.cbt-nav');
    var lastY = window.pageYOffset;
    var ticking = false;

    var hideAmount = function () {
      var navShown = nav && window.getComputedStyle(nav).display !== 'none';
      return navShown ? main.offsetHeight : header.offsetHeight; // دسکتاپ: منو می‌ماند؛ موبایل: کل هدر
    };

    var update = function () {
      var y = window.pageYOffset;
      var d = y - lastY;
      if (Math.abs(d) < 8) { return; }
      if (d > 0 && y > 160) {
        header.style.setProperty('--cbt-hide', hideAmount() + 'px');
        header.classList.add('is-hidden');
      } else if (d < 0) {
        header.classList.remove('is-hidden');
      }
      lastY = y;
    };

    window.addEventListener('scroll', function () {
      if (ticking) { return; }
      ticking = true;
      window.requestAnimationFrame(function () { update(); ticking = false; });
    }, { passive: true });
    header.addEventListener('focusin', function () { header.classList.remove('is-hidden'); });
  }

  /* ---------- اسلایدر محصولات: ۴تا ۴تا با فلش، Shift+اسکرول یا کشیدن ---------- */
  Array.prototype.forEach.call(document.querySelectorAll('[data-cbt-slider]'), function (box) {
    var track = box.querySelector('ul.products');
    var sec = box.closest('section');
    if (!track || !sec) { return; }
    var prev = sec.querySelector('[data-cbt-arrow="prev"]');
    var next = sec.querySelector('[data-cbt-arrow="next"]');
    var rtl = window.getComputedStyle(track).direction === 'rtl';

    function step(dir) {
      track.scrollBy({ left: (rtl ? -1 : 1) * dir * track.clientWidth, behavior: 'smooth' });
    }
    function refresh() {
      var max = track.scrollWidth - track.clientWidth - 2;
      var pos = Math.abs(track.scrollLeft);
      if (prev) { prev.disabled = pos <= 2; }
      if (next) { next.disabled = pos >= max; }
    }
    if (prev) { prev.addEventListener('click', function () { step(-1); }); }
    if (next) { next.addEventListener('click', function () { step(1); }); }
    track.addEventListener('scroll', refresh, { passive: true });
    window.addEventListener('resize', refresh);
    refresh();
  });

  /* ---------- جستجوی زنده در هدر ---------- */
  function bindSearch(form) {
    var input = form.querySelector('input[type=search]');
    if (!input || !window.cbtCfg) { return; }
    var box = document.createElement('div');
    box.className = 'cbt-sbox';
    box.hidden = true;
    form.appendChild(box);
    var timer;
    var seq = 0;

    function close() { box.hidden = true; }

    function render(data, q) {
      box.innerHTML = '';
      if (!data.items || !data.items.length) {
        var e = document.createElement('div');
        e.className = 'cbt-sbox__empty';
        e.textContent = 'محصولی با «' + q + '» پیدا نشد؛ عبارت دیگری امتحان کنید.';
        box.appendChild(e);
        box.hidden = false;
        return;
      }
      data.items.forEach(function (it) {
        var a = document.createElement('a');
        a.className = 'cbt-sbox__item';
        a.href = it.url;
        var im = document.createElement(it.img ? 'img' : 'span');
        im.className = 'cbt-sbox__img';
        if (it.img) { im.src = it.img; im.alt = ''; im.loading = 'lazy'; }
        a.appendChild(im);
        var t = document.createElement('span');
        t.className = 'cbt-sbox__t';
        var n = document.createElement('strong');
        n.textContent = it.title;
        t.appendChild(n);
        if (it.cat) {
          var c = document.createElement('small');
          c.textContent = it.cat;
          t.appendChild(c);
        }
        a.appendChild(t);
        var p = document.createElement('span');
        p.className = 'cbt-sbox__p';
        p.textContent = it.price;
        a.appendChild(p);
        box.appendChild(a);
      });
      var more = document.createElement('a');
      more.className = 'cbt-sbox__more';
      more.href = data.more;
      more.textContent = 'مشاهده همه ' + data.total + ' نتیجه';
      box.appendChild(more);
      box.hidden = false;
    }

    input.addEventListener('input', function () {
      var q = input.value.trim();
      clearTimeout(timer);
      if (q.length < 2) { close(); return; }
      timer = setTimeout(function () {
        var my = ++seq;
        fetch(window.cbtCfg.ajaxUrl + '?action=cb_search_suggest&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (d) { if (my === seq) { render(d, q); } })
          .catch(function () { close(); });
      }, 250);
    });

    input.addEventListener('focus', function () { if (box.childNodes.length) { box.hidden = false; } });
    input.addEventListener('keydown', function (e) {
      var links = Array.prototype.slice.call(box.querySelectorAll('a'));
      if (e.key === 'Escape') { close(); }
      if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && links.length && !box.hidden) {
        e.preventDefault();
        var cur = links.indexOf(document.activeElement);
        var nx = e.key === 'ArrowDown' ? Math.min(cur + 1, links.length - 1) : Math.max(cur - 1, 0);
        links[nx].focus();
      }
    });
    box.addEventListener('keydown', function (e) {
      var links = Array.prototype.slice.call(box.querySelectorAll('a'));
      var cur = links.indexOf(document.activeElement);
      if (e.key === 'ArrowDown' && cur < links.length - 1) { e.preventDefault(); links[cur + 1].focus(); }
      if (e.key === 'ArrowUp') { e.preventDefault(); if (cur > 0) { links[cur - 1].focus(); } else { input.focus(); } }
      if (e.key === 'Escape') { close(); input.focus(); }
    });
    document.addEventListener('click', function (e) { if (!form.contains(e.target)) { close(); } });
  }
  Array.prototype.forEach.call(document.querySelectorAll('.cbt-search'), bindSearch);

  /* ---------- کارت محصول: بعد از افزودن، «حذف از سبد» + کم/زیاد کردن تعداد (حداقل ۱) ---------- */
  var cart = { items: {}, count: 0 };
  var pending = {};
  var busy = {};

  function post(action, data) {
    var b = new URLSearchParams();
    b.append('action', action);
    Object.keys(data || {}).forEach(function (k) { b.append(k, data[k]); });
    return fetch(window.cbtCfg.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: b.toString()
    }).then(function (r) { return r.json(); });
  }

  function refreshFragments() {
    if (window.jQuery) { window.jQuery(document.body).trigger('wc_fragment_refresh'); }
  }

  function makeControls(pid, info) {
    var d = document.createElement('div');
    d.className = 'cbt-incart';
    d.setAttribute('data-pid', pid);
    d.setAttribute('data-key', info.key);
    d.innerHTML = '<div class="cbt-qty cbt-qty--card"><button type="button" class="cbt-qty-btn" data-act="dec" aria-label="کم کردن">−</button><span class="cbt-qty__n" aria-live="polite"></span><button type="button" class="cbt-qty-btn" data-act="inc" aria-label="زیاد کردن">+</button></div><button type="button" class="cbt-remove" data-act="remove">حذف از سبد خرید</button>';
    return d;
  }

  function applyCart() {
    Array.prototype.forEach.call(document.querySelectorAll('li.product a.add_to_cart_button[data-product_id]'), function (btn) {
      if (!btn.classList.contains('product_type_simple')) { return; }
      var pid = btn.getAttribute('data-product_id');
      var parent = btn.parentNode;
      var holder = parent.querySelector('.cbt-incart');
      var info = cart.items[pid];
      if (info) {
        if (!holder) {
          holder = makeControls(pid, info);
          parent.insertBefore(holder, btn.nextSibling);
        }
        holder.setAttribute('data-key', info.key);
        holder.querySelector('.cbt-qty__n').textContent = info.qty;
        holder.querySelector('[data-act="dec"]').disabled = info.qty <= 1;
        btn.classList.add('cbt-hide');
      } else {
        if (holder) { holder.remove(); }
        btn.classList.remove('cbt-hide');
        btn.classList.remove('added');
        btn.classList.remove('loading');
      }
    });
  }

  function takeState(res) {
    var s = res && (res.data && res.data.items ? res.data : (res.data && res.data.state ? res.data.state : null));
    if (s) {
      var items = {};
      Object.keys(s.items || {}).forEach(function (k) { items[k] = s.items[k]; });
      cart = { items: items, count: s.count || 0 };
    }
  }

  function syncCart() {
    post('cb_cart_state', {}).then(function (res) { takeState(res); applyCart(); }).catch(function () {});
  }

  function sendQty(key) {
    busy[key] = true;
    var q = pending[key];
    post('cb_cart_set', { key: key, qty: q }).then(function (res) {
      busy[key] = false;
      takeState(res);
      applyCart();
      refreshFragments();
      if (pending[key] !== q) { sendQty(key); }
    }).catch(function () { busy[key] = false; });
  }

  document.addEventListener('click', function (e) {
    var act = e.target.closest ? e.target.closest('.cbt-incart [data-act]') : null;
    if (!act) { return; }
    var holder = act.closest('.cbt-incart');
    var key = holder.getAttribute('data-key');
    var pid = holder.getAttribute('data-pid');
    var kind = act.getAttribute('data-act');

    if (kind === 'remove') {
      post('cb_cart_remove', { key: key }).then(function (res) { takeState(res); applyCart(); refreshFragments(); });
      return;
    }
    var cur = (cart.items[pid] && cart.items[pid].qty) || 1;
    var next = kind === 'inc' ? cur + 1 : Math.max(1, cur - 1); // صفر ممکن نیست
    if (next === cur) { return; }
    cart.items[pid].qty = next;
    holder.querySelector('.cbt-qty__n').textContent = next;
    holder.querySelector('[data-act="dec"]').disabled = next <= 1;
    pending[key] = next;
    if (!busy[key]) { sendQty(key); }
  });

  if (window.cbtCfg) {
    var m = /woocommerce_items_in_cart=(\d+)/.exec(document.cookie);
    if (m && m[1] !== '0') { syncCart(); }
    if (window.jQuery) {
      window.jQuery(document.body).on('added_to_cart', function () { syncCart(); });
    }
  }

  /* ---------- سبد خرید: تغییر تعداد فوری دیده می‌شود (بدون لودینگ)؛ هماهنگ‌سازی با سرور بی‌صدا انجام می‌شود ---------- */
  var timer = null;
  var cbusy = false;
  var again = false;
  var goTo = null;

  function parseNum(t) {
    var d = toLatin(t).replace(/[^\d]/g, '');
    return d ? parseInt(d, 10) : 0;
  }
  function unitAmount(scope) {
    return scope ? (scope.querySelector('ins .woocommerce-Price-amount') || scope.querySelector('.woocommerce-Price-amount')) : null;
  }
  function setAmount(el, num) {
    if (!el) { return; }
    var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
    var node;
    while ((node = walker.nextNode())) {
      if (/[\d۰-۹٠-٩]/.test(node.nodeValue)) {
        var persian = /[۰-۹]/.test(node.nodeValue);
        var sep = node.nodeValue.indexOf('٬') > -1 ? '٬' : ',';
        var str = String(Math.max(0, Math.round(num))).replace(/\B(?=(\d{3})+(?!\d))/g, sep);
        if (persian) { str = str.replace(/\d/g, function (d) { return PERSIAN.charAt(d); }); }
        node.nodeValue = node.nodeValue.replace(/[\d۰-۹٠-٩][\d۰-۹٠-٩,٬.]*/, str);
        return;
      }
    }
  }

  /* قیمت ردیف و جمع کل را همان لحظه (قبل از پاسخ سرور) تغییر می‌دهد */
  function optimistic(input) {
    var row = input.closest('tr.cart_item');
    if (!row) { return; }
    var unitEl = unitAmount(row.querySelector('.product-price'));
    var subEl = row.querySelector('.product-subtotal .woocommerce-Price-amount');
    if (!unitEl || !subEl) { return; }
    var qty = Math.max(0, parseFloat(input.value) || 0);
    var oldSub = parseNum(subEl.textContent);
    var newSub = parseNum(unitEl.textContent) * qty;
    setAmount(subEl, newSub);
    var delta = newSub - oldSub;
    ['.cart_totals .cart-subtotal .woocommerce-Price-amount', '.cart_totals .order-total .woocommerce-Price-amount'].forEach(function (sel) {
      var el = document.querySelector(sel);
      if (el) { setAmount(el, parseNum(el.textContent) + delta); }
    });
  }

  function formEl() { return document.querySelector('form.woocommerce-cart-form'); }

  function updateCart() {
    timer = null;
    if (cbusy) { again = true; return; }
    var f = formEl();
    var btn = f && f.querySelector('button[name="update_cart"], input[name="update_cart"]');
    if (!btn) { return; }
    btn.disabled = false;
    btn.removeAttribute('aria-disabled');
    cbusy = true;
    document.body.classList.add('cbt-autoupd');
    btn.click();
  }

  document.addEventListener('change', function (e) {
    var t = e.target;
    if (!t.closest || !t.closest('.woocommerce-cart-form') || !t.matches('input.qty')) { return; }
    optimistic(t);
    clearTimeout(timer);
    timer = setTimeout(updateCart, 700);
  });

  document.addEventListener('click', function (e) {
    var go = e.target.closest ? e.target.closest('a.checkout-button') : null;
    if (!go || (!timer && !cbusy)) { return; }
    // هنوز تغییری ثبت نشده؛ اول عدد نهایی ذخیره شود، بعد به مرحله‌ی بعد برویم
    e.preventDefault();
    goTo = go.href;
    if (timer) { clearTimeout(timer); updateCart(); }
  });

  if (window.jQuery) {
    window.jQuery(document.body).on('updated_cart_totals', function () {
      cbusy = false;
      Array.prototype.forEach.call(document.querySelectorAll('.woocommerce-notices-wrapper .woocommerce-message'), function (n) { n.remove(); });
      document.body.classList.remove('cbt-autoupd');
      if (goTo) { var u = goTo; goTo = null; window.location.href = u; return; }
      if (again) { again = false; timer = setTimeout(updateCart, 200); }
    });
  }
})();


/* ---------- اسلایدر بنر بالای صفحه ---------- */
(function () {
  'use strict';
  var root = document.querySelector('[data-cbt-heroslider]');
  if (!root) { return; }
  var slides = Array.prototype.slice.call(root.querySelectorAll('.cbt-slide'));
  var dots = Array.prototype.slice.call(root.querySelectorAll('.cbt-slide-dots button'));
  var n = slides.length;
  if (n < 2) { return; }
  var secs = parseFloat(root.getAttribute('data-autoplay')) || 0;
  var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var cur = 0;
  var timer = null;
  var paused = false;
  root.style.setProperty('--cbt-dur', secs + 's');

  function schedule() {
    clearTimeout(timer);
    root.classList.remove('is-running');
    if (!secs || paused || still || document.hidden) { return; }
    void root.offsetWidth; // ریستارت نوار پیشرفت
    root.classList.add('is-running');
    timer = setTimeout(function () { go(cur + 1); }, secs * 1000);
  }

  function go(i) {
    i = (i + n) % n;
    if (i === cur) { return; }
    slides[cur].classList.remove('is-active');
    slides[cur].setAttribute('aria-hidden', 'true');
    slides[i].classList.add('is-active');
    slides[i].removeAttribute('aria-hidden');
    dots.forEach(function (d, k) { d.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
    cur = i;
    schedule();
  }

  root.addEventListener('click', function (e) {
    var a = e.target.closest('.cbt-slide-arrow');
    if (a) { go(cur + (a.getAttribute('data-dir') === 'next' ? 1 : -1)); return; }
    var d = e.target.closest('.cbt-slide-dots button');
    if (d) { go(parseInt(d.getAttribute('data-i'), 10)); }
  });

  function pause() { paused = true; clearTimeout(timer); root.classList.add('is-paused'); }
  function resume() { paused = false; root.classList.remove('is-paused'); schedule(); }
  root.addEventListener('mouseenter', pause);
  root.addEventListener('mouseleave', resume);
  root.addEventListener('focusin', pause);
  root.addEventListener('focusout', resume);
  document.addEventListener('visibilitychange', function () { if (document.hidden) { clearTimeout(timer); } else { schedule(); } });

  /* کشیدن انگشت روی موبایل */
  var sx = null;
  root.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') { sx = e.clientX; } });
  root.addEventListener('pointerup', function (e) {
    if (sx === null) { return; }
    var dx = e.clientX - sx;
    sx = null;
    if (Math.abs(dx) > 50) { go(cur + (dx < 0 ? 1 : -1)); }
  });

  schedule();
})();
