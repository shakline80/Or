/* ============================================================
   Origin Driving School — Main UI Script
   Depends: (optionally) jQuery, Bootstrap CSS
   ============================================================ */

   (function () {
    'use strict';
  
    /* ---------------- CSRF helpers ---------------- */
    function getCsrfToken() {
      // Prefer <meta name="csrf" content="..."> if you add it in header.php,
      // else fall back to any form input named "_token".
      var meta = document.querySelector('meta[name="csrf"]');
      if (meta && meta.content) return meta.content;
      var input = document.querySelector('input[name="_token"]');
      return input ? input.value : '';
    }
  
    // If jQuery exists, set default header for AJAX.
    if (window.jQuery) {
      $.ajaxSetup({
        headers: { 'X-CSRF-Token': getCsrfToken() }
      });
    }
  
    /* ---------------- Flash auto-dismiss ---------------- */
    function setupFlashDismiss() {
      var alerts = document.querySelectorAll('.alert[data-autodismiss]');
      alerts.forEach(function (el) {
        var timeout = parseInt(el.getAttribute('data-autodismiss'), 10);
        if (isNaN(timeout) || timeout <= 0) timeout = 4000;
        setTimeout(function(){ el.classList.add('fade'); el.classList.remove('show'); }, timeout - 300);
        setTimeout(function(){ el.remove(); }, timeout);
      });
    }
  
    /* ---------------- Navbar active link (best-effort) ---------------- */
    function markActiveNav() {
      var here = location.pathname.replace(/\/+$/, '');
      document.querySelectorAll('.navbar-nav .nav-link').forEach(function(a){
        var href = (a.getAttribute('href') || '').replace(/\/+$/, '');
        if (href && here && (here === href || here.indexOf(href + '/') === 0)) {
          a.classList.add('active');
        }
      });
    }
  
    /* ---------------- Tooltips (if Bootstrap JS present) ---------------- */
    function initTooltips() {
      if (!window.bootstrap) return;
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        try { new bootstrap.Tooltip(el); } catch(e){}
      });
    }
  
    /* ---------------- Copy to clipboard (utility) ---------------- */
    function bindCopyButtons() {
      document.querySelectorAll('[data-copy]').forEach(function(btn){
        btn.addEventListener('click', function(){
          var target = btn.getAttribute('data-copy') || '';
          var text = target ? (document.querySelector(target)?.textContent || '') : (btn.getAttribute('data-copy-text') || '');
          if (!text) return;
          navigator.clipboard.writeText(text).then(function(){
            btn.classList.add('btn-success'); setTimeout(function(){ btn.classList.remove('btn-success'); }, 800);
          });
        });
      });
    }
  
    /* ---------------- Forms: prevent double submit ---------------- */
    function preventDoubleSubmit() {
      document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.dataset.submitting === '1') {
          e.preventDefault();
          return false;
        }
        form.dataset.submitting = '1';
        var btn = form.querySelector('button[type="submit"],input[type="submit"]');
        if (btn) { btn.disabled = true; btn.classList.add('disabled'); }
        setTimeout(function(){
          // safety reset in case of client-side validation failure
          form.dataset.submitting = '0';
          if (btn) { btn.disabled = false; btn.classList.remove('disabled'); }
        }, 6000);
      }, true);
    }
  
    /* ---------------- DOM Ready ---------------- */
    document.addEventListener('DOMContentLoaded', function(){
      setupFlashDismiss();
      markActiveNav();
      initTooltips();
      bindCopyButtons();
      preventDoubleSubmit();
    });
  
    /* ---------------- Export minimal API ---------------- */
    window.ODS = window.ODS || {};
    window.ODS.csrf = getCsrfToken;
  })();
  