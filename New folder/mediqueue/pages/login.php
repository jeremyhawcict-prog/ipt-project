<?php
/**
 * MediQueue — Login Page
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Already logged in? Redirect
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/' . getRedirectByRole());
    exit;
}

$pageTitle = 'Login';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="display:flex;align-items:center;justify-content:center;min-height:calc(100vh - 200px);padding:40px 16px">

  <!-- ===== Premium Split-Card ===== -->
  <div class="login-card">

    <!-- ── Visual Panel (Left) ── -->
    <div class="card-visual">
      <div class="visual-content">

        <div class="logo-container">
          <div class="logo-icon-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </div>
          <div class="brand-text">
            <span class="brand-name">MediQueue</span>
            <span class="brand-sub">Queue Management</span>
          </div>
        </div>

        <div class="visual-center">
          <div class="pulse-rings">
            <div class="pulse-ring r1"></div>
            <div class="pulse-ring r2"></div>
            <div class="pulse-ring r3"></div>
            <div class="pulse-ring r4"></div>
            <div class="pulse-center">
              <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
              </svg>
            </div>
          </div>

          <div class="heartbeat-container">
            <svg class="heartbeat-svg" viewBox="0 0 300 60" preserveAspectRatio="none">
              <path class="heartbeat-path" stroke="rgba(255,255,255,0.65)"
                    d="M0,30 L60,30 L75,30 L82,10 L90,50 L98,5 L106,55 L114,25 L120,30 L180,30 L195,30 L202,12 L210,48 L218,8 L226,52 L234,28 L240,30 L300,30"/>
            </svg>
          </div>

          <p class="visual-tagline">Streamlined healthcare scheduling at your fingertips</p>
        </div>

        <div class="visual-stats">
          <div class="stat-pill">
            <span class="stat-value" data-count="1200">0</span>
            <span class="stat-label">Patients</span>
          </div>
          <div class="stat-pill">
            <span class="stat-value" data-count="85">0</span>
            <span class="stat-label">Doctors</span>
          </div>
          <div class="stat-pill">
            <span class="stat-value" data-count="98">0</span>
            <span class="stat-label">Rating %</span>
          </div>
        </div>

      </div>
      <div class="deco-orb orb-1"></div>
      <div class="deco-orb orb-2"></div>
      <div class="deco-orb orb-3"></div>
    </div>

    <!-- ── Form Panel (Right) ── -->
    <div class="card-form">
      <div class="corner-accent top-right"></div>
      <div class="corner-accent bottom-left"></div>
      <div class="form-content">

        <div class="form-header" style="margin-bottom:28px">
          <h2 style="font-size:24px;font-weight:700;color:var(--text-primary);margin-bottom:6px">Welcome Back</h2>
          <p style="font-size:13.5px;color:var(--text-secondary)">Sign in to continue to your dashboard</p>
        </div>

        <form id="login-form" method="post" novalidate>

          <div class="input-group">
            <label class="form-label" for="login-email" style="font-size:12.5px;font-weight:600;color:var(--text-secondary);margin-bottom:6px;display:block">Email Address</label>
            <div class="input-icon-wrapper">
              <i class="input-icon fa-solid fa-envelope"></i>
              <input type="email" class="form-control" id="login-email" name="email" placeholder="you@example.com" required autocomplete="email">
            </div>
            <div class="input-border"></div>
          </div>

          <div class="input-group">
            <label class="form-label" for="login-password" style="font-size:12.5px;font-weight:600;color:var(--text-secondary);margin-bottom:6px;display:block">Password</label>
            <div class="input-icon-wrapper" style="position:relative">
              <i class="input-icon fa-solid fa-lock"></i>
              <input type="password" class="form-control" id="login-password" name="password" placeholder="Enter your password" required autocomplete="current-password" style="padding-right:48px">
              <button type="button" class="btn-toggle-pw" id="toggle-login-pw" aria-label="Show password"
                      style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--clr-muted);font-size:var(--fs-md)">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
            <div class="input-border"></div>
          </div>

          <div class="d-flex align-items-center justify-content-between" style="margin-bottom:22px">
            <label class="form-check" style="margin-bottom:0">
              <input type="checkbox" name="remember" value="1">
              <span class="form-check-label" style="font-size:12.5px">Remember Me</span>
            </label>
            <a href="#" id="forgot-pw-link" style="font-size:12.5px;font-weight:600;color:var(--teal-core)">Forgot Password?</a>
          </div>

          <button type="submit" class="login-btn" id="btn-login">
            Sign In
            <span class="btn-arrow">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14M12 5l7 7-7 7"/>
              </svg>
            </span>
          </button>

        </form>

        <div class="divider"><span>or</span></div>

        <p class="signup-text">
          Don't have an account?
          <a href="<?php echo BASE_URL; ?>pages/register.php">Create one</a>
        </p>

      </div>
    </div>

  </div>
</section>

<!-- ===== Forgot Password Modal ===== -->
<div class="modal-overlay" id="forgot-pw-modal">
  <div class="modal" style="max-width:440px">
    <div class="modal-header">
      <h3><i class="fa-solid fa-key" style="color:var(--clr-primary);margin-right:8px"></i>Reset Password</h3>
      <button class="modal-close" data-modal-close aria-label="Close">&times;</button>
    </div>
    <div class="modal-body">
      <p class="text-muted text-sm" style="margin-bottom:var(--sp-5)">Enter your email address and we'll send you a link to reset your password.</p>
      <form id="forgot-pw-form" novalidate>
        <div class="form-group" style="margin-bottom:var(--sp-4)">
          <label class="form-label" for="forgot-email">Email Address</label>
          <div class="input-icon-wrapper">
            <i class="input-icon fa-solid fa-envelope"></i>
            <input type="email" class="form-control" id="forgot-email" name="email" placeholder="you@example.com" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block" id="btn-forgot">
          <i class="fa-solid fa-paper-plane" style="margin-right:6px"></i>Send Reset Link
        </button>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  var BASE = '<?php echo BASE_URL; ?>';

  // ---- Password show/hide ----
  var togglePw = document.getElementById('toggle-login-pw');
  var pwField  = document.getElementById('login-password');
  togglePw.addEventListener('click', function () {
    var type = pwField.type === 'password' ? 'text' : 'password';
    pwField.type = type;
    togglePw.innerHTML = type === 'password'
      ? '<i class="fa-solid fa-eye"></i>'
      : '<i class="fa-solid fa-eye-slash"></i>';
  });

  // ---- Login form submission ----
  document.getElementById('login-form').addEventListener('submit', function (e) {
    e.preventDefault();
    utils.clearAllErrors(this);

    var email    = document.getElementById('login-email').value.trim();
    var password = document.getElementById('login-password').value;

    if (!email) { utils.showFieldError('login-email', 'Email is required.'); return; }
    if (!password) { utils.showFieldError('login-password', 'Password is required.'); return; }

    utils.btnLoading('btn-login', true);

    utils.apiPost(BASE + 'api/auth/login.php', { email: email, password: password }, function (err, res) {
      utils.btnLoading('btn-login', false);

      if (err) { utils.showAlert('Network error. Please try again.', 'danger'); return; }

      if (res.success) {
        utils.showAlert(res.message, 'success');
        setTimeout(function () {
          window.location.href = res.data && res.data.redirect ? res.data.redirect : BASE + 'pages/patient/dashboard.php';
        }, 800);
      } else {
        utils.showAlert(res.message, 'danger');
      }
    });
  });

  // ---- Forgot password modal ----
  var forgotModal = document.getElementById('forgot-pw-modal');

  document.getElementById('forgot-pw-link').addEventListener('click', function (e) {
    e.preventDefault();
    forgotModal.classList.add('modal--open');
    document.body.style.overflow = 'hidden';
    document.getElementById('forgot-email').focus();
  });

  // Close buttons
  forgotModal.querySelectorAll('[data-modal-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      forgotModal.classList.remove('modal--open');
      document.body.style.overflow = '';
    });
  });
  forgotModal.addEventListener('click', function (e) {
    if (e.target === forgotModal) {
      forgotModal.classList.remove('modal--open');
      document.body.style.overflow = '';
    }
  });

  // Forgot password form
  document.getElementById('forgot-pw-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var email = document.getElementById('forgot-email').value.trim();
    if (!email) { utils.showFieldError('forgot-email', 'Please enter your email.'); return; }

    utils.btnLoading('btn-forgot', true);

    utils.apiPost(BASE + 'api/auth/forgot-password.php', { email: email }, function (err, res) {
      utils.btnLoading('btn-forgot', false);

      if (err) { utils.showAlert('Network error. Please try again.', 'danger'); return; }

      utils.showAlert(res.message, 'success');
      setTimeout(function () {
        forgotModal.classList.remove('modal--open');
        document.body.style.overflow = '';
      }, 2000);
    });
  });

})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
