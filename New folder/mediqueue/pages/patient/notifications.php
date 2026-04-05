<?php
/**
 * MediQueue — Patient Notifications Page
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['patient']);

$pageTitle = 'My Notifications';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
  
  <aside class="sidebar" id="patient-sidebar">
    <div class="sidebar-header"><h4>Patient Menu</h4></div>
    <ul class="sidebar-nav">
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php"><i class="fa-solid fa-calendar-plus"></i> Book Appointment</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-appointments.php"><i class="fa-solid fa-calendar-check"></i> My Appointments</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-records.php"><i class="fa-solid fa-file-medical"></i> My Records</a>
      </li>
      <li class="sidebar-item active">
        <a href="<?php echo BASE_URL; ?>pages/patient/notifications.php"><i class="fa-solid fa-bell"></i> Notifications</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/profile.php"><i class="fa-solid fa-user"></i> My Profile</a>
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
    
    <div class="page-header mb-6 d-flex justify-content-between align-items-center">
      <div>
        <h1 class="m-0" style="font-size:var(--fs-2xl);">Notifications</h1>
        <p class="text-muted mt-1 text-sm">Stay updated on your appointments and activity.</p>
      </div>
      <button class="btn btn-outline btn-sm" id="btn-mark-all"><i class="fa-solid fa-check-double mr-2"></i>Mark All as Read</button>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius:12px">
      <div class="card-body p-0" id="notifications-list">
        <div class="p-8 text-center"><div class="spinner"></div></div>
      </div>
    </div>

  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var BASE = '<?php echo BASE_URL; ?>';
  var esc = utils._escapeHtml;

  // Sidebar toggle
  document.getElementById('sidebar-toggle').addEventListener('click', function() {
    document.getElementById('patient-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });
  document.getElementById('sidebar-overlay').addEventListener('click', function() {
    document.getElementById('patient-sidebar').classList.remove('sidebar--open');
    this.classList.remove('active');
  });

  function loadNotifications() {
    var container = document.getElementById('notifications-list');
    container.innerHTML = '<div class="p-8 text-center"><div class="spinner"></div></div>';

    utils.apiGet(BASE + 'api/notifications/list.php?limit=50', function(err, res) {
      if (err || !res.success) {
        container.innerHTML = '<div class="p-6 text-center text-danger">Failed to load notifications.</div>';
        return;
      }

      var notifs = res.data.notifications;
      if (!notifs || notifs.length === 0) {
        container.innerHTML = '<div class="empty-state p-12 text-center"><i class="fa-regular fa-bell-slash block text-3xl text-muted mb-4"></i><h4 class="text-muted">No notifications yet</h4><p class="text-sm text-muted">You\'ll see updates about your appointments here.</p></div>';
        return;
      }

      var html = '';
      notifs.forEach(function(n) {
        var unreadClass = (n.is_read == 0) ? 'notif-unread' : '';
        var icon = 'fa-bell';
        var subj = n.subject || '';
        if (subj.toLowerCase().indexOf('confirm') !== -1) icon = 'fa-circle-check';
        else if (subj.toLowerCase().indexOf('cancel') !== -1) icon = 'fa-circle-xmark';
        else if (subj.toLowerCase().indexOf('reschedul') !== -1) icon = 'fa-calendar-day';
        else if (subj.toLowerCase().indexOf('complet') !== -1) icon = 'fa-flag-checkered';
        else if (subj.toLowerCase().indexOf('new appointment') !== -1) icon = 'fa-calendar-plus';

        html += '<div class="notif-page-item ' + unreadClass + '" style="padding:16px 24px;border-bottom:1px solid var(--clr-border-light);display:flex;gap:16px;align-items:flex-start">' +
          '<div class="notif-page-icon" style="width:40px;height:40px;border-radius:50%;background:var(--clr-primary-light);display:flex;align-items:center;justify-content:center;flex-shrink:0"><i class="fa-solid ' + icon + ' text-primary"></i></div>' +
          '<div style="flex:1;min-width:0">' +
            '<div class="d-flex justify-content-between align-items-center mb-1">' +
              '<strong class="text-sm">' + esc(n.subject || 'Notification') + '</strong>' +
              '<span class="text-xs text-muted" style="white-space:nowrap;margin-left:12px">' + esc(n.time_ago) + '</span>' +
            '</div>' +
            '<p class="text-sm text-muted m-0" style="line-height:1.5">' + esc(n.message || '') + '</p>' +
          '</div></div>';
      });
      container.innerHTML = html;
    });
  }

  // Mark all read
  document.getElementById('btn-mark-all').addEventListener('click', function() {
    utils.apiPost(BASE + 'api/notifications/mark-read.php', { all: true }, function(err, res) {
      if (!err && res.success) {
        utils.showToast('All notifications marked as read.', 'success');
        loadNotifications();
        // Update bell badge
        var badge = document.getElementById('notification-badge');
        if (badge) badge.classList.add('d-none');
      }
    });
  });

  loadNotifications();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
