/* ============================================================
   Origin Driving School — Client-side Validation
   Enhances HTML5 validation with Bootstrap visual feedback.
   Depends: (optionally) jQuery; plain JS fallback included.
   ============================================================ */

   (function(){
    'use strict';
  
    function addInvalidFeedback(input, message) {
      var feedback = input.parentElement.querySelector('.invalid-feedback');
      if (!feedback) {
        feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        input.parentElement.appendChild(feedback);
      }
      feedback.textContent = message || input.validationMessage || 'Please correct this field.';
    }
  
    function validatePasswordStrength(input) {
      var v = input.value || '';
      if (!v) return true;
      var ok = v.length >= 8 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /\d/.test(v);
      if (!ok) {
        input.setCustomValidity('Password must be 8+ chars with upper, lower, and a number.');
        addInvalidFeedback(input, input.validationMessage);
      } else {
        input.setCustomValidity('');
      }
      return ok;
    }
  
    function validateMatch(a, b) {
      if (!a || !b) return true;
      var ok = (a.value || '') === (b.value || '');
      if (!ok) {
        b.setCustomValidity('Passwords do not match.');
        addInvalidFeedback(b, b.validationMessage);
      } else {
        b.setCustomValidity('');
      }
      return ok;
    }
  
    function hookForm(form) {
      form.addEventListener('submit', function (e) {
        // Custom checks (password fields if present)
        var pass = form.querySelector('input[name="password"]');
        var pass2 = form.querySelector('input[name="password_confirm"], input[name="confirm_password"]');
  
        if (pass) validatePasswordStrength(pass);
        if (pass && pass2) validateMatch(pass, pass2);
  
        if (!form.checkValidity()) {
          e.preventDefault();
          e.stopPropagation();
        }
        form.classList.add('was-validated');
      });
  
      // Live feedback on inputs
      form.querySelectorAll('input,select,textarea').forEach(function (input) {
        input.addEventListener('input', function () {
          input.setCustomValidity(''); // reset custom messages
          if (input.checkValidity()) {
            input.classList.remove('is-invalid');
            input.classList.add('is-valid');
          } else {
            input.classList.remove('is-valid');
          }
        });
        input.addEventListener('invalid', function(){
          input.classList.add('is-invalid');
          addInvalidFeedback(input);
        });
      });
    }
  
    document.addEventListener('DOMContentLoaded', function(){
      document.querySelectorAll('form.needs-validation').forEach(hookForm);
    });
  
    // jQuery helper (optional)
    if (window.jQuery) {
      $.fn.enableOdsValidation = function(){
        return this.each(function(){ hookForm(this); });
      };
    }
  })();
  