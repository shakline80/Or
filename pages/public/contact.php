<?php
declare(strict_types=1);

$pageTitle = 'Contact • Origin Driving School';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">Contact Us</h1>
<p class="text-muted mb-4">Have a question about lessons, schedules, or pricing? Send us a message.</p>

<div id="contact-alert" class="mb-3"></div>

<div class="row g-4">
  <div class="col-lg-7">
    <form id="contact-form" method="post" action="<?= e(url('/ajax/send-notification.php')) ?>" class="needs-validation" novalidate>
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>

      <div class="mb-3">
        <label for="name" class="form-label">Your Name</label>
        <input id="name" name="name" type="text" class="form-control" required>
        <div class="invalid-feedback">Please enter your name.</div>
      </div>

      <div class="mb-3">
        <label for="email" class="form-label">Email Address</label>
        <input id="email" name="email" type="email" class="form-control" required>
        <div class="invalid-feedback">Please enter a valid email.</div>
      </div>

      <div class="mb-3">
        <label for="subject" class="form-label">Subject</label>
        <input id="subject" name="subject" type="text" class="form-control" required>
        <div class="invalid-feedback">Please add a subject.</div>
      </div>

      <div class="mb-3">
        <label for="message" class="form-label">Message</label>
        <textarea id="message" name="message" class="form-control" rows="5" required></textarea>
        <div class="invalid-feedback">Please type your message.</div>
      </div>

      <button type="submit" class="btn btn-primary">Send Message</button>
    </form>
  </div>

  <div class="col-lg-5">
    <div class="card h-100 shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Reach Us</h5>
        <p class="mb-2"><strong>Phone:</strong> (02) 5555 1234</p>
        <p class="mb-2"><strong>Email:</strong> hello@ods.local</p>
        <p class="mb-0"><strong>Hours:</strong> Mon–Sat, 8:00–18:00</p>
      </div>
    </div>
  </div>
</div>

<script>
// Bootstrap validation + AJAX sending
(function () {
  'use strict';
  const form  = document.getElementById('contact-form');
  const alertBox = document.getElementById('contact-alert');

  function showAlert(kind, msg) {
    alertBox.innerHTML =
      '<div class="alert alert-' + kind + ' alert-dismissible fade show" role="alert">' +
        (msg ? String(msg).replace(/[&<>"]/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[s])) : '') +
        '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
      '</div>';
  }

  Array.prototype.slice.call(document.querySelectorAll('.needs-validation')).forEach(function (f) {
    f.addEventListener('submit', async function (event) {
      if (!f.checkValidity()) {
        event.preventDefault(); event.stopPropagation();
        f.classList.add('was-validated');
        return;
      }
      event.preventDefault(); event.stopPropagation();

      try {
        showAlert('secondary', 'Sending…');
        const data = new FormData(f);
        const res = await fetch(f.action, {
          method: 'POST',
          headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
          body: new URLSearchParams([...data.entries()]).toString()
        });
        const out = await res.json().catch(() => ({}));
        if (out && out.ok) {
          showAlert('success', out.message || 'Thanks! Your message has been sent.');
          f.reset(); f.classList.remove('was-validated');
        } else {
          showAlert('danger', (out && out.message) ? out.message : 'Sorry, we could not send your message.');
        }
      } catch (e) {
        showAlert('danger', 'Network error. Please try again.');
      }
    }, false);
  });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
