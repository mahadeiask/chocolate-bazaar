/* Chocolate Bazaar - پنل مدیریت */
(function () {
  'use strict';

  /* تأیید قبل از کارهای حساس (حذف، لغو) */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest ? e.target.closest('[data-cbm-confirm]') : null;
    if (f && !window.confirm(f.getAttribute('data-cbm-confirm'))) { e.preventDefault(); }
  });

  /* محاسبه‌ی زنده‌ی جمع هر ردیف و مبلغ نهایی هنگام تغییر قیمت/تعداد */
  var PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
  function latin(s) {
    return String(s || '').replace(/[۰-۹]/g, function (c) { return String(PERSIAN.indexOf(c)); });
  }
  function num(s) { var d = latin(s).replace(/[^\d]/g, ''); return d ? parseInt(d, 10) : 0; }
  function fmt(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }

  var form = document.querySelector('.cbm-items');
  if (!form) { return; }

  function setAmount(el, n) {
    if (!el) { return; }
    var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
    var node;
    while ((node = walker.nextNode())) {
      if (/[\d۰-۹]/.test(node.nodeValue)) {
        node.nodeValue = node.nodeValue.replace(/[\d۰-۹][\d۰-۹,٬.]*/, fmt(n));
        return;
      }
    }
  }

  function recalc() {
    var sum = 0;
    Array.prototype.forEach.call(form.querySelectorAll('tbody tr'), function (tr) {
      var p = tr.querySelector('[data-cbm-price]');
      var q = tr.querySelector('[data-cbm-qty]');
      if (!p || !q) { return; }
      var line = num(p.value) * Math.max(1, parseInt(latin(q.value), 10) || 1);
      sum += line;
      setAmount(tr.querySelector('[data-cbm-line]'), line);
    });
    // مبلغ نهایی (بدون هزینه ارسال؛ بعد از ذخیره دقیق محاسبه می‌شود)
    var total = form.querySelector('[data-cbm-total]');
    if (total) { setAmount(total, sum); }
  }
  form.addEventListener('input', recalc);
})();
