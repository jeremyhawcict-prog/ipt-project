<?php
/**
 * MediQueue — Doctor Public Profile
 * Accessible by any logged-in user.
 * Usage: doctor-profile.php?id=2
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$doctorId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($doctorId <= 0) {
    header('Location: ' . BASE_URL . 'pages/404.php');
    exit;
}

$pageTitle = 'Doctor Profile';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container fade-in-up" style="max-width:900px;padding:var(--sp-6) var(--sp-4);">

  <!-- Breadcrumb -->
  <nav class="breadcrumb mb-4" style="font-size:var(--fs-sm);color:var(--clr-muted);">
    <a href="<?php echo BASE_URL; ?>pages/<?php echo $_SESSION['user_role']; ?>/dashboard.php" style="color:var(--clr-primary);">Dashboard</a>
    <span style="margin:0 6px;">/</span>
    <span>Doctor Profile</span>
  </nav>

  <!-- Loading -->
  <div id="profile-loading" class="text-center p-12"><div class="spinner"></div></div>

  <!-- Error -->
  <div id="profile-error" class="d-none text-center p-12">
    <i class="fa-solid fa-user-doctor" style="font-size:48px;color:var(--clr-border);margin-bottom:16px;display:block;"></i>
    <h3>Doctor not found</h3>
    <p class="text-muted mt-2">The requested doctor profile could not be loaded.</p>
    <a href="javascript:history.back()" class="btn btn-outline mt-4">Go Back</a>
  </div>

  <!-- Profile Content -->
  <div id="profile-content" class="d-none">

    <!-- Header Card -->
    <div class="card mb-6">
      <div class="card-body d-flex gap-6 align-items-center" style="flex-wrap:wrap;">
        <div id="doc-avatar" class="avatar" style="width:96px;height:96px;font-size:36px;flex-shrink:0;"></div>
        <div style="flex:1;min-width:200px;">
          <h1 id="doc-name" class="m-0" style="font-size:var(--fs-2xl);"></h1>
          <p id="doc-spec" class="text-primary m-0 mt-1" style="font-size:var(--fs-md);font-weight:600;"></p>
          <p id="doc-bio" class="text-muted text-sm m-0 mt-2" style="line-height:1.6;"></p>
        </div>
        <div class="text-center" style="min-width:120px;">
          <div id="doc-rating-stars" style="color:#F59E0B;font-size:20px;"></div>
          <p id="doc-rating-text" class="text-sm text-muted m-0 mt-1"></p>
        </div>
      </div>
    </div>

    <!-- Info Grid -->
    <div class="grid-3 gap-4 mb-6">
      <div class="card text-center">
        <div class="card-body">
          <i class="fa-solid fa-briefcase-medical text-primary" style="font-size:24px;"></i>
          <h4 id="doc-exp" class="m-0 mt-2">—</h4>
          <p class="text-muted text-xs m-0">Years Experience</p>
        </div>
      </div>
      <div class="card text-center">
        <div class="card-body">
          <i class="fa-solid fa-peso-sign text-primary" style="font-size:24px;"></i>
          <h4 id="doc-fee" class="m-0 mt-2">—</h4>
          <p class="text-muted text-xs m-0">Consultation Fee</p>
        </div>
      </div>
      <div class="card text-center">
        <div class="card-body">
          <i class="fa-solid fa-clock text-primary" style="font-size:24px;"></i>
          <h4 id="doc-dur" class="m-0 mt-2">—</h4>
          <p class="text-muted text-xs m-0">Minutes per Session</p>
        </div>
      </div>
    </div>

    <!-- Schedule & Contact -->
    <div class="grid-2 gap-4 mb-6">
      <div class="card">
        <div class="card-header"><h3 class="m-0 text-md"><i class="fa-solid fa-calendar-days mr-2 text-primary"></i>Available Days</h3></div>
        <div class="card-body">
          <div id="doc-days" class="d-flex gap-2" style="flex-wrap:wrap;"></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h3 class="m-0 text-md"><i class="fa-solid fa-location-dot mr-2 text-primary"></i>Contact & Location</h3></div>
        <div class="card-body">
          <p class="text-sm m-0 mb-2"><i class="fa-solid fa-envelope mr-2 text-muted"></i><span id="doc-email"></span></p>
          <p class="text-sm m-0 mb-2"><i class="fa-solid fa-phone mr-2 text-muted"></i><span id="doc-phone"></span></p>
          <p class="text-sm m-0"><i class="fa-solid fa-map-pin mr-2 text-muted"></i><span id="doc-address"></span></p>
        </div>
      </div>
    </div>

    <!-- Recent Reviews -->
    <div class="card mb-6">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="m-0 text-md"><i class="fa-solid fa-comments mr-2 text-primary"></i>Patient Reviews</h3>
        <span id="doc-review-count" class="badge badge-primary"></span>
      </div>
      <div class="card-body" id="doc-reviews">
        <p class="text-muted text-sm">No reviews yet.</p>
      </div>
    </div>

    <!-- Book Button -->
    <?php if ($_SESSION['user_role'] === 'patient'): ?>
    <div class="text-center">
      <a id="btn-book" href="#" class="btn btn-primary btn-lg"><i class="fa-solid fa-calendar-plus mr-2"></i>Book Appointment with This Doctor</a>
    </div>
    <?php endif; ?>

  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const doctorId = <?php echo (int) $doctorId; ?>;
  const esc = s => { if (!s) return ''; const d = document.createElement('div'); d.textContent = s; return d.innerHTML; };

  utils.apiGet(BASE + 'api/doctors/profile.php?id=' + doctorId, function(err, res) {
    document.getElementById('profile-loading').classList.add('d-none');

    if (err || !res.success) {
      document.getElementById('profile-error').classList.remove('d-none');
      return;
    }

    const doc = res.data.doctor;
    document.getElementById('profile-content').classList.remove('d-none');

    // Avatar
    const avatar = document.getElementById('doc-avatar');
    if (doc.profile_photo && doc.profile_photo !== 'default.png') {
      avatar.style.backgroundImage = 'url(' + BASE + 'assets/uploads/photos/' + encodeURIComponent(doc.profile_photo) + ')';
      avatar.style.backgroundSize = 'cover';
      avatar.style.backgroundPosition = 'center';
    } else {
      avatar.classList.add('bg-primary-light', 'text-primary');
      avatar.innerHTML = '<i class="fa-solid fa-user-doctor"></i>';
    }

    // Basic info
    document.getElementById('doc-name').textContent = doc.full_name;
    document.getElementById('doc-spec').textContent = doc.specialization || 'General Medicine';
    document.getElementById('doc-bio').textContent = doc.bio || 'No bio available.';
    document.getElementById('doc-exp').textContent = doc.years_experience;
    document.getElementById('doc-fee').textContent = '₱' + doc.consultation_fee;
    document.getElementById('doc-dur').textContent = doc.consultation_duration;
    document.getElementById('doc-email').textContent = doc.email;
    document.getElementById('doc-phone').textContent = doc.phone || 'N/A';
    document.getElementById('doc-address').textContent = doc.clinic_address || 'N/A';

    // Rating stars
    const rating = doc.avg_rating;
    let stars = '';
    for (let i = 1; i <= 5; i++) {
      if (i <= Math.floor(rating)) stars += '<i class="fa-solid fa-star"></i>';
      else if (i - 0.5 <= rating) stars += '<i class="fa-solid fa-star-half-stroke"></i>';
      else stars += '<i class="fa-regular fa-star"></i>';
    }
    document.getElementById('doc-rating-stars').innerHTML = stars;
    document.getElementById('doc-rating-text').textContent = rating.toFixed(1) + ' / 5 (' + doc.total_reviews + ' reviews)';

    // Available days
    const daysEl = document.getElementById('doc-days');
    const allDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    allDays.forEach(day => {
      const span = document.createElement('span');
      span.className = 'badge ' + ((doc.available_days || []).includes(day) ? 'badge-primary' : 'badge-secondary');
      span.style.opacity = (doc.available_days || []).includes(day) ? '1' : '0.4';
      span.textContent = day.substring(0, 3);
      daysEl.appendChild(span);
    });

    // Reviews
    const reviewsEl = document.getElementById('doc-reviews');
    document.getElementById('doc-review-count').textContent = doc.total_reviews + ' total';
    if (doc.recent_reviews && doc.recent_reviews.length > 0) {
      reviewsEl.innerHTML = '';
      doc.recent_reviews.forEach(rev => {
        let revStars = '';
        for (let i = 1; i <= 5; i++) revStars += '<i class="fa-solid fa-star" style="color:' + (i <= rev.rating ? '#F59E0B' : '#E2E8F0') + ';font-size:12px;"></i>';
        reviewsEl.innerHTML += `
          <div style="padding:12px 0;border-bottom:1px solid var(--clr-border);">
            <div class="d-flex justify-content-between align-items-center">
              <strong class="text-sm">${esc(rev.patient_name)}</strong>
              <span class="text-xs text-muted">${esc(rev.created_at)}</span>
            </div>
            <div style="margin:4px 0;">${revStars}</div>
            <p class="text-sm m-0 text-muted">${esc(rev.comments) || '<em>No comment</em>'}</p>
          </div>`;
      });
    }

    // Book link
    const bookBtn = document.getElementById('btn-book');
    if (bookBtn) bookBtn.href = BASE + 'pages/patient/book-appointment.php?doctor=' + doctorId;

    // Update page title
    document.title = doc.full_name + ' – MediQueue';
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
