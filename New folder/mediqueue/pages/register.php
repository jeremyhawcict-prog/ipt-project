<?php
/**
 * MediQueue — Registration Page
 * Two-tab form: Account Info + Personal Info
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Already logged in? Redirect to dashboard
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/' . getRedirectByRole());
    exit;
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:560px">

    <div class="text-center mb-8">
      <h1 style="font-size:var(--fs-3xl)">Create Your Account</h1>
      <p class="text-muted">Join MediQueue and book appointments in seconds.</p>
    </div>

    <div class="card fade-in-up">
      <div class="card-body" style="padding:var(--sp-8)">

        <!-- Tabs -->
        <div class="tabs" id="reg-tabs">
          <button class="tab-btn active" data-tab="tab-account" type="button">
            <i class="fa-solid fa-user-pen" style="margin-right:6px"></i>Account Info
          </button>
          <button class="tab-btn" data-tab="tab-personal" type="button">
            <i class="fa-solid fa-address-card" style="margin-right:6px"></i>Personal Info
          </button>
        </div>

        <form id="register-form" novalidate>

          <!-- ===== Tab 1: Account Info ===== -->
          <div class="tab-panel" id="tab-account">

            <div class="form-group">
              <label class="form-label" for="full_name">Full Name <span class="form-required">*</span></label>
              <div class="input-icon-wrapper">
                <i class="input-icon fa-solid fa-user"></i>
                <input type="text" class="form-control" id="full_name" name="full_name" placeholder="Juan Dela Cruz" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="email">Email Address <span class="form-required">*</span></label>
              <div class="input-icon-wrapper">
                <i class="input-icon fa-solid fa-envelope"></i>
                <input type="email" class="form-control" id="email" name="email" placeholder="you@example.com" required>
              </div>
              <span class="form-hint" id="email-status"></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="phone">Phone Number <span class="form-required">*</span></label>
              <div class="input-icon-wrapper">
                <i class="input-icon fa-solid fa-phone"></i>
                <input type="tel" class="form-control" id="phone" name="phone" placeholder="09171234567" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="password">Password <span class="form-required">*</span></label>
              <div class="input-icon-wrapper" style="position:relative">
                <i class="input-icon fa-solid fa-lock"></i>
                <input type="password" class="form-control" id="password" name="password" placeholder="Minimum 8 characters" required minlength="8" style="padding-right:48px">
                <button type="button" class="btn-toggle-pw" id="toggle-pw" aria-label="Show password"
                        style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--clr-muted);font-size:var(--fs-md)">
                  <i class="fa-solid fa-eye"></i>
                </button>
              </div>
              <!-- Strength indicator -->
              <div id="pw-strength" style="margin-top:8px">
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
              <label class="form-label" for="confirm_password">Confirm Password <span class="form-required">*</span></label>
              <div class="input-icon-wrapper">
                <i class="input-icon fa-solid fa-lock"></i>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" required>
              </div>
            </div>

            <button type="button" class="btn btn-primary btn-block btn-lg" id="btn-next-tab">
              Next <i class="fa-solid fa-arrow-right" style="margin-left:6px"></i>
            </button>
          </div>

          <!-- ===== Tab 2: Personal Info ===== -->
          <div class="tab-panel" id="tab-personal" style="display:none">

            <div class="form-group">
              <label class="form-label" for="gender">Gender</label>
              <select class="form-control" id="gender" name="gender">
                <option value="">— Select —</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Prefer not to say">Prefer not to say</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="date_of_birth">Date of Birth</label>
              <div class="input-icon-wrapper">
                <i class="input-icon fa-solid fa-calendar"></i>
                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="emergency_contact_name">Emergency Contact Name</label>
              <div class="input-icon-wrapper">
                <i class="input-icon fa-solid fa-user-shield"></i>
                <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" placeholder="Contact person">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="emergency_contact_phone">Emergency Contact Phone</label>
              <div class="input-icon-wrapper">
                <i class="input-icon fa-solid fa-phone-volume"></i>
                <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" placeholder="09171234567">
              </div>
            </div>

            <div class="form-check mb-4" style="background:var(--clr-neutral-50);padding:12px 16px;border-radius:8px;border:1px solid var(--clr-border)">
              <input type="checkbox" id="agree_terms" name="agree_terms" class="form-check-input mt-1">
              <label for="agree_terms" class="form-check-label text-sm m-0 ml-2" style="user-select:none">
                I agree to the <a href="<?php echo BASE_URL; ?>pages/about.php" target="_blank" class="text-primary font-bold">Terms of Service</a> and <a href="<?php echo BASE_URL; ?>pages/about.php" target="_blank" class="text-primary font-bold">Privacy Policy</a>. <span class="form-required">*</span>
              </label>
            </div>

            <div class="d-flex gap-3">
              <button type="button" class="btn btn-ghost btn-lg" id="btn-prev-tab" style="flex:1">
                <i class="fa-solid fa-arrow-left" style="margin-right:6px"></i> Back
              </button>
              <button type="submit" class="btn btn-primary btn-lg" id="btn-register" style="flex:2">
                <i class="fa-solid fa-user-plus" style="margin-right:6px"></i> Create Account
              </button>
            </div>
          </div>

        </form>
      </div>

      <div class="card-footer text-center">
        <span class="text-muted text-sm">Already have an account?</span>
        <a href="<?php echo BASE_URL; ?>pages/login.php" style="font-weight:700;margin-left:4px">Sign In</a>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  var BASE = '<?php echo BASE_URL; ?>';

  // ---- Tab switching ----
  var tabBtns  = document.querySelectorAll('#reg-tabs .tab-btn');
  var panels   = document.querySelectorAll('.tab-panel');

  function switchTab(targetId) {
    tabBtns.forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-tab') === targetId); });
    panels.forEach(function (p) { p.style.display = p.id === targetId ? 'block' : 'none'; });
  }

  tabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () { switchTab(btn.getAttribute('data-tab')); });
  });

  document.getElementById('btn-next-tab').addEventListener('click', function () {
    // Validate tab 1 fields
    var valid = true;
    ['full_name', 'email', 'phone', 'password', 'confirm_password'].forEach(function (id) {
      var el = document.getElementById(id);
      if (!el.value.trim()) { utils.showFieldError(id, 'This field is required.'); valid = false; }
      else { utils.clearFieldError(id); }
    });

    var pw = document.getElementById('password').value;
    var cpw = document.getElementById('confirm_password').value;
    if (pw && pw.length < 8) { utils.showFieldError('password', 'Minimum 8 characters.'); valid = false; }
    if (pw && cpw && pw !== cpw) { utils.showFieldError('confirm_password', 'Passwords do not match.'); valid = false; }

    if (valid) switchTab('tab-personal');
  });

  document.getElementById('btn-prev-tab').addEventListener('click', function () {
    switchTab('tab-account');
  });

  // ---- Password show/hide ----
  var togglePw = document.getElementById('toggle-pw');
  var pwField  = document.getElementById('password');
  togglePw.addEventListener('click', function () {
    var type = pwField.type === 'password' ? 'text' : 'password';
    pwField.type = type;
    togglePw.innerHTML = type === 'password'
      ? '<i class="fa-solid fa-eye"></i>'
      : '<i class="fa-solid fa-eye-slash"></i>';
  });

  // ---- Password strength indicator ----
  var bars     = document.querySelectorAll('.pw-bar');
  var pwText   = document.getElementById('pw-strength-text');

  pwField.addEventListener('input', function () {
    var val   = pwField.value;
    var score = 0;
    if (val.length >= 8)      score++;
    if (/[A-Z]/.test(val))    score++;
    if (/[0-9]/.test(val))    score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    var colors = ['', 'var(--clr-danger)', 'var(--clr-warning)', 'var(--clr-info)', 'var(--clr-success)'];
    var labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];

    bars.forEach(function (bar, i) {
      bar.style.background = i < score ? colors[score] : 'var(--clr-border)';
    });
    pwText.textContent = val.length > 0 ? labels[score] : '';
    pwText.style.color = colors[score] || '';
  });

  // ---- Real-time email check ----
  var emailField  = document.getElementById('email');
  var emailStatus = document.getElementById('email-status');
  var emailTimer;

  emailField.addEventListener('input', function () {
    clearTimeout(emailTimer);
    var val = emailField.value.trim();
    emailStatus.textContent = '';
    utils.clearFieldError('email');
    if (!val || !val.includes('@')) return;

    emailTimer = setTimeout(function () {
      utils.apiGet(BASE + 'api/auth/check-email.php?email=' + encodeURIComponent(val), function (err, data) {
        if (err) return;
        if (data.available) {
          emailStatus.innerHTML = '<i class="fa-solid fa-circle-check" style="color:var(--clr-success)"></i> Email is available';
          emailStatus.style.color = 'var(--clr-success)';
          utils.clearFieldError('email');
        } else {
          emailStatus.innerHTML = '<i class="fa-solid fa-circle-xmark" style="color:var(--clr-danger)"></i> Email is already taken';
          emailStatus.style.color = 'var(--clr-danger)';
        }
      });
    }, 500);
  });

  // ---- Form submission ----
  document.getElementById('register-form').addEventListener('submit', function (e) {
    e.preventDefault();

    // Validate T&C checkbox
    var agreeBox = document.getElementById('agree_terms');
    if (!agreeBox.checked) {
      utils.showAlert('You must agree to the Terms of Service and Privacy Policy.', 'danger');
      switchTab('tab-personal');
      return;
    }

    var form = this;
    var data = utils.serializeForm(form);

    utils.btnLoading('btn-register', true);

    utils.apiPost(BASE + 'api/auth/register.php', data, function (err, res) {
      utils.btnLoading('btn-register', false);

      if (err) {
        utils.showAlert('Network error. Please try again.', 'danger');
        return;
      }

      if (res.success) {
        utils.showAlert(res.message, 'success');
        setTimeout(function () {
          window.location.href = res.data && res.data.redirect ? res.data.redirect : BASE + 'pages/patient/dashboard.php';
        }, 1000);
      } else {
        utils.showAlert(res.message, 'danger');
        // Show field-level errors
        if (res.data && res.data.errors) {
          Object.keys(res.data.errors).forEach(function (field) {
            utils.showFieldError(field, res.data.errors[field]);
          });
          // Jump back to first tab if error is there
          if (res.data.errors.full_name || res.data.errors.email || res.data.errors.password || res.data.errors.phone) {
            switchTab('tab-account');
          }
        }
      }
    });
  });

})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
