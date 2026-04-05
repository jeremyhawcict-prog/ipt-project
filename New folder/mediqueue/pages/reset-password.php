<?php
/**
 * MediQueue — Reset Password Page
 * Reads ?token= from URL, displays form to set new password.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// No token? Redirect to login
if (empty($_GET['token'])) {
    $_SESSION['flash'] = ['message' => 'Invalid or missing reset token.', 'type' => 'danger'];
    header('Location: ' . BASE_URL . 'pages/login.php');
    exit;
}

$token = trim($_GET['token']);

$pageTitle = 'Reset Password';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:480px">

    <div class="text-center mb-8">
      <div style="width:64px;height:64px;margin:0 auto var(--sp-4);background:rgba(13,148,136,.1);border-radius:var(--radius-full);display:flex;align-items:center;justify-content:center">
        <i class="fa-solid fa-shield-halved" style="font-size:1.5rem;color:var(--clr-primary)"></i>
      </div>
      <h1 style="font-size:var(--fs-3xl)">Set New Password</h1>
      <p class="text-muted">Enter your new password below.</p>
    </div>

    <div class="card fade-in-up">
      <div class="card-body" style="padding:var(--sp-8)">

        <!-- Success state (hidden by default) -->
        <div id="reset-success" style="display:none" class="text-center">
          <div style="width:80px;height:80px;margin:0 auto var(--sp-5);background:var(--clr-success-light);border-radius:var(--radius-full);display:flex;align-items:center;justify-content:center">
            <i class="fa-solid fa-circle-check" style="font-size:2rem;color:var(--clr-success)"></i>
          </div>
          <h3>Password Reset Successful!</h3>
          <p class="text-muted mt-2">Redirecting you to the login page…</p>
        </div>

        <!-- Form -->
        <form id="reset-pw-form" novalidate>
          <input type="hidden" id="reset-token" value="<?php echo htmlspecialchars($token); ?>">

          <div class="form-group">
            <label class="form-label" for="new-password">New Password <span class="form-required">*</span></label>
            <div class="input-icon-wrapper" style="position:relative">
              <i class="input-icon fa-solid fa-lock"></i>
              <input type="password" class="form-control" id="new-password" name="password" placeholder="Minimum 8 characters" required minlength="8" style="padding-right:48px">
              <button type="button" id="toggle-new-pw" aria-label="Show password"
                      style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--clr-muted);font-size:var(--fs-md)">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
            <!-- Strength indicator -->
            <div style="margin-top:8px">
              <div style="display:flex;gap:4px;margin-bottom:4px">
                <div class="pw-bar" style="flex:1;height:4px;border-radius:2px;background:var(--clr-border);transition:background 0.3s"></div>
                <div class="pw-bar" style="flex:1;height:4px;border-radius:2px;background:var(--clr-border);transition:background 0.3s"></div>
                <div class="pw-bar" style="flex:1;height:4px;border-radius:2px;background:var(--clr-border);transition:background 0.3s"></div>
                <div class="pw-bar" style="flex:1;height:4px;border-radius:2px;background:var(--clr-border);transition:background 0.3s"></div>
              </div>
              <span id="pw-strength-text" class="text-sm text-muted"></span>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="confirm-new-password">Confirm New Password <span class="form-required">*</span></label>
            <div class="input-icon-wrapper">
              <i class="input-icon fa-solid fa-lock"></i>
              <input type="password" class="form-control" id="confirm-new-password" name="confirm_password" placeholder="Re-enter your new password" required>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg" id="btn-reset">
            <i class="fa-solid fa-key" style="margin-right:6px"></i> Reset Password
          </button>
        </form>
      </div>
    </div>

    <div class="text-center mt-4">
      <a href="<?php echo BASE_URL; ?>pages/login.php" class="text-sm" style="font-weight:600">
        <i class="fa-solid fa-arrow-left" style="margin-right:4px"></i> Back to Login
      </a>
    </div>
  </div>
</section>

<script>
(function () {
  var BASE = '<?php echo BASE_URL; ?>';

  // ---- Password show/hide ----
  var toggleBtn = document.getElementById('toggle-new-pw');
  var pwField   = document.getElementById('new-password');
  toggleBtn.addEventListener('click', function () {
    var type = pwField.type === 'password' ? 'text' : 'password';
    pwField.type = type;
    toggleBtn.innerHTML = type === 'password'
      ? '<i class="fa-solid fa-eye"></i>'
      : '<i class="fa-solid fa-eye-slash"></i>';
  });

  // ---- Password strength ----
  var bars   = document.querySelectorAll('.pw-bar');
  var pwText = document.getElementById('pw-strength-text');

  pwField.addEventListener('input', function () {
    var val = pwField.value, score = 0;
    if (val.length >= 8)           score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val))  score++;

    var colors = ['', 'var(--clr-danger)', 'var(--clr-warning)', 'var(--clr-info)', 'var(--clr-success)'];
    var labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];

    bars.forEach(function (bar, i) {
      bar.style.background = i < score ? colors[score] : 'var(--clr-border)';
    });
    pwText.textContent = val.length > 0 ? labels[score] : '';
    pwText.style.color = colors[score] || '';
  });

  // ---- Form submission ----
  document.getElementById('reset-pw-form').addEventListener('submit', function (e) {
    e.preventDefault();
    utils.clearAllErrors(this);

    var token    = document.getElementById('reset-token').value;
    var password = document.getElementById('new-password').value;
    var confirm  = document.getElementById('confirm-new-password').value;

    if (password.length < 8) { utils.showFieldError('new-password', 'Minimum 8 characters.'); return; }
    if (password !== confirm) { utils.showFieldError('confirm-new-password', 'Passwords do not match.'); return; }

    utils.btnLoading('btn-reset', true);

    utils.apiPost(BASE + 'api/auth/reset-password.php', {
      token: token,
      password: password,
      confirm_password: confirm
    }, function (err, res) {
      utils.btnLoading('btn-reset', false);

      if (err) { utils.showAlert('Network error. Please try again.', 'danger'); return; }

      if (res.success) {
        // Show success state
        document.getElementById('reset-pw-form').style.display = 'none';
        document.getElementById('reset-success').style.display = 'block';

        // Redirect to login after 3 seconds
        setTimeout(function () {
          window.location.href = BASE + 'pages/login.php';
        }, 3000);
      } else {
        utils.showAlert(res.message, 'danger');
      }
    });
  });

})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
