/**
 * Login Sentinel — Admin JS
 * @package LoginSentinel
 */

/* global rayetunLsnAdmin, jQuery */

(function ($) {
  'use strict';

  // ── Confirm destructive actions ────────────────────────────
  $(document).on('click', '.lsn-confirm-clear-all', function (e) {
    if (!window.confirm(rayetunLsnAdmin.i18n.confirmClearAll)) {
      e.preventDefault();
    }
  });

  $(document).on('click', '.lsn-confirm-clear-one', function (e) {
    if (!window.confirm(rayetunLsnAdmin.i18n.confirmClearOne)) {
      e.preventDefault();
    }
  });

  // ── Settings tab switching ─────────────────────────────────
  var $tabs    = $('.lsn-settings-tabs a');
  var $panels  = $('.lsn-settings-panel');

  $tabs.on('click', function (e) {
    e.preventDefault();
    var target = $(this).data('tab');
    $tabs.removeClass('active');
    $(this).addClass('active');
    $panels.hide();
    $('#lsn-panel-' + target).show();
    // Persist tab choice in URL hash.
    if (history.replaceState) {
      history.replaceState(null, null, '#' + target);
    }
  });

  // Restore active tab from URL hash on page load.
  var hash = window.location.hash.replace('#', '');
  if (hash) {
    var $target = $('[data-tab="' + hash + '"]');
    if ($target.length) {
      $target.trigger('click');
    }
  } else {
    // Show first tab by default.
    $tabs.first().addClass('active');
    $panels.first().show();
    $panels.not(':first').hide();
  }

  // ── Light / dark theme toggle ──────────────────────────────
  $(document).on('click', '#rayetun-lsn-theme-toggle', function () {
    var toDark = !$('body').hasClass('lsn-theme-dark');
    $('body').toggleClass('lsn-theme-dark', toDark).toggleClass('lsn-theme-light', !toDark);
    $.post(rayetunLsnAdmin.ajaxUrl, {
      action: 'rayetun_lsn_save_theme',
      nonce:  rayetunLsnAdmin.nonce,
      theme:  toDark ? 'dark' : 'light'
    });
  });

  // ── Dismissible notices ────────────────────────────────────
  $(document).on('click', '.notice .notice-dismiss', function () {
    $(this).closest('.notice').fadeOut(200, function () { $(this).remove(); });
  });

  // ── Auto-dismiss success notices after 4 s ────────────────
  setTimeout(function () {
    $('.notice-success').not('.notice-permanent').fadeOut(400);
  }, 4000);

  // ── Lockout countdown timers ───────────────────────────────
  $('.lsn-countdown').each(function () {
    var $el    = $(this);
    var until  = parseInt($el.data('until'), 10); // Unix timestamp (seconds)
    if (!until) return;

    function tick() {
      var diff = until - Math.floor(Date.now() / 1000);
      if (diff <= 0) {
        $el.text((window.rayetunLsnAdmin && rayetunLsnAdmin.strings && rayetunLsnAdmin.strings.expired) || 'Expired');
        return;
      }
      var h = Math.floor(diff / 3600);
      var m = Math.floor((diff % 3600) / 60);
      var s = diff % 60;
      $el.text(
        (h ? h + 'h ' : '') +
        (m ? m + 'm ' : '') +
        s + 's'
      );
      setTimeout(tick, 1000);
    }
    tick();
  });

})(jQuery);
