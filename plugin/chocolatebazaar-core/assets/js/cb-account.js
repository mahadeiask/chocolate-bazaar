/* Chocolate Bazaar - حساب کاربری */
(function () {
  'use strict';

  var cfg = window.cbAcc || { locations: [] };

  function norm(s) {
    return String(s || '').replace(/\u064A/g, '\u06CC').replace(/\u0643/g, '\u06A9').replace(/[\s\u200c\u200f]+/g, '');
  }

  function citiesOf(province) {
    var n = norm(province);
    var p = (cfg.locations || []).filter(function (x) { return norm(x.n) === n; })[0];
    var c = p ? p.c.slice() : [];
    if (cfg.allowOther && c.length) { c.push(cfg.otherCity); }
    return c;
  }

  /* استان ← شهرهای همان استان */
  function bindPair(form) {
    var prov = form.querySelector('[data-cb-province]');
    var city = form.querySelector('[data-cb-city]');
    if (!prov || !city) { return; }
    prov.addEventListener('change', function () {
      var list = citiesOf(prov.value);
      city.innerHTML = '';
      var first = document.createElement('option');
      first.value = '';
      first.textContent = list.length ? 'انتخاب شهر' : 'ابتدا استان را انتخاب کنید';
      city.appendChild(first);
      list.forEach(function (c) {
        var o = document.createElement('option');
        o.value = c;
        o.textContent = c;
        city.appendChild(o);
      });
    });
  }
  Array.prototype.forEach.call(document.querySelectorAll('.cbt-acc form'), bindPair);

  /* تأیید قبل از حذف */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('[data-cb-confirm]');
    if (f && !window.confirm(f.getAttribute('data-cb-confirm'))) { e.preventDefault(); }
  });

  /* پیش‌نمایش عکس پروفایل */
  var file = document.querySelector('[data-cb-avatar]');
  if (file) {
    file.addEventListener('change', function () {
      var img = document.querySelector('.cbt-avatar-row .cbt-avatar');
      if (!file.files || !file.files[0] || !img || img.tagName !== 'IMG') { return; }
      img.src = URL.createObjectURL(file.files[0]);
    });
  }
})();
