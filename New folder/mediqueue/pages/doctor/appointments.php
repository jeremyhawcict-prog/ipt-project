<?php
/**
 * MediQueue — Doctor Appointments List
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['doctor']);

$pageTitle = 'Appointments';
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
      <li class="sidebar-item active">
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
      <a href="<?php echo BASE_URL; ?>pages/doctor/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Appointments</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 class="m-0" style="font-size:var(--fs-2xl);">Appointments</h1>
        <p class="text-muted mt-1 text-sm">Manage all consultation requests and historical records.</p>
      </div>
      <div>
        <button class="btn btn-outline" onclick="utils.exportTableToCSV('appointments-table', 'appointments-export.csv')"><i class="fa-solid fa-file-csv mr-2"></i> Export to CSV</button>
      </div>
    </div>

    <div class="card">
      <div class="card-header bg-surface border-bottom p-4">
        <div class="d-flex flex-wrap gap-4 align-items-end">
          <div class="form-group mb-0 flex-1">
            <label class="text-xs font-bold text-muted text-uppercase tracking-wider">Status</label>
            <select class="form-control" id="filter-status">
              <option value="">All Statuses</option>
              <option value="pending">Pending</option>
              <option value="confirmed">Confirmed</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
              <option value="rescheduled">Rescheduled</option>
            </select>
          </div>
          <div class="form-group mb-0 flex-1">
            <label class="text-xs font-bold text-muted text-uppercase tracking-wider">Date</label>
            <input type="date" class="form-control" id="filter-date">
          </div>
          <div class="form-group mb-0">
            <button class="btn btn-primary" id="btn-filter" style="height:42px"><i class="fa-solid fa-filter"></i> Apply</button>
            <button class="btn btn-ghost text-muted ml-2" id="btn-clear" style="height:42px">Clear</button>
          </div>
        </div>
      </div>
      
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover" id="appointments-table">
            <thead>
              <tr>
                <th style="width:50px">ID</th>
                <th>Patient Name</th>
                <th>Date & Time</th>
                <th>Reason</th>
                <th>Status</th>
                <th class="text-right d-print-none">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr><td colspan="6" class="text-center p-8"><div class="spinner"></div></td></tr>
            </tbody>
          </table>
        </div>
        
        <div id="no-data" class="empty-state d-none text-center p-8 bg-surface">
          <i class="fa-solid fa-folder-open block text-2xl text-muted mb-4"></i>
          <h4 class="m-0 text-md">No appointments found</h4>
          <p class="text-sm text-muted mt-1">Adjust your filters or date range.</p>
        </div>
      </div>
      
      <!-- Pagination -->
      <div class="card-footer d-flex justify-content-between align-items-center" id="pagination-container" style="display:none">
        <span class="text-sm text-muted" id="page-info"></span>
        <div class="pagination m-0" id="pagination-links"></div>
      </div>
    </div>

  </main>
</div>

<!-- Re-use templates inside script by inserting into DOM -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const esc = utils._escapeHtml;
  
  let state = { status:'', date:'', page:1 };

  // Sidebar map
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('doctor-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  // Modal Templates (Injection)
  document.body.insertAdjacentHTML('beforeend', `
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
  `);

  function loadTable() {
    const tbody = document.querySelector('#appointments-table tbody');
    const table = document.getElementById('appointments-table');
    const empty = document.getElementById('no-data');
    const pagCont = document.getElementById('pagination-container');
    
    tbody.innerHTML = '<tr><td colspan="6" class="text-center p-8"><div class="spinner"></div></td></tr>';
    pagCont.style.display = 'none';

    // ✅ FIX: Use URLSearchParams for proper query string encoding
    const params = new URLSearchParams();
    params.append('page', state.page);
    if(state.status) params.append('status', state.status);
    if(state.date) params.append('date', state.date);
    
    let url = `${BASE}api/appointments/list.php?${params.toString()}`;

    utils.apiGet(url, (err, res) => {
      if(err || !res.success) { tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger p-4">Failed to load</td></tr>'; return; }
      
      const apts = res.data.appointments;
      const pag = res.data.pagination;

      if(apts.length === 0) { table.classList.add('d-none'); empty.classList.remove('d-none'); return; }
      
      table.classList.remove('d-none'); empty.classList.add('d-none');
      tbody.innerHTML = '';

      apts.forEach(apt => {
        let bClass = 'badge-secondary';
        if(apt.status === 'confirmed') bClass = 'badge-primary';
        if(apt.status === 'pending') bClass = 'badge-warning';
        if(apt.status === 'completed') bClass = 'badge-success';
        if(apt.status === 'cancelled') bClass = 'badge-danger';
        if(apt.status === 'rescheduled') bClass = 'badge-info';

        let rzn = apt.reason_for_visit ? esc(apt.reason_for_visit) : '--';
        if(rzn.length > 40) rzn = rzn.substring(0,37)+'...';

        let actHtml = `<button class="btn btn-sm btn-ghost text-primary btn-details d-print-none" data-json='${esc(JSON.stringify(apt))}'>Details</button>`;
        
        if(apt.status === 'pending' || apt.status === 'rescheduled') {
           actHtml += `<button class="btn btn-sm btn-ghost text-success btn-confirm d-print-none" data-id="${apt.id}">Confirm</button>`;
        } else if(apt.status === 'confirmed') {
           actHtml += `<button class="btn btn-sm btn-outline text-primary btn-complete d-print-none" data-id="${apt.id}">Complete</button>`;
        }

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td class="text-muted text-xs">#${apt.id}</td>
          <td>
            <div class="d-flex align-items-center gap-2">
               <div class="avatar avatar-sm bg-primary-light text-primary d-print-none">${(apt.patient_name||'U').charAt(0)}</div>
               <span class="text-sm font-bold">${esc(apt.patient_name)}</span>
            </div>
          </td>
          <td>
             <div class="font-bold text-sm">${apt.appointment_date_formatted}</div>
             <div class="text-muted text-xs">${apt.start_time_formatted}</div>
          </td>
          <td title="${esc(apt.reason_for_visit)}"><span class="text-xs">${rzn}</span></td>
          <td><span class="badge ${bClass}">${apt.status}</span></td>
          <td class="text-right d-print-none">${actHtml}</td>
        `;
        tbody.appendChild(tr);
      });

      // Pagination rendering logic
      if(pag.total_pages > 1) {
        pagCont.style.display = 'flex';
        document.getElementById('page-info').textContent = `Showing page ${pag.current_page} of ${pag.total_pages} (${pag.total_records} total)`;
        
        let links = '';
        if(pag.current_page > 1) links += `<button class="page-link" data-p="${pag.current_page - 1}">&laquo;</button>`;
        
        for(let i=1; i<=pag.total_pages; i++) {
          links += `<button class="page-link ${i === pag.current_page ? 'active' : ''}" data-p="${i}">${i}</button>`;
        }
        
        if(pag.current_page < pag.total_pages) links += `<button class="page-link" data-p="${pag.current_page + 1}">&raquo;</button>`;
        
        document.getElementById('pagination-links').innerHTML = links;
        
        document.querySelectorAll('.page-link').forEach(btn => {
          btn.addEventListener('click', function() {
            state.page = parseInt(this.getAttribute('data-p'));
            loadTable();
          });
        });
      }

      bindActions();
    });
  }

  function bindActions() {
    document.querySelectorAll('.btn-confirm').forEach(b => b.addEventListener('click', function() {
      utils.apiPost(BASE + 'api/appointments/update.php', { appointment_id: this.getAttribute('data-id'), action:'confirm' }, (err,res) => {
        if(!err && res.success) { utils.showAlert('Confirmed!','success'); loadTable(); }
      });
    }));

    document.querySelectorAll('.btn-details').forEach(b => b.addEventListener('click', function() {
      const apt = JSON.parse(this.getAttribute('data-json'));
      utils.showModal(document.getElementById('details-modal-html').innerHTML, 'Appointment Details');
      const modalBody = document.querySelector('.modal-overlay .modal-body');
      if(!modalBody) return;
      modalBody.querySelector('#det-name').textContent = apt.patient_name;
      modalBody.querySelector('#det-phone').textContent = apt.patient_phone || 'None provided';
      modalBody.querySelector('#det-date').textContent = apt.appointment_date_formatted;
      modalBody.querySelector('#det-time').textContent = apt.start_time_formatted;
      modalBody.querySelector('#det-reason').textContent = apt.reason_for_visit || 'No reason provided.';
      
      const badgeEl = modalBody.querySelector('#det-status');
      badgeEl.textContent = apt.status;
      let badgeClass = 'badge-secondary';
      if(apt.status === 'confirmed') badgeClass = 'badge-primary';
      if(apt.status === 'pending') badgeClass = 'badge-warning';
      if(apt.status === 'completed') badgeClass = 'badge-success';
      if(apt.status === 'cancelled') badgeClass = 'badge-danger';
      if(apt.status === 'rescheduled') badgeClass = 'badge-info';
      badgeEl.className = `badge ${badgeClass}`;
    }));

    document.querySelectorAll('.btn-complete').forEach(b => b.addEventListener('click', function() {
      const aptId = this.getAttribute('data-id');
      utils.showModal(document.getElementById('complete-modal-html').innerHTML, 'Complete Appointment');
      
      const modalBody = document.querySelector('.modal-overlay .modal-body');
      if(!modalBody) return;
      const btnSubmitComplete = modalBody.querySelector('#btn-submit-complete');
      
      btnSubmitComplete.addEventListener('click', function(e) {
        e.preventDefault();
        const diag = modalBody.querySelector('#comp-diagnosis').value.trim();
        if(!diag) { modalBody.querySelector('#err-diag').classList.remove('d-none'); return; }
        
        const btnElement = this;
        utils.btnLoading(btnElement, true);
        
        utils.apiPost(BASE+'api/records/save.php', {
          appointment_id: parseInt(aptId), 
          diagnosis: diag,
          prescription: modalBody.querySelector('#comp-prescription').value.trim(),
          notes: modalBody.querySelector('#comp-notes').value.trim()
        }, (err1,res1) => {
          if(err1||!res1.success) { 
            utils.showAlert(res1 ? res1.message : 'Error saving records', 'danger');
            utils.btnLoading(btnElement,false);
            return; 
          }
          utils.apiPost(BASE+'api/appointments/update.php', { 
            appointment_id:aptId, 
            action:'complete'
          }, (err2,res2) => {
            utils.btnLoading(btnElement, false);
            if(err2||!res2.success) { 
              utils.showAlert(res2 ? res2.message : 'Error completing appointment', 'danger');
              return;
            }
            utils.closeModal(); 
            utils.showAlert('Appointment completed successfully!', 'success');
            loadTable();
          });
        });
      });
    }));
  }

  // Filters
  document.getElementById('btn-filter').addEventListener('click', () => {
    state.status = document.getElementById('filter-status').value;
    state.date = document.getElementById('filter-date').value;
    state.page = 1; loadTable();
  });
  
  document.getElementById('btn-clear').addEventListener('click', () => {
    document.getElementById('filter-status').value = '';
    document.getElementById('filter-date').value = '';
    state.status=''; state.date=''; state.page=1; loadTable();
  });

  loadTable();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
