<?php
/**
 * MediQueue — Admin Audit Logs Page
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Audit Logs';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
  
  <aside class="sidebar" id="admin-sidebar">
    <div class="sidebar-header"><h4>Admin Panel</h4></div>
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
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/doctors.php"><i class="fa-solid fa-user-doctor"></i> Doctors</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/admin/reports.php"><i class="fa-solid fa-file-invoice"></i> Reports</a>
      </li>
      <li class="sidebar-item active">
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
      <span class="breadcrumb-current">Audit Logs</span>
    </nav>

    <div class="page-header mb-6">
      <h1 class="m-0" style="font-size:var(--fs-2xl);"><i class="fa-solid fa-clipboard-list mr-2 text-primary"></i>Audit Logs</h1>
      <p class="text-muted mt-1 text-sm">Track all user actions and system events.</p>
    </div>

    <!-- Filters Row -->
    <div class="card mb-6 p-4 border-0 shadow-sm" style="border-radius:12px">
      <div class="grid-3 gap-4">
        <div class="form-group mb-0">
          <input type="text" class="form-control" id="filter-action" placeholder="Filter by action (e.g. login)...">
        </div>
        <div class="form-group mb-0">
          <select class="form-control" id="filter-entity">
            <option value="">All Entity Types</option>
            <option value="user">User</option>
            <option value="appointment">Appointment</option>
            <option value="feedback">Feedback</option>
          </select>
        </div>
        <div class="form-group mb-0">
          <button class="btn btn-primary w-100" id="btn-filter"><i class="fa-solid fa-filter mr-2"></i>Apply Filters</button>
        </div>
      </div>
    </div>

    <!-- Logs Table -->
    <div class="card border-0 shadow-sm" style="border-radius:12px;overflow:hidden">
      <div class="table-responsive">
        <table class="table table-hover" id="logs-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>User</th>
              <th>Action</th>
              <th>Entity</th>
              <th>Details</th>
              <th>IP Address</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody id="logs-body">
            <tr><td colspan="7" class="text-center p-8"><div class="spinner"></div></td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-between align-items-center mt-4" id="logs-pagination" style="display:none!important">
      <button class="btn btn-outline btn-sm" id="btn-prev">Previous</button>
      <span class="text-sm text-muted" id="page-info">Page 1</span>
      <button class="btn btn-outline btn-sm" id="btn-next">Next</button>
    </div>

  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var BASE = '<?php echo BASE_URL; ?>';
  var esc = utils._escapeHtml;
  var currentPage = 1;

  // Sidebar
  document.getElementById('sidebar-toggle').addEventListener('click', function() {
    document.getElementById('admin-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });
  document.getElementById('sidebar-overlay').addEventListener('click', function() {
    document.getElementById('admin-sidebar').classList.remove('sidebar--open');
    this.classList.remove('active');
  });

  function loadLogs() {
    var body = document.getElementById('logs-body');
    body.innerHTML = '<tr><td colspan="7" class="text-center p-8"><div class="spinner"></div></td></tr>';

    var actionFilter = document.getElementById('filter-action').value.trim();
    var entityFilter = document.getElementById('filter-entity').value;

    var url = BASE + 'api/reports/audit-logs.php?page=' + currentPage + '&limit=20';
    if (actionFilter) url += '&action=' + encodeURIComponent(actionFilter);
    if (entityFilter) url += '&entity_type=' + encodeURIComponent(entityFilter);

    utils.apiGet(url, function(err, res) {
      if (err || !res.success) {
        body.innerHTML = '<tr><td colspan="7" class="text-center text-danger p-4">Failed to load logs.</td></tr>';
        return;
      }

      var logs = res.data.logs;
      var pag = res.data.pagination;

      if (!logs || logs.length === 0) {
        body.innerHTML = '<tr><td colspan="7" class="text-center text-muted p-8"><i class="fa-solid fa-clipboard-list block text-2xl mb-2"></i>No audit logs found.</td></tr>';
        document.getElementById('logs-pagination').style.display = 'none';
        return;
      }

      var html = '';
      logs.forEach(function(log) {
        var actionBadge = 'badge-secondary';
        if (log.action.indexOf('login') !== -1) actionBadge = 'badge-success';
        else if (log.action.indexOf('create') !== -1 || log.action.indexOf('register') !== -1) actionBadge = 'badge-primary';
        else if (log.action.indexOf('cancel') !== -1) actionBadge = 'badge-danger';
        else if (log.action.indexOf('confirm') !== -1) actionBadge = 'badge-info';

        html += '<tr>' +
          '<td class="text-muted text-xs">#' + log.id + '</td>' +
          '<td><strong class="text-sm">' + esc(log.user_name || 'System') + '</strong>' +
            (log.user_role ? '<br><span class="text-xs text-muted">' + esc(log.user_role) + '</span>' : '') + '</td>' +
          '<td><span class="badge ' + actionBadge + '">' + esc(log.action) + '</span></td>' +
          '<td class="text-sm">' + (log.entity_type ? esc(log.entity_type) + (log.entity_id ? ' #' + log.entity_id : '') : '<span class="text-muted">—</span>') + '</td>' +
          '<td class="text-xs text-muted" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(log.details || '—') + '</td>' +
          '<td class="text-xs text-muted">' + esc(log.ip_address || '—') + '</td>' +
          '<td class="text-xs">' + esc(log.created_at_formatted) + '</td>' +
          '</tr>';
      });
      body.innerHTML = html;

      // Pagination
      if (pag.total_pages > 1) {
        document.getElementById('logs-pagination').style.display = 'flex';
        document.getElementById('page-info').textContent = 'Page ' + pag.current_page + ' of ' + pag.total_pages;
        document.getElementById('btn-prev').disabled = !pag.has_prev;
        document.getElementById('btn-next').disabled = !pag.has_next;
      } else {
        document.getElementById('logs-pagination').style.display = 'none';
      }
    });
  }

  document.getElementById('btn-filter').addEventListener('click', function() {
    currentPage = 1;
    loadLogs();
  });
  document.getElementById('btn-prev').addEventListener('click', function() { currentPage--; loadLogs(); });
  document.getElementById('btn-next').addEventListener('click', function() { currentPage++; loadLogs(); });

  // Allow Enter key in filter input
  document.getElementById('filter-action').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') { currentPage = 1; loadLogs(); }
  });

  loadLogs();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
