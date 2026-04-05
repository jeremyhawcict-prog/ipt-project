<?php
/**
 * MediQueue — About Page
 */

$pageTitle = 'About Us';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding: 60px 20px;">
  <div class="container" style="max-width:900px">

    <!-- Breadcrumb -->
    <nav class="breadcrumb mb-6">
      <a href="<?php echo BASE_URL; ?>pages/index.php" class="breadcrumb-link">Home</a>
      <span class="breadcrumb-sep"><i class="fa-solid fa-chevron-right"></i></span>
      <span class="breadcrumb-current">About</span>
    </nav>

    <div class="text-center mb-12">
      <h1 style="font-size:var(--fs-3xl);font-family:var(--font-heading)">About <span class="text-primary">MediQueue</span></h1>
      <p class="text-muted mt-2" style="max-width:600px;margin:8px auto 0">Modern clinic appointment and queue management — built to make healthcare scheduling simple, fast, and reliable.</p>
    </div>

    <!-- Mission / Vision Cards -->
    <div class="grid-2 gap-6 mb-12">
      <div class="card p-6 border-0 shadow-sm text-center" style="border-radius:12px">
        <div class="avatar avatar-lg bg-primary-light text-primary mx-auto mb-4" style="font-size:28px"><i class="fa-solid fa-bullseye"></i></div>
        <h3 class="text-md mb-2">Our Mission</h3>
        <p class="text-sm text-muted m-0">To streamline clinic appointment scheduling by providing a user-friendly platform that reduces wait times, minimizes no-shows, and enhances the overall patient-doctor experience.</p>
      </div>
      <div class="card p-6 border-0 shadow-sm text-center" style="border-radius:12px">
        <div class="avatar avatar-lg bg-success-light text-success mx-auto mb-4" style="font-size:28px"><i class="fa-solid fa-eye"></i></div>
        <h3 class="text-md mb-2">Our Vision</h3>
        <p class="text-sm text-muted m-0">To become the leading digital solution for Philippine clinics, enabling healthcare providers to deliver efficient, technology-driven services while keeping patients at the center of care.</p>
      </div>
    </div>

    <!-- What We Offer -->
    <div class="card p-8 border-0 shadow-sm mb-12" style="border-radius:12px">
      <h2 class="text-center text-lg mb-6">What MediQueue Offers</h2>
      <div class="grid-3 gap-6">
        <div class="text-center">
          <i class="fa-solid fa-calendar-check text-primary block text-2xl mb-3"></i>
          <h4 class="text-sm font-bold mb-1">Easy Booking</h4>
          <p class="text-xs text-muted m-0">Book appointments in just a few clicks with real-time slot availability.</p>
        </div>
        <div class="text-center">
          <i class="fa-solid fa-bell text-warning block text-2xl mb-3"></i>
          <h4 class="text-sm font-bold mb-1">Smart Notifications</h4>
          <p class="text-xs text-muted m-0">Email and in-app notifications keep both patients and doctors informed.</p>
        </div>
        <div class="text-center">
          <i class="fa-solid fa-shield-halved text-success block text-2xl mb-3"></i>
          <h4 class="text-sm font-bold mb-1">Secure & Private</h4>
          <p class="text-xs text-muted m-0">Built with CSRF protection, bcrypt hashing, and role-based access control.</p>
        </div>
        <div class="text-center">
          <i class="fa-solid fa-chart-line text-info block text-2xl mb-3"></i>
          <h4 class="text-sm font-bold mb-1">Admin Analytics</h4>
          <p class="text-xs text-muted m-0">Rich dashboard with charts, KPIs, and exportable reports.</p>
        </div>
        <div class="text-center">
          <i class="fa-solid fa-user-doctor text-purple block text-2xl mb-3"></i>
          <h4 class="text-sm font-bold mb-1">Doctor Profiles</h4>
          <p class="text-xs text-muted m-0">View specializations, ratings, fees, and available schedule.</p>
        </div>
        <div class="text-center">
          <i class="fa-solid fa-file-medical text-danger block text-2xl mb-3"></i>
          <h4 class="text-sm font-bold mb-1">Patient Records</h4>
          <p class="text-xs text-muted m-0">Digitized records with diagnosis, prescription, and visit history.</p>
        </div>
      </div>
    </div>

    <!-- Team Section -->
    <div class="text-center mb-8">
      <h2 style="font-size:var(--fs-xl);font-family:var(--font-heading)">The Team</h2>
      <p class="text-muted text-sm">Bulacan State University &mdash; BSIT 2H &bull; IT 211: Web Systems & Technology</p>
    </div>

    <div class="card p-6 border-0 shadow-sm text-center" style="border-radius:12px">
      <p class="text-muted text-sm mb-4">Group 7 — MediQueue Project</p>
      <div class="d-flex justify-content-center gap-6 flex-wrap">
        <div>
          <div class="avatar avatar-lg bg-primary text-white mx-auto mb-2" style="font-size:20px">G7</div>
          <span class="text-sm font-bold block">Group 7</span>
          <span class="text-xs text-muted">BSIT 2H</span>
        </div>
      </div>
      <p class="text-xs text-muted mt-6 mb-0">&copy; 2026 MediQueue. Built as an academic project for IT 211.</p>
    </div>

  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
