<?php
declare(strict_types=1);
?>
</main>

<footer class="border-top py-3 mt-auto">
  <div class="container d-flex justify-content-between align-items-center">
    <small class="text-muted">© <?= date('Y') ?> Origin Driving School</small>
    <small>
      <a href="<?= e(url('/public/about')) ?>" class="text-decoration-none me-3">About</a>
      <a href="<?= e(url('/public/contact')) ?>" class="text-decoration-none">Contact</a>
    </small>
  </div>
</footer>

<!-- JS: Prefer local assets you listed; add Bootstrap Bundle via CDN for collapse/menu -->
<script src="<?= e(asset('/js/jquery.min.js')) ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-QFhQWJj9uR8Y2mA5V8mA0EJ1k5fH4hQbUqQ1CqS7ZgkHcEwR+q0yCwzRr2i0Ck0V" crossorigin="anonymous"></script>
<script src="<?= e(asset('/js/validation.js')) ?>"></script>
<script src="<?= e(asset('/js/booking.js')) ?>"></script>
<script src="<?= e(asset('/js/main.js')) ?>"></script>
</body>
</html>
