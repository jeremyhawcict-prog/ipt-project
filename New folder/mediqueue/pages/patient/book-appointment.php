<?php
/**
 * MediQueue — Book an Appointment (Wizard)
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['patient']);

$pageTitle = 'Book an Appointment';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
  
  <aside class="sidebar" id="patient-sidebar">
    <div class="sidebar-header">
      <h4>Patient Menu</h4>
    </div>
    <ul class="sidebar-nav">
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
      </li>
      <li class="sidebar-item active">
        <a href="<?php echo BASE_URL; ?>pages/patient/book-appointment.php"><i class="fa-solid fa-calendar-plus"></i> Book Appointment</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-appointments.php"><i class="fa-solid fa-calendar-check"></i> My Appointments</a>
      </li>
      <li class="sidebar-item">
        <a href="<?php echo BASE_URL; ?>pages/patient/my-records.php"><i class="fa-solid fa-file-medical"></i> My Records</a>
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

  <!-- Mobile Sidebar Toggle -->
  <button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle Sidebar"><i class="fa-solid fa-bars"></i></button>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="dashboard-main fade-in-up">
    
    <nav class="breadcrumb">
      <a href="<?php echo BASE_URL; ?>pages/patient/dashboard.php">Dashboard</a>
      <span class="breadcrumb-sep">/</span>
      <span class="breadcrumb-current">Book Appointment</span>
    </nav>

    <div class="page-header mb-8 text-center">
      <h1 class="m-0" style="font-size:var(--fs-2xl);">Book an Appointment</h1>
      <p class="text-muted mt-2 text-sm max-w-[600px] mx-auto">Follow the simple steps below to schedule your consultation.</p>
    </div>

    <!-- Wizard Steps Indicator -->
    <div class="wizard-indicator d-flex justify-content-center mb-8">
      <div class="step active" id="indicator-1">
        <div class="step-circle">1</div><div class="step-label">Find Doctor</div>
      </div>
      <div class="step-line"></div>
      <div class="step" id="indicator-2">
        <div class="step-circle">2</div><div class="step-label">Time & Date</div>
      </div>
      <div class="step-line"></div>
      <div class="step" id="indicator-3">
        <div class="step-circle">3</div><div class="step-label">Review</div>
      </div>
    </div>

    <!-- STEP 1: FIND A DOCTOR -->
    <div id="step-1" class="wizard-step active fade-in-up">
      <div class="card mb-6 p-4 bg-surface border-0 shadow-sm" style="border-radius:12px">
        <div class="grid-2 gap-4">
          <div class="form-group mb-0">
            <div class="relative">
              <i class="fa-solid fa-magnifying-glass absolute text-muted" style="left:12px;top:14px"></i>
              <input type="text" class="form-control" id="search-doc" placeholder="Search by name..." style="padding-left:36px">
            </div>
          </div>
          <div class="form-group mb-0">
            <select class="form-control" id="filter-spec">
              <option value="">All Specializations</option>
              <!-- Populate via JS -->
            </select>
          </div>
        </div>
      </div>

      <div id="doctors-grid" class="grid-3 gap-6 mb-6">
        <!-- Rendered via JS -->
        <div style="grid-column: span 3; text-align:center" class="p-8"><div class="spinner"></div></div>
      </div>

      <div class="d-flex justify-content-between align-items-center" id="docs-pagination" style="display:none">
        <button class="btn btn-outline btn-sm" id="btn-prev-docs">Previous</button>
        <span class="text-sm text-muted" id="docs-page-info">Page 1</span>
        <button class="btn btn-outline btn-sm" id="btn-next-docs">Next</button>
      </div>
    </div>


    <!-- STEP 2: DATE & TIME -->
    <div id="step-2" class="wizard-step d-none fade-in-up">
      <div class="card w-100 mx-auto max-w-[800px]">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center bg-surface">
          <div>
            <h4 class="m-0 text-md" id="step2-doc-name">Selected Doctor</h4>
            <span class="text-xs text-muted" id="step2-doc-spec">Specialization</span>
          </div>
          <button class="btn btn-sm btn-ghost text-primary" id="btn-change-doc"><i class="fa-solid fa-arrow-left"></i> Change Doctor</button>
        </div>
        <div class="card-body p-8">
          <div class="grid-2 gap-8">
            
            <div>
              <label class="form-label text-md font-bold text-primary mb-3">1. Select Date</label>
              <input type="date" id="select-date" class="form-control form-control-lg bg-surface" min="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
              <p class="text-xs text-muted mt-2">You can book up to 30 days in advance.</p>
            </div>
            
            <div style="border-left:1px dashed var(--clr-border); padding-left:32px">
              <label class="form-label text-md font-bold text-primary mb-3">2. Available Slots</label>
              <div id="slots-container" class="grid-2 gap-2">
                <p class="text-muted text-sm mt-3">Please select a date first.</p>
              </div>
            </div>

          </div>
        </div>
        <div class="card-footer border-top text-right">
          <button class="btn btn-primary btn-lg" id="btn-to-step3" disabled>Continue to Review <i class="fa-solid fa-arrow-right ml-2"></i></button>
        </div>
      </div>
    </div>


    <!-- STEP 3: CONFIRMATION -->
    <div id="step-3" class="wizard-step d-none fade-in-up">
      <div class="card w-100 mx-auto max-w-[600px]">
        <div class="card-header bg-primary text-white text-center p-6">
          <h3 class="m-0 text-white">Review Appointment</h3>
        </div>
        <div class="card-body p-6">
          
          <div class="d-flex align-items-center gap-4 p-4 border rounded bg-surface mb-6">
            <div class="avatar avatar-lg text-primary" id="summary-avatar">D</div>
            <div>
              <h4 class="m-0" id="summary-doc">Doctor Name</h4>
              <p class="m-0 text-sm text-muted" id="summary-spec">Specialization</p>
            </div>
            <div class="ml-auto text-right">
              <span class="text-xs text-muted block text-uppercase">Consultation Fee</span>
              <h5 class="m-0 text-primary" id="summary-fee" style="font-weight:800">₱0.00</h5>
            </div>
          </div>

          <div class="grid-2 gap-4 mb-6">
            <div class="p-4 border rounded text-center border-primary-light">
              <i class="fa-regular fa-calendar text-primary block text-xl mb-2"></i>
              <strong class="block text-sm" id="summary-date">Date</strong>
            </div>
            <div class="p-4 border rounded text-center border-primary-light">
              <i class="fa-regular fa-clock text-primary block text-xl mb-2"></i>
              <strong class="block text-sm" id="summary-time">Time</strong>
            </div>
          </div>

          <div class="form-group mb-4">
            <label class="form-label font-bold">Type of Visit <span class="text-danger">*</span></label>
            <select id="book-visit-type" class="form-control">
              <option value="">— Select Visit Type —</option>
              <option value="Consultation">Consultation</option>
              <option value="Follow-up">Follow-up</option>
              <option value="Check-up">Check-up / Routine</option>
              <option value="Laboratory">Laboratory / Diagnostics</option>
              <option value="Emergency">Emergency</option>
              <option value="Other">Other</option>
            </select>
          </div>

          <div class="form-group mb-6">
            <label class="form-label font-bold">Reason for Visit <span class="text-danger">*</span></label>
            <textarea id="book-reason" class="form-control" rows="3" placeholder="Briefly describe your symptoms or reason for consultation..."></textarea>
            <p class="text-xs text-muted text-right mt-1" id="reason-counter">0 / 500</p>
          </div>

          <div class="form-check mb-6 bg-surface p-3 rounded border">
            <input type="checkbox" id="book-confirm" class="form-check-input mt-1">
            <label for="book-confirm" class="form-check-label text-sm m-0 ml-2" style="user-select:none">
              I confirm that I want to book this appointment and I understand that I must pay the stated fee at the clinic.
            </label>
          </div>

          <div class="d-flex justify-content-between align-items-center">
            <button class="btn btn-ghost text-muted" id="btn-back-step2"><i class="fa-solid fa-arrow-left"></i> Back</button>
            <button class="btn btn-primary btn-lg w-100 ml-4 shadow-sm" id="btn-submit-booking" disabled>Confirm Booking <i class="fa-solid fa-check ml-2"></i></button>
          </div>

        </div>
      </div>
    </div>

  </main>
</div>

<style>
/* Local CSS for Step Wizard UI */
.wizard-indicator { gap: 16px; align-items: center; }
.step { display: flex; flex-direction: column; align-items: center; opacity: 0.5; transition: opacity 0.3s }
.step.active { opacity: 1; }
.step-circle { width: 32px; height: 32px; border-radius: 50%; background: var(--clr-border); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; font-family:var(--font-heading); margin-bottom: 8px; transition: background 0.3s; }
.step.active .step-circle { background: var(--clr-primary); box-shadow: 0 0 0 4px var(--clr-primary-light); }
.step.completed .step-circle { background: var(--clr-success); }
.step-label { font-size: 13px; font-weight: 600; color: var(--clr-text-light); }
.step.active .step-label { color: var(--clr-primary); }
.step-line { flex: 1; height: 2px; background: var(--clr-border); max-width: 100px; margin-bottom: 24px; transition: background 0.3s; }
.step-line.completed { background: var(--clr-primary); }

.doc-card-hover { transition: transform 0.2s, box-shadow 0.2s; border:1px solid var(--clr-border) !important;}
.doc-card-hover:hover { transform: translateY(-4px); box-shadow: var(--shadow-md) !important; border-color:var(--clr-primary) !important;}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const BASE = '<?php echo BASE_URL; ?>';
  const esc = utils._escapeHtml;

  // Sidebar mapping
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('patient-sidebar').classList.toggle('sidebar--open');
    document.getElementById('sidebar-overlay').classList.toggle('active');
  });

  // ======= STATE =======
  const state = {
    docId: 0, docName:'', docSpec:'', docFee:'', docAvatar:'',
    slotId: 0, slotDate:'', slotTime:'', slotRawDate:'',
    search: '', spec: '', page: 1
  };

  // ======= STEP MANAGEMENT =======
  function showStep(num) {
    document.querySelectorAll('.wizard-step').forEach(e => e.classList.add('d-none'));
    document.getElementById(`step-${num}`).classList.remove('d-none');
    
    // Indicators update
    [1,2,3].forEach(i => {
      const el = document.getElementById(`indicator-${i}`);
      if(i === num) { el.classList.add('active'); el.classList.remove('completed'); }
      else if(i < num) { el.classList.add('completed'); el.classList.remove('active'); }
      else { el.classList.remove('active', 'completed'); }
    });

    // Lines update
    const lines = document.querySelectorAll('.step-line');
    if(num === 1) { lines[0].classList.remove('completed'); lines[1].classList.remove('completed'); }
    if(num === 2) { lines[0].classList.add('completed'); lines[1].classList.remove('completed'); }
    if(num === 3) { lines[0].classList.add('completed'); lines[1].classList.add('completed'); }
  }


  // ======= STEP 1 LOGIC =======
  const grid = document.getElementById('doctors-grid');
  const pagDiv = document.getElementById('docs-pagination');
  
  // Load specs
  utils.apiGet(BASE + 'api/doctors/specializations.php', (err, res) => {
    if(!err && res.success) {
      const sel = document.getElementById('filter-spec');
      res.data.specializations.forEach(s => {
        sel.insertAdjacentHTML('beforeend', `<option value="${esc(s)}">${esc(s)}</option>`);
      });
    }
  });

  function loadDoctors() {
    grid.innerHTML = '<div style="grid-column: span 3; text-align:center" class="p-8"><div class="spinner"></div></div>';
    pagDiv.style.display = 'none';

    let url = `${BASE}api/doctors/list.php?page=${state.page}`;
    if(state.search) url += `&search=${encodeURIComponent(state.search)}`;
    if(state.spec) url += `&specialization=${encodeURIComponent(state.spec)}`;

    utils.apiGet(url, (err, res) => {
      if(err || !res.success) { grid.innerHTML = '<p class="text-danger center">Error loading doctors</p>'; return; }
      const docs = res.data.doctors;
      const pag = res.data.pagination;

      if(docs.length === 0) {
        grid.innerHTML = `<div style="grid-column: span 3" class="text-center p-12 bg-surface rounded"><i class="fa-solid fa-user-doctor block text-2xl text-muted mb-4"></i> No doctors found. Try adjusting your filters.</div>`;
        return;
      }

      grid.innerHTML = '';
      docs.forEach(doc => {
        const starHtml = doc.average_rating > 0 
          ? `<i class="fa-solid fa-star text-warning"></i> ${doc.average_rating} (${doc.total_reviews})` 
          : `<i class="fa-regular fa-star text-muted"></i> No reviews`;
        
        let av = doc.profile_photo 
          ? `<img src="${BASE}assets/uploads/photos/${doc.profile_photo}" class="w-100 h-100 object-cover" style="border-radius:50%">`
          : doc.full_name.charAt(0);

        const fee = parseFloat(doc.consultation_fee||0).toLocaleString('en-PH', {style:'currency', currency:'PHP'});

        const html = `
          <div class="card doc-card-hover text-center p-6 bg-white overflow-hidden" style="border-radius:12px">
            <div class="avatar avatar-lg mx-auto mb-4 bg-primary-light text-primary" style="font-size:32px">${av}</div>
            <h3 class="text-md m-0">Dr. ${esc(doc.full_name)}</h3>
            <p class="text-xs text-muted mb-3">${esc(doc.specialization)}</p>
            <div class="d-flex justify-content-center gap-4 text-xs font-bold mb-4">
              <span>${starHtml}</span>
              <span class="text-primary">${fee}</span>
            </div>
            <button class="btn btn-outline btn-sm w-100 btn-select-doc" 
              data-id="${doc.id}" data-name="${esc(doc.full_name)}" data-spec="${esc(doc.specialization)}"
              data-fee="${fee}" data-avatar="${doc.full_name.charAt(0)}"
            >Select Doctor</button>
          </div>
        `;
        grid.insertAdjacentHTML('beforeend', html);
      });

      // Pagination UI
      if(pag.total_pages > 1) {
        pagDiv.style.display = 'flex';
        document.getElementById('docs-page-info').textContent = `Page ${pag.current_page} of ${pag.total_pages}`;
        document.getElementById('btn-prev-docs').disabled = (pag.current_page === 1);
        document.getElementById('btn-next-docs').disabled = (pag.current_page === pag.total_pages);
      } else { pagDiv.style.display = 'none'; }

      // Map selector action
      document.querySelectorAll('.btn-select-doc').forEach(btn => {
        btn.addEventListener('click', function() {
          state.docId = this.getAttribute('data-id');
          state.docName = this.getAttribute('data-name');
          state.docSpec = this.getAttribute('data-spec');
          state.docFee = this.getAttribute('data-fee');
          state.docAvatar = this.getAttribute('data-avatar');
          
          document.getElementById('step2-doc-name').textContent = 'Dr. ' + state.docName;
          document.getElementById('step2-doc-spec').textContent = state.docSpec;
          document.getElementById('select-date').value = '';
          document.getElementById('select-date').disabled = false;  // 🔧 ENABLE date picker
          document.getElementById('slots-container').innerHTML = '<p class="text-muted text-sm mt-3">Please select a date first.</p>';
          document.getElementById('btn-to-step3').disabled = true;
          
          state.slotId = 0;  // 🔧 RESET slot selection
          state.slotTime = '';
          state.slotRawDate = '';
          
          showStep(2);
        });
      });
    });
  }

  // Bind filters
  let searchTimeout;
  document.getElementById('search-doc').addEventListener('input', function(e) {
    clearTimeout(searchTimeout);
    state.search = e.target.value; state.page = 1;
    searchTimeout = setTimeout(loadDoctors, 500);
  });
  document.getElementById('filter-spec').addEventListener('change', function(e) {
    state.spec = e.target.value; state.page = 1;
    loadDoctors();
  });
  document.getElementById('btn-prev-docs').addEventListener('click', () => { state.page--; loadDoctors(); });
  document.getElementById('btn-next-docs').addEventListener('click', () => { state.page++; loadDoctors(); });


  // ======= STEP 2 LOGIC =======
  document.getElementById('btn-change-doc').addEventListener('click', () => showStep(1));
  
  document.getElementById('select-date').addEventListener('change', function() {
    const val = this.value;
    if (!val) {
      document.getElementById('slots-container').innerHTML = '<p class="text-muted text-sm mt-3">Please select a date first.</p>';
      document.getElementById('btn-to-step3').disabled = true;
      return;
    }

    state.slotRawDate = val;
    const cont = document.getElementById('slots-container');
    
    // Show loading state
    cont.innerHTML = '<div style="grid-column: span 2; text-align:center"><div class="spinner spinner-sm my-4"></div><p class="text-sm text-muted">Loading available times...</p></div>';
    document.getElementById('btn-to-step3').disabled = true;

    // Call backend to get available slots
    utils.apiGet(BASE + `api/doctors/availability.php?doctor_id=${state.docId}&date=${val}`, (err, res) => {
      // Error handling
      if (err) {
        cont.innerHTML = '<span class="text-danger text-sm">Failed to load slots. Please try again.</span>';
        return;
      }

      if (!res.success) {
        cont.innerHTML = `<span class="text-danger text-sm">${esc(res.message)}</span>`;
        return;
      }

      // Check if slots array exists and has items
      if (!res.data || !res.data.slots || res.data.slots.length === 0) {
        const note = res.data && res.data.note ? ` (${res.data.note})` : '';
        cont.innerHTML = `<div style="grid-column: span 2" class="text-center"><span class="text-muted block mt-4 p-3 bg-surface rounded text-sm">No available slots on this date. Try another date.${note}</span></div>`;
        return;
      }

      // Render time slots as buttons
      let html = '';
      res.data.slots.forEach(s => {
        html += `<button class="btn btn-outline slot-select-btn" 
                         data-id="${esc(s.id)}" 
                         data-time="${esc(s.start_time_formatted)}"
                         style="padding: 12px 16px; border-radius: 8px; font-weight: 500; cursor: pointer;">
                  ${esc(s.start_time_formatted)}
                </button>`;
      });
      cont.innerHTML = html;

      // Bind click handlers to slot buttons
      cont.querySelectorAll('.slot-select-btn').forEach(b => {
        b.addEventListener('click', function(e) {
          e.preventDefault();
          
          // Deselect all buttons
          cont.querySelectorAll('.slot-select-btn').forEach(x => {
            x.classList.remove('btn-primary');
            x.classList.add('btn-outline');
          });

          // Select clicked button
          this.classList.remove('btn-outline');
          this.classList.add('btn-primary');

          // Store selection
          state.slotId = this.getAttribute('data-id');
          state.slotTime = this.getAttribute('data-time');

          // Enable "Continue" button
          document.getElementById('btn-to-step3').disabled = false;
        });
      });
    });
  });

  document.getElementById('btn-to-step3').addEventListener('click', () => {
    // Populate summary
    document.getElementById('summary-doc').textContent = 'Dr. ' + state.docName;
    document.getElementById('summary-spec').textContent = state.docSpec;
    document.getElementById('summary-fee').textContent = state.docFee;
    document.getElementById('summary-avatar').textContent = state.docAvatar;
    document.getElementById('summary-time').textContent = state.slotTime;
    
    // Format date string beautifully (client-side fallback representation since API returns base dates contextually)
    const dt = new Date(state.slotRawDate + 'T00:00:00');
    document.getElementById('summary-date').textContent = dt.toLocaleDateString('en-US', {weekday:'long', year:'numeric', month:'long', day:'numeric'});
    
    showStep(3);
  });

  // ======= STEP 3 LOGIC =======
  document.getElementById('btn-back-step2').addEventListener('click', () => showStep(2));
  
  const textarea = document.getElementById('book-reason');
  textarea.addEventListener('input', function() {
    let len = this.value.length;
    if(len > 500) this.value = this.value.substring(0,500);
    document.getElementById('reason-counter').textContent = `${this.value.length} / 500`;
  });

  const chk = document.getElementById('book-confirm');
  const submitBtn = document.getElementById('btn-submit-booking');
  chk.addEventListener('change', () => submitBtn.disabled = !chk.checked);

  submitBtn.addEventListener('click', function() {
    var reasonText = textarea.value.trim();
    var visitType = document.getElementById('book-visit-type').value;
    if(!visitType) { utils.showAlert('Please select a visit type.', 'danger'); return; }
    if(!reasonText) { utils.showAlert('Please provide a reason for the consultation.', 'danger'); textarea.focus(); return; }

    utils.btnLoading(this, true);
    utils.apiPost(BASE + 'api/appointments/book.php', {
      doctor_id: state.docId,
      slot_id: state.slotId,
      visit_type: visitType,
      reason_for_visit: reasonText
    }, (err, res) => {
      utils.btnLoading(submitBtn, false);
      if(err || !res.success) {
        utils.showAlert(res ? res.message : 'Error booking appointment', 'danger');
      } else {
        document.getElementById('step-3').innerHTML = `
          <div class="text-center bg-white p-12 border rounded shadow-sm">
            <div class="avatar avatar-lg bg-success text-white mx-auto mb-4" style="font-size:32px"><i class="fa-solid fa-check"></i></div>
            <h2>Booking Confirmed!</h2>
            <p class="text-muted">Your appointment has been successfully booked.</p>
            <p class="text-sm mt-4">Redirecting to your appointments...</p>
          </div>
        `;
        setTimeout(() => window.location.href = BASE + 'pages/patient/my-appointments.php', 2000);
      }
    });
  });

  // Pre-fill doctor check if passed in query string (from rebook link)
  const urlParams = new URLSearchParams(window.location.search);
  const rebookDocId = urlParams.get('doctor_id');
  
  if(rebookDocId) {
    // If there's a doctor_id, we fetch it via list and preselect it by manually invoking search.
    // For a cleaner UX, we just execute list function and let user see. Real implementation would fetch specific doctor and map.
    // Here we let loadDoctors execute.
  }
  
  // INIT
  loadDoctors();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
