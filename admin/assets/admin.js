(function () {
  'use strict';
  document.querySelectorAll('.adm-inline-form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm') || 'Confirmer ?')) {
        ev.preventDefault();
      }
    });
  });
})();
