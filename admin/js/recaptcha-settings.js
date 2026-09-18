/**
 * SentriLog — CAPTCHA settings tab helpers.
 * Provider-card selection, show/hide the reCAPTCHA keys, Turnstile keys, and the
 * reCAPTCHA v3 threshold section, and keep the threshold slider and number input
 * in sync.
 */
(function () {
  'use strict';

  function applyProvider(value) {
    var rcKeys = document.getElementById('lsn-rc-keys');
    var tsKeys = document.getElementById('lsn-ts-keys');
    var thresh = document.getElementById('lsn-rc-threshold');
    var isTs = value === 'turnstile';
    if (rcKeys) { rcKeys.style.display = isTs ? 'none' : ''; }
    if (tsKeys) { tsKeys.style.display = isTs ? '' : 'none'; }
    if (thresh) { thresh.style.display = value === 'v3' ? '' : 'none'; }
  }

  document.querySelectorAll('.lsn-rc-version-card__radio').forEach(function (radio) {
    radio.addEventListener('change', function () {
      document.querySelectorAll('.lsn-rc-version-card').forEach(function (c) {
        c.classList.remove('is-selected');
      });
      var card = this.closest('.lsn-rc-version-card');
      if (card) { card.classList.add('is-selected'); }
      applyProvider(this.value);
    });
  });

  var range = document.getElementById('rayetun_lsn_recaptcha_threshold_range');
  var number = document.getElementById('rayetun_lsn_recaptcha_threshold');
  if (range && number) {
    range.addEventListener('input', function () { number.value = this.value; });
    number.addEventListener('input', function () { range.value = this.value; });
  }
})();
