<?php
/**
 * MediQueue — My Medical Records
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['patient']);

$pageTitle = 'My Medical Records';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
  
  <!-- Sidebar -->
  <aside class="sidebar" id="patient-sidebar">
    <div class="sidebar-header">
      <h4>Patient Menu</h4>
    </div>
    <ul class="sidebar-nav">
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/dashboard.php">
          <i class="fa-solid fa-house"></i> Dashboard
        </a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php">
          <i class="fa-solid fa-calendar-plus"></i> Book Appointment
        </a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-appointments.php">
          <i class="fa-solid fa-calendar-check"></i> My Appointments
        </a>
      </li>
      <li class="sidebar-item active">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-records.php">
          <i class="fa-solid fa-file-medical"></i> My Records
        </a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/profile.php">
          <i class="fa-solid fa-user"></i> My Profile
        </a>
      </li>
      <div class="sidebar-divider"></div>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>api/auth/logout.php" class="text-danger">
          <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
        </a>
      </li>
    </ul>
  </aside>

  <!-- Mobile Sidebar Toggle -->
  <button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle Sidebar">
    <i class="fa-solid fa-bars"></i>
  </button>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <!-- Main Content -->
  <main class="dashboard-main fade-in-up">
    
    <nav class="breadcrumb">
      <a href="<?php echo BASE_URL; ?>pages/patient/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Medical Records</span>
    </nav>

    <div class="page-header d-flex justify-content-between align-items-center mb-6">
      <div>
        <h1 style="font-size:var(--fs-2xl);margin-bottom:var(--sp-1);">My Medical Records</h1>
        <p class="text-muted" style="margin:0;font-size:var(--fs-sm)">View your consultation history and physician notes.</p>
      </div>
      <button class="btn btn-outline btn-sm" id="btn-print-all" style="display:none"><i class="fa-solid fa-print mr-2"></i>Print All Records</button>
    </div>

    <!-- Container for Records -->
    <div id="records-container" class="d-flex flex-column" style="gap:var(--sp-4);">
      <div class="text-center p-8"><div class="spinner"></div></div>
    </div>

    <!-- Empty State -->
    <div id="no-records" class="empty-state d-none bg-surface border rounded p-12 text-center mt-6">
      <i class="fa-solid fa-notes-medical" style="font-size:48px;color:var(--clr-border);margin-bottom:16px;"></i>
      <h4>No medical records yet</h4>
      <p class="text-muted text-sm mt-2 mb-4">Records will appear here automatically after your consultations.</p>
      <a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php" class="btn btn-outline">Book an Appointment</a>
    </div>

  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';

  // Mobile Sidebar
  const sidebar = document.getElementById('patient-sidebar');
  const overlay = document.getElementById('sidebar-overlay');
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    sidebar.classList.toggle('sidebar--open');
    overlay.classList.toggle('active');
  });
  overlay.addEventListener('click', () => {
    sidebar.classList.remove('sidebar--open');
    overlay.classList.remove('active');
  });

  // Load Records
  function loadRecords() {
    const cont = document.getElementById('records-container');
    const empty = document.getElementById('no-records');

    utils.apiGet(BASE + 'api/records/list.php', function(err, res) {
      if(err || !res.success) {
        cont.innerHTML = '<p class="text-danger p-4 border rounded">Failed to load medical records.</p>';
        return;
      }

      const records = res.data.records;
      cont.innerHTML = '';

      if(records.length === 0) {
        empty.classList.remove('d-none');
        return;
      }

      document.getElementById('btn-print-all').style.display = '';

      records.forEach(rec => {
        const esc = utils._escapeHtml;
        const div = document.createElement('div');
        div.className = 'card record-card';
        div.style.overflow = 'hidden';
        
        let html = `
          <!-- Collapsed Header -->
          <div class="record-header d-flex justify-content-between align-items-center bg-surface p-4" style="cursor:pointer; user-select:none; border-bottom:1px solid transparent; transition:background 0.2s">
            <div class="d-flex align-items-center gap-4">
              <div class="avatar bg-primary-light text-primary"><i class="fa-solid fa-user-doctor"></i></div>
              <div>
                <h4 class="m-0 text-md">Dr. ${esc(rec.doctor_name)}</h4>
                <p class="m-0 text-sm text-muted">${esc(rec.specialization)} &bull; ${rec.visit_date_formatted}</p>
              </div>
            </div>
            <div>
              <button class="btn btn-sm btn-outline print-record-btn mr-2" title="Print this record"><i class="fa-solid fa-print"></i></button>
              <button class="btn btn-sm btn-ghost toggle-btn"><i class="fa-solid fa-chevron-down"></i> View</button>
            </div>
          </div>
          
          <!-- Expanded Content -->
          <div class="record-body p-4 d-none">
            <div class="grid-2 gap-6">
              <div>
                <label class="form-label text-xs text-muted mb-1 text-uppercase tracking-wider">Diagnosis</label>
                <div class="bg-surface p-3 border rounded text-sm min-h-[80px]" style="min-height:80px;white-space:pre-wrap;">${esc(rec.diagnosis) || 'None'}</div>
              </div>
              <div>
                <label class="form-label text-xs text-muted mb-1 text-uppercase tracking-wider">Prescription</label>
                <div class="bg-surface p-3 border rounded text-sm min-h-[80px]" style="min-height:80px;white-space:pre-wrap;">${esc(rec.prescription) || 'None'}</div>
              </div>
            </div>
            <div class="mt-4">
              <label class="form-label text-xs text-muted mb-1 text-uppercase tracking-wider">Doctor's Notes</label>
              <div class="bg-surface p-3 border rounded text-sm min-h-[80px]" style="min-height:80px;white-space:pre-wrap;">${esc(rec.notes) || 'None'}</div>
            </div>
          </div>
        `;
        div.innerHTML = html;
        cont.appendChild(div);

        // Toggle logic
        const header = div.querySelector('.record-header');
        const body = div.querySelector('.record-body');
        const icon = div.querySelector('.toggle-btn i');
        
        header.addEventListener('click', () => {
          body.classList.toggle('d-none');
          if(body.classList.contains('d-none')) {
            icon.className = 'fa-solid fa-chevron-down';
            header.style.borderBottomColor = 'transparent';
            header.style.background = 'var(--clr-surface)';
          } else {
            icon.className = 'fa-solid fa-chevron-up';
            header.style.borderBottomColor = 'var(--clr-border)';
            header.style.background = 'var(--clr-surface-hover)';
          }
        });
      });
    });
  }

  if(!utils._escapeHtml) {
    utils._escapeHtml = function(str) {
      if(!str) return '';
      const div = document.createElement('div'); div.appendChild(document.createTextNode(str)); return div.innerHTML;
    };
  }

  loadRecords();

  // --- Print helpers ---
  function printContent(html) {
    const win = window.open('', '_blank');
    win.document.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>Medical Records – MediQueue</title>
      <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Inter',Arial,sans-serif;color:#1a3a52;padding:32px;font-size:14px;line-height:1.6}
        h1{font-family:'Inter',sans-serif;font-size:22px;margin-bottom:4px}
        .sub{color:#64748B;font-size:13px;margin-bottom:24px}
        .record{border:1px solid #E2E8F0;border-radius:8px;margin-bottom:20px;page-break-inside:avoid}
        .record-hdr{background:#F8FAFC;padding:12px 16px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between}
        .record-hdr strong{font-size:15px}
        .record-hdr span{color:#64748B;font-size:13px}
        .record-bdy{padding:16px;display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .record-bdy .full{grid-column:1/-1}
        .field label{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#94A3B8;margin-bottom:4px}
        .field div{background:#F8FAFC;border:1px solid #E2E8F0;border-radius:6px;padding:10px 12px;white-space:pre-wrap;min-height:48px}
        .footer{text-align:center;color:#94A3B8;font-size:12px;margin-top:32px;border-top:1px solid #E2E8F0;padding-top:12px}
        @media print{body{padding:16px}}
      </style></head><body>
      <h1>MediQueue – Medical Records</h1>
      <p class="sub">Printed on ${new Date().toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'})}</p>
      ${html}
      <div class="footer">This document was generated from the MediQueue patient portal.</div>
      </body></html>`);
    win.document.close();
    win.focus();
    win.print();
  }

  function buildRecordHTML(card) {
    const hdr = card.querySelector('.record-header');
    const doctor = hdr.querySelector('h4').textContent;
    const meta = hdr.querySelector('p').textContent;
    const body = card.querySelector('.record-body');
    const fields = body.querySelectorAll('.bg-surface');
    const diagnosis = fields[0] ? fields[0].textContent : 'None';
    const prescription = fields[1] ? fields[1].textContent : 'None';
    const notes = fields[2] ? fields[2].textContent : 'None';
    const esc = s => { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
    return `<div class="record">
      <div class="record-hdr"><strong>${esc(doctor)}</strong><span>${esc(meta)}</span></div>
      <div class="record-bdy">
        <div class="field"><label>Diagnosis</label><div>${esc(diagnosis)}</div></div>
        <div class="field"><label>Prescription</label><div>${esc(prescription)}</div></div>
        <div class="field full"><label>Doctor's Notes</label><div>${esc(notes)}</div></div>
      </div>
    </div>`;
  }

  // Print All
  document.getElementById('btn-print-all').addEventListener('click', function() {
    const cards = document.querySelectorAll('#records-container .record-card');
    if (!cards.length) return;
    let html = '';
    cards.forEach(c => { html += buildRecordHTML(c); });
    printContent(html);
  });

  // Per-record print (delegation)
  document.getElementById('records-container').addEventListener('click', function(e) {
    const btn = e.target.closest('.print-record-btn');
    if (!btn) return;
    e.stopPropagation();
    const card = btn.closest('.record-card');
    if (card) printContent(buildRecordHTML(card));
  });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
