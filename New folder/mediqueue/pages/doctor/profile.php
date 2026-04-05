<?php
/**
 * MediQueue — Doctor Profile
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['doctor']);

$pageTitle = 'Doctor Profile';
require_once __DIR__ . '/../../includes/header.php';

// Fetch full user doc
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch();

$photoUrl = $user['profile_photo'] ? BASE_URL . 'assets/uploads/photos/' . $user['profile_photo'] : null;
$initials = strtoupper(substr($user['full_name'], 0, 1));

// Fetch profile data
$pStmt = $pdo->prepare('SELECT * FROM doctor_profiles WHERE user_id = :id LIMIT 1');
$pStmt->execute([':id' => $_SESSION['user_id']]);
$profile = $pStmt->fetch();

$avDays = $profile ? json_decode($profile['available_days'], true) : [];
if (!is_array($avDays)) $avDays = [];

// Fetch Rating Stats
$rStmt = $pdo->prepare('SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS total_reviews FROM feedback WHERE doctor_id = :id');
$rStmt->execute([':id' => $_SESSION['user_id']]);
$ratingStats = $rStmt->fetch();

$reviewsStmt = $pdo->prepare(
  'SELECT f.rating, f.comments, f.created_at, u.full_name AS patient_name
   FROM feedback f
   JOIN users u ON u.id = f.patient_id
   WHERE f.doctor_id = :id
   ORDER BY f.created_at DESC
   LIMIT 5'
);
$reviewsStmt->execute([':id' => $_SESSION['user_id']]);
$recentReviews = $reviewsStmt->fetchAll();

?>

<div class="dashboard-wrapper">
  
  <aside class="sidebar" id="doctor-sidebar">
    <div class="sidebar-header">
      <h4>Doctor Menu</h4>
    </div>
    <ul class="sidebar-nav">
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/doctor/dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/doctor/schedule.php"><i class="fa-solid fa-calendar-week"></i> My Schedule</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/doctor/appointments.php"><i class="fa-solid fa-calendar-check"></i> Appointments</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/doctor/patients.php"><i class="fa-solid fa-user-injured"></i> My Patients</a>
      </li>
      <li class="sidebar-item active">
        <a href="<?php echo BASE_URL; ?>pages/doctor/profile.php"><i class="fa-solid fa-user-doctor"></i> Profile</a>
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
      <a href="<?php echo BASE_URL; ?>pages/doctor/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">My Profile</span>
    </nav>

    <div class="page-header mb-6">
      <h1 class="m-0" style="font-size:var(--fs-2xl);">Doctor Profile</h1>
      <p class="text-muted mt-1 text-sm">Manage your professional information, public display, and security endpoints.</p>
    </div>

    <!-- Rating Section -->
    <div class="card mb-6 gradient-primary shadow-sm" style="background:var(--clr-primary-light);border-color:var(--clr-primary)">
      <div class="card-body p-6 d-flex justify-content-between align-items-center">
        <div>
          <h3 class="m-0 text-primary">Your Practice Standing</h3>
          <p class="text-sm mt-1 mb-0" style="color:var(--clr-primary);opacity:0.8">Feedback from your completed consultations.</p>
        </div>
        <div class="text-right">
          <div class="text-3xl font-bold text-warning d-flex align-items-center gap-2">
             <i class="fa-solid fa-star"></i> <?php echo (float)$ratingStats['avg_rating'] > 0 ? $ratingStats['avg_rating'] : 'N/A'; ?>
          </div>
          <span class="text-xs text-primary block mt-1"><?php echo (int)$ratingStats['total_reviews']; ?> Total Reviews</span>
        </div>
      </div>
    </div>

    <!-- Public Profile Block -->
    <div class="card mb-8">
      <div class="card-header border-bottom">
        <h3 class="m-0">Professional Information</h3>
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
            <strong class="block mb-1">Dr. <?php echo htmlspecialchars($user['full_name']); ?></strong>
            <span class="badge badge-info mb-4"><?php echo htmlspecialchars($profile['specialization'] ?? 'Needs Setup'); ?></span>
            
            <input type="file" id="photo-input" name="photo" accept="image/jpeg, image/png, image/gif" class="d-none">
            <button class="btn btn-outline btn-sm w-100 mb-2" onclick="document.getElementById('photo-input').click()">Change Photo</button>
            <p class="text-xs text-muted mb-0">JPG, PNG or GIF. Max 5MB.</p>
          </div>

          <!-- Form Fields Col (Right) -->
          <div style="grid-column: span 9 / span 9;">
            <form id="profile-form">
              <div class="grid-2 gap-4">
                <div class="form-group">
                  <label class="form-label">Full Name</label>
                  <input type="text" class="form-control" id="prof-name" value="<?php echo htmlspecialchars($user['full_name']); ?>" disabled>
                  <div class="form-text">Name changes require admin approval.</div>
                </div>
                <div class="form-group">
                  <label class="form-label">Specialization <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="prof-spec" value="<?php echo htmlspecialchars($profile['specialization'] ?? ''); ?>" required>
                </div>
              </div>

              <div class="form-group mb-4">
                <label class="form-label">Professional Bio</label>
                <textarea class="form-control" id="prof-bio" rows="4"><?php echo htmlspecialchars($profile['bio'] ?? ''); ?></textarea>
              </div>

              <div class="grid-3 gap-4 mb-4">
                <div class="form-group">
                  <label class="form-label">Years of Experience</label>
                  <input type="number" class="form-control" id="prof-exp" value="<?php echo (int)($profile['years_experience'] ?? 0); ?>" min="0">
                </div>
                <div class="form-group">
                  <label class="form-label">Consultation Fee (₱)</label>
                  <input type="number" class="form-control" id="prof-fee" value="<?php echo (float)($profile['consultation_fee'] ?? 0); ?>" min="0" step="10">
                </div>
                <div class="form-group">
                  <label class="form-label">Slot Duration (Min)</label>
                  <select class="form-control" id="prof-dur">
                    <option value="15" <?php echo (($profile['consultation_duration']??30)==15)?'selected':'';?>>15 Minutes</option>
                    <option value="30" <?php echo (($profile['consultation_duration']??30)==30)?'selected':'';?>>30 Minutes</option>
                    <option value="45" <?php echo (($profile['consultation_duration']??30)==45)?'selected':'';?>>45 Minutes</option>
                    <option value="60" <?php echo (($profile['consultation_duration']??30)==60)?'selected':'';?>>60 Minutes</option>
                  </select>
                </div>
              </div>

              <div class="form-group mb-4">
                <label class="form-label">Clinic Address</label>
                <input type="text" class="form-control" id="prof-addr" value="<?php echo htmlspecialchars($profile['clinic_address'] ?? ''); ?>">
              </div>

              <div class="form-group mb-6">
                <label class="form-label font-bold text-primary">Standard Working Days <span class="text-danger">*</span></label>
                <p class="text-xs text-muted mb-2">Select the typical days you conduct clinic.</p>
                <div class="d-flex flex-wrap gap-4">
                  <?php 
                  $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
                  foreach($days as $day): 
                    $checked = in_array($day, $avDays) ? 'checked' : '';
                  ?>
                    <div class="form-check cursor-pointer hover-bg-neutral p-2 rounded" style="user-select:none">
                       <input class="form-check-input" type="checkbox" name="av_days[]" value="<?php echo $day; ?>" id="day-<?php echo $day; ?>" <?php echo $checked; ?>>
                       <label class="form-check-label text-sm m-0 ml-2 cursor-pointer" for="day-<?php echo $day; ?>"><?php echo substr($day,0,3); ?></label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="text-right border-top pt-4">
                <button type="submit" class="btn btn-primary btn-lg px-8" id="btn-save-profile">Save Medical Profile</button>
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

    <div class="card mb-8">
      <div class="card-header border-bottom">
        <h3 class="m-0">Recent Patient Feedback</h3>
      </div>
      <div class="card-body p-6">
        <?php if (empty($recentReviews)): ?>
          <p class="text-muted m-0">No feedback yet. Completed appointments with submitted ratings will appear here.</p>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($recentReviews as $review): ?>
              <div class="border rounded p-3 bg-surface">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <strong class="text-sm"><?php echo htmlspecialchars($review['patient_name']); ?></strong>
                  <span class="text-xs text-muted"><?php echo formatDate($review['created_at']); ?></span>
                </div>
                <div class="text-warning mb-2">
                  <?php for ($i = 1; $i <= 5; $i++): ?>
                    <i class="fa-solid fa-star" style="opacity: <?php echo $i <= (int)$review['rating'] ? '1' : '0.25'; ?>;"></i>
                  <?php endfor; ?>
                </div>
                <p class="text-sm m-0"><?php echo htmlspecialchars($review['comments'] ?: 'No comment provided.'); ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';

  // Mobile Sidebar
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('doctor-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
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
        if(!res.success) utils.showAlert(res.message, 'danger');
        else { utils.showAlert('Photo updated.', 'success'); setTimeout(() => window.location.reload(), 1500); }
      }).catch(err => { utils.hideSpinner(); utils.showAlert('Upload failed.', 'danger'); });
  });

  // Profile Form
  const profileForm = document.getElementById('profile-form');
  const btnSaveProf = document.getElementById('btn-save-profile');
  
  profileForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const checkedDays = Array.from(document.querySelectorAll('input[name="av_days[]"]:checked')).map(cb => cb.value);
    
    if(checkedDays.length === 0) {
      utils.showAlert('Please select at least one available working day.', 'danger');
      return;
    }

    utils.btnLoading(btnSaveProf, true);
    
    const payload = {
      action: 'update',
      specialization: document.getElementById('prof-spec').value,
      bio: document.getElementById('prof-bio').value,
      years_experience: document.getElementById('prof-exp').value,
      clinic_address: document.getElementById('prof-addr').value,
      consultation_fee: document.getElementById('prof-fee').value,
      consultation_duration: document.getElementById('prof-dur').value,
      available_days: checkedDays
    };

    utils.apiPost(BASE + 'api/doctors/profile.php', payload, function(err, res) {
      utils.btnLoading(btnSaveProf, false);
      if(err || !res.success) { utils.showAlert(res ? res.message : 'Update failed', 'danger'); }
      else { utils.showAlert(res.message, 'success'); }
    });
  });

  // Password Logic 
  const pwdForm = document.getElementById('password-form');
  const pBar = document.querySelector('.strength-fill');
  const pText = document.querySelector('.strength-text');

  document.getElementById('pwd-new').addEventListener('input', function(e) {
    const val = e.target.value; let score = 0;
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
    utils.apiPost(BASE + 'api/auth/change-password.php', { old_password: oldP, new_password: newP, confirm_password: confP }, function(err, res) {
      utils.btnLoading(btn, false);
      if(err || !res.success) utils.showAlert(res ? res.message : 'Failed to update', 'danger');
      else {
        utils.showAlert(res.message, 'success'); pwdForm.reset();
        pBar.style.width = '0'; pText.textContent = 'Too short'; pText.style.color = '#E2E8F0';
      }
    });
  });

});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
