<?php
/**
 * MediQueue — Admin Dashboard
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="dashboard-wrapper">
  
  <aside class="sidebar" id="admin-sidebar">
    <div class="sidebar-header">
      <h4>Admin Panel</h4>
    </div>
    <ul class="sidebar-nav">
      <li class="sidebar-item active">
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
      <a href="<?php echo BASE_URL; ?>pages/index.php">Home</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Dashboard</span>
    </nav>

    <div class="page-header mb-6">
      <h1 class="m-0" style="font-size:var(--fs-2xl);">Admin Dashboard</h1>
      <p class="text-muted mt-1 text-sm">System metrics and clinic overview</p>
    </div>

    <!-- Pending Appointments Banner -->
    <div id="pending-alert" class="alert d-none align-items-center mb-6" style="background:var(--clr-warning-light);border:1px solid #FCD34D;color:#B45309;padding:12px 16px;border-radius:8px">
      <i class="fa-solid fa-triangle-exclamation mr-3" style="font-size:20px"></i>
      <div style="flex:1">
         <strong>Action Required:</strong> There are <span id="pending-count" class="font-bold">0</span> pending appointment requests waiting for confirmation.
      </div>
      <a href="<?php echo BASE_URL; ?>pages/admin/appointments.php?status=pending" class="btn btn-sm btn-outline text-warning border-warning hover-bg-warning hover-text-white">Review Now</a>
    </div>

    <!-- 8 KPI Cards Row -->
    <div class="grid grid-4 gap-4 mb-8">
      <div class="stat-card stat-card-gradient gradient-primary"><div class="stat-icon"><i class="fa-solid fa-users"></i></div><div class="stat-details"><h4 id="kpi-users">0</h4><p>Total Users</p></div></div>
      <div class="stat-card stat-card-gradient gradient-success"><div class="stat-icon"><i class="fa-solid fa-user-doctor"></i></div><div class="stat-details"><h4 id="kpi-doctors">0</h4><p>Total Doctors</p></div></div>
      <div class="stat-card stat-card-gradient border-0 bg-white shadow-sm"><div class="stat-icon text-info"><i class="fa-solid fa-bed-pulse"></i></div><div class="stat-details"><h4 id="kpi-patients">0</h4><p class="text-muted">Total Patients</p></div></div>
      <div class="stat-card stat-card-gradient border-0 bg-white shadow-sm"><div class="stat-icon text-warning"><i class="fa-solid fa-calendar-day"></i></div><div class="stat-details"><h4 id="kpi-apt-today">0</h4><p class="text-muted">Apts. Today</p></div></div>
      <div class="stat-card stat-card-gradient border-0 bg-white shadow-sm"><div class="stat-icon text-primary"><i class="fa-solid fa-calendar-week"></i></div><div class="stat-details"><h4 id="kpi-apt-month">0</h4><p class="text-muted">Apts. This Month</p></div></div>
      <div class="stat-card stat-card-gradient border-0 bg-white shadow-sm"><div class="stat-icon text-success"><i class="fa-solid fa-check-double"></i></div><div class="stat-details"><h4 id="kpi-comp-rate">0%</h4><p class="text-muted">Completion Rate</p></div></div>
      <div class="stat-card stat-card-gradient border-0 bg-white shadow-sm"><div class="stat-icon text-danger"><i class="fa-solid fa-xmark"></i></div><div class="stat-details"><h4 id="kpi-canc-rate">0%</h4><p class="text-muted">Cancellation Rate</p></div></div>
      <div class="stat-card stat-card-gradient border-0 bg-white shadow-sm"><div class="stat-icon text-warning"><i class="fa-solid fa-star"></i></div><div class="stat-details"><h4 id="kpi-rating">0</h4><p class="text-muted">Avg Clinic Rating</p></div></div>
    </div>

    <!-- Dashboard Layout: Charts (Left) | Feed (Right) -->
    <div class="grid-3 gap-6">
      
      <!-- Charts Column -->
      <div style="grid-column: span 2;" class="d-flex flex-column gap-6">
        
        <div class="card p-6 border-0 shadow-sm" style="border-radius:12px">
          <h4 class="m-0 mb-4 text-md">Appointment Trends (Last 30 Days)</h4>
          <div style="position:relative; height:300px; width:100%"><canvas id="chart-trend"></canvas></div>
        </div>
        
        <div class="grid-2 gap-6">
          <div class="card p-6 border-0 shadow-sm" style="border-radius:12px">
            <h4 class="m-0 mb-4 text-md text-center">Appointments by Status</h4>
            <div style="position:relative; height:250px; width:100%"><canvas id="chart-status"></canvas></div>
          </div>
          <div class="card p-6 border-0 shadow-sm" style="border-radius:12px">
            <h4 class="m-0 mb-4 text-md text-center">Top 5 Doctors</h4>
            <div style="position:relative; height:250px; width:100%"><canvas id="chart-top-docs"></canvas></div>
          </div>
        </div>

      </div>

      <!-- Feed Column -->
      <div style="grid-column: span 1;">
        <div class="card border-0 shadow-sm" style="border-radius:12px; height:100%;">
          <div class="card-header border-bottom bg-white d-flex justify-content-between align-items-center p-4">
             <h4 class="m-0 text-md">Recent Appointments</h4>
             <span class="text-xs text-muted"><i class="fa-solid fa-rotate mr-1"></i> Live</span>
          </div>
          <div class="card-body p-0" id="live-feed" style="max-height:600px; overflow-y:auto">
             <div class="p-8 text-center"><div class="spinner"></div></div>
          </div>
        </div>
      </div>

    </div>

  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const esc = utils._escapeHtml;

  // Sidebar map
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('admin-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  // KPI Loading
  function loadKPIs() {
    utils.apiGet(BASE + 'api/reports/dashboard-stats.php', (err, res) => {
      if(err || !res.success) return;
      
      document.getElementById('kpi-users').textContent = res.data.total_users;
      document.getElementById('kpi-doctors').textContent = res.data.total_doctors;
      document.getElementById('kpi-patients').textContent = res.data.total_patients;
      document.getElementById('kpi-apt-today').textContent = res.data.appointments_today;
      document.getElementById('kpi-apt-month').textContent = res.data.appointments_this_month;
      document.getElementById('kpi-comp-rate').textContent = res.data.completion_rate + '%';
      document.getElementById('kpi-canc-rate').textContent = res.data.cancellation_rate + '%';
      document.getElementById('kpi-rating').textContent = res.data.average_rating;
    });
  }

  // Load Charts
  function loadCharts() {
    
    // 1. Trend Line Chart
    utils.apiGet(BASE + 'api/reports/trend.php?days=30', (err, res) => {
      if(!err && res.success) {
        new Chart(document.getElementById('chart-trend'), {
          type: 'line',
          data: {
            labels: res.data.labels,
            datasets: [{ label: 'Appointments', data: res.data.data, borderColor: '#3D6A8A', backgroundColor: 'rgba(61,106,138,0.1)', fill: true, tension: 0.3 }]
          },
          options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
      }
    });

    // 2. Status Doughnut Chart
    utils.apiGet(BASE + 'api/reports/by-status.php', (err, res) => {
      if(!err && res.success) {
        new Chart(document.getElementById('chart-status'), {
          type: 'doughnut',
          data: {
            labels: res.data.labels,
            datasets: [{ data: res.data.data, backgroundColor: ['#F59E0B','#3B82F6','#10B981','#EF4444','#64748B'] }]
          },
          options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { position: 'bottom' } } }
        });
      }
    });

    // 3. Top Doctors Bar Chart
    utils.apiGet(BASE + 'api/reports/top-doctors.php', (err, res) => {
      if(!err && res.success) {
        new Chart(document.getElementById('chart-top-docs'), {
          type: 'bar',
          data: {
            labels: res.data.labels,
            datasets: [{ label: 'Appointments', data: res.data.data, backgroundColor: '#8B5CF6' }]
          },
          options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
      }
    });
  }

  // Live Feed
  function loadLiveFeed() {
    utils.apiGet(BASE + 'api/appointments/list.php?limit=10', (err, res) => {
      const feed = document.getElementById('live-feed');
      
      if(err) { 
        feed.innerHTML = '<p class="text-danger p-4"><i class="fa-solid fa-circle-exclamation mr-2"></i>Network error: ' + err + '</p>'; 
        console.error('Feed error:', err);
        return; 
      }
      
      if(!res || !res.success) { 
        feed.innerHTML = '<p class="text-danger p-4"><i class="fa-solid fa-circle-exclamation mr-2"></i>Error: ' + (res?.message || 'Unknown error') + '</p>'; 
        console.error('Feed error:', res);
        return; 
      }
      
      const apts = (res.data && Array.isArray(res.data.appointments)) ? res.data.appointments : [];
      if(apts.length === 0) { feed.innerHTML = '<p class="text-muted p-4 text-center">No recent appointments</p>'; return; }

      let html = '';
      let pendingCount = 0;

      apts.forEach(apt => {
        if(!apt || !apt.patient_name || !apt.doctor_name) return;
        if(apt.status === 'pending') pendingCount++;

        let bClass = 'badge-secondary';
        if(apt.status==='confirmed') bClass='text-primary';
        if(apt.status==='pending') bClass='text-warning';
        if(apt.status==='completed') bClass='text-success';
        if(apt.status==='cancelled') bClass='text-danger';

        html += `
          <div class="p-3 border-bottom hover-bg-neutral" style="transition:background 0.2s; cursor:default">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <strong class="text-sm">Patient: ${esc(apt.patient_name)}</strong>
              <span class="text-xs font-bold text-uppercase ${bClass}">${apt.status}</span>
            </div>
            <div class="text-xs text-muted mb-1">
               <i class="fa-solid fa-user-doctor mr-1"></i> Dr. ${esc(apt.doctor_name)}
            </div>
            <div class="text-xs font-bold text-primary">
               ${apt.appointment_date_formatted} @ ${apt.start_time_formatted}
            </div>
          </div>
        `;
      });

      feed.innerHTML = html;

      // Pending Banner Trigger
      const alertBan = document.getElementById('pending-alert');
      const alertCnt = document.getElementById('pending-count');
      if(pendingCount > 0) {
         alertBan.classList.remove('d-none'); alertBan.classList.add('d-flex');
         alertCnt.textContent = pendingCount;
      } else {
         alertBan.classList.add('d-none'); alertBan.classList.remove('d-flex');
      }
    });
  }

  // Initialization & Timers
  loadKPIs();
  loadCharts();
  loadLiveFeed();

  // Auto-refresh feed every 30s
  setInterval(loadLiveFeed, 30000);
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
