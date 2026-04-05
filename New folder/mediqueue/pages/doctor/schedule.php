<?php
/**
 * MediQueue — Doctor Schedule Management
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['doctor']);

$pageTitle = 'My Schedule';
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
      <li class="sidebar-item active">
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
      <a href="<?php echo BASE_URL; ?>pages/doctor/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Schedule</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 class="m-0" style="font-size:var(--fs-2xl);">My Schedule</h1>
        <p class="text-muted mt-1 text-sm">Manage working hours and view weekly slot allocations.</p>
      </div>
      <div>
        <button class="btn btn-primary" onclick="openGenerateModal()"><i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Generate Slots</button>
      </div>
    </div>

    <div class="card mb-8">
      <div class="card-header d-flex justify-content-between align-items-center border-bottom bg-surface">
        <button class="btn btn-outline btn-sm" id="btn-prev-week" title="Previous Week"><i class="fa-solid fa-chevron-left"></i></button>
        <h3 class="m-0 text-md font-bold text-primary" id="week-display">Loading Week...</h3>
        <button class="btn btn-outline btn-sm" id="btn-next-week" title="Next Week"><i class="fa-solid fa-chevron-right"></i></button>
      </div>
      
      <div class="card-body p-0" style="overflow-x:auto;">
        <div class="grid" style="grid-template-columns: repeat(7, 1fr); min-width: 900px; padding:16px; gap:8px;" id="week-grid">
          <!-- Populated via JS -->
          <div style="grid-column:span 7; text-align:center" class="p-8"><div class="spinner"></div></div>
        </div>
      </div>
    </div>

  </main>
</div>

<!-- Generate Slots Modal -->
<div id="generate-modal-html" class="d-none">
  <form id="gen-form">
    <div class="grid-2 gap-4">
      <div class="form-group">
        <label class="form-label">From Date</label>
        <input type="date" class="form-control" id="gen-from" required min="<?php echo date('Y-m-d'); ?>">
      </div>
      <div class="form-group">
        <label class="form-label">To Date (Max 30 days)</label>
        <input type="date" class="form-control" id="gen-to" required min="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
      </div>
    </div>
    
    <div class="grid-2 gap-4">
      <div class="form-group">
        <label class="form-label">Start Hour (e.g. 9 for 9 AM)</label>
        <input type="number" class="form-control" id="gen-start" min="0" max="23" value="9" required>
      </div>
      <div class="form-group">
        <label class="form-label">End Hour (e.g. 17 for 5 PM)</label>
        <input type="number" class="form-control" id="gen-end" min="1" max="24" value="17" required>
      </div>
    </div>

    <div class="grid-2 gap-4">
      <div class="form-group">
        <label class="form-label">Slot Duration</label>
        <select class="form-control" id="gen-duration" required>
          <option value="15">15 Minutes</option>
          <option value="30" selected>30 Minutes</option>
          <option value="60">60 Minutes</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Lunch Break (Optional)</label>
        <select class="form-control" id="gen-break">
          <option value="">No Break</option>
          <option value="12-13" selected>12:00 PM - 1:00 PM</option>
          <option value="13-14">1:00 PM - 2:00 PM</option>
        </select>
      </div>
    </div>

    <div class="mt-4 text-right">
      <button type="button" class="btn btn-outline mr-2" onclick="utils.closeModal()">Cancel</button>
      <button type="submit" class="btn btn-primary" id="btn-submit-gen">Generate Slots</button>
    </div>
  </form>
</div>

<style>
.day-col { border: 1px solid var(--clr-border); border-radius: 8px; background: #fff; display: flex; flex-direction: column; height: 100%; min-height: 400px; }
.day-head { background: var(--clr-surface); padding: 12px; text-align: center; border-bottom: 1px solid var(--clr-border); border-radius: 8px 8px 0 0; }
.day-slots { padding: 12px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
.slot-pill { padding: 6px 8px; border-radius: 6px; font-size: 12px; text-align: center; font-weight: 600; cursor: default; }
.slot-free { background: var(--clr-success-light); border: 1px solid var(--clr-success); color: var(--clr-success); }
.slot-booked { background: var(--clr-primary-light); border: 1px solid var(--clr-primary); color: var(--clr-primary); position: relative;}
.slot-booked:hover { box-shadow: inset 0 0 0 100px rgba(0,0,0,0.05); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const DOC_ID = <?php echo $_SESSION['user_id']; ?>;
  const esc = utils._escapeHtml;

  // Sidebar map
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('doctor-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  // Week Logic
  let currentStartStr = getMonday(new Date()).toISOString().split('T')[0];

  function getMonday(d) {
    d = new Date(d); const day = d.getDay(), diff = d.getDate() - day + (day === 0 ? -6:1);
    return new Date(d.setDate(diff));
  }
  function addDays(str, days) {
    const d = new Date(str + 'T12:00:00'); d.setDate(d.getDate() + days);
    return d.toISOString().split('T')[0];
  }
  
  document.getElementById('btn-prev-week').addEventListener('click', () => { currentStartStr = addDays(currentStartStr, -7); loadWeek(); });
  document.getElementById('btn-next-week').addEventListener('click', () => { currentStartStr = addDays(currentStartStr, 7); loadWeek(); });

  function loadWeek() {
    const grid = document.getElementById('week-grid');
    grid.innerHTML = '<div style="grid-column:span 7;text-align:center" class="p-8"><div class="spinner"></div></div>';
    
    const endStr = addDays(currentStartStr, 6);
    const df = new Intl.DateTimeFormat('en-US',{month:'short', day:'numeric'});
    document.getElementById('week-display').textContent = `${df.format(new Date(currentStartStr+'T12:00:00Z'))} - ${df.format(new Date(endStr+'T12:00:00Z'))}, ${currentStartStr.substring(0,4)}`;

    utils.apiGet(BASE + `api/doctors/schedule.php?doctor_id=${DOC_ID}&week_start=${currentStartStr}`, (err, res) => {
      if(err || !res.success) { grid.innerHTML='<div style="grid-column:span 7" class="text-danger center">Failed to load schedule.</div>'; return; }
      
      const sched = res.data.schedule;
      let html = '';
      
      const dayNames = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
      
      Object.keys(sched).forEach((dateStr, i) => {
        const slots = sched[dateStr];
        const displayDate = new Date(dateStr+'T12:00:00');
        
        let slotsHtml = slots.length === 0 ? '<p class="text-xs text-muted text-center mt-4">No slots</p>' : '';
        
        slots.forEach(s => {
          if(s.is_available === 1) {
             slotsHtml += `<div class="slot-pill slot-free" title="Available">${s.start_time_formatted}</div>`;
          } else {
             const patient = s.patient_name ? esc(s.patient_name) : 'Unknown Patient';
             slotsHtml += `<div class="slot-pill slot-booked" title="${s.status.toUpperCase()}: ${patient}">${s.start_time_formatted}<br><span style="font-size:10px;font-weight:400;opacity:0.8">${patient}</span></div>`;
          }
        });

        html += `
          <div class="day-col">
            <div class="day-head">
              <strong class="block text-sm text-primary mb-1">${dayNames[i]}</strong>
              <span class="block text-xs text-muted">${displayDate.getDate()}</span>
            </div>
            <div class="day-slots">
               ${slotsHtml}
            </div>
          </div>
        `;
      });
      grid.innerHTML = html;
    });
  }

  // Generate Slots Logic
  window.openGenerateModal = function() {
    utils.showModal(document.getElementById('generate-modal-html').innerHTML, 'Generate Availability Slots');
    
    document.getElementById('gen-form').addEventListener('submit', function(e) {
      e.preventDefault();
      const btn = document.getElementById('btn-submit-gen');
      
      const payload = {
        doctor_id: DOC_ID,
        start_date: document.getElementById('gen-from').value,
        end_date: document.getElementById('gen-to').value,
        start_hour: document.getElementById('gen-start').value,
        end_hour: document.getElementById('gen-end').value,
        duration: document.getElementById('gen-duration').value,
      };

      const brk = document.getElementById('gen-break').value;
      if(brk) {
        payload.break_start_hour = brk.split('-')[0];
        payload.break_end_hour = brk.split('-')[1];
      }

      utils.btnLoading(btn, true);
      utils.apiPost(BASE + 'api/appointments/slots/generate.php', payload, (err, res) => {
        utils.btnLoading(btn, false);
        if(err || !res.success) { utils.showAlert(res ? res.message : 'Error generating slots', 'danger'); }
        else {
          utils.closeModal();
          utils.showAlert(res.message, 'success');
          loadWeek();
        }
      });
    });
  };

  loadWeek();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
