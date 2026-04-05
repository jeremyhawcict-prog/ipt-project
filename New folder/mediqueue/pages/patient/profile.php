<?php
/**
 * MediQueue — Edit Profile
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['patient']);

$pageTitle = 'My Profile';
require_once __DIR__ . '/../../includes/header.php';

// Fetch full user doc
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch();

$photoUrl = $user['profile_photo'] ? BASE_URL . 'assets/uploads/photos/' . $user['profile_photo'] : null;
$initials = strtoupper(substr($user['full_name'], 0, 1));
?>

<div class="dashboard-wrapper">
  
  <aside class="sidebar" id="patient-sidebar">
    <div class="sidebar-header">
      <h4>Patient Menu</h4>
    </div>
    <ul class="sidebar-nav">
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php"><i class="fa-solid fa-calendar-plus"></i> Book Appointment</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-appointments.php"><i class="fa-solid fa-calendar-check"></i> My Appointments</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-records.php"><i class="fa-solid fa-file-medical"></i> My Records</a>
      </li>
      <li class="sidebar-item active">
        <a href="<?php echo BASE_URL; ?>pages/patient/profile.php"><i class="fa-solid fa-user"></i> My Profile</a>
      </li>
      <div class="sidebar-divider"></div>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>api/auth/logout.php" class="text-danger"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
      </li>
    </ul>
  </aside>

  <!-- Mobile Sidebar Toggle -->
  <button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle Sidebar"><i class="fa-solid fa-bars"></i></button>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="dashboard-main fade-in-up">
    
    <nav class="breadcrumb">
      <a href="<?php echo BASE_URL; ?>pages/patient/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">My Profile</span>
    </nav>

    <div class="page-header mb-6">
      <h1 class="m-0" style="font-size:var(--fs-2xl);">My Profile</h1>
      <p class="text-muted mt-1 text-sm">Manage your personal information and account settings</p>
    </div>

    <!-- Personal Info Block -->
    <div class="card mb-8">
      <div class="card-header border-bottom">
        <h3 class="m-0">Personal Information</h3>
      </div>
      <div class="card-body p-6">
        <div class="grid-12 gap-8">
          
          <!-- Photo Upload Col (Left) -->
          <div style="grid-column: span 3 / span 3;" class="text-center d-flex flex-column align-items-center">
            <div class="avatar mb-4" style="width:120px;height:120px;font-size:40px;border:4px solid var(--clr-primary-light);">
              <?php if($photoUrl): ?>
                <img src="<?php echo $photoUrl; ?>" alt="Profile" style="width:100%;height:100%;object-fit:cover;">
              <?php else: ?>
                <?php echo $initials; ?>
              <?php endif; ?>
            </div>
            
            <input type="file" id="photo-input" name="photo" accept="image/jpeg, image/png, image/gif" class="d-none">
            <button class="btn btn-outline btn-sm w-100 mb-2" onclick="document.getElementById('photo-input').click()">Change Photo</button>
            <p class="text-xs text-muted mb-0">JPG, PNG or GIF. Max size 5MB.</p>
          </div>

          <!-- Form Fields Col (Right) -->
          <div style="grid-column: span 9 / span 9;">
            <form id="profile-form">
              <div class="grid-2 gap-4">
                <div class="form-group">
                  <label class="form-label">Full Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="prof-name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                <div class="form-group">
                  <label class="form-label">Email Address</label>
                  <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                  <div class="form-text">Your email address cannot be changed.</div>
                </div>
              </div>

              <div class="grid-2 gap-4">
                <div class="form-group">
                  <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                  <input type="tel" class="form-control" id="prof-phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                </div>
                <div class="form-group">
                  <label class="form-label">Account Role</label>
                  <input type="text" class="form-control text-capitalize" value="<?php echo htmlspecialchars($user['role']); ?>" disabled>
                </div>
              </div>

              <h4 class="mt-4 mb-3 text-md text-primary" style="font-weight:700">Emergency Contact</h4>
              <div class="grid-2 gap-4">
                <div class="form-group">
                  <label class="form-label">Contact Name</label>
                  <input type="text" class="form-control" id="prof-em-name" value="<?php echo htmlspecialchars($user['emergency_contact_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Contact Phone</label>
                  <input type="tel" class="form-control" id="prof-em-phone" value="<?php echo htmlspecialchars($user['emergency_contact_phone'] ?? ''); ?>">
                </div>
              </div>

              <div class="mt-4 text-right">
                <button type="submit" class="btn btn-primary" id="btn-save-profile">Save Changes</button>
              </div>
            </form>
          </div>

        </div>
      </div>
    </div>

    <!-- Security Block -->
    <div class="card mb-8">
      <div class="card-header border-bottom">
        <h3 class="m-0">Security Settings</h3>
      </div>
      <div class="card-body p-6">
        <form id="password-form">
          <div class="grid-3 gap-4">
            <div class="form-group">
              <label class="form-label">Current Password <span class="text-danger">*</span></label>
              <input type="password" class="form-control" id="pwd-old" required>
            </div>
            <div class="form-group">
              <label class="form-label">New Password <span class="text-danger">*</span></label>
              <input type="password" class="form-control" id="pwd-new" required minlength="8">
              <div class="password-strength mt-2" id="pwd-strength">
                <div class="strength-bar"><div class="strength-fill"></div></div>
                <div class="strength-text mt-1 text-xs">Too short</div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
              <input type="password" class="form-control" id="pwd-confirm" required>
            </div>
          </div>
          <div class="mt-2 text-right">
            <button type="submit" class="btn btn-outline" id="btn-save-password">Update Password</button>
          </div>
        </form>
      </div>
    </div>

  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';

  // Mobile Sidebar
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('patient-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });
  document.getElementById('sidebar-overlay').addEventListener('click', () => {
    document.getElementById('patient-sidebar').classList.remove('sidebar--open');
    document.getElementById('sidebar-overlay').classList.remove('active');
  });

  // Photo Upload
  const photoInput = document.getElementById('photo-input');
  photoInput.addEventListener('change', function() {
    if(!this.files[0]) return;
    const formData = new FormData();
    formData.append('photo', this.files[0]);

    utils.showSpinner();
    fetch(BASE + 'api/users/update-photo.php', { method:'POST', body:formData })
      .then(r => r.json())
      .then(res => {
        utils.hideSpinner();
        if(!res.success) {
          utils.showAlert(res.message, 'danger');
        } else {
          utils.showAlert('Photo updated. Reloading...', 'success');
          setTimeout(() => window.location.reload(), 1500);
        }
      }).catch(err => { utils.hideSpinner(); utils.showAlert('Upload failed.', 'danger'); });
  });

  // Profile Form
  const profileForm = document.getElementById('profile-form');
  const btnSaveProf = document.getElementById('btn-save-profile');
  profileForm.addEventListener('submit', function(e) {
    e.preventDefault();
    utils.btnLoading(btnSaveProf, true);
    
    const data = {
      full_name: document.getElementById('prof-name').value,
      phone: document.getElementById('prof-phone').value,
      emergency_contact_name: document.getElementById('prof-em-name').value,
      emergency_contact_phone: document.getElementById('prof-em-phone').value
    };

    utils.apiPost(BASE + 'api/users/update-profile.php', data, function(err, res) {
      utils.btnLoading(btnSaveProf, false);
      if(err || !res.success) utils.showAlert(res ? res.message : 'Update failed', 'danger');
      else utils.showAlert(res.message, 'success');
    });
  });

  // Password Form & Strength check
  const pwdForm = document.getElementById('password-form');
  const pwdNew = document.getElementById('pwd-new');
  const pBar = document.querySelector('.strength-fill');
  const pText = document.querySelector('.strength-text');

  pwdNew.addEventListener('input', function(e) {
    const val = e.target.value;
    let score = 0;
    if(val.length > 7) score++;
    if(/[A-Z]/.test(val)) score++;
    if(/[0-9]/.test(val)) score++;
    if(/[^A-Za-z0-9]/.test(val)) score++;

    let colors = ['#E2E8F0', '#EF4444', '#F59E0B', '#10B981', '#10B981'];
    let texts = ['Too short', 'Weak', 'Fair', 'Good', 'Strong'];

    pBar.style.width = (score * 25) + '%';
    if(score===0) pBar.style.width = '0%';
    pBar.style.background = colors[score];
    pText.textContent = texts[score];
    pText.style.color = colors[score];
  });

  pwdForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save-password');
    const oldP = document.getElementById('pwd-old').value;
    const newP = document.getElementById('pwd-new').value;
    const confP = document.getElementById('pwd-confirm').value;

    if(newP !== confP) { utils.showAlert('New passwords do not match.', 'danger'); return; }

    utils.btnLoading(btn, true);
    utils.apiPost(BASE + 'api/auth/change-password.php', {
      old_password: oldP, new_password: newP, confirm_password: confP
    }, function(err, res) {
      utils.btnLoading(btn, false);
      if(err || !res.success) {
        utils.showAlert(res ? res.message : 'Failed to update', 'danger');
      } else {
        utils.showAlert(res.message, 'success');
        pwdForm.reset();
        pBar.style.width = '0'; pText.textContent = 'Too short'; pText.style.color = '#E2E8F0';
      }
    });
  });

});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
