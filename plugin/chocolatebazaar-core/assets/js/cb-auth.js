/* Chocolate Bazaar - ورود و ثبت‌نام */
(function () {
  'use strict';

  var root = document.getElementById('cb-auth');
  var cfg = window.cbAuth;
  if (!root || !cfg) { return; }

  var state = {
    mode: 'login',      // login (کد پیامکی) | register | reset
    step: 'login',
    phone: '',
    token: '',
    stepToken: '',
    redirect: cfg.redirect || '/',
    timers: {},
    verifying: false,
    pwWarn: false
  };

  var els = {
    title: document.getElementById('cb-auth-title'),
    sub: document.getElementById('cb-auth-sub'),
    msg: document.getElementById('cb-msg'),
    progress: document.getElementById('cb-progress')
  };

  var PW_ENGLISH = 'رمز عبور فقط می‌تواند شامل حروف انگلیسی، عدد و نماد باشد (بدون حروف فارسی و فاصله). کیبورد را روی انگلیسی بگذارید.';

  var TITLES = {
    login: ['ورود به حساب کاربری', 'شماره موبایل یا نام کاربری و رمز عبور خود را وارد کنید.'],
    start: {
      login: ['ورود با کد تأیید', 'شماره موبایل خود را وارد کنید تا کد تأیید برایتان پیامک شود.'],
      register: ['ثبت‌نام', 'با شماره موبایل خود ثبت‌نام کنید؛ چند دقیقه بیشتر طول نمی‌کشد.'],
      reset: ['فراموشی رمز عبور', 'شماره موبایل حساب خود را وارد کنید تا کد تأیید برایتان پیامک شود.']
    },
    otp: ['کد تأیید', 'کد پیامک‌شده را وارد کنید.'],
    profile: ['مشخصات شما', 'نام و نام کاربری خود را وارد کنید.'],
    address: ['آدرس شما', 'آدرس تحویل سفارش‌ها را ثبت کنید.'],
    password: ['رمز عبور (اختیاری)', 'اگر دوست دارید رمز عبور هم بسازید تا بعداً بدون پیامک وارد شوید.'],
    email: ['ایمیل (اختیاری)', 'برای دریافت فاکتور و اطلاعیه‌ها ایمیل خود را ثبت و تأیید کنید.'],
    newpass: ['رمز عبور جدید', 'رمز عبور جدید خود را انتخاب کنید.']
  };

  var START_BACK = {
    login: 'بازگشت به ورود با رمز عبور',
    reset: 'بازگشت به ورود با رمز عبور',
    register: 'قبلاً ثبت‌نام کرده‌اید؟ وارد شوید'
  };

  /* ---------- ابزارها ---------- */

  function q(sel, ctx) { return (ctx || root).querySelector(sel); }
  function qa(sel, ctx) { return Array.prototype.slice.call((ctx || root).querySelectorAll(sel)); }

  var PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
  var ARABIC = '٠١٢٣٤٥٦٧٨٩';
  function toLatin(s) {
    return String(s || '').replace(/[۰-۹٠-٩]/g, function (c) {
      var i = PERSIAN.indexOf(c);
      if (i < 0) { i = ARABIC.indexOf(c); }
      return String(i);
    });
  }

  function norm(s) {
    return String(s || '')
      .replace(/\u064A/g, '\u06CC')
      .replace(/\u0643/g, '\u06A9')
      .replace(/[\s\u200c\u200f]+/g, '');
  }

  function fmt(sec) {
    var m = Math.floor(sec / 60);
    var s = sec % 60;
    return m + ':' + (s < 10 ? '0' : '') + s;
  }

  /* قوانین رمز عبور (سمت سرور هم بررسی می‌شود) */
  function pwError(pw) {
    if (/[^\x21-\x7E]/.test(pw)) { return PW_ENGLISH; }
    if (pw.length < 8 || pw.length > 64) { return 'رمز عبور باید بین ۸ تا ۶۴ کاراکتر باشد.'; }
    if (!/[A-Za-z]/.test(pw) || !/\d/.test(pw)) { return 'رمز عبور باید حداقل یک حرف انگلیسی و یک عدد داشته باشد.'; }
    return '';
  }

  function pwGuard(inp) {
    inp.addEventListener('input', function () {
      var bad = /[^\x21-\x7E]/.test(inp.value);
      inp.classList.toggle('is-invalid', bad);
      if (bad) {
        msg(PW_ENGLISH, 'error');
        state.pwWarn = true;
      } else if (state.pwWarn) {
        msg('');
        state.pwWarn = false;
      }
    });
  }

  function post(action, data) {
    if (cfg.preview) {
      return Promise.resolve({ success: false, data: { message: 'پیش‌نمایش مدیر: ارسال غیرفعال است.', code: 'preview' } });
    }
    var body = new URLSearchParams();
    body.append('action', 'cb_auth_' + action);
    Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
    return fetch(cfg.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (r) { return r.json(); })
      .then(function (j) {
        if (j && typeof j.success === 'boolean') { return j; }
        throw new Error('bad response');
      })
      .catch(function () {
        return { success: false, data: { message: 'ارتباط با سرور برقرار نشد. اینترنت خود را بررسی کنید و دوباره تلاش کنید.', code: 'network' } };
      });
  }

  function msg(text, type, action) {
    var el = els.msg;
    el.textContent = '';
    if (!text) {
      el.hidden = true;
      el.className = 'cb-msg';
      return;
    }
    el.className = 'cb-msg cb-msg--' + (type || 'error');
    el.appendChild(document.createTextNode(text));
    if (action) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'cb-msg__action';
      b.textContent = action.label;
      b.addEventListener('click', action.fn);
      el.appendChild(document.createTextNode(' '));
      el.appendChild(b);
    }
    el.hidden = false;
  }

  function setBusy(btn, on) {
    if (!btn) { return; }
    btn.disabled = !!on;
    btn.classList.toggle('is-busy', !!on);
  }

  function stopTimer(key) {
    if (state.timers[key]) {
      clearInterval(state.timers[key]);
      delete state.timers[key];
    }
  }

  function startTimer(key, secs, tick, done) {
    stopTimer(key);
    var end = Date.now() + secs * 1000;
    function step() {
      var left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
      tick(left);
      if (left <= 0) {
        stopTimer(key);
        if (done) { done(); }
      }
    }
    state.timers[key] = setInterval(step, 500);
    step();
  }

  /* دکمه را برای چند ثانیه قفل می‌کند و شمارش معکوس نشان می‌دهد */
  function lockButton(btn, secs) {
    if (!btn) { return; }
    var original = btn.getAttribute('data-label') || btn.textContent;
    btn.setAttribute('data-label', original);
    btn.disabled = true;
    startTimer('lock_' + (btn.id || 'x'), secs, function (left) {
      btn.textContent = original + ' (' + left + ')';
    }, function () {
      btn.disabled = false;
      btn.textContent = original;
      msg('');
    });
  }

  function go(url) {
    if (cfg.preview) { msg('پیش‌نمایش مدیر: انتقال انجام نمی‌شود.', 'info'); return; }
    msg('در حال انتقال…', 'info');
    window.location.href = url || state.redirect;
  }

  function show(step, opts) {
    opts = opts || {};
    qa('.cb-step').forEach(function (s) { s.hidden = s.getAttribute('data-step') !== step; });
    state.step = step;
    root.setAttribute('data-step', step);

    var t = step === 'start' ? TITLES.start[state.mode] : TITLES[step];
    els.title.textContent = t[0];
    els.sub.textContent = t[1];

    if (step === 'start') { q('#cb-start-back').textContent = START_BACK[state.mode]; }

    var reg = ['profile', 'address', 'password', 'email'];
    var idx = reg.indexOf(step);
    els.progress.hidden = idx < 0;
    if (idx >= 0) {
      qa('li', els.progress).forEach(function (li, i) {
        li.className = i < idx ? 'is-done' : (i === idx ? 'is-active' : '');
      });
    }

    if (!opts.keepMsg) { msg(''); state.pwWarn = false; }

    if (!opts.noFocus) {
      var first = q('.cb-step[data-step="' + step + '"] input:not([type=hidden]):not([disabled]), .cb-step[data-step="' + step + '"] textarea');
      if (first) { setTimeout(function () { first.focus(); }, 60); }
    }
  }

  function setMode(mode) {
    state.mode = mode;
    if (state.step === 'start') { show('start', { noFocus: true }); } else { msg(''); }
  }

  /* به صفحه‌ی شماره موبایل می‌رود (ورود با کد / ثبت‌نام / فراموشی رمز) */
  function goStart(mode, prefill) {
    state.mode = mode;
    var digits = toLatin(prefill || '').replace(/[\s\-]/g, '');
    if (/^(\+98|0098|98|0)?9\d{9}$/.test(digits)) { q('#cb-phone').value = digits; }
    show('start');
  }

  /* ---------- ورود با رمز عبور ---------- */

  q('#cb-ident').addEventListener('input', function () {
    this.value = toLatin(this.value);
  });

  q('#cb-form-login').addEventListener('submit', function (e) {
    e.preventDefault();
    var f = this;
    var ident = toLatin(f.identifier.value.trim());
    var pass = f.password.value;
    if (!ident || !pass) { msg('شماره موبایل (یا نام کاربری) و رمز عبور را وارد کنید.'); return; }
    var btn = q('#cb-login-btn');
    setBusy(btn, true);
    msg('');
    post('password_login', { identifier: ident, password: pass, redirect_to: cfg.redirect }).then(function (res) {
      setBusy(btn, false);
      if (res.success) { go(res.data.redirect); return; }
      var d = res.data || {};
      if (d.code === 'bad_credentials') {
        msg(d.message, 'error', { label: 'ورود با کد تأیید', fn: function () { goStart('login', ident); } });
      } else {
        msg(d.message || 'ورود انجام نشد.');
      }
      if (d.wait) { lockButton(btn, d.wait); }
    });
  });

  q('#cb-to-otp').addEventListener('click', function () { goStart('login', q('#cb-ident').value); });
  q('#cb-to-forgot').addEventListener('click', function () { goStart('reset', q('#cb-ident').value); });
  q('#cb-to-register').addEventListener('click', function () { goStart('register', ''); });
  q('#cb-start-back').addEventListener('click', function () { show('login'); });

  /* ---------- شماره موبایل ---------- */

  q('#cb-phone').addEventListener('input', function () {
    this.value = toLatin(this.value).replace(/[^\d+]/g, '');
  });

  q('#cb-form-phone').addEventListener('submit', function (e) {
    e.preventDefault();
    var phone = toLatin(q('#cb-phone').value).replace(/[\s\-]/g, '');
    if (!/^(\+98|0098|98|0)?9\d{9}$/.test(phone)) {
      msg('شماره موبایل را درست وارد کنید؛ مثال: 09123456789');
      return;
    }
    sendOtp(phone, false);
  });

  function sendOtp(phone, resend) {
    var btn = resend ? q('#cb-resend') : q('#cb-send');
    setBusy(btn, true);
    msg('');
    post('send_otp', { phone: phone, mode: state.mode }).then(function (res) {
      setBusy(btn, false);
      if (!res.success) { return sendError(res.data || {}, btn); }
      state.phone = phone;
      q('#cb-masked').textContent = res.data.masked;
      buildBoxes(res.data.code_length || cfg.codeLength);
      show('otp');
      startExpiry(res.data.expires_in || cfg.expirySeconds);
      startResend(res.data.resend_in || cfg.resendSeconds);
    });
  }

  function sendError(d, btn) {
    var text = d.message || 'خطایی رخ داد؛ دوباره تلاش کنید.';
    if (d.code === 'not_registered') {
      msg(text, 'error', { label: 'ثبت‌نام کنید', fn: function () { setMode('register'); } });
      return;
    }
    if (d.code === 'already_registered') {
      msg(text, 'error', { label: 'وارد شوید', fn: function () { show('login'); } });
      return;
    }
    msg(text, 'error');
    if (d.wait && state.step === 'start') { lockButton(btn, d.wait); }
  }

  /* ---------- کد تأیید ---------- */

  var boxes = [];

  function buildBoxes(n) {
    var wrap = q('#cb-otp-boxes');
    wrap.innerHTML = '';
    boxes = [];
    for (var i = 0; i < n; i++) {
      var inp = document.createElement('input');
      inp.type = 'text';
      inp.inputMode = 'numeric';
      inp.autocomplete = i === 0 ? 'one-time-code' : 'off';
      inp.className = 'cb-otp__box';
      inp.setAttribute('aria-label', 'رقم ' + (i + 1));
      wrap.appendChild(inp);
      boxes.push(inp);
      bindBox(inp, i);
    }
  }

  function fillFrom(idx, digits) {
    for (var j = 0; j < digits.length && idx + j < boxes.length; j++) {
      boxes[idx + j].value = digits.charAt(j);
    }
    boxes[Math.min(idx + digits.length, boxes.length - 1)].focus();
  }

  function getCode() {
    return boxes.map(function (b) { return b.value; }).join('');
  }

  function clearBoxes() {
    boxes.forEach(function (b) { b.value = ''; });
    if (boxes[0]) { boxes[0].focus(); }
  }

  function bindBox(inp, idx) {
    inp.addEventListener('input', function () {
      var digits = toLatin(inp.value).replace(/\D/g, '');
      if (!digits) { inp.value = ''; return; }
      if (digits.length === 1) {
        inp.value = digits;
        if (idx < boxes.length - 1) { boxes[idx + 1].focus(); }
      } else {
        inp.value = '';
        fillFrom(idx, digits);
      }
      if (getCode().length === boxes.length) { verify(); }
    });
    inp.addEventListener('keydown', function (e) {
      if (e.key === 'Backspace' && !inp.value && idx > 0) {
        e.preventDefault();
        boxes[idx - 1].value = '';
        boxes[idx - 1].focus();
      } else if (e.key === 'ArrowLeft' && idx > 0) {
        e.preventDefault();
        boxes[idx - 1].focus();
      } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
        e.preventDefault();
        boxes[idx + 1].focus();
      }
    });
    inp.addEventListener('focus', function () { inp.select(); });
    inp.addEventListener('paste', function (e) {
      e.preventDefault();
      var text = (e.clipboardData || window.clipboardData).getData('text');
      var digits = toLatin(text).replace(/\D/g, '');
      if (digits) {
        fillFrom(idx, digits);
        if (getCode().length === boxes.length) { verify(); }
      }
    });
  }

  function startExpiry(secs) {
    var el = q('#cb-expiry');
    startTimer('expiry', secs, function (left) { el.textContent = fmt(left); }, function () {
      msg('کد منقضی شد؛ کد جدید دریافت کنید.', 'info');
    });
  }

  function startResend(secs) {
    var btn = q('#cb-resend');
    btn.disabled = true;
    startTimer('resend', secs, function (left) {
      btn.textContent = left > 0 ? 'ارسال مجدد کد (' + left + ')' : 'ارسال مجدد کد';
    }, function () { btn.disabled = false; });
  }

  q('#cb-form-otp').addEventListener('submit', function (e) { e.preventDefault(); verify(); });
  q('#cb-resend').addEventListener('click', function () { sendOtp(state.phone, true); });
  q('#cb-change-phone').addEventListener('click', function () {
    stopTimer('expiry');
    stopTimer('resend');
    show('start');
  });

  function verify() {
    var btn = q('#cb-verify');
    if (state.verifying || btn.disabled) { return; }
    var code = getCode();
    if (code.length !== boxes.length) { msg('کد تأیید را کامل وارد کنید.'); return; }

    state.verifying = true;
    setBusy(btn, true);
    msg('');
    post('verify_otp', { phone: state.phone, code: code, mode: state.mode, redirect_to: cfg.redirect }).then(function (res) {
      state.verifying = false;
      setBusy(btn, false);
      if (res.success) {
        if (res.data.next === 'redirect') { go(res.data.redirect); return; }
        state.token = res.data.token;
        stopTimer('expiry');
        stopTimer('resend');
        show(res.data.next === 'newpass' ? 'newpass' : 'profile');
        return;
      }
      var d = res.data || {};
      clearBoxes();
      msg(d.message || 'کد اشتباه است.');
      if (d.wait) { lockButton(btn, d.wait); }
      if (d.code === 'not_registered') {
        msg(d.message, 'error', { label: 'ثبت‌نام کنید', fn: function () { state.mode = 'register'; show('start'); } });
      }
    });
  }

  /* ---------- مشخصات ---------- */

  q('#cb-form-profile').addEventListener('submit', function (e) {
    e.preventDefault();
    msg('');
    var f = this;
    var first = f.first_name.value.trim();
    var last = f.last_name.value.trim();
    var user = f.username.value.trim();
    if (first.length < 2 || last.length < 2) { msg('نام و نام خانوادگی را وارد کنید.'); return; }
    if (!/^[A-Za-z0-9._-]{3,30}$/.test(user) || !/[A-Za-z]/.test(user)) {
      msg('نام کاربری باید ۳ تا ۳۰ کاراکتر انگلیسی باشد و حداقل یک حرف داشته باشد.');
      return;
    }
    var btn = q('button[type=submit]', f);
    setBusy(btn, true);
    post('register_profile', { token: state.token, first_name: first, last_name: last, username: user }).then(function (res) {
      setBusy(btn, false);
      if (res.success) { show('address'); return; }
      var d = res.data || {};
      if (d.code === 'registration_expired') { state.mode = 'register'; show('start', { keepMsg: true }); }
      msg(d.message || 'خطایی رخ داد.');
    });
  });

  /* ---------- لیست جستجوپذیر (استان / شهر) ---------- */

  function Combo(wrap, onChange) {
    var input = q('.cb-combo__input', wrap);
    var hidden = q('input[type=hidden]', wrap);
    var list = q('.cb-combo__list', wrap);
    var items = [];
    var view = [];
    var active = -1;

    function open() { list.hidden = false; input.setAttribute('aria-expanded', 'true'); }
    function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; }

    function setActive(i) {
      active = i;
      qa('.cb-combo__opt', list).forEach(function (li, k) {
        li.classList.toggle('is-active', k === i);
        if (k === i && li.scrollIntoView) { li.scrollIntoView({ block: 'nearest' }); }
      });
    }

    function render(text) {
      var n = norm(text);
      list.innerHTML = '';
      view = items.filter(function (it) { return !n || norm(it).indexOf(n) !== -1; });
      if (!view.length) {
        var empty = document.createElement('li');
        empty.className = 'cb-combo__empty';
        empty.textContent = 'موردی پیدا نشد';
        list.appendChild(empty);
        return;
      }
      view.forEach(function (it) {
        var li = document.createElement('li');
        li.className = 'cb-combo__opt';
        li.setAttribute('role', 'option');
        li.textContent = it;
        li.addEventListener('mousedown', function (e) { e.preventDefault(); select(it); });
        list.appendChild(li);
      });
    }

    function select(val) {
      var changed = hidden.value !== val;
      input.value = val;
      hidden.value = val;
      close();
      if (changed && onChange) { onChange(val); }
    }

    input.addEventListener('focus', function () { render(hidden.value ? '' : input.value); open(); });
    input.addEventListener('click', function () { if (list.hidden) { render(hidden.value ? '' : input.value); open(); } });
    input.addEventListener('input', function () {
      if (hidden.value) {
        hidden.value = '';
        if (onChange) { onChange(''); }
      }
      render(input.value);
      open();
      setActive(view.length ? 0 : -1);
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (list.hidden) { render(input.value); open(); }
        setActive(Math.min(active + 1, view.length - 1));
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        setActive(Math.max(active - 1, 0));
      } else if (e.key === 'Enter') {
        if (!list.hidden && active >= 0 && view[active]) { e.preventDefault(); select(view[active]); }
      } else if (e.key === 'Escape') {
        close();
      }
    });
    input.addEventListener('blur', function () {
      close();
      if (!hidden.value) {
        var n = norm(input.value);
        var exact = n ? items.filter(function (it) { return norm(it) === n; })[0] : null;
        if (exact) { select(exact); } else { input.value = ''; }
      }
    });

    return {
      setItems: function (arr) { items = arr || []; },
      reset: function () { input.value = ''; hidden.value = ''; },
      setDisabled: function (on) { input.disabled = !!on; },
      setPlaceholder: function (t) { input.placeholder = t; },
      value: function () { return hidden.value; },
      setValue: function (val) {
        var n = norm(val);
        var found = items.filter(function (it) { return norm(it) === n; })[0];
        if (found) { select(found); return true; }
        return false;
      },
      focus: function () { input.focus(); }
    };
  }

  var locs = cfg.locations || [];
  var cityCombo;
  var provinceCombo = Combo(q('#cb-combo-province'), function (province) {
    cityCombo.reset();
    if (province) {
      cityCombo.setItems(citiesOf(province));
      cityCombo.setDisabled(false);
      cityCombo.setPlaceholder('جستجو و انتخاب شهر');
    } else {
      cityCombo.setItems([]);
      cityCombo.setDisabled(true);
      cityCombo.setPlaceholder('ابتدا استان را انتخاب کنید');
    }
  });
  cityCombo = Combo(q('#cb-combo-city'));
  provinceCombo.setItems(locs.map(function (p) { return p.n; }));

  function citiesOf(province) {
    var n = norm(province);
    var p = locs.filter(function (x) { return norm(x.n) === n; })[0];
    var c = p ? p.c.slice() : [];
    if (cfg.allowOther) { c.push(cfg.otherCity); }
    return c;
  }

  /* ---------- آدرس ---------- */

  var pc = q('#cb-postcode');
  pc.addEventListener('input', function () { this.value = toLatin(this.value).replace(/\D/g, '').slice(0, 10); });

  var lookupBtn = q('#cb-lookup');
  if (cfg.lookup) {
    lookupBtn.hidden = false;
    lookupBtn.addEventListener('click', function () {
      if (pc.value.length !== 10) { msg('کد پستی ۱۰ رقمی را وارد کنید.'); return; }
      setBusy(lookupBtn, true);
      post('postcode_lookup', { postcode: pc.value }).then(function (res) {
        setBusy(lookupBtn, false);
        if (!res.success) { msg((res.data && res.data.message) || 'استعلام انجام نشد.'); return; }
        var d = res.data;
        q('#cb-address').value = d.address || '';
        if (d.province && provinceCombo.setValue(d.province) && d.city) { cityCombo.setValue(d.city); }
        msg('آدرس پیدا شد؛ در صورت نیاز آن را ویرایش کنید.', 'success');
      });
    });
  }

  q('#cb-address-back').addEventListener('click', function () { show('profile'); });

  q('#cb-form-address').addEventListener('submit', function (e) {
    e.preventDefault();
    msg('');
    var f = this;
    var data = {
      token: state.token,
      province: provinceCombo.value(),
      city: cityCombo.value(),
      postcode: f.postcode.value,
      address: f.address.value.trim(),
      plak: f.plak.value.trim(),
      unit: f.unit.value.trim(),
      redirect_to: cfg.redirect
    };
    if (!data.province) { msg('استان را از بین گزینه‌ها انتخاب کنید.'); provinceCombo.focus(); return; }
    if (!data.city) { msg('شهر را از بین گزینه‌ها انتخاب کنید.'); cityCombo.focus(); return; }
    if (data.postcode.length !== 10) { msg('کد پستی باید ۱۰ رقم باشد.'); pc.focus(); return; }
    if (data.address.length < 8) { msg('آدرس را کامل وارد کنید.'); q('#cb-address').focus(); return; }
    if (!data.plak) { msg('پلاک را وارد کنید.'); q('#cb-plak').focus(); return; }

    var btn = q('button[type=submit]', f);
    setBusy(btn, true);
    post('register_address', data).then(function (res) {
      setBusy(btn, false);
      if (res.success) {
        state.stepToken = res.data.step_token;
        state.redirect = res.data.redirect || state.redirect;
        show('password');
        return;
      }
      var d = res.data || {};
      if (d.code === 'registration_expired') { state.mode = 'register'; show('start', { keepMsg: true }); }
      else if (d.code === 'username_exists' || d.code === 'invalid_username') { show('profile', { keepMsg: true }); }
      else if (d.code === 'phone_exists') { show('login', { keepMsg: true }); }
      msg(d.message || 'خطایی رخ داد.');
    });
  });

  /* ---------- نمایش/پنهان رمز و بررسی کیبورد انگلیسی ---------- */

  qa('[data-toggle-pw]').forEach(function (b) {
    b.addEventListener('click', function () {
      var form = b.closest('form');
      var shown = b.getAttribute('data-shown') !== '1';
      qa('input[type=password], input[data-pw]', form).forEach(function (i) {
        i.type = shown ? 'text' : 'password';
        i.setAttribute('data-pw', '1');
      });
      b.setAttribute('data-shown', shown ? '1' : '0');
      b.textContent = shown ? 'پنهان' : 'نمایش';
    });
  });

  ['#cb-pass1', '#cb-pass2', '#cb-np1', '#cb-np2'].forEach(function (sel) { pwGuard(q(sel)); });

  /* ---------- رمز عبور (اختیاری) ---------- */

  q('#cb-pass-skip').addEventListener('click', function () { show('email'); });

  function stepFailed(d) {
    if (d && (d.code === 'step_expired' || d.code === 'not_logged_in')) { go(state.redirect); return true; }
    return false;
  }

  q('#cb-form-password').addEventListener('submit', function (e) {
    e.preventDefault();
    msg('');
    var f = this;
    var err = pwError(f.password.value);
    if (err) { msg(err); return; }
    if (f.password.value !== f.password2.value) { msg('رمز عبور و تکرار آن یکسان نیستند.'); return; }
    var btn = q('button[type=submit]', f);
    setBusy(btn, true);
    post('set_password', { step_token: state.stepToken, password: f.password.value, password2: f.password2.value }).then(function (res) {
      setBusy(btn, false);
      if (res.success) { show('email'); return; }
      if (stepFailed(res.data)) { return; }
      msg((res.data && res.data.message) || 'خطایی رخ داد.');
    });
  });

  /* ---------- ایمیل (اختیاری، با تأیید) ---------- */

  q('#cb-email-skip').addEventListener('click', function () { go(state.redirect); });

  q('#cb-form-email').addEventListener('submit', function (e) {
    e.preventDefault();
    msg('');
    var f = this;
    var email = f.email.value.trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { msg('ایمیل معتبر وارد کنید.'); return; }
    var btn = q('button[type=submit]', f);
    setBusy(btn, true);
    post('set_email', { step_token: state.stepToken, email: email, redirect_to: cfg.redirect }).then(function (res) {
      if (res.success) {
        msg(res.data.message, res.data.mailed ? 'success' : 'info');
        qa('button', f).forEach(function (b) { b.disabled = true; });
        setTimeout(function () { go(res.data.redirect); }, 3500);
        setBusy(btn, false);
        return;
      }
      setBusy(btn, false);
      if (stepFailed(res.data)) { return; }
      msg((res.data && res.data.message) || 'خطایی رخ داد.');
    });
  });

  /* ---------- رمز جدید (فراموشی رمز) ---------- */

  q('#cb-form-newpass').addEventListener('submit', function (e) {
    e.preventDefault();
    msg('');
    var f = this;
    var err = pwError(f.password.value);
    if (err) { msg(err); return; }
    if (f.password.value !== f.password2.value) { msg('رمز عبور و تکرار آن یکسان نیستند.'); return; }
    var btn = q('button[type=submit]', f);
    setBusy(btn, true);
    post('reset_password', { token: state.token, password: f.password.value, password2: f.password2.value, redirect_to: cfg.redirect }).then(function (res) {
      setBusy(btn, false);
      if (res.success) { go(res.data.redirect); return; }
      var d = res.data || {};
      if (d.code === 'reset_expired') { state.mode = 'reset'; show('start', { keepMsg: true }); }
      msg(d.message || 'خطایی رخ داد.');
    });
  });

  /* ---------- پیش‌نمایش مدیر ---------- */

  if (cfg.preview) {
    qa('[data-ps]').forEach(function (b) {
      b.addEventListener('click', function () {
        var step = b.getAttribute('data-ps');
        var mode = b.getAttribute('data-pm');
        if (mode) { state.mode = mode; }
        if (step === 'otp') {
          buildBoxes(cfg.codeLength);
          q('#cb-masked').textContent = '0912***4567';
        }
        show(step, { noFocus: true });
      });
    });
  }

  /* ---------- شروع ---------- */

  show('login', { noFocus: true });
})();
