/* HVACB Onboarding invitation panel.
 * Consolto owns chat, scheduling and contact-form interactions.
 * This script only handles invitation presentation and the primary claim email.
 * v0.39: scales the one-screen design (desktop / iPad / phone layouts).
 */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }

  ready(function () {
    var root = document.getElementById('hvacb-claimbar-expanded');
    if (!root) return;

    var stage = root.querySelector('.hvx-stage');
    if (stage) stage.setAttribute('data-s', 'open');

    // Pick the layout (desktop incl. iPad landscape / iPad portrait / phone) and scale it to fit.
    function fit() {
      var w = window.innerWidth;
      var h = window.innerHeight;
      var mode = 'd';
      if (h < 500 || w < 600) mode = 'm';
      else if (!(w >= 1000 && w >= h * 1.1)) mode = 't';

      var s = 1;
      var cw = 1440;
      var ch = 0;
      if (mode === 'd') {
        s = Math.max(0.5, Math.min(w / 1400, h / 920, 1.8));
        cw = w / s;
        ch = h / s - 0;
      } else if (mode === 't') {
        s = Math.min(w / 820, 1.5);
        cw = 820;
      } else {
        s = Math.min(w / 390, 1.3);
        cw = 390;
      }

      // Desktop sizes itself from the window. Phones and iPad portrait follow the real visible
      // area (browser toolbars change it), so the bottom of the page is never hidden.
      // Some phone browsers report a window taller than what is really visible (the address
      // bar covers the difference), so use the smaller of the two measurements.
      var seen = h;
      if (window.visualViewport && window.visualViewport.height) seen = Math.min(h, Math.round(window.visualViewport.height));
      root.style.height = mode === 'd' ? h + 'px' : seen + 'px';
      var vh = mode === 'd' ? h : seen;
      root.classList.toggle('hvx2-d', mode === 'd');
      root.classList.toggle('hvx2-t', mode === 't');
      root.classList.toggle('hvx2-m', mode === 'm');
      root.style.setProperty('--hvx2-s', s.toFixed(4));
      root.style.setProperty('--hvx2-w', cw.toFixed(2) + 'px');
      root.style.setProperty('--hvx2-h', ch ? ch.toFixed(2) + 'px' : '0px');

      // iPad portrait: if the content is taller than the screen, scale it down so
      // the whole page (including the three contact options) fits without scrolling.
      if (mode === 't') {
        var canvas = root.querySelector('.hvx2-canvas');
        if (canvas && !root.hidden) {
          var used = canvas.getBoundingClientRect().height;
          if (used > vh + 1) {
            s = Math.max(0.6, s * (vh / used));
            root.style.setProperty('--hvx2-s', s.toFixed(4));
          }
          // Fill the screen so the contact panel rests at the bottom edge.
          root.style.setProperty('--hvx2-h', (vh / s).toFixed(2) + 'px');
        }
      }
    }

    window.addEventListener('resize', fit);
    window.addEventListener('orientationchange', fit);
    if (window.visualViewport) window.visualViewport.addEventListener('resize', fit);
    fit();
    // The panel is hidden until opened, so size it again when it is shown.
    if (window.MutationObserver) {
      new MutationObserver(function () { if (!root.hidden) fit(); }).observe(root, { attributes: true, attributeFilter: ['hidden'] });
    }

    // Phones: Consolto places an invisible widget frame over the "Open Your Invitation"
    // button, so taps never reach it. While that small frame overlaps the button, let
    // taps pass through. Mouse desktops are not affected.
    function guardOpenButton() {
      var frame = document.getElementById('expertips_iframe');
      var btn = document.querySelector('.hvacb-claimbar__toggle');
      if (!frame || !btn) return;
      var blocked = frame.getAttribute('data-hvx-pe') === '1';
      var release = function () {
        if (blocked) { frame.style.pointerEvents = ''; frame.removeAttribute('data-hvx-pe'); }
      };
      // Phones (up to 820px) and touch tablets such as an iPad in landscape (up to 1400px).
      // Mouse-and-keyboard desktops are never touched.
      var touch = (navigator.maxTouchPoints || 0) > 0 || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
      if (!(window.innerWidth <= 820 || (touch && window.innerWidth <= 1400))) { release(); return; }
      var a = frame.getBoundingClientRect();
      var b = btn.getBoundingClientRect();
      var small = a.width < 300 && a.height < 260;
      var overlap = b.width > 0 && a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
      if (small && overlap) { frame.style.pointerEvents = 'none'; frame.setAttribute('data-hvx-pe', '1'); }
      else release();
    }
    guardOpenButton();
    window.addEventListener('resize', guardOpenButton);
    window.addEventListener('orientationchange', guardOpenButton);
    setInterval(guardOpenButton, 1000);

    // Primary claim CTAs: open the visitor's own email app, then offer
    // fallback options if the browser did not open a mail client.
    var sheet = root.querySelector('[data-hvx-sheet]');

    function showSheet() {
      if (!sheet) return;
      sheet.hidden = false;
      var close = sheet.querySelector('[data-hvx-sheet-close]');
      if (close && window.innerWidth > 820) {
        setTimeout(function () {
          try { close.focus(); } catch (e) {}
        }, 60);
      }
    }

    function copyMail(btn) {
      var msg = sheet ? sheet.querySelector('[data-hvx-copymsg]') : null;
      var value = btn.getAttribute('data-hvx-copy') || '';

      function done(text) {
        if (msg) msg.textContent = text;
      }

      function fallback() {
        var ta = document.createElement('textarea');
        ta.value = value;
        ta.setAttribute('readonly', '');
        ta.style.cssText = 'position:fixed;left:-9999px;top:0';
        root.appendChild(ta);
        ta.select();

        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) {}

        root.removeChild(ta);
        done(ok ? 'Copied. Paste it into a new email to support.' : 'Select the text above and copy it.');
      }

      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(value).then(
            function () { done('Copied. Paste it into a new email to support.'); },
            fallback
          );
        } else {
          fallback();
        }
      } catch (e) {
        fallback();
      }
    }

    var claimBtns = root.querySelectorAll('[data-hvx-claim][data-mailto]');
    Array.prototype.forEach.call(claimBtns, function (btn) {
      btn.addEventListener('click', function () {
        setTimeout(showSheet, 450);
      });
    });

    root.addEventListener('click', function (event) {
      var closeSheet = event.target.closest('[data-hvx-sheet-close]');
      if (closeSheet && sheet) {
        event.preventDefault();
        sheet.hidden = true;
        return;
      }

      var copy = event.target.closest('[data-hvx-copy]');
      if (copy) {
        event.preventDefault();
        copyMail(copy);
      }
    });
  });
})();

