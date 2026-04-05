<?php
/**
 * MediQueue — User Management
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'User Management';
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
      <li class="sidebar-item active">
        <a href="<?php echo BASE_URL; ?>pages/admin/users.php"><i class="fa-solid fa-users"></i> Users</a>
      </li>
      <li class="sidebar-item">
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

  <button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle Sidebar"><i class="fa-solid fa-bars"></i></button>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="dashboard-main fade-in-up">
    
    <nav class="breadcrumb">
      <a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Users</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 class="m-0" style="font-size:var(--fs-2xl);">User Management</h1>
        <p class="text-muted mt-1 text-sm">Create, update, and deactivate system accounts.</p>
      </div>
      <?php if($_SESSION['user_role'] === 'admin'): ?>
      <div>
        <button class="btn btn-primary" onclick="openCreateModal()"><i class="fa-solid fa-user-plus mr-2"></i> Add New User</button>
      </div>
      <?php endif; ?>
    </div>

    <div class="card mb-8 shadow-sm border-0">
      <div class="card-header bg-white border-bottom p-4 d-flex flex-column" style="gap:16px">
        
        <!-- Filters Header Row -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-4">
          <!-- Role Tabs -->
          <div class="tabs mb-0" id="role-tabs">
            <button class="tab-btn active" data-role="">All Roles</button>
            <button class="tab-btn" data-role="patient">Patients</button>
            <button class="tab-btn" data-role="doctor">Doctors</button>
            <button class="tab-btn" data-role="staff">Staff</button>
            <button class="tab-btn" data-role="admin">Admins</button>
          </div>
          
          <!-- Search Bar -->
          <div class="form-group mb-0 relative" style="width:300px">
            <i class="fa-solid fa-magnifying-glass absolute text-muted" style="left:12px;top:14px"></i>
            <input type="text" class="form-control" id="search-users" placeholder="Search name or email..." style="padding-left:36px; border-radius:24px;">
          </div>
        </div>

      </div>
      
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover" id="users-table">
            <thead>
              <tr>
                <th>Profile</th>
                <th>Name / Email</th>
                <th>Contact</th>
                <th>Role</th>
                <th>Status</th>
                <th>Joined</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr><td colspan="7" class="text-center p-8"><div class="spinner"></div></td></tr>
            </tbody>
          </table>
        </div>
        <div id="no-data" class="empty-state d-none bg-surface p-12 text-center">
          <i class="fa-solid fa-folder-open block text-3xl text-muted mb-4"></i>
          <h4 class="m-0 text-md">No users found</h4>
          <p class="text-sm text-muted">Try adjusting your search criteria.</p>
        </div>
      </div>
      
      <!-- Pagination -->
      <div class="card-footer bg-white d-flex justify-content-between align-items-center border-top" id="pagination-container" style="display:none">
        <span class="text-sm text-muted" id="page-info"></span>
        <div class="pagination m-0" id="pagination-links"></div>
      </div>
    </div>

  </main>
</div>

<!-- Add User Modal -->
<div id="create-modal-html" class="d-none">
  <form id="create-user-form">
    <div class="form-group">
      <label class="form-label">Full Name <span class="text-danger">*</span></label>
      <input type="text" class="form-control" id="crt-name" required>
    </div>
    <div class="grid-2 gap-4">
      <div class="form-group">
        <label class="form-label">Email Address <span class="text-danger">*</span></label>
        <input type="email" class="form-control" id="crt-email" required>
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
        <input type="tel" class="form-control" id="crt-phone" required>
      </div>
    </div>
    <div class="grid-2 gap-4">
      <div class="form-group">
        <label class="form-label">System Role <span class="text-danger">*</span></label>
        <select class="form-control" id="crt-role" required>
          <option value="patient">Patient</option>
          <option value="doctor">Doctor</option>
          <option value="staff">Staff</option>
          <option value="admin">Admin</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Temporary Password <span class="text-danger">*</span></label>
        <input type="password" class="form-control" id="crt-pwd" required minlength="8" placeholder="Min 8 characters">
      </div>
    </div>
    <div class="mt-4 text-right">
      <button type="submit" class="btn btn-primary w-100" id="btn-submit-create">Create User Account</button>
    </div>
  </form>
</div>

<!-- Edit User Modal -->
<div id="edit-modal-html" class="d-none">
  <form id="edit-user-form">
    <input type="hidden" id="edt-id">
    <div class="form-group">
      <label class="form-label">Email Address (Read-Only)</label>
      <input type="email" class="form-control bg-surface" id="edt-email" disabled>
    </div>
    <div class="form-group">
      <label class="form-label">Full Name <span class="text-danger">*</span></label>
      <input type="text" class="form-control" id="edt-name" required>
    </div>
    <div class="grid-2 gap-4">
      <div class="form-group">
        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
        <input type="tel" class="form-control" id="edt-phone" required>
      </div>
      <div class="form-group">
        <label class="form-label">System Role <span class="text-danger">*</span></label>
        <select class="form-control" id="edt-role" required>
          <option value="patient">Patient</option>
          <option value="doctor">Doctor</option>
          <option value="staff">Staff</option>
          <option value="admin">Admin</option>
        </select>
        <div class="form-text text-xs text-danger mt-1 d-none" id="edt-role-warn">Changing role to Doctor implies resetting dependencies! Ensure safety.</div>
      </div>
    </div>
    <div class="mt-4 text-right">
       <button type="submit" class="btn btn-primary" id="btn-submit-edit">Save Changes</button>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const CURRENT_ROLE = '<?php echo $_SESSION['user_role']; ?>';
  const CURRENT_ID = <?php echo $_SESSION['user_id']; ?>;
  const esc = utils._escapeHtml;

  let state = { role:'', search:'', page:1 };

  // Sidebar map
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('admin-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  // Table Loading
  function loadTable() {
    const tbody = document.querySelector('#users-table tbody');
    const table = document.getElementById('users-table');
    const empty = document.getElementById('no-data');
    const pagCont = document.getElementById('pagination-container');
    
    tbody.innerHTML = '<tr><td colspan="7" class="text-center p-8"><div class="spinner"></div></td></tr>';
    pagCont.style.display = 'none';

    let url = `${BASE}api/users/list.php?page=${state.page}`;
    if(state.role) url += `&role=${state.role}`;
    if(state.search) url += `&search=${encodeURIComponent(state.search)}`;

    utils.apiGet(url, (err, res) => {
      if(err || !res.success) { tbody.innerHTML='<tr><td colspan="7" class="text-center text-danger p-4">Error loading data.</td></tr>'; return; }
      const users = res.data.users;
      const pag = res.data.pagination;

      if(users.length === 0) {
        table.classList.add('d-none'); empty.classList.remove('d-none'); return;
      }
      table.classList.remove('d-none'); empty.classList.add('d-none');
      tbody.innerHTML = '';

      users.forEach(u => {
        
        let avHtml = u.profile_photo 
          ? `<img src="${BASE}assets/uploads/photos/${u.profile_photo}" class="w-100 h-100 object-cover" style="border-radius:50%">`
          : `<span class="text-primary font-bold">${u.full_name.charAt(0)}</span>`;

        let roleClass = 'badge-secondary';
        if(u.role === 'admin') roleClass='badge-danger';
        if(u.role === 'staff') roleClass='badge-warning text-dark';
        if(u.role === 'doctor') roleClass='badge-primary';
        if(u.role === 'patient') roleClass='badge-success';

        let statBadge = u.is_active ? `<span class="badge badge-success" style="background:var(--clr-success-light);color:var(--clr-success);border:1px solid currentColor">Active</span>` : `<span class="badge badge-danger" style="background:var(--clr-danger-light);color:var(--clr-danger);border:1px solid currentColor">Inactive</span>`;

        let btnState = u.is_active ? 'Deactivate' : 'Activate';
        let btnIcon = u.is_active ? 'fa-ban' : 'fa-check';

        let actionHtml = '';
        
        // Only allow edits to non-self, and admins can edit anyone, staff cannot edit admins or status
        const isSelf = u.id == CURRENT_ID;
        
        if(!isSelf) {
          actionHtml += `<button class="btn btn-sm btn-ghost text-primary btn-edit" data-json='${esc(JSON.stringify(u))}' title="Edit User"><i class="fa-solid fa-pen"></i></button>`;
          if(CURRENT_ROLE === 'admin') {
             actionHtml += `<button class="btn btn-sm btn-ghost text-danger btn-toggle-stat ml-1" data-id="${u.id}" title="${btnState}"><i class="fa-solid ${btnIcon}"></i></button>`;
          }
        }

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td><div class="avatar avatar-sm bg-primary-light" style="width:36px;height:36px">${avHtml}</div></td>
          <td>
            <div class="text-sm font-bold text-truncate max-w-[150px]">${esc(u.full_name)}</div>
            <div class="text-xs text-muted text-truncate max-w-[150px]">${esc(u.email)}</div>
          </td>
          <td class="text-sm text-muted">${esc(u.phone)}</td>
          <td><span class="badge ${roleClass} text-uppercase">${u.role}</span></td>
          <td>${statBadge}</td>
          <td class="text-xs text-muted font-bold">${u.joined_formatted}</td>
          <td class="text-right">${actionHtml}</td>
        `;
        tbody.appendChild(tr);
      });

      // Pagination Array Setup
      if(pag.total_pages > 1) {
        pagCont.style.display = 'flex';
        document.getElementById('page-info').textContent = `Showing page ${pag.current_page} of ${pag.total_pages}`;
        let links = '';
        if(pag.current_page > 1) links += `<button class="page-link" data-p="${pag.current_page - 1}">&laquo;</button>`;
        for(let i=1; i<=pag.total_pages; i++) {
           links += `<button class="page-link ${i === pag.current_page ? 'active' : ''}" data-p="${i}">${i}</button>`;
        }
        if(pag.current_page < pag.total_pages) links += `<button class="page-link" data-p="${pag.current_page + 1}">&raquo;</button>`;
        
        document.getElementById('pagination-links').innerHTML = links;
        document.querySelectorAll('.page-link').forEach(btn => btn.addEventListener('click', function() { state.page = parseInt(this.getAttribute('data-p')); loadTable(); }));
      }

      bindRowActions();
    });
  }

  function bindRowActions() {
    // Edit Modal
    document.querySelectorAll('.btn-edit').forEach(btn => {
      btn.addEventListener('click', function() {
        const u = JSON.parse(this.getAttribute('data-json'));
        utils.showModal(document.getElementById('edit-modal-html').innerHTML, 'Edit User: ' + u.full_name);
        
        document.getElementById('edt-id').value = u.id;
        document.getElementById('edt-email').value = u.email;
        document.getElementById('edt-name').value = u.full_name;
        document.getElementById('edt-phone').value = u.phone;
        document.getElementById('edt-role').value = u.role;

        // Block staff from seeing admin role selector entirely via security fallback
        if(CURRENT_ROLE === 'staff') {
           document.getElementById('edt-role').querySelector('option[value="admin"]').disabled = true;
           if(u.role === 'admin') {
             utils.closeModal(); utils.showAlert('Staff cannot edit admin profiles.', 'danger'); return;
           }
        }

        // Submitter
        document.getElementById('edit-user-form').addEventListener('submit', function(e) {
          e.preventDefault();
          const pLoad = {
             id: document.getElementById('edt-id').value,
             full_name: document.getElementById('edt-name').value,
             phone: document.getElementById('edt-phone').value,
             role: document.getElementById('edt-role').value
          };
          const submitBtn = document.getElementById('btn-submit-edit');
          utils.btnLoading(submitBtn, true);
          
          utils.apiPost(BASE + 'api/users/update.php', pLoad, (err, res) => {
             utils.btnLoading(submitBtn, false);
             if(err||!res.success) { utils.showAlert(res ? res.message : 'Error updating', 'danger'); }
             else { utils.showAlert('User updated.', 'success'); utils.closeModal(); loadTable(); }
          });
        });
      });
    });

    // Toggle Status
    document.querySelectorAll('.btn-toggle-stat').forEach(btn => {
      btn.addEventListener('click', function() {
        utils.showSpinner();
        utils.apiPost(BASE + 'api/users/toggle-status.php', { user_id: this.getAttribute('data-id') }, (err, res) => {
          utils.hideSpinner();
          if(err||!res.success) utils.showAlert(res ? res.message : 'Error', 'danger');
          else { utils.showAlert(res.message, 'success'); loadTable(); }
        });
      });
    });
  }

  // Create Modal Actions
  window.openCreateModal = function() {
    utils.showModal(document.getElementById('create-modal-html').innerHTML, 'Create New User Account');
    
    document.getElementById('create-user-form').addEventListener('submit', function(e) {
      e.preventDefault();
      const sbtn = document.getElementById('btn-submit-create');
      const pLoad = {
         full_name: document.getElementById('crt-name').value,
         email: document.getElementById('crt-email').value,
         phone: document.getElementById('crt-phone').value,
         role: document.getElementById('crt-role').value,
         password: document.getElementById('crt-pwd').value
      };
      
      utils.btnLoading(sbtn, true);
      utils.apiPost(BASE + 'api/users/create.php', pLoad, (err,res) => {
         utils.btnLoading(sbtn, false);
         if(err||!res.success) { utils.showAlert(res ? res.message : 'Error creating user', 'danger'); }
         else { utils.showAlert('Account generated.', 'success'); utils.closeModal(); loadTable(); }
      });
    });
  };

  // State filtering logic
  document.querySelectorAll('#role-tabs .tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      document.querySelectorAll('#role-tabs .tab-btn').forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      state.role = this.getAttribute('data-role');
      state.page = 1;
      loadTable();
    });
  });

  let tOut;
  document.getElementById('search-users').addEventListener('input', function(e) {
    clearTimeout(tOut);
    state.search = e.target.value; state.page = 1;
    tOut = setTimeout(loadTable, 400);
  });

  loadTable();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
