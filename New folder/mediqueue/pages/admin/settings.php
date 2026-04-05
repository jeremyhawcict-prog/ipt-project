<?php
/**
 * MediQueue — Admin System Settings
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin']);

$pageTitle = 'System Settings';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
  <aside class="sidebar" id="admin-sidebar">
    <div class="sidebar-header"><h4>Admin Panel</h4></div>
    <ul class="sidebar-nav">
      <li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a></li>
      <li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/users.php"><i class="fa-solid fa-users"></i> Users</a></li>
      <li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/appointments.php"><i class="fa-solid fa-calendar-check"></i> Appointments</a></li>
      <li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/doctors.php"><i class="fa-solid fa-user-doctor"></i> Doctors</a></li>
      <li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/reports.php"><i class="fa-solid fa-file-invoice"></i> Reports</a></li>
      <li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/audit-logs.php"><i class="fa-solid fa-clipboard-list"></i> Audit Logs</a></li>
      <li class="sidebar-item active"><a href="<?php echo BASE_URL; ?>pages/admin/settings.php"><i class="fa-solid fa-gear"></i> Settings</a></li>
      <div class="sidebar-divider"></div>
      <li class="sidebar-item"><a href="<?php echo BASE_URL; ?>api/auth/logout.php" class="text-danger"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a></li>
    </ul>
  </aside>

  <button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle Sidebar"><i class="fa-solid fa-bars"></i></button>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="dashboard-main fade-in-up">
    <nav class="breadcrumb">
      <a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Settings</span>
    </nav>

    <div class="page-header mb-6">
      <h1 style="font-size:var(--fs-2xl);margin-bottom:var(--sp-1);">System Settings</h1>
      <p class="text-muted text-sm m-0">Manage clinic information and appointment rules.</p>
    </div>

    <div id="settings-loading" class="text-center p-8"><div class="spinner"></div></div>

    <form id="settings-form" class="d-none" autocomplete="off">

      <!-- Clinic Information -->
      <div class="card mb-6">
        <div class="card-header"><h3 class="m-0 text-md"><i class="fa-solid fa-hospital mr-2 text-primary"></i>Clinic Information</h3></div>
        <div class="card-body">
          <div class="grid-2 gap-4">
            <div class="form-group">
              <label class="form-label">Clinic Name</label>
              <input type="text" class="form-control" id="s-clinic_name" maxlength="150">
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" id="s-clinic_email" maxlength="150">
            </div>
            <div class="form-group">
              <label class="form-label">Phone</label>
              <input type="text" class="form-control" id="s-clinic_phone" maxlength="20">
            </div>
            <div class="form-group" style="grid-column:1/-1">
              <label class="form-label">Address</label>
              <input type="text" class="form-control" id="s-clinic_address" maxlength="255">
            </div>
          </div>
        </div>
      </div>

      <!-- Operating Hours -->
      <div class="card mb-6">
        <div class="card-header"><h3 class="m-0 text-md"><i class="fa-solid fa-clock mr-2 text-primary"></i>Operating Hours</h3></div>
        <div class="card-body">
          <div class="grid-2 gap-4">
            <div class="form-group">
              <label class="form-label">Opens at</label>
              <input type="time" class="form-control" id="s-operating_hours_start">
            </div>
            <div class="form-group">
              <label class="form-label">Closes at</label>
              <input type="time" class="form-control" id="s-operating_hours_end">
            </div>
            <div class="form-group">
              <label class="form-label">Lunch Break Start</label>
              <input type="time" class="form-control" id="s-lunch_break_start">
            </div>
            <div class="form-group">
              <label class="form-label">Lunch Break End</label>
              <input type="time" class="form-control" id="s-lunch_break_end">
            </div>
          </div>
        </div>
      </div>

      <!-- Appointment Rules -->
      <div class="card mb-6">
        <div class="card-header"><h3 class="m-0 text-md"><i class="fa-solid fa-sliders mr-2 text-primary"></i>Appointment Rules</h3></div>
        <div class="card-body">
          <div class="grid-3 gap-4">
            <div class="form-group">
              <label class="form-label">Default Slot Duration (min)</label>
              <input type="number" class="form-control" id="s-default_slot_duration" min="10" max="120" step="5">
            </div>
            <div class="form-group">
              <label class="form-label">Max Advance Booking (days)</label>
              <input type="number" class="form-control" id="s-max_advance_booking_days" min="1" max="365">
            </div>
            <div class="form-group">
              <label class="form-label">Cancellation Window (hours)</label>
              <input type="number" class="form-control" id="s-cancellation_window_hours" min="0" max="168">
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-end gap-3">
        <button type="button" class="btn btn-ghost" id="btn-reset">Reset</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save mr-2"></i>Save Settings</button>
      </div>
    </form>
  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';

  // Mobile sidebar
  const sidebar = document.getElementById('admin-sidebar');
  const overlay = document.getElementById('sidebar-overlay');
  document.getElementById('sidebar-toggle').addEventListener('click', () => { sidebar.classList.toggle('sidebar--open'); overlay.classList.toggle('active'); });
  overlay.addEventListener('click', () => { sidebar.classList.remove('sidebar--open'); overlay.classList.remove('active'); });

  const form = document.getElementById('settings-form');
  const loader = document.getElementById('settings-loading');
  let original = {};

  const keys = [
    'clinic_name','clinic_email','clinic_phone','clinic_address',
    'operating_hours_start','operating_hours_end','lunch_break_start','lunch_break_end',
    'default_slot_duration','max_advance_booking_days','cancellation_window_hours'
  ];

  function populate(settings) {
    keys.forEach(k => {
      const el = document.getElementById('s-' + k);
      if (el) el.value = settings[k] || '';
    });
    original = Object.assign({}, settings);
  }

  function loadSettings() {
    utils.apiGet(BASE + 'api/settings/get.php', function(err, res) {
      loader.classList.add('d-none');
      if (err || !res.success) {
        form.parentElement.insertAdjacentHTML('beforeend', '<p class="text-danger p-4">Failed to load settings.</p>');
        return;
      }
      populate(res.data.settings);
      form.classList.remove('d-none');
    });
  }

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    const settings = {};
    keys.forEach(k => {
      const el = document.getElementById('s-' + k);
      if (el) settings[k] = el.value.trim();
    });

    utils.apiPost(BASE + 'api/settings/update.php', { settings }, function(err, res) {
      if (err || !res.success) {
        utils.showToast(res?.message || 'Save failed.', 'error');
        return;
      }
      original = Object.assign({}, settings);
      utils.showToast(res.message, 'success');
    });
  });

  document.getElementById('btn-reset').addEventListener('click', function() {
    populate(original);
  });

  loadSettings();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
