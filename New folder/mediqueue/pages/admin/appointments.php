<?php
/**
 * MediQueue — Admin All Appointments
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'All Appointments';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
  
  <aside class="sidebar" id="admin-sidebar">
    <div class="sidebar-header">
      <h4>Admin Panel</h4>
    </div>
    <ul class="sidebar-nav">
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/users.php"><i class="fa-solid fa-users"></i> Users</a>
      </li>
      <li class="sidebar-item active">
        <a href="<?php echo BASE_URL; ?>pages/admin/appointments.php"><i class="fa-solid fa-calendar-check"></i> Appointments</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/doctors.php"><i class="fa-solid fa-user-doctor"></i> Doctors</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/reports.php"><i class="fa-solid fa-file-invoice"></i> Reports</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/audit-logs.php"><i class="fa-solid fa-clipboard-list"></i> Audit Logs</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/settings.php"><i class="fa-solid fa-gear"></i> Settings</a>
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
      <a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Appointments</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 class="m-0" style="font-size:var(--fs-2xl);">All Appointments</h1>
        <p class="text-muted mt-1 text-sm">Monitor, filter, and bulk-manage clinic reservations.</p>
      </div>
      <div>
        <button class="btn btn-outline" onclick="utils.exportTableToCSV('apts-table', 'admin-appointments.csv')"><i class="fa-solid fa-file-csv mr-2"></i> Export CSV</button>
      </div>
    </div>

    <div class="card mb-8">
      <div class="card-header bg-surface border-bottom p-4">
        
        <div class="d-flex flex-wrap gap-4 align-items-end">
          <div class="form-group mb-0 max-w-[150px]">
            <label class="text-xs font-bold text-muted text-uppercase tracking-wider">From Date</label>
            <input type="date" class="form-control" id="flt-from">
          </div>
          <div class="form-group mb-0 max-w-[150px]">
            <label class="text-xs font-bold text-muted text-uppercase tracking-wider">To Date</label>
            <input type="date" class="form-control" id="flt-to">
          </div>
          <div class="form-group mb-0 flex-1 min-w-[200px]">
            <label class="text-xs font-bold text-muted text-uppercase tracking-wider">Select Doctor</label>
            <select class="form-control" id="flt-doc">
              <option value="">All Doctors</option>
              <!-- Populate JS -->
            </select>
          </div>
          <div class="form-group mb-0 max-w-[150px]">
             <label class="text-xs font-bold text-muted text-uppercase tracking-wider">Status</label>
             <select class="form-control" id="flt-stat">
                <option value="">All</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
                <option value="rescheduled">Rescheduled</option>
             </select>
          </div>
          <div class="form-group mb-0 d-flex gap-2">
             <button class="btn btn-primary" id="btn-apply-filters" style="height:42px"><i class="fa-solid fa-filter"></i> Apply</button>
             <button class="btn btn-ghost text-muted" id="btn-reset-filters" style="height:42px">Reset</button>
          </div>
        </div>

      </div>

      <!-- Bulk action bar -->
      <div class="bg-primary-light border-bottom p-3 d-flex justify-content-between align-items-center d-none" id="bulk-bar" style="border-left:4px solid var(--clr-primary)">
         <div class="text-sm font-bold text-primary"><span id="bulk-count">0</span> items selected</div>
         <div class="d-flex gap-2">
            <button class="btn btn-sm btn-success text-white" id="btn-bulk-confirm"><i class="fa-solid fa-check mr-1"></i> Confirm Selected</button>
            <button class="btn btn-sm btn-danger text-white" id="btn-bulk-cancel"><i class="fa-solid fa-xmark mr-1"></i> Cancel Selected</button>
         </div>
      </div>
      
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover" id="apts-table">
            <thead>
              <tr>
                <th style="width:40px" class="d-print-none text-center">
                   <input type="checkbox" id="chk-all" class="form-check-input">
                </th>
                <th style="width:50px">ID</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Date / Time</th>
                <th>Status</th>
                <th>Reason</th>
                <th class="text-right d-print-none">Actions</th>
              </tr>
            </thead>
            <tbody><tr><td colspan="8" class="text-center p-8"><div class="spinner"></div></td></tr></tbody>
          </table>
        </div>
        <div id="no-data" class="empty-state d-none text-center p-8 bg-surface">
           <i class="fa-solid fa-calendar-xmark block text-3xl text-muted mb-4"></i>
           <p class="text-muted">No appointments found matching your criteria.</p>
        </div>
      </div>
      
      <div class="card-footer bg-white d-flex justify-content-between align-items-center border-top" id="pagination-container" style="display:none">
        <span class="text-sm text-muted" id="page-info"></span>
        <div class="pagination m-0" id="pagination-links"></div>
      </div>
    </div>

  </main>
</div>

<!-- View Modal -->
<div id="view-modal-html" class="d-none">
  <div class="grid-2 gap-4 mb-4 text-sm">
    <div class="bg-surface p-3 rounded border"><strong>Patient:</strong> <span id="v-pat"></span></div>
    <div class="bg-surface p-3 rounded border"><strong>Phone:</strong> <span id="v-phone"></span></div>
    <div class="bg-surface p-3 rounded border"><strong>Doctor:</strong> Dr. <span id="v-doc"></span></div>
    <div class="bg-surface p-3 rounded border"><strong>Status:</strong> <span id="v-stat" class="badge"></span></div>
    <div class="bg-surface p-3 rounded border"><strong>Date:</strong> <span id="v-date"></span></div>
    <div class="bg-surface p-3 rounded border"><strong>Time:</strong> <span id="v-time"></span></div>
  </div>
  <div class="mb-0">
    <strong>Reason for Visit:</strong>
    <p id="v-reason" class="bg-surface p-3 rounded mt-2 text-sm border"></p>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const esc = utils._escapeHtml;
  
  let state = { page:1, from:'', to:'', doc:'', stat:'' };
  let currentLoadedIds = [];

  // Sidebar map
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('admin-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  // Load Doctor Filter
  utils.apiGet(BASE + 'api/doctors/list.php?all=1&limit=100', (err,res) => {
     if(!err && res.success) {
        let options = '<option value="">All Doctors</option>';
        res.data.doctors.forEach(d => options += `<option value="${d.id}">Dr. ${esc(d.full_name)}</option>`);
        document.getElementById('flt-doc').innerHTML = options;
     }
  });

  function getQueryUrl() {
    // FIX: Use URLSearchParams for proper encoding
    const params = new URLSearchParams();
    params.append('limit', '25');
    params.append('page', state.page);
    if(state.stat) params.append('status', state.stat);
    if(state.from) params.append('from_date', state.from);
    if(state.to) params.append('to_date', state.to);
    if(state.doc) params.append('doctor_id', state.doc);
    
    let url = `${BASE}api/appointments/list.php?${params.toString()}`;
    return url;
  }

  function loadTable() {
    const tbody = document.querySelector('#apts-table tbody');
    const empty = document.getElementById('no-data');
    const table = document.getElementById('apts-table');
    const pagCont = document.getElementById('pagination-container');
    
    document.getElementById('bulk-bar').classList.add('d-none');
    document.getElementById('chk-all').checked = false;

    tbody.innerHTML = '<tr><td colspan="8" class="text-center p-8"><div class="spinner"></div></td></tr>';
    pagCont.style.display = 'none';

    utils.apiGet(getQueryUrl(), (err, res) => {
      if(err||!res.success) { tbody.innerHTML='<tr><td colspan="8" class="text-danger center p-4">Error loading data.</td></tr>'; return; }
      
      let apts = res.data.appointments;
      
      // Local Filter Logic for complex fields
      if(state.doc) apts = apts.filter(a => a.doctor_id == state.doc);
      // FIX: Parse dates correctly to handle timezone issues
      if(state.from) { 
        const fd = new Date(state.from + 'T00:00:00Z');
        apts = apts.filter(a => new Date(a.appointment_date + 'T00:00:00Z') >= fd);
      }
      if(state.to) { 
        const td = new Date(state.to + 'T23:59:59Z');
        apts = apts.filter(a => new Date(a.appointment_date + 'T00:00:00Z') <= td);
      }
      
      // Local Pagination for complex query
      const PER_PAGE = 25;
      const totalPages = Math.ceil(apts.length / PER_PAGE);
      if(state.page > totalPages && totalPages > 0) state.page = totalPages;
      const offset = (state.page - 1) * PER_PAGE;
      const pagedApts = (state.from||state.to||state.doc) ? apts.slice(offset, offset + PER_PAGE) : apts;

      if(pagedApts.length === 0) { table.classList.add('d-none'); empty.classList.remove('d-none'); return; }
      
      table.classList.remove('d-none'); empty.classList.add('d-none');
      tbody.innerHTML = '';
      currentLoadedIds = [];

      pagedApts.forEach(apt => {
        currentLoadedIds.push(apt.id);
        
        let bClass = 'badge-secondary';
        if(apt.status==='confirmed') bClass='text-primary badge-primary';
        if(apt.status==='pending') bClass='text-warning badge-warning';
        if(apt.status==='completed') bClass='text-success badge-success';
        if(apt.status==='cancelled') bClass='text-danger badge-danger';
        if(apt.status==='rescheduled') bClass='text-info badge-info';

        let rzn = apt.reason_for_visit ? esc(apt.reason_for_visit) : '--';
        if(rzn.length>30) rzn = rzn.substring(0,27)+'...';

        let actHtml = `<button class="btn btn-sm btn-ghost text-primary btn-view d-print-none" data-json='${esc(JSON.stringify(apt))}' title="View"><i class="fa-solid fa-eye"></i></button>`;
        if(apt.status === 'pending' || apt.status === 'rescheduled') {
          actHtml += `<button class="btn btn-sm btn-ghost text-success btn-ind-confirm d-print-none ml-1" data-id="${apt.id}" title="Confirm"><i class="fa-solid fa-check"></i></button>`;
        }
        if(['pending','rescheduled','confirmed'].includes(apt.status)) {
          actHtml += `<button class="btn btn-sm btn-ghost text-danger btn-ind-cancel d-print-none ml-1" data-id="${apt.id}" title="Cancel"><i class="fa-solid fa-xmark"></i></button>`;
        }

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td class="text-center d-print-none">
             <input type="checkbox" class="form-check-input row-chk" value="${apt.id}">
          </td>
          <td class="text-xs text-muted">#${apt.id}</td>
          <td><div class="text-sm font-bold text-truncate" style="max-width:140px">${esc(apt.patient_name)}</div></td>
          <td><div class="text-sm text-truncate" style="max-width:140px">Dr. ${esc(apt.doctor_name)}</div></td>
          <td>
             <div class="text-sm font-bold">${apt.appointment_date_formatted}</div>
             <div class="text-xs text-muted">${apt.start_time_formatted}</div>
          </td>
          <td><span class="badge ${bClass}">${apt.status}</span></td>
          <td title="${esc(apt.reason_for_visit)}"><span class="text-xs">${rzn}</span></td>
          <td class="text-right d-print-none">${actHtml}</td>
        `;
        tbody.appendChild(tr);
      });

      // Pagination rendering
      let tp = (state.from||state.to||state.doc) ? totalPages : res.data.pagination.total_pages;
      if(tp > 1) {
        pagCont.style.display = 'flex';
        document.getElementById('page-info').textContent = `Showing page ${state.page} of ${tp}`;
        let links = '';
        if(state.page > 1) links += `<button class="page-link" data-p="${state.page - 1}">&laquo;</button>`;
        for(let i=1; i<=tp; i++) {
           links += `<button class="page-link ${i === state.page ? 'active' : ''}" data-p="${i}">${i}</button>`;
        }
        if(state.page < tp) links += `<button class="page-link" data-p="${state.page + 1}">&raquo;</button>`;
        document.getElementById('pagination-links').innerHTML = links;
        document.querySelectorAll('.page-link').forEach(btn => btn.addEventListener('click', function() { state.page = parseInt(this.getAttribute('data-p')); loadTable(); }));
      }

      bindActions();
    });
  }

  function bindActions() {
    // Row Actions
    document.querySelectorAll('.btn-view').forEach(b => b.addEventListener('click', function() {
       const u = JSON.parse(this.getAttribute('data-json'));
       utils.showModal(document.getElementById('view-modal-html').innerHTML, 'Appointment Details');
       const modalBody = document.querySelector('.modal-overlay .modal-body');
       if(!modalBody) return;
       modalBody.querySelector('#v-pat').textContent = u.patient_name;
       modalBody.querySelector('#v-phone').textContent = u.patient_phone||'N/A';
       modalBody.querySelector('#v-doc').textContent = u.doctor_name;
       modalBody.querySelector('#v-date').textContent = u.appointment_date_formatted;
       modalBody.querySelector('#v-time').textContent = u.start_time_formatted;
       modalBody.querySelector('#v-reason').textContent = u.reason_for_visit||'--';
       const bad = modalBody.querySelector('#v-stat');
       bad.textContent = u.status;
       bad.className = `badge badge-${u.status==='confirmed'?'primary':(u.status==='completed'?'success':(u.status==='pending'?'warning':(u.status==='rescheduled'?'info':'secondary')))}`;
    }));
    
    document.querySelectorAll('.btn-ind-confirm').forEach(b => b.addEventListener('click', function() {
       utils.apiPost(BASE+'api/appointments/update.php', {appointment_id:this.getAttribute('data-id'),action:'confirm'}, () => loadTable());
    }));
    document.querySelectorAll('.btn-ind-cancel').forEach(b => b.addEventListener('click', function() {
       utils.confirmAction('Are you sure you want to cancel this appointment?', () => {
         utils.apiPost(BASE+'api/appointments/update.php', {appointment_id:this.getAttribute('data-id'),action:'cancel'}, () => loadTable());
       });
    }));

    // Bulk Checkbox interactions
    const chks = document.querySelectorAll('.row-chk');
    const cAll = document.getElementById('chk-all');
    const bulkBar = document.getElementById('bulk-bar');
    const countSpan = document.getElementById('bulk-count');

    function checkBulk() {
       const selected = Array.from(document.querySelectorAll('.row-chk:checked')).map(c => c.value);
       if(selected.length > 0) {
          bulkBar.classList.remove('d-none'); countSpan.textContent = selected.length;
       } else { bulkBar.classList.add('d-none'); }
    }

    chks.forEach(c => c.addEventListener('change', checkBulk));
    cAll.addEventListener('change', function() {
       chks.forEach(c => c.checked = cAll.checked); checkBulk();
    });
  }

  // Bulk Actions Processing
  function processBulkAction(actionString) {
      const selected = Array.from(document.querySelectorAll('.row-chk:checked')).map(c => c.value);
      if(selected.length === 0) return;
      
      utils.showSpinner();
      let completed = 0;
      let hasErr = false;

      selected.forEach(id => {
         utils.apiPost(BASE + 'api/appointments/update.php', { appointment_id: id, action: actionString }, (err, res) => {
            if(err || !res.success) hasErr = true;
            completed++;
            if(completed === selected.length) {
               utils.hideSpinner();
               utils.showAlert(hasErr ? 'Completed with some errors.' : 'Bulk action successful.', hasErr?'warning':'success');
               loadTable();
            }
         });
      });
  }

  document.getElementById('btn-bulk-confirm').addEventListener('click', () => processBulkAction('confirm'));
  document.getElementById('btn-bulk-cancel').addEventListener('click', () => utils.confirmAction('Cancel all selected appointments?', () => processBulkAction('cancel')));

  // Filter Buttons
  document.getElementById('btn-apply-filters').addEventListener('click', () => {
    const from = document.getElementById('flt-from').value;
    const to = document.getElementById('flt-to').value;
    
    // FIX: Validate date range
    if(from && to && from > to) {
        utils.showAlert('From date must be before or equal to To date.', 'warning');
        return;
    }
    
    state.from = from;
    state.to = to;
    state.doc  = document.getElementById('flt-doc').value;
    state.stat = document.getElementById('flt-stat').value;
    state.page = 1; loadTable();
  });

  document.getElementById('btn-reset-filters').addEventListener('click', () => {
    document.getElementById('flt-from').value = '';
    document.getElementById('flt-to').value = '';
    document.getElementById('flt-doc').value = '';
    document.getElementById('flt-stat').value = '';
    state = { page:1, from:'', to:'', doc:'', stat:'' };
    loadTable();
  });

  loadTable();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
