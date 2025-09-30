<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Settings • Origin Driving School';

// ---------- guard: admin only ----------
if (!class_exists('\\App\\Auth') || !Auth::check() || (Auth::user()['role'] ?? Auth::user()['user_type'] ?? '') !== 'admin') {
    if (function_exists('flash_set')) { flash_set('error', 'Admins only.'); }
    if (function_exists('redirect')) { redirect('/auth/login'); exit; }
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

// ---------- helpers (fallbacks if your includes aren’t loaded) ----------
if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string { return '<input type="hidden" name="_token" value="'.e(bin2hex(random_bytes(16))).'">'; }
}

// ---------- ensure settings table exists ----------
try {
    $pdo = Database::pdo();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS app_settings (
          setting_key   VARCHAR(100) NOT NULL PRIMARY KEY,
          setting_value TEXT NULL,
          updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'ensure app_settings'); }
}

// ---------- load settings into array ----------
function settings_all(PDO $pdo): array {
    $rows = $pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $rows ?: [];
}
function setting_get(array $all, string $key, string $default = ''): string {
    return (string)($all[$key] ?? $default);
}
function setting_bool(array $all, string $key, bool $default = false): bool {
    $v = strtolower(trim((string)($all[$key] ?? '')));
    if ($v === '') return $default;
    return in_array($v, ['1','true','yes','on'], true);
}

// ---------- handle POST save ----------
$ok = null;
$err = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // Optional: CSRF check if you have a helper (pseudo):
    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        $err = 'Invalid security token. Please try again.';
    } else {
        // collect & sanitize
        $site_name        = trim((string)($_POST['site_name'] ?? 'Origin Driving School'));
        $support_email    = trim((string)($_POST['support_email'] ?? ''));
        $timezone         = trim((string)($_POST['timezone'] ?? 'Australia/Sydney'));
        $currency_code    = strtoupper(trim((string)($_POST['currency_code'] ?? 'AUD')));
        $currency_symbol  = trim((string)($_POST['currency_symbol'] ?? '$'));
        $date_format      = trim((string)($_POST['date_format'] ?? 'Y-m-d'));
        $time_format      = trim((string)($_POST['time_format'] ?? 'H:i'));
        $theme_mode       = trim((string)($_POST['theme_mode'] ?? 'auto')); // auto|light|dark
        $allow_register   = isset($_POST['allow_registration']) ? '1' : '0';

        // basic validation
        if ($site_name === '') $err = 'Site name is required.';
        if (!$err && $support_email !== '' && !filter_var($support_email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Support email is invalid.';
        }
        if (!$err && $timezone !== '') {
            try { new DateTimeZone($timezone); } catch (\Throwable $e) { $err = 'Invalid timezone.'; }
        }
        if (!$err && !in_array($theme_mode, ['auto','light','dark'], true)) {
            $err = 'Invalid theme mode.';
        }

        if (!$err) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("
                  INSERT INTO app_settings (setting_key, setting_value)
                  VALUES (:k, :v)
                  ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
                ");

                $pairs = [
                    'site_name'        => $site_name,
                    'support_email'    => $support_email,
                    'timezone'         => $timezone,
                    'currency_code'    => $currency_code,
                    'currency_symbol'  => $currency_symbol,
                    'date_format'      => $date_format,
                    'time_format'      => $time_format,
                    'theme_mode'       => $theme_mode,
                    'allow_registration' => $allow_register,
                ];
                foreach ($pairs as $k => $v) {
                    $stmt->execute([':k' => $k, ':v' => (string)$v]);
                }
                $pdo->commit();
                $ok = 'Settings saved.';
                if (function_exists('log_access')) { log_access('admin saved settings'); }
            } catch (\Throwable $e) {
                $pdo->rollBack();
                if (function_exists('log_exception')) { log_exception($e, 'save settings'); }
                $err = 'Could not save settings. Please try again.';
            }
        }
    }
}

// reload fresh after POST (PRG pattern would be nicer; keeping simple)
$all = settings_all($pdo);

// defaults
$site_name       = setting_get($all, 'site_name', 'Origin Driving School');
$support_email   = setting_get($all, 'support_email', '');
$timezone        = setting_get($all, 'timezone', 'Australia/Sydney');
$currency_code   = setting_get($all, 'currency_code', 'AUD');
$currency_symbol = setting_get($all, 'currency_symbol', '$');
$date_format     = setting_get($all, 'date_format', 'Y-m-d');
$time_format     = setting_get($all, 'time_format', 'H:i');
$theme_mode      = setting_get($all, 'theme_mode', 'auto');
$allow_register  = setting_bool($all, 'allow_registration', true);

// ---------- UI ----------
?>
<div class="container">
  <h1 class="mb-3">Application Settings</h1>

  <?php if ($ok): ?>
    <div class="alert alert-success"><?= e($ok) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
  <?php endif; ?>

  <form method="post" class="needs-validation" novalidate>
    <?= function_exists('csrf_field') ? csrf_field() : '' ?>

    <div class="card mb-4">
      <div class="card-header fw-semibold">General</div>
      <div class="card-body row g-3">
        <div class="col-md-6">
          <label class="form-label">Site Name</label>
          <input type="text" name="site_name" class="form-control" value="<?= e($site_name) ?>" required>
          <div class="form-text">Shown in the navbar and page titles.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Support Email</label>
          <input type="email" name="support_email" class="form-control" value="<?= e($support_email) ?>" placeholder="support@example.com">
        </div>
        <div class="col-md-4">
          <label class="form-label">Timezone</label>
          <input type="text" name="timezone" class="form-control" value="<?= e($timezone) ?>" placeholder="Australia/Sydney" list="tz-list" required>
          <datalist id="tz-list">
            <option value="Australia/Sydney">
            <option value="Australia/Melbourne">
            <option value="UTC">
          </datalist>
        </div>
        <div class="col-md-4">
          <label class="form-label">Date Format</label>
          <input type="text" name="date_format" class="form-control" value="<?= e($date_format) ?>" placeholder="Y-m-d">
          <div class="form-text"><code>PHP date()</code> format, e.g. <code>d/m/Y</code>.</div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Time Format</label>
          <input type="text" name="time_format" class="form-control" value="<?= e($time_format) ?>" placeholder="H:i">
          <div class="form-text">Examples: <code>H:i</code> or <code>g:i A</code>.</div>
        </div>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header fw-semibold">Branding & Display</div>
      <div class="card-body row g-3">
        <div class="col-md-4">
          <label class="form-label">Theme Mode</label>
          <select class="form-select" name="theme_mode">
            <option value="auto"  <?= $theme_mode === 'auto'  ? 'selected' : '' ?>>Auto (follow system)</option>
            <option value="light" <?= $theme_mode === 'light' ? 'selected' : '' ?>>Light</option>
            <option value="dark"  <?= $theme_mode === 'dark'  ? 'selected' : '' ?>>Dark</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Currency Code</label>
          <input type="text" name="currency_code" class="form-control" value="<?= e($currency_code) ?>" maxlength="3" placeholder="AUD">
        </div>
        <div class="col-md-4">
          <label class="form-label">Currency Symbol</label>
          <input type="text" name="currency_symbol" class="form-control" value="<?= e($currency_symbol) ?>" maxlength="3" placeholder="$">
        </div>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header fw-semibold">Access</div>
      <div class="card-body">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" value="1" id="chkReg" name="allow_registration" <?= $allow_register ? 'checked' : '' ?>>
          <label class="form-check-label" for="chkReg">
            Allow public registration
          </label>
        </div>
      </div>
    </div>

    <div class="d-flex gap-2">
      <button class="btn btn-primary" type="submit">Save Settings</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('/admin/dashboard')) ?>">Back to Dashboard</a>
    </div>
  </form>
</div>

<?php
// Optional: apply theme immediately to the page after save (client side)
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var mode = '<?= e($theme_mode) ?>'; // auto|light|dark
  if (window.ODSTheme && typeof window.ODSTheme.setMode === 'function') {
    window.ODSTheme.setMode(mode);
  }
});
</script>
