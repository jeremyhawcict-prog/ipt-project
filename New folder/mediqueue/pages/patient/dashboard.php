<?php
/**
 * MediQueue — Patient Dashboard
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['patient']);

$pageTitle = 'Patient Dashboard';
require_once __DIR__ . '/../../includes/header.php';

$user = getCurrentUser();
$hour = (int) date('H');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 18) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}
?>

<div class="dashboard-wrapper">
  
  <!-- Sidebar -->
  <aside class="sidebar" id="patient-sidebar">
    <div class="sidebar-header">
      <h4>Patient Menu</h4>
    </div>
    <ul class="sidebar-nav">
      <li class="sidebar-item active">
        <a href="<?php echo BASE_URL; ?>pages/patient/dashboard.php">
          <i class="fa-solid fa-house"></i> Dashboard
        </a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php">
          <i class="fa-solid fa-calendar-plus"></i> Book Appointment
        </a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-appointments.php">
          <i class="fa-solid fa-calendar-check"></i> My Appointments
        </a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-records.php">
          <i class="fa-solid fa-file-medical"></i> My Records
        </a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/profile.php">
          <i class="fa-solid fa-user"></i> My Profile
        </a>
      </li>
      <div class="sidebar-divider"></div>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>api/auth/logout.php" class="text-danger">
          <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
        </a>
      </li>
    </ul>
  </aside>

  <!-- Mobile Sidebar Toggle -->
  <button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle Sidebar">
    <i class="fa-solid fa-bars"></i>
  </button>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <!-- Main Content -->
  <main class="dashboard-main fade-in-up">
    
    <nav class="breadcrumb">
      <a href="<?php echo BASE_URL; ?>pages/index.php">Home</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Dashboard</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 style="font-size:var(--fs-2xl);margin-bottom:var(--sp-1);">
          <?php echo $greeting . ', ' . htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>!
        </h1>
        <p class="text-muted" style="margin:0;font-size:var(--fs-sm)">Today is <?php echo date('l, F j, Y'); ?></p>
      </div>
      <div>
        <a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php" class="btn btn-primary btn-lg">
          <i class="fa-solid fa-calendar-plus" style="margin-right:8px"></i> Book New Appointment
        </a>
      </div>
    </div>

    <!-- Stats Row -->
    <div class="grid grid-4 gap-4 mb-8">
      <div class="stat-card stat-card-gradient gradient-info">
        <div class="stat-icon"><i class="fa-solid fa-calendar"></i></div>
        <div class="stat-details">
          <h4 id="stat-total">0</h4>
          <p>Total Appointments</p>
        </div>
      </div>
      <div class="stat-card stat-card-gradient gradient-warning">
        <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
        <div class="stat-details">
          <h4 id="stat-upcoming">0</h4>
          <p>Upcoming</p>
        </div>
      </div>
      <div class="stat-card stat-card-gradient gradient-success">
        <div class="stat-icon"><i class="fa-solid fa-clipboard-check"></i></div>
        <div class="stat-details">
          <h4 id="stat-completed">0</h4>
          <p>Completed</p>
        </div>
      </div>
      <div class="stat-card stat-card-gradient gradient-danger">
        <div class="stat-icon"><i class="fa-solid fa-xmark"></i></div>
        <div class="stat-details">
          <h4 id="stat-cancelled">0</h4>
          <p>Cancelled</p>
        </div>
      </div>
    </div>

    <div class="grid-2 gap-6">
      <!-- Upcoming Appointments -->
      <div class="card mb-6" style="flex:2" id="upcoming-container">
        <div class="card-header">
          <h3>Upcoming Appointments</h3>
          <a href="<?php echo BASE_URL; ?>pages/patient/my-appointments.php" class="btn btn-sm btn-ghost">View All</a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover" id="upcoming-table">
              <thead>
                <tr>
                  <th>Doctor</th>
                  <th>Date & Time</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <!-- Populated via JS -->
                <tr><td colspan="4" class="text-center p-4"><div class="spinner"></div></td></tr>
              </tbody>
            </table>
          </div>
          <div id="no-upcoming" class="empty-state d-none">
            <i class="fa-solid fa-calendar-xmark" style="color:var(--clr-muted)"></i>
            <h4>No upcoming appointments</h4>
            <p class="text-sm">You have no scheduled appointments at the moment.</p>
            <a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php" class="btn btn-outline btn-sm">Book One Now</a>
          </div>
        </div>
      </div>

      <!-- Recent Records -->
      <div class="card mb-6" style="flex:1">
        <div class="card-header">
          <h3>Recent Records</h3>
          <a href="<?php echo BASE_URL; ?>pages/patient/my-records.php" class="btn btn-sm btn-ghost">View All</a>
        </div>
        <div class="card-body" id="records-container">
          <!-- Populated via JS -->
          <div class="text-center p-4"><div class="spinner"></div></div>
        </div>
      </div>
    </div>

  </main>
</div>

<!-- Reschedule Modal Container (Loaded via Utils) -->
<div id="reschedule-modal-content" class="d-none">
  <div class="form-group">
    <label class="form-label">Select New Date</label>
    <input type="date" class="form-control" id="reschedule-date" min="<?php echo date('Y-m-d'); ?>">
  </div>
  <div class="form-group mb-0">
    <label class="form-label">Available Slots</label>
    <div id="reschedule-slots-container" class="grid-3 gap-2">
      <p class="text-muted text-sm my-2">Please select a date first.</p>
    </div>
    <span class="form-error d-none" id="reschedule-error">Please select a time slot.</span>
  </div>
  <input type="hidden" id="reschedule-apt-id">
  <input type="hidden" id="reschedule-doc-id">
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  
  // Mobile Sidebar Toggle
  const sidebar = document.getElementById('patient-sidebar');
  const toggleBtn = document.getElementById('sidebar-toggle');
  const overlay = document.getElementById('sidebar-overlay');
  
  toggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('sidebar--open');
    overlay.classList.toggle('active');
  });
  overlay.addEventListener('click', () => {
    sidebar.classList.remove('sidebar--open');
    overlay.classList.remove('active');
  });

  // Load Dashboard Data
  function loadDashboard() {
    utils.apiGet(BASE + 'api/appointments/list.php?limit=100', function(err, res) {
      if(err || !res.success) {
        utils.showAlert('Failed to load dashboard data', 'danger');
        return;
      }
      
      const apts = res.data.appointments;
      
      // Calculate Stats
      const stats = { total: apts.length, upcoming: 0, completed: 0, cancelled: 0 };
      const upcoming = [];
      
      apts.forEach(apt => {
        if(apt.status === 'completed') stats.completed++;
        else if(apt.status === 'cancelled') stats.cancelled++;
        else if(apt.status === 'pending' || apt.status === 'confirmed' || apt.status === 'rescheduled') {
          stats.upcoming++;
          upcoming.push(apt);
        }
      });
      
      document.getElementById('stat-total').innerText = stats.total;
      document.getElementById('stat-upcoming').innerText = stats.upcoming;
      document.getElementById('stat-completed').innerText = stats.completed;
      document.getElementById('stat-cancelled').innerText = stats.cancelled;
      
      // Render Upcoming Table (Max 3)
      renderUpcoming(upcoming.slice(0, 3));
    });

    // Load recent records (Max 2)
    utils.apiGet(BASE + 'api/records/list.php', function(err, res) {
      const cont = document.getElementById('records-container');
      cont.innerHTML = '';
      if(err || !res.success || !res.data.records || res.data.records.length === 0) {
        cont.innerHTML = '<p class="text-center text-muted text-sm py-4">No recent records found.</p>';
        return;
      }
      
      const records = res.data.records.slice(0, 2);
      let html = '<div class="d-flex flex-column gap-3">';
      records.forEach(rec => {
        html += `
          <div class="border rounded p-3 bg-surface hover-lift">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="text-sm font-bold text-primary">Dr. ${utils._escapeHtml(rec.doctor_name || 'Unknown')}</span>
              <span class="text-xs text-muted">${rec.visit_date_formatted}</span>
            </div>
            <p class="text-sm m-0 text-truncate" style="color:var(--clr-text-light)">${utils._escapeHtml(rec.diagnosis)}</p>
          </div>
        `;
      });
      html += '</div>';
      cont.innerHTML = html;
    });
  }

  function renderUpcoming(apts) {
    const tbody = document.querySelector('#upcoming-table tbody');
    const table = document.getElementById('upcoming-table');
    const empty = document.getElementById('no-upcoming');
    
    tbody.innerHTML = '';
    
    if(apts.length === 0) {
      table.classList.add('d-none');
      empty.classList.remove('d-none');
      return;
    }
    
    table.classList.remove('d-none');
    empty.classList.add('d-none');
    
    apts.forEach(apt => {
      let badgeClass = 'badge-secondary';
      if(apt.status === 'confirmed') badgeClass = 'badge-primary';
      if(apt.status === 'pending') badgeClass = 'badge-warning';
      if(apt.status === 'rescheduled') badgeClass = 'badge-info';

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>
          <div class="d-flex align-items-center gap-2">
            <div class="avatar avatar-sm">${apt.doctor_name.charAt(0)}</div>
            <div>
              <div class="text-bold text-sm">Dr. ${utils._escapeHtml(apt.doctor_name)}</div>
              <div class="text-xs text-muted">${utils._escapeHtml(apt.specialization)}</div>
            </div>
          </div>
        </td>
        <td>
          <div class="text-sm font-bold">${apt.appointment_date_formatted}</div>
          <div class="text-xs text-muted">${apt.start_time_formatted}</div>
        </td>
        <td><span class="badge ${badgeClass}">${apt.status}</span></td>
        <td class="text-right">
          <button class="btn btn-sm btn-ghost text-primary btn-reschedule" data-id="${apt.id}" data-doc="${apt.doctor_id}">Reschedule</button>
          <button class="btn btn-sm btn-ghost text-danger btn-cancel" data-id="${apt.id}">Cancel</button>
        </td>
      `;
      tbody.appendChild(tr);
    });

    // Attach Event Listeners
    document.querySelectorAll('.btn-cancel').forEach(btn => {
      btn.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        utils.confirmAction('Are you sure you want to cancel this appointment?', function() {
          utils.showSpinner();
          utils.apiPost(BASE + 'api/appointments/update.php', { appointment_id: id, action: 'cancel' }, function(err, res) {
            utils.hideSpinner();
            if(err || !res.success) {
              utils.showAlert(res ? res.message : 'Error cancelling appointment', 'danger');
            } else {
              utils.showAlert(res.message, 'success');
              loadDashboard();
            }
          });
        });
      });
    });

    document.querySelectorAll('.btn-reschedule').forEach(btn => {
      btn.addEventListener('click', function() {
        const aptId = this.getAttribute('data-id');
        const docId = this.getAttribute('data-doc');
        openRescheduleModal(aptId, docId);
      });
    });
  }

  // Reschedule Modal Logic
  let selectedSlotId = 0;

  function openRescheduleModal(aptId, docId) {
    const content = document.getElementById('reschedule-modal-content').innerHTML;
    
    let modalHtml = `
      <div id="reschedule-form-wrapper">
        ${content}
        <div class="mt-4 text-right">
          <button class="btn btn-primary" id="btn-submit-reschedule">Confirm Reschedule</button>
        </div>
      </div>
    `;

    utils.showModal(modalHtml, 'Reschedule Appointment');

    // 🔧 FIX: Use requestAnimationFrame to ensure DOM is ready after modal shows
    requestAnimationFrame(function() {
      const dateInput = document.getElementById('reschedule-date');
      const slotsCont = document.getElementById('reschedule-slots-container');
      const errSpan = document.getElementById('reschedule-error');
      let btnSubmit = document.getElementById('btn-submit-reschedule');
      
      selectedSlotId = 0;

      // 🔧 FIX: Date change handler - properly loads time slots
      const handleDateChange = function() {
        const date = this.value;
        if(!date) {
          slotsCont.innerHTML = '<p class="text-muted text-sm my-2">Please select a date first.</p>';
          selectedSlotId = 0;
          return;
        }
        
        slotsCont.innerHTML = '<div style="text-align:center"><div class="spinner spinner-sm my-2"></div><p class="text-muted text-xs">Loading available times...</p></div>';
        errSpan.classList.add('d-none');
        selectedSlotId = 0;

        utils.apiGet(BASE + `api/doctors/availability.php?doctor_id=${docId}&date=${date}`, function(err, res) {
          if(err || !res.success) {
            slotsCont.innerHTML = '<p class="text-danger text-sm">Failed to load slots.</p>';
            return;
          }

          const slots = res.data.slots;
          if(!slots || slots.length === 0) {
            const note = res.data && res.data.note ? ` (${res.data.note})` : '';
            slotsCont.innerHTML = `<p class="text-muted text-sm my-2">No slots available for this date.${note}</p>`;
            return;
          }

          let html = '';
          slots.forEach(slot => {
            html += `
              <button class="btn btn-outline btn-sm slot-btn w-100" data-slot="${slot.id}" style="font-weight:600; padding:10px 8px;">
                ${slot.start_time_formatted}
              </button>
            `;
          });
          slotsCont.innerHTML = html;

          // 🔧 FIX: Attach listeners to NEW slot buttons
          slotsCont.querySelectorAll('.slot-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
              e.preventDefault();
              
              slotsCont.querySelectorAll('.slot-btn').forEach(b => {
                b.classList.remove('btn-primary', 'text-white');
                b.classList.add('btn-outline');
              });
              
              this.classList.remove('btn-outline');
              this.classList.add('btn-primary', 'text-white');
              selectedSlotId = parseInt(this.getAttribute('data-slot'));
              errSpan.classList.add('d-none');
            });
          });
        });
      };

      // 🔧 CRITICAL FIX: Always attach listener fresh (modal HTML recreated each time)
      if(dateInput) {
        dateInput.addEventListener('change', handleDateChange);
      }

      // 🔧 CRITICAL FIX: Clone and replace button to remove ANY old listeners
      if(btnSubmit) {
        const btnClone = btnSubmit.cloneNode(true);
        btnSubmit.parentNode.replaceChild(btnClone, btnSubmit);
        btnSubmit = btnClone;  // Update reference
        
        btnSubmit.addEventListener('click', function(e) {
          e.preventDefault();
          
          if(selectedSlotId === 0) {
            errSpan.classList.remove('d-none');
            return;
          }

          utils.btnLoading(this, true);
          
          utils.apiPost(BASE + 'api/appointments/update.php', {
            appointment_id: aptId,
            action: 'reschedule',
            new_slot_id: selectedSlotId
          }, function(err, res) {
            if(err || !res.success) {
              utils.showAlert(res ? res.message : 'Error rescheduling', 'danger');
              utils.btnLoading(btnSubmit, false);
            } else {
              utils.closeModal();
              utils.showAlert(res.message, 'success');
              loadDashboard();
            }
          });
        });
      }
    });
  }

  // Needed for _escapeHtml utility not exported gracefully in some older structures
  // Monkey patch it on utils if not visible
  if(!utils._escapeHtml) {
    utils._escapeHtml = function(str) {
      if(!str) return '';
      const div = document.createElement('div');
      div.appendChild(document.createTextNode(str));
      return div.innerHTML;
    };
  }

  // Init
  loadDashboard();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
