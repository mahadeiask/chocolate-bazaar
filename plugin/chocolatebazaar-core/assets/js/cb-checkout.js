/* Chocolate Bazaar - انتخاب آدرس در صفحه پرداخت */
(function () {
  'use strict';

  var box = document.getElementById('cbt-addrpick');
  if (!box) { return; }

  var wrap = document.querySelector('.woocommerce-billing-fields__field-wrapper');
  var saveRow = box.querySelector('.cbt-addrpick__save');
  if (!wrap) { return; }

  var MAP = {
    first: 'billing_first_name', last: 'billing_last_name', phone: 'billing_phone', state: 'billing_state',
    city: 'billing_city', postcode: 'billing_postcode', address1: 'billing_address_1', address2: 'billing_address_2'
  };

  function setVal(id, val) {
    var el = document.getElementById(id);
    if (!el) { return; }
    el.value = val;
    if (window.jQuery) { window.jQuery(el).trigger('change'); } else { el.dispatchEvent(new Event('change', { bubbles: true })); }
  }

  function apply(refresh) {
    var r = box.querySelector('input[name="cb_addr_choice"]:checked');
    if (!r) { return; }

    Array.prototype.forEach.call(box.querySelectorAll('.cbt-addrcard'), function (c) {
      c.classList.toggle('is-selected', c.contains(r));
    });

    if (r.value === 'new') {
      wrap.classList.remove('is-collapsed');
      if (saveRow) { saveRow.hidden = false; }
      ['state', 'city', 'postcode', 'address1', 'address2'].forEach(function (k) { setVal(MAP[k], ''); });
    } else {
      Object.keys(MAP).forEach(function (k) { setVal(MAP[k], r.getAttribute('data-' + k) || ''); });
      wrap.classList.add('is-collapsed');
      if (saveRow) { saveRow.hidden = true; }
    }
    if (refresh && window.jQuery) { window.jQuery(document.body).trigger('update_checkout'); }
  }

  box.addEventListener('change', function () { apply(true); });
  apply(false);

  // اگر ووکامرس خطای فیلدها نشان داد، فرم باز شود تا مشتری اصلاح کند
  if (window.jQuery) {
    window.jQuery(document.body).on('checkout_error', function () { wrap.classList.remove('is-collapsed'); });
  }
})();
