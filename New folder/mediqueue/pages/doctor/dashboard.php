<?php
/**
 * MediQueue — Doctor Dashboard
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['doctor']);

$pageTitle = 'Doctor Dashboard';
require_once __DIR__ . '/../../includes/header.php';

$user = getCurrentUser();
$doctorName = htmlspecialchars($user['full_name']);
?>

<div class="dashboard-wrapper">
  
  <aside class="sidebar" id="doctor-sidebar">
    <div class="sidebar-header">
      <h4>Doctor Menu</h4>
    </div>
    <ul class="sidebar-nav">
      <li class="sidebar-item active">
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
      <li class="sidebar-item">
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
      <a href="<?php echo BASE_URL; ?>pages/index.php">Home</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Dashboard</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 style="font-size:var(--fs-2xl);margin-bottom:var(--sp-1);">Dr. <?php echo explode(' ', $doctorName)[0]; ?>'s Dashboard</h1>
        <p class="text-muted" style="margin:0;font-size:var(--fs-sm)">Today is <?php echo date('l, F j, Y'); ?></p>
      </div>
      <div>
        <a href="<?php echo BASE_URL; ?>pages/doctor/schedule.php" class="btn btn-primary">
          <i class="fa-solid fa-calendar-plus mr-2"></i> Manage Schedule
        </a>
      </div>
    </div>

    <!-- Stats Row -->
    <div class="grid grid-4 gap-4 mb-8">
      <div class="stat-card stat-card-gradient gradient-success">
        <div class="stat-icon"><i class="fa-solid fa-calendar-day"></i></div>
        <div class="stat-details">
          <h4 id="stat-today">0</h4>
          <p>Today's Appointments</p>
        </div>
      </div>
      <div class="stat-card stat-card-gradient gradient-warning">
        <div class="stat-icon"><i class="fa-solid fa-clipboard-question"></i></div>
        <div class="stat-details">
          <h4 id="stat-pending">0</h4>
          <p>Pending Requests</p>
        </div>
      </div>
      <div class="stat-card stat-card-gradient gradient-info">
        <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
        <div class="stat-details">
          <h4 id="stat-patients">0</h4>
          <p>Total Patients</p>
        </div>
      </div>
      <div class="stat-card stat-card-gradient gradient-primary">
        <div class="stat-icon"><i class="fa-solid fa-star"></i></div>
        <div class="stat-details">
          <h4 id="stat-rating">0.0</h4>
          <p>Average Rating</p>
        </div>
      </div>
    </div>

    <div class="grid-3 gap-6">
      <!-- Today's Appointments -->
      <div class="card mb-6" style="grid-column: span 2;">
        <div class="card-header border-bottom">
          <h3 class="m-0">Today's Schedule</h3>
          <a href="<?php echo BASE_URL; ?>pages/doctor/appointments.php" class="btn btn-sm btn-ghost">View All</a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover" id="today-table">
              <thead>
                <tr>
                  <th>Time</th>
                  <th>Patient</th>
                  <th>Reason</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="5" class="text-center p-6"><div class="spinner"></div></td></tr>
              </tbody>
            </table>
          </div>
          <div id="no-today" class="empty-state d-none">
            <i class="fa-solid fa-mug-hot" style="color:var(--clr-muted)"></i>
            <h4>No appointments today</h4>
            <p class="text-sm">You have a free schedule for the rest of the day.</p>
          </div>
        </div>
      </div>

      <!-- Notifications -->
      <div class="card mb-6" style="grid-column: span 1;">
        <div class="card-header border-bottom">
          <h3 class="m-0">Notifications</h3>
          <button class="btn btn-sm btn-ghost" onclick="loadNotifications()"><i class="fa-solid fa-rotate-right"></i></button>
        </div>
        <div class="card-body p-0" id="notif-container">
          <div class="p-6 text-center"><div class="spinner spinner-sm"></div></div>
        </div>
      </div>
    </div>

  </main>
</div>

<!-- Complete + Notes Modal -->
<div id="complete-modal-html" class="d-none">
  <div class="form-group">
    <label class="form-label font-bold text-primary">Diagnosis <span class="text-danger">*</span></label>
    <textarea class="form-control bg-surface" id="comp-diagnosis" rows="2" placeholder="Primary diagnosis..."></textarea>
    <span class="form-error d-none" id="err-diag">Diagnosis is required.</span>
  </div>
  <div class="form-group">
    <label class="form-label font-bold text-primary">Prescription</label>
    <textarea class="form-control bg-surface" id="comp-prescription" rows="2" placeholder="Medications and dosage..."></textarea>
  </div>
  <div class="form-group mb-0">
    <label class="form-label font-bold text-primary">Doctor's Notes</label>
    <textarea class="form-control bg-surface" id="comp-notes" rows="3" placeholder="Additional observations, follow-up recommendations..."></textarea>
  </div>
  <div class="mt-4 text-right">
    <button class="btn btn-primary" id="btn-submit-complete">Complete Appointment</button>
  </div>
</div>

<!-- Details Modal -->
<div id="details-modal-html" class="d-none">
  <div class="grid-2 gap-4 mb-4">
    <div><strong>Patient:</strong> <span id="det-name"></span></div>
    <div><strong>Phone:</strong> <span id="det-phone"></span></div>
    <div><strong>Date:</strong> <span id="det-date"></span></div>
    <div><strong>Time:</strong> <span id="det-time"></span></div>
    <div><strong>Status:</strong> <span id="det-status" class="badge"></span></div>
  </div>
  <div class="mb-0">
    <strong>Reason for Visit:</strong>
    <p id="det-reason" class="bg-surface p-3 rounded mt-2 text-sm border"></p>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const esc = utils._escapeHtml;

  // Sidebar Toggle
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('doctor-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  // Load Dashboard
  function loadDashboard() {
    utils.apiGet(BASE + 'api/appointments/list.php?limit=500', function(err, res) {
      if(err || !res.success) { utils.showAlert('Failed to load dashboard data', 'danger'); return; }
      
      const apts = res.data.appointments;
      const todayStr = new Date().toISOString().split('T')[0];
      
      let stats = { today: 0, pending: 0, patients: new Set() };
      let todayApts = [];
      
      apts.forEach(apt => {
        if(apt.patient_id) stats.patients.add(apt.patient_id);
        if(apt.status === 'pending') stats.pending++;
        
        if(apt.appointment_date === todayStr) {
          if(['pending','confirmed','completed','rescheduled'].includes(apt.status)) {
            todayApts.push(apt);
            stats.today++;
          }
        }
      });
      
      document.getElementById('stat-today').innerText = stats.today;
      document.getElementById('stat-pending').innerText = stats.pending;
      document.getElementById('stat-patients').innerText = stats.patients.size;
      
      renderToday(todayApts);
    });

    // Rating
    utils.apiGet(BASE + `api/doctors/profile.php?id=<?php echo $_SESSION['user_id']; ?>`, (err, res) => {
      if(!err && res.success) {
        document.getElementById('stat-rating').innerText = res.data.average_rating > 0 ? res.data.average_rating : 'New';
      }
    });

    loadNotifications();
  }

  function renderToday(apts) {
    const tbody = document.querySelector('#today-table tbody');
    const table = document.getElementById('today-table');
    const empty = document.getElementById('no-today');
    tbody.innerHTML = '';
    
    if(apts.length === 0) { table.classList.add('d-none'); empty.classList.remove('d-none'); return; }
    table.classList.remove('d-none'); empty.classList.add('d-none');
    
    apts.sort((a,b) => a.start_time.localeCompare(b.start_time)).forEach(apt => {
      let bClass = 'badge-secondary';
      if(apt.status === 'confirmed') bClass = 'badge-primary';
      if(apt.status === 'pending') bClass = 'badge-warning';
      if(apt.status === 'completed') bClass = 'badge-success';
      if(apt.status === 'rescheduled') bClass = 'badge-info';      // ✅ FIX: Added rescheduled
      if(apt.status === 'cancelled') bClass = 'badge-danger';      // ✅ FIX: Added cancelled

      let actHtml = `<button class="btn btn-sm btn-ghost text-primary btn-details" data-json='${esc(JSON.stringify(apt))}'>Details</button>`;
      
      if(apt.status === 'pending') {
         actHtml += `<button class="btn btn-sm btn-ghost text-success btn-confirm" data-id="${apt.id}">Confirm</button>`;
      } else if(apt.status === 'confirmed') {
         actHtml += `<button class="btn btn-sm btn-primary btn-complete" data-id="${apt.id}">Complete</button>`;
      }

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td class="font-bold text-sm" style="white-space:nowrap">${apt.start_time_formatted}</td>
        <td>
          <div class="d-flex align-items-center gap-2">
             <div class="avatar avatar-sm bg-primary-light text-primary">${apt.patient_name.charAt(0)}</div>
             <span class="text-sm font-bold text-truncate" style="max-width:150px">${esc(apt.patient_name)}</span>
          </div>
        </td>
        <td><span class="text-xs text-muted text-truncate block" style="max-width:120px">${esc(apt.reason_for_visit)||'--'}</span></td>
        <td><span class="badge ${bClass}">${apt.status}</span></td>
        <td class="text-right">${actHtml}</td>
      `;
      tbody.appendChild(tr);
    });

    // Bind Listeners
    document.querySelectorAll('.btn-confirm').forEach(b => {
      b.addEventListener('click', function() {
        utils.showSpinner();
        utils.apiPost(BASE + 'api/appointments/update.php', { appointment_id: this.getAttribute('data-id'), action: 'confirm' }, (err,res) => {
          utils.hideSpinner();
          if(!err && res.success) { utils.showAlert(res.message, 'success'); loadDashboard(); }
          else utils.showAlert(res ? res.message : 'Error confirming', 'danger');
        });
      });
    });

    document.querySelectorAll('.btn-details').forEach(b => {
      b.addEventListener('click', function() {
        const apt = JSON.parse(this.getAttribute('data-json'));
        utils.showModal(document.getElementById('details-modal-html').innerHTML, 'Appointment Details');
        document.getElementById('det-name').textContent = apt.patient_name;
        document.getElementById('det-phone').textContent = apt.patient_phone || 'None provided';
        document.getElementById('det-date').textContent = apt.appointment_date_formatted;
        document.getElementById('det-time').textContent = apt.start_time_formatted;
        document.getElementById('det-reason').textContent = apt.reason_for_visit || 'No reason provided.';
        const bad = document.getElementById('det-status');
        bad.textContent = apt.status;
        
        // ✅ FIX: Apply correct badge color class
        let badgeClass = 'badge-secondary';
        if(apt.status === 'confirmed') badgeClass = 'badge-primary';
        if(apt.status === 'pending') badgeClass = 'badge-warning';
        if(apt.status === 'completed') badgeClass = 'badge-success';
        if(apt.status === 'rescheduled') badgeClass = 'badge-info';
        if(apt.status === 'cancelled') badgeClass = 'badge-danger';
        bad.className = `badge ${badgeClass}`;  // ✅ FIX: Set classes
      });
    });

    document.querySelectorAll('.btn-complete').forEach(b => {
      b.addEventListener('click', function() {
        const aptId = this.getAttribute('data-id');
        utils.showModal(document.getElementById('complete-modal-html').innerHTML, 'Complete Appointment');
        
        // ✅ FIX: Clone button to remove all old listeners and prevent duplicates
        const btnSubmitComplete = document.getElementById('btn-submit-complete');
        const btnClone = btnSubmitComplete.cloneNode(true);
        btnSubmitComplete.parentNode.replaceChild(btnClone, btnSubmitComplete);
        
        btnClone.addEventListener('click', function(e) {
          e.preventDefault();
          const diag = document.getElementById('comp-diagnosis').value.trim();
          const presc = document.getElementById('comp-prescription').value.trim();
          const notes = document.getElementById('comp-notes').value.trim();
          
          if(!diag) { document.getElementById('err-diag').classList.remove('d-none'); return; }
          
          const btnElement = btnClone;  // ✅ FIX: Capture button reference for correct context
          utils.btnLoading(btnElement, true);
          
          // First Save Records
          utils.apiPost(BASE + 'api/records/save.php', {
            appointment_id: parseInt(aptId), diagnosis: diag, prescription: presc, notes: notes
          }, (err1, res1) => {
            if(err1 || !res1.success) { 
              utils.showAlert(res1 ? res1.message : 'Error saving records', 'danger'); 
              utils.btnLoading(btnElement, false);  // ✅ FIX: Use captured reference
              return; 
            }
            
            // Then Mark Complete
            utils.apiPost(BASE + 'api/appointments/update.php', { appointment_id: aptId, action: 'complete' }, (err2, res2) => {
              utils.btnLoading(btnElement, false);  // ✅ FIX: Use captured reference
              if(err2 || !res2.success) { 
                utils.showAlert(res2 ? res2.message : 'Error completing', 'danger'); 
                return; 
              }
              
              utils.closeModal();
              utils.showAlert('Appointment completed and records saved.', 'success');
              loadDashboard();
            });
          });
        });
      });
    });
  }

  // Notifs
  window.loadNotifications = function() {
    const cont = document.getElementById('notif-container');
    cont.innerHTML = '<div class="p-4 text-center"><div class="spinner spinner-sm"></div></div>';
    
    utils.apiGet(BASE + 'api/notifications/list.php?limit=5', (err, res) => {
      if(err || !res.success) { cont.innerHTML = '<p class="text-danger p-3">Failed to load.</p>'; return; }
      
      // ✅ FIX: Defensive check for data structure
      const notifs = (res.data && res.data.notifications) ? res.data.notifications : [];
      
      if(notifs.length === 0) { cont.innerHTML = '<p class="text-muted p-4 text-center">No recent notifications.</p>'; return; }
      
      let html = '<ul style="list-style:none;padding:0;margin:0;">';
      notifs.forEach(n => {
        try {
          const notifTitle = (n.subject || n.title || '').toString();
          let icon = 'fa-bell text-primary';
          if(notifTitle.toLowerCase().includes('confirmed')) icon = 'fa-check text-success';
          if(notifTitle.toLowerCase().includes('cancelled')) icon = 'fa-xmark text-danger';
          
          html += `
            <li class="p-3 border-bottom d-flex gap-3 align-items-start hover-bg-neutral" style="transition:all 0.2s;cursor:default">
              <div class="mt-1"><i class="fa-solid ${icon}"></i></div>
              <div>
                <strong class="block text-sm m-0">${esc(n.title || '')}</strong>
                <p class="text-xs text-muted m-0 my-1 line-height-tight" style="line-height:1.4">${esc(n.message || '')}</p>
                <span class="text-xs text-primary font-bold opacity-75">${n.time_ago || ''}</span>
              </div>
            </li>
          `;
        } catch(e) {
          console.warn('Error rendering notification:', e);
        }
      });
      html += '</ul>';
      cont.innerHTML = html;
    });
  };

  // Init
  loadDashboard();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
