(function () {
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-cb-copy]');
    if (!btn) { return; }
    var text = btn.getAttribute('data-cb-copy');
    var done = function () {
      var old = btn.textContent;
      btn.textContent = 'کپی شد';
      setTimeout(function () { btn.textContent = old; }, 1500);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done);
    } else {
      var ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); done(); } catch (err) {}
      document.body.removeChild(ta);
    }
  });
})();
