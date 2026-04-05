<?php
/**
 * MediQueue — Reusable Header / Navigation Snippet
 * Include at the top of every page after setting $pageTitle.
 *
 * Usage:
 *   $pageTitle = 'Dashboard';
 *   require_once __DIR__ . '/../includes/header.php';
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

// Default page title
if (!isset($pageTitle)) {
    $pageTitle = 'Welcome';
}

// Get current user data if logged in
$currentUser = isLoggedIn() ? getCurrentUser() : null;

// Build user initials for the avatar circle
$userInitials = '';
if ($currentUser) {
    $nameParts    = explode(' ', $currentUser['full_name']);
    $userInitials = strtoupper(substr($nameParts[0], 0, 1));
    if (count($nameParts) > 1) {
        $userInitials .= strtoupper(substr(end($nameParts), 0, 1));
    }
}

// Flash message
$flashMessage = null;
$flashType    = 'info';
if (isset($_SESSION['flash'])) {
    $flashMessage = $_SESSION['flash']['message'] ?? '';
    $flashType    = $_SESSION['flash']['type'] ?? 'info';
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="description" content="MediQueue — Modern Clinic Appointment & Booking System">
    <title><?php echo htmlspecialchars($pageTitle); ?> | <?php echo SITE_NAME; ?></title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
          crossorigin="anonymous" referrerpolicy="no-referrer">

    <!-- MediQueue Global Stylesheet -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/global.css">
</head>
<body>

<!-- Background Layers (Premium animated) -->
<canvas id="particleCanvas"></canvas>
<div class="bg-mesh"></div>
<div class="bg-blob blob-1"></div>
<div class="bg-blob blob-2"></div>
<div class="bg-blob blob-3"></div>
<div class="bg-blob blob-4"></div>
<div class="bg-blob blob-5"></div>

<!-- ========== NAVIGATION ========== -->
<nav class="navbar" id="main-navbar">
    <div class="nav-container">

        <!-- Logo -->
        <a href="<?php echo BASE_URL; ?>pages/index.php" class="nav-logo" id="nav-logo">
            <span class="logo-icon"><i class="fa-solid fa-plus"></i></span>
            <span class="logo-text">Medi<span class="logo-highlight">Queue</span></span>
        </a>

        <!-- Hamburger Toggle (mobile) -->
        <button class="nav-toggle" id="nav-toggle" aria-label="Toggle navigation" aria-expanded="false">
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
        </button>

        <!-- Navigation Links -->
        <div class="nav-menu" id="nav-menu">
            <ul class="nav-links">

                <!-- Home — visible to everyone -->
                <li><a href="<?php echo BASE_URL; ?>pages/index.php" class="nav-link"><i class="fa-solid fa-house"></i> Home</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/about.php" class="nav-link"><i class="fa-solid fa-circle-info"></i> About</a></li>

                <?php if (isLoggedIn()): ?>

                    <?php if (hasRole('patient')): ?>
                        <!-- Patient links -->
                        <li><a href="<?php echo BASE_URL; ?>pages/patient/my-appointments.php" class="nav-link"><i class="fa-solid fa-calendar-check"></i> My Appointments</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php" class="nav-link"><i class="fa-solid fa-calendar-plus"></i> Book Appointment</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/patient/my-records.php" class="nav-link"><i class="fa-solid fa-file-medical"></i> My Records</a></li>

                    <?php elseif (hasRole('doctor')): ?>
                        <!-- Doctor links -->
                        <li><a href="<?php echo BASE_URL; ?>pages/doctor/schedule.php" class="nav-link"><i class="fa-solid fa-clock"></i> My Schedule</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/doctor/appointments.php" class="nav-link"><i class="fa-solid fa-calendar-day"></i> Appointments</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/doctor/patients.php" class="nav-link"><i class="fa-solid fa-users"></i> My Patients</a></li>

                    <?php elseif (hasRole('admin') || hasRole('staff')): ?>
                        <!-- Admin / Staff links -->
                        <li><a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php" class="nav-link"><i class="fa-solid fa-gauge-high"></i> Dashboard</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/admin/users.php" class="nav-link"><i class="fa-solid fa-user-gear"></i> Users</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/admin/appointments.php" class="nav-link"><i class="fa-solid fa-calendar"></i> Appointments</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/admin/reports.php" class="nav-link"><i class="fa-solid fa-chart-pie"></i> Reports</a></li>
                    <?php endif; ?>

                <?php endif; ?>
            </ul>

            <!-- Right side: user menu or auth buttons -->
            <div class="nav-right">
                <?php if (isLoggedIn() && $currentUser): ?>
                    <!-- Dark Mode Toggle -->
                    <button class="header-icon-btn" id="dark-mode-toggle" aria-label="Toggle dark mode" data-tooltip="Dark mode">
                        <i class="fa-solid fa-moon icon-moon"></i>
                        <i class="fa-solid fa-sun icon-sun"></i>
                    </button>

                    <!-- Notification Bell -->
                    <div class="notification-bell" id="notification-bell">
                        <button class="notification-bell-trigger" id="notification-bell-trigger" aria-label="Notifications">
                            <i class="fa-solid fa-bell"></i>
                            <span class="notification-badge d-none" id="notification-badge">0</span>
                        </button>
                        <div class="notification-dropdown" id="notification-dropdown">
                            <div class="notification-dropdown-header">
                                <strong>Notifications</strong>
                                <button class="btn-mark-all-read text-xs text-primary" id="btn-mark-all-read">Mark all read</button>
                            </div>
                            <div class="notification-dropdown-body" id="notification-dropdown-body">
                                <div class="p-4 text-center text-muted text-sm">Loading...</div>
                            </div>
                            <div class="notification-dropdown-footer">
                                <a href="<?php echo BASE_URL; ?>pages/<?php echo hasRole('admin') || hasRole('staff') ? 'admin' : (hasRole('doctor') ? 'doctor' : 'patient'); ?>/notifications.php" class="text-sm text-primary">View All Notifications</a>
                            </div>
                        </div>
                    </div>

                    <!-- Logged-in user dropdown -->
                    <div class="user-dropdown" id="user-dropdown">
                        <button class="user-dropdown-trigger" id="user-dropdown-trigger" aria-expanded="false">
                            <span class="user-avatar"><?php echo $userInitials; ?></span>
                            <span class="user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                            <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                        </button>
                        <div class="user-dropdown-menu" id="user-dropdown-menu">
                            <div class="dropdown-header">
                                <span class="dropdown-role"><?php echo ucfirst($currentUser['role']); ?></span>
                                <span class="dropdown-email"><?php echo htmlspecialchars($currentUser['email']); ?></span>
                            </div>
                            <div class="dropdown-divider"></div>
                            <?php
                                $profilePage = 'patient/profile.php';
                                if (hasRole('doctor'))     $profilePage = 'doctor/profile.php';
                                if (hasRole('admin') || hasRole('staff')) $profilePage = 'admin/dashboard.php';
                            ?>
                            <a href="<?php echo BASE_URL . 'pages/' . $profilePage; ?>" class="dropdown-item">
                                <i class="fa-solid fa-user"></i> My Profile
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="<?php echo BASE_URL; ?>api/auth/logout.php" class="dropdown-item dropdown-item-danger">
                                <i class="fa-solid fa-right-from-bracket"></i> Logout
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Dark Mode Toggle (guest) -->
                    <button class="header-icon-btn" id="dark-mode-toggle" aria-label="Toggle dark mode" data-tooltip="Dark mode" style="margin-right:8px">
                        <i class="fa-solid fa-moon icon-moon"></i>
                        <i class="fa-solid fa-sun icon-sun"></i>
                    </button>
                    <!-- Guest buttons -->
                    <div class="nav-auth-buttons">
                        <a href="<?php echo BASE_URL; ?>pages/login.php" class="btn btn-outline" id="btn-login">Login</a>
                        <a href="<?php echo BASE_URL; ?>pages/register.php" class="btn btn-primary" id="btn-register">Register</a>
                    </div>
                <?php endif; ?>
            </div>
        </div><!-- /.nav-menu -->

    </div><!-- /.nav-container -->
</nav>

<!-- ========== FLASH / ALERT CONTAINER ========== -->
<div id="alert-container" class="alert-container">
    <?php if ($flashMessage): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flashType); ?>" id="flash-alert">
            <span class="alert-message"><?php echo htmlspecialchars($flashMessage); ?></span>
            <button class="alert-close" onclick="this.parentElement.remove();" aria-label="Close">&times;</button>
        </div>
    <?php endif; ?>
</div>

<!-- ========== MAIN CONTENT BEGINS ========== -->
<main class="main-content">

<script>
/**
 * Mobile hamburger menu toggle
 */
(function () {
    const toggle  = document.getElementById('nav-toggle');
    const menu    = document.getElementById('nav-menu');

    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            const isOpen = menu.classList.toggle('nav-menu--open');
            toggle.classList.toggle('nav-toggle--active');
            toggle.setAttribute('aria-expanded', isOpen);
        });
    }

    /**
     * User dropdown toggle
     */
    const dropdownTrigger = document.getElementById('user-dropdown-trigger');
    const dropdownMenu    = document.getElementById('user-dropdown-menu');

    if (dropdownTrigger && dropdownMenu) {
        dropdownTrigger.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = dropdownMenu.classList.toggle('dropdown--open');
            dropdownTrigger.setAttribute('aria-expanded', isOpen);
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function (e) {
            if (!dropdownTrigger.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('dropdown--open');
                dropdownTrigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /**
     * Auto-dismiss flash alerts after 5 seconds
     */
    const flashAlert = document.getElementById('flash-alert');
    if (flashAlert) {
        setTimeout(function () {
            flashAlert.style.opacity   = '0';
            flashAlert.style.transform = 'translateY(-10px)';
            setTimeout(function () { flashAlert.remove(); }, 300);
        }, 5000);
    }

    /**
     * Notification bell dropdown & polling
     */
    const bellTrigger  = document.getElementById('notification-bell-trigger');
    const bellDropdown = document.getElementById('notification-dropdown');
    const bellBadge    = document.getElementById('notification-badge');
    const bellBody     = document.getElementById('notification-dropdown-body');
    const markAllBtn   = document.getElementById('btn-mark-all-read');
    const BASE_HEADER  = document.querySelector('meta[name="csrf-token"]') ? '' : '';

    function getBaseUrl() {
        var scripts = document.querySelectorAll('link[rel="stylesheet"]');
        for (var i = 0; i < scripts.length; i++) {
            var href = scripts[i].getAttribute('href') || '';
            var idx = href.indexOf('assets/css/global.css');
            if (idx !== -1) return href.substring(0, idx);
        }
        return '/mediqueue/';
    }

    if (bellTrigger && bellDropdown) {
        var _notifBase = getBaseUrl();

        bellTrigger.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = bellDropdown.classList.toggle('dropdown--open');
            if (isOpen) loadNotifDropdown();
        });

        document.addEventListener('click', function (e) {
            if (!bellTrigger.contains(e.target) && !bellDropdown.contains(e.target)) {
                bellDropdown.classList.remove('dropdown--open');
            }
        });

        function loadNotifDropdown() {
            bellBody.innerHTML = '<div class="p-4 text-center"><div class="spinner spinner-sm"></div></div>';
            fetch(_notifBase + 'api/notifications/list.php?limit=5', { credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (!res.success || !res.data.notifications.length) {
                        bellBody.innerHTML = '<div class="p-4 text-center text-muted text-sm"><i class="fa-regular fa-bell-slash block text-xl mb-2"></i>No notifications yet.</div>';
                        return;
                    }
                    var html = '';
                    res.data.notifications.forEach(function(n) {
                        var unreadClass = (n.is_read == 0) ? 'notif-unread' : '';
                        html += '<div class="notif-item ' + unreadClass + '">' +
                            '<div class="notif-subject">' + escHtml(n.subject || 'Notification') + '</div>' +
                            '<div class="notif-message">' + escHtml((n.message || '').substring(0, 80)) + '</div>' +
                            '<div class="notif-time">' + escHtml(n.time_ago) + '</div>' +
                            '</div>';
                    });
                    bellBody.innerHTML = html;
                })
                .catch(function() {
                    bellBody.innerHTML = '<div class="p-4 text-center text-muted text-sm">Failed to load.</div>';
                });
        }

        function pollNotifCount() {
            fetch(_notifBase + 'api/notifications/count.php', { credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.success && res.data.unread > 0) {
                        bellBadge.textContent = res.data.unread > 99 ? '99+' : res.data.unread;
                        bellBadge.classList.remove('d-none');
                    } else {
                        bellBadge.classList.add('d-none');
                    }
                })
                .catch(function() {});
        }

        if (markAllBtn) {
            markAllBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                var csrf = document.querySelector('meta[name="csrf-token"]');
                fetch(_notifBase + 'api/notifications/mark-read.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf ? csrf.content : '' },
                    body: JSON.stringify({ all: true })
                }).then(function() {
                    bellBadge.classList.add('d-none');
                    loadNotifDropdown();
                });
            });
        }

        // Poll on load and every 30s
        pollNotifCount();
        setInterval(pollNotifCount, 30000);
    }

    function escHtml(s) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(s || ''));
        return d.innerHTML;
    }
})();
</script>

<?php if (isset($_SESSION['user_id'])): ?>
<!-- Session Timeout Warning -->
<div id="session-timeout-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:10000;justify-content:center;align-items:center;">
  <div style="background:#fff;border-radius:12px;padding:32px;max-width:400px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
    <i class="fa-solid fa-clock" style="font-size:48px;color:var(--clr-warning);margin-bottom:16px;"></i>
    <h3 style="margin:0 0 8px;">Session Expiring</h3>
    <p style="color:var(--clr-muted);margin:0 0 16px;font-size:14px;">Your session will expire in <strong id="timeout-countdown">60</strong> seconds due to inactivity.</p>
    <div style="display:flex;gap:12px;justify-content:center;">
      <button onclick="sessionTimeout.extend()" class="btn btn-primary">Stay Logged In</button>
      <a href="<?php echo BASE_URL; ?>api/auth/logout.php" class="btn btn-ghost">Logout</a>
    </div>
  </div>
</div>
<script>
var sessionTimeout = (function() {
    var SESSION_LIMIT = <?php echo SESSION_LIFETIME; ?> * 1000;
    var WARNING_BEFORE = 60000; // show warning 60s before expire
    var idleTimer = null;
    var countdownTimer = null;
    var overlay = document.getElementById('session-timeout-overlay');
    var countdownEl = document.getElementById('timeout-countdown');

    function resetTimer() {
        clearTimeout(idleTimer);
        clearInterval(countdownTimer);
        if (overlay) overlay.style.display = 'none';
        idleTimer = setTimeout(showWarning, SESSION_LIMIT - WARNING_BEFORE);
    }

    function showWarning() {
        if (!overlay) return;
        overlay.style.display = 'flex';
        var secs = Math.floor(WARNING_BEFORE / 1000);
        countdownEl.textContent = secs;
        countdownTimer = setInterval(function() {
            secs--;
            countdownEl.textContent = secs;
            if (secs <= 0) {
                clearInterval(countdownTimer);
                window.location.href = '<?php echo BASE_URL; ?>api/auth/logout.php';
            }
        }, 1000);
    }

    function extend() {
        // Ping server to refresh session
        var xhr = new XMLHttpRequest();
        xhr.open('GET', '<?php echo BASE_URL; ?>api/auth/login.php?ping=1', true);
        xhr.send();
        resetTimer();
    }

    // Listen for activity
    ['mousemove','keydown','click','scroll','touchstart'].forEach(function(evt) {
        document.addEventListener(evt, function() {
            if (overlay.style.display === 'none' || overlay.style.display === '') {
                resetTimer();
            }
        }, { passive: true });
    });

    resetTimer();
    return { extend: extend };
})();
</script>
<?php endif; ?>
