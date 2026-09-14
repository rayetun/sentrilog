/**
 * SentriLog — reCAPTCHA settings tab helpers.
 * Version-card selection, show/hide the v3 threshold section, and keep the
 * threshold slider and number input in sync.
 */
(function () {
  'use strict';

  document.querySelectorAll('.lsn-rc-version-card__radio').forEach(function (radio) {
    radio.addEventListener('change', function () {
      document.querySelectorAll('.lsn-rc-version-card').forEach(function (c) {
        c.classList.remove('is-selected');
      });
      var card = this.closest('.lsn-rc-version-card');
      if (card) { card.classList.add('is-selected'); }
      var section = document.getElementById('lsn-rc-threshold');
      if (section) { section.style.display = this.value === 'v3' ? '' : 'none'; }
    });
  });

  var range = document.getElementById('rayetun_lsn_recaptcha_threshold_range');
  var number = document.getElementById('rayetun_lsn_recaptcha_threshold');
  if (range && number) {
    range.addEventListener('input', function () { number.value = this.value; });
    number.addEventListener('input', function () { range.value = this.value; });
  }
})();
