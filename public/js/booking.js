/* ============================================================
   Origin Driving School — Booking interactions
   Features:
     - Check instructor availability (AJAX -> /ajax/check-availability.php)
     - Submit booking form via AJAX to /ajax/book-lesson.php
   Depends: jQuery if present; otherwise falls back to fetch().
   ============================================================ */

   (function(){
    'use strict';
  
    var hasJQ = !!window.jQuery;
  
    function csrf() {
      var meta = document.querySelector('meta[name="csrf"]');
      if (meta && meta.content) return meta.content;
      var input = document.querySelector('input[name="_token"]');
      return input ? input.value : '';
    }
  
    /* ---------------- Availability check ---------------- */
    function checkAvailability(params, onDone, onFail) {
      var url = '/ajax/check-availability.php';
  
      if (hasJQ) {
        $.ajax({
          url: url,
          method: 'POST',
          data: params,
          headers: { 'X-CSRF-Token': csrf() },
          dataType: 'json'
        }).done(onDone).fail(function(xhr){
          onFail && onFail(xhr.responseJSON || { ok:false, error:'Network error' });
        });
        return;
      }
  
      // fetch fallback
      fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8',
          'X-CSRF-Token': csrf()
        },
        body: new URLSearchParams(params)
      })
      .then(function(r){ return r.json(); })
      .then(onDone)
      .catch(function(){ onFail && onFail({ ok:false, error:'Network error' }); });
    }
  
    /* ---------------- Booking submit ---------------- */
    function submitBooking(formEl, onDone, onFail) {
      var url = '/ajax/book-lesson.php';
  
      if (hasJQ) {
        $.ajax({
          url: url,
          method: 'POST',
          data: $(formEl).serialize(),
          headers: { 'X-CSRF-Token': csrf() },
          dataType: 'json'
        }).done(onDone).fail(function(xhr){
          onFail && onFail(xhr.responseJSON || { ok:false, error:'Network error' });
        });
        return;
      }
  
      var fd = new FormData(formEl);
      fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf() },
        body: fd
      })
      .then(function(r){ return r.json(); })
      .then(onDone)
      .catch(function(){ onFail && onFail({ ok:false, error:'Network error' }); });
    }
  
    /* ---------------- UI bindings ---------------- */
    function bindBookingUI() {
      var form = document.querySelector('[data-booking-form]');
      if (!form) return;
  
      var studentSel    = form.querySelector('[name="student_id"]');
      var instructorSel = form.querySelector('[name="instructor_id"]');
      var dateInput     = form.querySelector('[name="date"], [name="desired_date"]');
      var timeInput     = form.querySelector('[name="start_time"], [name="desired_time"]');
      var endInput      = form.querySelector('[name="end_time"]');
      var out           = document.querySelector('[data-availability-output]');
  
      function readParams() {
        return {
          student_id:    studentSel ? studentSel.value : '',
          instructor_id: instructorSel ? instructorSel.value : '',
          date:          dateInput ? dateInput.value : '',
          start_time:    timeInput ? timeInput.value : '',
          end_time:      endInput ? endInput.value : ''
        };
      }
  
      function renderAvailability(resp) {
        if (!out) return;
        if (resp && resp.ok) {
          out.innerHTML = '<div class="alert alert-success content-alert">Slot is available.</div>';
        } else {
          var msg = (resp && resp.error) ? resp.error : 'Slot is not available.';
          out.innerHTML = '<div class="alert alert-danger content-alert">' + msg + '</div>';
        }
      }
  
      // Check button
      var btnCheck = form.querySelector('[data-action="check-availability"]');
      if (btnCheck) {
        btnCheck.addEventListener('click', function(e){
          e.preventDefault();
          var p = readParams();
          if (!p.instructor_id || !p.date || !p.start_time) {
            renderAvailability({ ok:false, error:'Please select instructor, date, and start time.' });
            return;
          }
          btnCheck.disabled = true;
          checkAvailability(p, function(resp){
            renderAvailability(resp);
            btnCheck.disabled = false;
          }, function(err){
            renderAvailability(err);
            btnCheck.disabled = false;
          });
        });
      }
  
      // Submit booking via AJAX (optional enhancement; server still handles non-AJAX)
      form.addEventListener('submit', function(e){
        if (!form.hasAttribute('data-ajax')) return; // only intercept when data-ajax present
        e.preventDefault();
        var submitBtn = form.querySelector('button[type="submit"],input[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;
  
        submitBooking(form, function(resp){
          if (resp && resp.ok) {
            // success UI
            form.reset();
            if (out) out.innerHTML = '<div class="alert alert-success content-alert">Booking submitted successfully.</div>';
          } else {
            var msg = (resp && resp.error) ? resp.error : 'Could not submit booking.';
            if (out) out.innerHTML = '<div class="alert alert-danger content-alert">' + msg + '</div>';
          }
          if (submitBtn) submitBtn.disabled = false;
        }, function(err){
          var msg = (err && err.error) ? err.error : 'Network error.';
          if (out) out.innerHTML = '<div class="alert alert-danger content-alert">' + msg + '</div>';
          if (submitBtn) submitBtn.disabled = false;
        });
      });
    }
  
    /* ---------------- DOM Ready ---------------- */
    document.addEventListener('DOMContentLoaded', bindBookingUI);
  
    /* ---------------- Export minimal API ---------------- */
    window.ODS = window.ODS || {};
    window.ODS.booking = {
      check: checkAvailability,
      submit: submitBooking
    };
  })();
  