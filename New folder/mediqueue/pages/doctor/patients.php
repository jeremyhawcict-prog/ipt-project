<?php
/**
 * MediQueue — Doctor's My Patients Database
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['doctor']);

$pageTitle = 'My Patients';
require_once __DIR__ . '/../../includes/header.php';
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
      <li class="sidebar-item active">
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
      <a href="<?php echo BASE_URL; ?>pages/doctor/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">My Patients</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 class="m-0" style="font-size:var(--fs-2xl);">My Patients</h1>
        <p class="text-muted mt-1 text-sm">Review your patient list and medical histories.</p>
      </div>
    </div>

    <div class="card">
      <div class="card-header border-bottom bg-surface p-4">
        <div class="form-group mb-0 relative max-w-[400px]">
          <i class="fa-solid fa-magnifying-glass absolute text-muted" style="left:12px;top:14px"></i>
          <input type="text" class="form-control" id="search-pat" placeholder="Search patients by name..." style="padding-left:36px">
        </div>
      </div>
      
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover" id="patients-table">
            <thead>
              <tr>
                <th>Patient Name</th>
                <th>Contact</th>
                <th>Total Visits</th>
                <th>Last Visit</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr><td colspan="5" class="text-center p-8"><div class="spinner"></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </main>
</div>

<!-- History Modal -->
<div id="history-modal-html" class="d-none">
  <div class="grid-2 gap-6 mb-4">
    <div>
      <h4 class="mb-3 text-primary border-bottom pb-2">Appointment History</h4>
      <div id="hist-apts" style="max-height:300px;overflow-y:auto;padding-right:8px" class="d-flex flex-column gap-2"></div>
    </div>
    <div>
      <h4 class="mb-3 text-primary border-bottom pb-2">Medical Records</h4>
      <div id="hist-records" style="max-height:300px;overflow-y:auto;padding-right:8px" class="d-flex flex-column gap-2"></div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const esc = utils._escapeHtml;
  
  let allPatients = [];

  // Sidebar map
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('doctor-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  function loadPatients() {
    const tbody = document.querySelector('#patients-table tbody');
    utils.apiGet(BASE + 'api/doctors/my-patients.php', (err, res) => {
      if(err || !res.success) { tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger p-4">Failed to load</td></tr>'; return; }
      allPatients = res.data.patients;
      renderTable(allPatients);
    });
  }

  function renderTable(patients) {
    const tbody = document.querySelector('#patients-table tbody');
    tbody.innerHTML = '';
    
    if(patients.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center p-8 bg-surface"><p class="text-muted m-0">No patients found.</p></td></tr>';
      return;
    }
    
    patients.forEach(pat => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>
          <div class="d-flex align-items-center gap-2">
             <div class="avatar avatar-sm bg-primary-light text-primary">${pat.full_name.charAt(0)}</div>
             <div class="text-sm font-bold text-truncate" style="max-width:200px">${esc(pat.full_name)}</div>
          </div>
        </td>
        <td>
           <div class="text-xs text-muted">${esc(pat.phone)||'N/A'}</div>
           <div class="text-xs text-muted">${esc(pat.email)}</div>
        </td>
        <td class="font-bold">${pat.total_visits}</td>
        <td><span class="text-sm">${pat.last_visit_formatted}</span></td>
        <td class="text-right">
           <button class="btn btn-sm btn-outline btn-history" data-id="${pat.patient_id}" data-name="${esc(pat.full_name)}"><i class="fa-solid fa-notes-medical"></i> View History</button>
        </td>
      `;
      tbody.appendChild(tr);
    });

    document.querySelectorAll('.btn-history').forEach(b => {
      b.addEventListener('click', function() {
        openHistoryModal(this.getAttribute('data-id'), this.getAttribute('data-name'));
      });
    });
  }

  function openHistoryModal(patientId, pName) {
    utils.showModal(document.getElementById('history-modal-html').innerHTML, 'History: ' + pName);

    const aptDiv = document.getElementById('hist-apts');
    const recDiv = document.getElementById('hist-records');

    aptDiv.innerHTML = '<div class="spinner spinner-sm my-2"></div>';
    recDiv.innerHTML = '<div class="spinner spinner-sm my-2"></div>';

    // Fetch Appointments
    // ✅ FIX: Use URLSearchParams for proper encoding
    const params = new URLSearchParams();
    params.append('limit', '100');
    
    utils.apiGet(BASE + `api/appointments/list.php?${params.toString()}`, (err, res) => {
      if(err||!res.success) { aptDiv.innerHTML='<span class="text-danger">Error</span>'; return; }
      const apts = res.data.appointments.filter(a => a.patient_id == patientId);
      
      if(apts.length === 0) { aptDiv.innerHTML='<p class="text-xs text-muted">No appointments found.</p>'; }
      else {
        let html = '';
        apts.forEach(a => {
          html += `
            <div class="p-3 bg-surface border rounded hover-bg-neutral mb-2">
              <div class="d-flex justify-content-between mb-1">
                 <strong class="text-sm">${a.appointment_date_formatted} @ ${a.start_time_formatted}</strong>
                 <span class="badge badge-secondary" style="font-size:10px">${a.status}</span>
              </div>
              <p class="text-xs text-muted m-0">${esc(a.reason_for_visit)||'No reason provided'}</p>
            </div>
          `;
        });
        aptDiv.innerHTML = html;
      }
    });

    // Fetch Records
    // ✅ FIX: Use URLSearchParams for proper encoding
    const recParams = new URLSearchParams();
    recParams.append('patient_id', patientId);
    
    utils.apiGet(BASE + `api/records/list.php?${recParams.toString()}`, (err, res) => {
      if(err||!res.success) { recDiv.innerHTML='<span class="text-danger">Error</span>'; return; }
      
      // ✅ FIX: Defensive check for response data structure
      const records = (res.data && res.data.records) ? res.data.records : [];
      
      if(records.length === 0) { recDiv.innerHTML='<p class="text-xs text-muted">No records found.</p>'; }
      else {
        let html = '';
        records.forEach(r => {
          html += `
            <div class="p-3 bg-white border rounded border-primary-light mb-2">
              <span class="text-xs font-bold text-primary block mb-1">${r.visit_date_formatted || 'N/A'}</span>
              <p class="text-xs m-0 mb-1 font-bold">Diag: <span class="font-normal opacity-80">${esc(r.diagnosis)}</span></p>
              <p class="text-xs m-0">Rx: <span class="font-normal opacity-80">${esc(r.prescription)||'None'}</span></p>
            </div>
          `;
        });
        recDiv.innerHTML = html;
      }
    });
  }

  // Filter Search
  document.getElementById('search-pat').addEventListener('input', function(e) {
    const q = e.target.value.toLowerCase();
    const filtered = allPatients.filter(p => p.full_name.toLowerCase().includes(q));
    renderTable(filtered);
  });

  loadPatients();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
