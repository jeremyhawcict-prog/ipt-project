<?php
/**
 * MediQueue — Admin Doctor Management
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Doctor Management';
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
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/appointments.php"><i class="fa-solid fa-calendar-check"></i> Appointments</a>
      </li>
      <li class="sidebar-item active">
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

  <button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle Sidebar"><i class="fa-solid fa-bars"></i></button>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="dashboard-main fade-in-up">
    
    <nav class="breadcrumb">
      <a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Doctors</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 class="m-0" style="font-size:var(--fs-2xl);">Doctor Management</h1>
        <p class="text-muted mt-1 text-sm">Control practice settings, override bios, and trigger bulk scheduling matrices.</p>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-header border-bottom bg-surface p-4">
         <div class="form-group mb-0 relative max-w-[400px]">
            <i class="fa-solid fa-magnifying-glass absolute text-muted" style="left:12px;top:14px"></i>
            <input type="text" class="form-control" id="search-doc" placeholder="Search by name or specialization..." style="padding-left:36px; border-radius:24px;">
         </div>
      </div>
      
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover" id="docs-table">
            <thead>
              <tr>
                <th>Doctor</th>
                <th>Specialization & Setup</th>
                <th>Fee Info</th>
                <th>Status / Profile</th>
                <th class="text-right">Administration</th>
              </tr>
            </thead>
            <tbody><tr><td colspan="5" class="text-center p-8"><div class="spinner"></div></td></tr></tbody>
          </table>
        </div>
      </div>
    </div>

  </main>
</div>

<!-- Edit Profile Modal -->
<div id="edit-modal-html" class="d-none">
  <form id="doc-profile-form">
    <input type="hidden" id="dp-user">
    <div class="form-group">
      <label class="form-label">Specialization <span class="text-danger">*</span></label>
      <input type="text" class="form-control" id="dp-spec" required>
    </div>
    <div class="form-group mb-4">
      <label class="form-label">Professional Bio</label>
      <textarea class="form-control" id="dp-bio" rows="3"></textarea>
    </div>
    <div class="grid-3 gap-4 mb-4">
      <div class="form-group">
        <label class="form-label">Years of Exp</label>
        <input type="number" class="form-control" id="dp-exp" min="0">
      </div>
      <div class="form-group">
        <label class="form-label">Fee (₱)</label>
        <input type="number" class="form-control" id="dp-fee" min="0" step="10">
      </div>
      <div class="form-group">
        <label class="form-label">Duration (Min)</label>
        <select class="form-control" id="dp-dur">
          <option value="15">15</option>
          <option value="30">30</option>
          <option value="45">45</option>
          <option value="60">60</option>
        </select>
      </div>
    </div>
    <div class="form-group mb-4">
      <label class="form-label">Clinic / Ward Floor</label>
      <input type="text" class="form-control" id="dp-addr">
    </div>
    <div class="form-group mb-4">
      <label class="form-label font-bold text-primary">Working Days Loop</label>
      <div class="d-flex flex-wrap gap-2 text-sm mt-2">
        <?php foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day): ?>
          <div class="form-check p-1 px-2 border rounded">
             <input class="form-check-input check-day" type="checkbox" name="dp_days[]" value="<?php echo $day; ?>" id="chk-<?php echo substr($day,0,3); ?>">
             <label class="form-check-label text-xs m-0 ml-1" for="chk-<?php echo substr($day,0,3); ?>"><?php echo substr($day,0,3); ?></label>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="mt-6 text-right border-top pt-4">
       <button type="submit" class="btn btn-primary w-100" id="btn-submit-profile">Force Override Profile</button>
    </div>
  </form>
</div>

<!-- Generate Slots Modal -->
<div id="gen-modal-html" class="d-none">
  <form id="gen-slots-form">
    <input type="hidden" id="gen-user">
    <p class="text-sm text-primary font-bold mb-4 border-bottom pb-2">Generating slots for <span id="gen-doc-name" class="text-dark"></span></p>
    
    <div class="grid-2 gap-4">
      <div class="form-group"><label class="form-label">From Date</label><input type="date" class="form-control" id="gen-from" required min="<?php echo date('Y-m-d'); ?>"></div>
      <div class="form-group"><label class="form-label">To Date</label><input type="date" class="form-control" id="gen-to" required min="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>"></div>
    </div>
    <div class="grid-2 gap-4">
      <div class="form-group"><label class="form-label">Start Hour (0-23)</label><input type="number" class="form-control" id="gen-st" min="0" max="23" value="9" required></div>
      <div class="form-group"><label class="form-label">End Hour (1-24)</label><input type="number" class="form-control" id="gen-ed" min="1" max="24" value="17" required></div>
    </div>
    <div class="grid-2 gap-4">
      <div class="form-group"><label class="form-label">Duration</label>
        <select class="form-control" id="gen-dur" required><option value="15">15 Min</option><option value="30" selected>30 Min</option><option value="60">60 Min</option></select>
      </div>
      <div class="form-group"><label class="form-label">Break</label>
        <select class="form-control" id="gen-brk"><option value="">None</option><option value="12-13" selected>12:00-13:00</option></select>
      </div>
    </div>
    <div class="mt-4 text-right">
      <button type="submit" class="btn btn-primary" id="btn-submit-gen">Generate Matrix</button>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const CURRENT_ROLE = '<?php echo $_SESSION['user_role']; ?>';
  const esc = utils._escapeHtml;
  
  let allDocs = [];

  // Sidebar map
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('admin-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  function loadTable() {
    const tbody = document.querySelector('#docs-table tbody');
    tbody.innerHTML = '<tr><td colspan="5" class="text-center p-8"><div class="spinner"></div></td></tr>';

    utils.apiGet(BASE + 'api/doctors/list.php?all=1&limit=500', (err, res) => {
      if(err||!res.success) { tbody.innerHTML='<tr><td colspan="5" class="text-danger center">Error loading data.</td></tr>'; return; }
      allDocs = res.data.doctors;
      renderTable(allDocs);
    });
  }

  function renderTable(doctors) {
    const tbody = document.querySelector('#docs-table tbody');
    tbody.innerHTML = '';
    
    if(doctors.length === 0) { tbody.innerHTML='<tr><td colspan="5" class="text-center p-8">No doctors found.</td></tr>'; return; }

    doctors.forEach(doc => {
       
       let avHtml = doc.profile_photo 
         ? `<img src="${BASE}assets/uploads/photos/${doc.profile_photo}" class="w-100 h-100 object-cover" style="border-radius:50%">`
         : `<span class="text-primary font-bold">${doc.full_name.charAt(0)}</span>`;

       // Statuses
       let profStatus = doc.specialization ? `<span class="badge badge-success">Complete Setup</span>` : `<span class="badge badge-danger">Incomplete</span>`;
       let accStatus = parseInt(doc.is_active) === 1 ? `<span class="text-success text-xs block font-bold mt-1"><i class="fa-solid fa-circle mr-1" style="font-size:8px"></i> Active</span>` : `<span class="text-danger text-xs block font-bold mt-1"><i class="fa-solid fa-ban mr-1"></i> Disabled</span>`;
       
       let ratStr = doc.avg_rating > 0 ? `<i class="fa-solid fa-star text-warning"></i> ${doc.avg_rating} (${doc.total_reviews})` : `<span class="text-muted">No Rating</span>`;

       // Actions
       let btnState = parseInt(doc.is_active)===1 ? 'Deactivate Account' : 'Activate Account';
       let btnIcon = parseInt(doc.is_active)===1 ? 'fa-ban text-danger' : 'fa-check text-success';
       
       let act = `
         <div class="d-flex flex-column gap-2 align-items-end">
           <div class="d-flex gap-2">
             <button class="btn btn-sm btn-outline btn-edit text-xs" data-json='${esc(JSON.stringify(doc))}'><i class="fa-solid fa-pen mr-1"></i> Edit Profile</button>
             <button class="btn btn-sm btn-primary-light btn-gen text-xs" data-id="${doc.id}" data-name="${esc(doc.full_name)}"><i class="fa-solid fa-wand-sparkles mr-1"></i> Slots</button>
           </div>
           ${CURRENT_ROLE==='admin' ? `<button class="btn btn-sm btn-ghost text-xs hover-bg-neutral mt-1 btn-toggle" data-id="${doc.id}"><i class="fa-solid ${btnIcon} mr-1"></i> ${btnState}</button>` : ''}
         </div>
       `;

       const tr = document.createElement('tr');
       tr.innerHTML = `
         <td>
            <div class="d-flex align-items-center gap-3">
               <div class="avatar bg-primary-light" style="width:40px;height:40px">${avHtml}</div>
               <div>
                  <strong class="text-sm block text-primary">Dr. ${esc(doc.full_name)}</strong>
                  <span class="text-xs text-muted block">${esc(doc.email)}</span>
               </div>
            </div>
         </td>
         <td>
            <div class="text-sm font-bold text-dark">${esc(doc.specialization)||'--'}</div>
            <div class="text-xs text-muted mt-1 w-100 text-truncate max-w-[200px]" title="${esc(doc.bio)}">${esc(doc.bio)||'No bio provided.'}</div>
         </td>
         <td>
            <div class="text-sm font-bold text-success">₱${doc.consultation_fee}</div>
            <div class="text-xs text-muted">Dur: ${doc.consultation_duration} min</div>
         </td>
         <td>
            ${profStatus}
            ${accStatus}
            <div class="text-xs mt-2">${ratStr}</div>
         </td>
         <td class="text-right">${act}</td>
       `;
       tbody.appendChild(tr);
    });

    bindActions();
  }

  function bindActions() {
    // Edit Profile Modal
    document.querySelectorAll('.btn-edit').forEach(btn => btn.addEventListener('click', function() {
       const d = JSON.parse(this.getAttribute('data-json'));
       utils.showModal(document.getElementById('edit-modal-html').innerHTML, 'Edit Profile: Dr. ' + d.full_name);
       
       document.getElementById('dp-user').value = d.id;
       document.getElementById('dp-spec').value = d.specialization||'';
       document.getElementById('dp-bio').value = d.bio||'';
       document.getElementById('dp-exp').value = parseInt(d.years_experience||0);
       let rawFee = typeof d.consultation_fee === 'string' ? d.consultation_fee.replace(/,/g,'') : d.consultation_fee;
       document.getElementById('dp-fee').value = parseFloat(rawFee||0);
       document.getElementById('dp-dur').value = parseInt(d.consultation_duration||30);
       document.getElementById('dp-addr').value = d.clinic_address||'';
       
       // Handle checkboxes
       const dayChecks = document.querySelectorAll('.check-day');
       dayChecks.forEach(chk => {
          chk.checked = d.available_days && d.available_days.includes(chk.value);
       });

       // FIX: Clone form to remove old listeners
       const formOld = document.getElementById('doc-profile-form');
       const formNew = formOld.cloneNode(true);
       formOld.parentNode.replaceChild(formNew, formOld);

       formNew.addEventListener('submit', function(e){
          e.preventDefault();
          const pLoad = {
             user_id: document.getElementById('dp-user').value,
             specialization: document.getElementById('dp-spec').value,
             bio: document.getElementById('dp-bio').value,
             years_experience: document.getElementById('dp-exp').value,
             clinic_address: document.getElementById('dp-addr').value,
             consultation_fee: document.getElementById('dp-fee').value,
             consultation_duration: document.getElementById('dp-dur').value,
             available_days: Array.from(document.querySelectorAll('.check-day:checked')).map(c=>c.value)
          };
          const sb = document.getElementById('btn-submit-profile');
          utils.btnLoading(sb, true);
          utils.apiPost(BASE + 'api/doctors/profile.php', pLoad, (err, res) => {
             utils.btnLoading(sb, false);
             if(!err && res.success) { utils.showAlert('Profile Updated', 'success'); utils.closeModal(); loadTable(); }
             else utils.showAlert(res ? res.message : 'Error', 'danger');
          });
       });
    }));

    // Generate Slots Modal
    document.querySelectorAll('.btn-gen').forEach(btn => btn.addEventListener('click', function() {
       const u = this.getAttribute('data-id');
       const n = this.getAttribute('data-name');
       utils.showModal(document.getElementById('gen-modal-html').innerHTML, 'Automated Matrix Generation');
       document.getElementById('gen-user').value = u;
       document.getElementById('gen-doc-name').textContent = 'Dr. ' + n;
       
       // FIX: Clone form to remove old listeners
       const formOld = document.getElementById('gen-slots-form');
       const formNew = formOld.cloneNode(true);
       formOld.parentNode.replaceChild(formNew, formOld);
       
       formNew.addEventListener('submit', function(e) {
          e.preventDefault();
          const payload = {
            doctor_id: document.getElementById('gen-user').value,
            start_date: document.getElementById('gen-from').value,
            end_date: document.getElementById('gen-to').value,
            start_hour: document.getElementById('gen-st').value,
            end_hour: document.getElementById('gen-ed').value,
            duration: document.getElementById('gen-dur').value,
          };
          const brk = document.getElementById('gen-brk').value;
          if(brk) { payload.break_start_hour = brk.split('-')[0]; payload.break_end_hour = brk.split('-')[1]; }
          
          const sb = document.getElementById('btn-submit-gen');
          utils.btnLoading(sb, true);
          utils.apiPost(BASE + 'api/appointments/slots/generate.php', payload, (err,res) => {
             utils.btnLoading(sb, false);
             if(!err&&res.success) { utils.showAlert(res.message, 'success'); utils.closeModal(); }
             else utils.showAlert(res ? res.message : 'Error', 'danger');
          });
       });
    }));

    // Activate / Deactivate Toggle
    document.querySelectorAll('.btn-toggle').forEach(btn => btn.addEventListener('click', function() {
       utils.showSpinner();
       utils.apiPost(BASE + 'api/users/toggle-status.php', {user_id: this.getAttribute('data-id')}, (err,res) => {
          utils.hideSpinner();
          if(!err && res.success) { utils.showAlert('Doctor status toggled.', 'success'); loadTable(); }
       });
    }));

  }

  // Search filter
  document.getElementById('search-doc').addEventListener('input', function(e) {
     const val = e.target.value.toLowerCase();
     const filtered = allDocs.filter(d => d.full_name.toLowerCase().includes(val) || (d.specialization && d.specialization.toLowerCase().includes(val)));
     renderTable(filtered);
  });

  loadTable();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
