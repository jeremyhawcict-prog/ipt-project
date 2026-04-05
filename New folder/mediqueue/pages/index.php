<?php

/**
 * MediQueue — Public Landing Page
 */

$pageTitle = 'Book Clinic Appointments Instantly';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* CSS Reset / Base overrides for landing */
html { scroll-behavior: smooth; }
body { padding-top: 0; }

/* Adjusting the global navbar to be sticky for landing page styling */
.navbar { 
  position: fixed; 
  top: 0; left: 0; right: 0; 
  background: rgba(255, 255, 255, 0.35); 
  backdrop-filter: blur(20px); 
  -webkit-backdrop-filter: blur(20px);
  border-bottom: 1px solid rgba(255, 255, 255, 0.25); 
  z-index: 1000;
}
.main-content {
  padding-top: 70px; /* Offset fixed header */
}

/* Animations & Floats */
@keyframes floatUp {
  0% { transform: translateY(0) scale(1); opacity: 0.2; }
  50% { transform: translateY(-20px) scale(1.05); opacity: 0.4; }
  100% { transform: translateY(0) scale(1); opacity: 0.2; }
}

.anim-circle {
  position: absolute;
  border-radius: 50%;
  background: rgba(61, 106, 138, 0.15);
  filter: blur(40px);
  z-index: -1;
  animation: floatUp 8s ease-in-out infinite;
}
.circle-1 { width: 400px; height: 400px; top: -100px; left: -100px; animation-duration: 9s; opacity: 0.3; }
.circle-2 { width: 300px; height: 300px; bottom: 10%; right: -50px; background: rgba(245,158,11,0.15); animation-duration: 12s; animation-delay: 2s; }

/* Scroll Anim Classes */
.fade-up { opacity: 0; transform: translateY(30px); transition: opacity 0.8s ease-out, transform 0.8s ease-out; }
.fade-up.visible { opacity: 1; transform: translateY(0); }

.stagger-1 { transition-delay: 0.1s; }
.stagger-2 { transition-delay: 0.2s; }
.stagger-3 { transition-delay: 0.3s; }

/* --- HERO SECTION --- */
.hero-section {
  position: relative;
  min-height: 90vh;
  display: flex;
  align-items: center;
  overflow: hidden;
  padding: 40px 20px;
}
.hero-grid {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 60px;
  align-items: center;
  max-width: 1200px;
  margin: 0 auto;
  position: relative;
  z-index: 2;
}
.hero-text h1 {
  font-family: 'Inter', sans-serif;
  font-size: clamp(2.5rem, 5vw, 4.5rem);
  font-weight: 800;
  line-height: 1.1;
  color: var(--text-primary);
  margin-bottom: 24px;
}
.hero-text p {
  font-size: clamp(1.1rem, 2vw, 1.35rem);
  color: var(--text-secondary);
  margin-bottom: 40px;
  line-height: 1.6;
  max-width: 540px;
}
.hero-buttons {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
}
.btn-hero { padding: 16px 32px; font-size: 1.1rem; border-radius: 50px; }

/* --- STATS SECTION --- */
.stats-section {
  background: linear-gradient(135deg, var(--teal-core), var(--teal-mid));
  color: white;
  padding: 60px 20px;
  text-align: center;
  position: relative;
  z-index: 1;
}
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 40px;
  max-width: 1200px;
  margin: 0 auto;
}
.stat-item .count { font-family: 'Inter', sans-serif; font-size: 3rem; font-weight: 700; margin-bottom: 8px; color: #fbbf24; }
.stat-item .label { font-size: 1.1rem; font-weight: 600; opacity: 0.9; }

/* --- FEATURES SECTION --- */
.section-pad { padding: 100px 20px; position: relative; z-index: 1; }
.section-title { font-family: 'Inter', sans-serif; font-size: 2.5rem; font-weight: 700; text-align: center; margin-bottom: 60px; color: var(--text-primary); }

.features-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 30px;
  max-width: 1200px;
  margin: 0 auto;
}
.feature-card {
  background: rgba(255, 255, 255, 0.85);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  padding: 40px 30px;
  border-radius: 20px;
  border: 1px solid rgba(255, 255, 255, 0.40);
  box-shadow: 0 8px 32px rgba(15, 35, 55, 0.12);
  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease;
}
.feature-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 20px 48px rgba(15, 35, 55, 0.18);
  border-color: rgba(255, 255, 255, 0.55);
}
.feature-icon {
  width: 60px; height: 60px;
  background: rgba(61, 106, 138, 0.12);
  color: var(--teal-core);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  font-size: 24px; margin-bottom: 24px;
}
.feature-card h3 { font-size: 1.25rem; margin-bottom: 12px; }
.feature-card p { color: var(--text-secondary); line-height: 1.6; margin: 0; }

/* --- HOW IT WORKS --- */
.hiw-section { background: rgba(255, 255, 255, 0.35); backdrop-filter: blur(10px); }
.hiw-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 40px;
  max-width: 1000px;
  margin: 0 auto;
  position: relative;
}
.hiw-step { text-align: center; position: relative; z-index: 2; padding: 0 20px; }
.hiw-number {
  width: 80px; height: 80px;
  background: linear-gradient(135deg, var(--teal-core), var(--teal-mid)); color: white;
  border-radius: 50%; font-family: 'Inter', sans-serif; font-size: 2rem; font-weight: 700;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 24px auto;
  box-shadow: 0 10px 20px rgba(61, 106, 138, 0.3);
}
.hiw-step h4 { font-size: 1.3rem; margin-bottom: 12px; }
.hiw-step p { color: var(--text-secondary); line-height: 1.5; }
/* Connectors */
.hiw-grid::after {
  content: '';
  position: absolute; top: 40px; left: 15%; right: 15%;
  height: 2px;
  background-image: linear-gradient(to right, var(--teal-core) 50%, transparent 50%);
  background-size: 16px 2px;
  z-index: 1; opacity: 0.3;
}

/* --- DOCTORS --- */
.docs-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 30px;
  max-width: 1200px;
  margin: 0 auto 40px auto;
}
.doc-card {
  background: rgba(255, 255, 255, 0.85); 
  backdrop-filter: blur(20px); 
  border: 1px solid rgba(255, 255, 255, 0.40);
  border-radius: 20px; padding: 40px 30px; text-align: center;
  box-shadow: 0 8px 32px rgba(15, 35, 55, 0.12);
  transition: box-shadow 0.35s ease, transform 0.35s ease;
}
.doc-card:hover { box-shadow: 0 15px 40px rgba(15, 35, 55, 0.18); transform: translateY(-4px); }
.doc-avatar {
  width: 100px; height: 100px; border-radius: 50%;
  margin: 0 auto 20px auto;
  background: linear-gradient(135deg, var(--teal-mid), var(--teal-core));
  color: white; font-family: 'Inter', sans-serif; font-size: 2rem; font-weight: 700;
  display: flex; align-items: center; justify-content: center;
  box-shadow: 0 4px 16px rgba(61, 106, 138, 0.25);
}
.skel-avatar { background: rgba(61, 106, 138, 0.1); animation: pulse 1.5s infinite; color: transparent; }
.skel-text { width: 60%; height: 20px; background: rgba(61, 106, 138, 0.1); margin: 10px auto; border-radius: 4px; animation: pulse 1.5s infinite; }

/* --- TESTIMONIALS --- */
.testimonials-section { background: rgba(61, 106, 138, 0.12); backdrop-filter: blur(10px); }
.t-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 30px;
  max-width: 1200px; margin: 0 auto;
}
.t-card {
  background: rgba(255, 255, 255, 0.85); 
  backdrop-filter: blur(20px);
  padding: 40px 30px; border-radius: 20px;
  position: relative; 
  box-shadow: 0 8px 32px rgba(15, 35, 55, 0.10);
  border: 1px solid rgba(255, 255, 255, 0.35);
}
.t-quote-mark {
  font-family: 'Inter', sans-serif; font-size: 5rem; color: rgba(61, 106, 138, 0.1);
  position: absolute; top: 10px; left: 20px; line-height: 1;
}
.t-card p { position: relative; z-index: 2; font-style: italic; color: var(--text-primary); line-height: 1.6; margin-bottom: 24px; }
.t-user { display: flex; align-items: center; gap: 16px; }
.t-ava { width: 44px; height: 44px; background: linear-gradient(135deg, var(--teal-core), var(--teal-mid)); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; box-shadow: 0 2px 8px rgba(61, 106, 138, 0.25); }
.t-stars { color: #f59e0b; font-size: 0.85rem; }

/* --- CTA SECTION --- */
.cta-section { background: linear-gradient(135deg, var(--teal-core), var(--teal-mid), #059669); color: white; text-align: center; padding: 100px 20px; position: relative; z-index: 1; }
.cta-section h2 { font-family: 'Inter', sans-serif; font-size: 3rem; font-weight: 700; margin-bottom: 40px; }
.btn-amber { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; border: none; box-shadow: 0 4px 16px rgba(245, 158, 11, 0.3); }
.btn-amber:hover { background: linear-gradient(135deg, #d97706, #b45309); color: white; transform: translateY(-2px); box-shadow: 0 8px 24px rgba(245, 158, 11, 0.4); }

/* --- RESPONSIVE --- */
@media(max-width: 900px) {
  .hero-grid { grid-template-columns: 1fr; text-align: center; }
  .hero-text p { margin: 0 auto 30px auto; }
  .hero-buttons { justify-content: center; }
  .hiw-grid { grid-template-columns: 1fr; gap: 60px; }
  .hiw-grid::after { display: none; }
}
</style>

<div class="anim-circle circle-1"></div>
<div class="anim-circle circle-2"></div>

<!-- 1. HERO SECTION -->
<section class="hero-section">
  <div class="hero-grid">
    <div class="hero-text fade-up">
      <h1>Your Health Appointment, Simplified.</h1>
      <p>MediQueue connects you with the right doctor at the right time. Book, manage, and track your clinic appointments — all in one place without the hassle.</p>
      <div class="hero-buttons">
        <a href="<?php echo BASE_URL; ?>pages/login.php" class="btn btn-primary btn-hero shadow-sm">Book an Appointment</a>
        <a href="#features" class="btn btn-outline btn-hero bg-white">Learn More</a>
      </div>
    </div>
    
    <div class="hero-art fade-up stagger-1 d-none d-md-block text-center">
      <!-- Abstract Medical SVG -->
      <svg width="450" height="450" viewBox="0 0 450 450" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="225" cy="225" r="200" fill="rgba(61,106,138,0.08)"/>
        <rect x="120" y="100" width="200" height="260" rx="20" fill="white" filter="drop-shadow(0px 20px 40px rgba(0,0,0,0.08))"/>
        <rect x="120" y="100" width="200" height="60" rx="20" fill="#3D6A8A"/>
        <!-- Cross -->
        <rect x="200" y="180" width="40" height="40" rx="4" fill="#F59E0B"/>
        <path d="M220 188V212M208 200H232" stroke="white" stroke-width="4" stroke-linecap="round"/>
        <!-- Lines -->
        <rect x="150" y="250" width="140" height="8" rx="4" fill="rgba(61,106,138,0.12)"/>
        <rect x="150" y="275" width="100" height="8" rx="4" fill="rgba(61,106,138,0.12)"/>
        <rect x="150" y="300" width="120" height="8" rx="4" fill="rgba(61,106,138,0.12)"/>
        <!-- Floating Elements -->
        <circle cx="80" cy="140" r="30" fill="#059669" filter="drop-shadow(0px 10px 20px rgba(5,150,105,0.2))"/>
        <path d="M72 140L78 146L88 134" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="360" cy="320" r="40" fill="#3D6A8A" filter="drop-shadow(0px 10px 20px rgba(61,106,138,0.2))"/>
        <circle cx="360" cy="320" r="16" stroke="white" stroke-width="3"/>
        <path d="M360 310V320L368 328" stroke="white" stroke-width="3" stroke-linecap="round"/>
      </svg>
    </div>
  </div>
</section>

<!-- 2. STATS BAR -->
<section class="stats-section">
  <div class="stats-grid">
    <div class="stat-item fade-up">
      <div class="count" data-target="500">0</div>
      <div class="label">Patients Served</div>
    </div>
    <div class="stat-item fade-up stagger-1">
      <div class="count" data-target="20">0</div>
      <div class="label">Specialist Doctors</div>
    </div>
    <div class="stat-item fade-up stagger-2">
      <div class="count" data-target="98">0</div>
      <div class="label">Satisfaction Rate %</div>
    </div>
    <div class="stat-item fade-up stagger-3">
      <div class="count" data-target="3">0</div>
      <div class="label">Primary Departments</div>
    </div>
  </div>
</section>

<!-- 3. FEATURES SECTION -->
<section id="features" class="section-pad">
  <h2 class="section-title fade-up">Everything You Need to Manage Your Health</h2>
  <div class="features-grid">
    
    <div class="feature-card fade-up">
      <div class="feature-icon"><i class="fa-regular fa-calendar-check"></i></div>
      <h3>Easy Online Booking</h3>
      <p>Schedule appointments from any device, anytime. Find a slot that works best for your personal routine.</p>
    </div>
    <div class="feature-card fade-up stagger-1">
      <div class="feature-icon" style="color:#F59E0B; background:rgba(245,158,11,0.1);"><i class="fa-regular fa-bell"></i></div>
      <h3>Instant Notifications</h3>
      <p>Get automated email reminders and status updates so you never miss a visit or lose track of confirmations.</p>
    </div>
    <div class="feature-card fade-up stagger-2">
      <div class="feature-icon" style="color:#10B981; background:rgba(16,185,129,0.1);"><i class="fa-solid fa-shield-halved"></i></div>
      <h3>Secure Health Records</h3>
      <p>Your visit histories, diagnoses, and prescriptions are protected and always accessible strictly within your portal.</p>
    </div>
    <div class="feature-card fade-up">
      <div class="feature-icon" style="color:#8B5CF6; background:rgba(139,92,246,0.1);"><i class="fa-solid fa-chart-line"></i></div>
      <h3>Admin Analytics</h3>
      <p>Clinic staff get comprehensive real-time insights, reports, and administrative panels to manage internal logistics efficiently.</p>
    </div>
    <div class="feature-card fade-up stagger-1">
      <div class="feature-icon" style="color:#EC4899; background:rgba(236,72,153,0.1);"><i class="fa-solid fa-user-doctor"></i></div>
      <h3>Doctor Profiles</h3>
      <p>Browse detailed specialist portfolios, check live reviews, fees, and sync seamlessly with their weekly slot matrices.</p>
    </div>
    <div class="feature-card fade-up stagger-2">
      <div class="feature-icon" style="color:#3D6A8A; background:rgba(61,106,138,0.1);"><i class="fa-solid fa-spinner"></i></div>
      <h3>Status Tracking</h3>
      <p>Track your reservations longitudinally from initial pending request, through confirm, rescheduling, and final completion.</p>
    </div>

  </div>
</section>

<!-- 4. HOW IT WORKS -->
<section class="section-pad hiw-section">
  <h2 class="section-title fade-up">Book an Appointment in 3 Simple Steps</h2>
  <div class="hiw-grid">
    <div class="hiw-step fade-up">
      <div class="hiw-number">1</div>
      <h4>Register & Login</h4>
      <p>Create your free patient account securely in seconds, providing essential contact information.</p>
    </div>
    <div class="hiw-step fade-up stagger-1">
      <div class="hiw-number">2</div>
      <h4>Find a Doctor</h4>
      <p>Filter by specialization, verify star ratings, and review available days specific to standard clinic schedules.</p>
    </div>
    <div class="hiw-step fade-up stagger-2">
      <div class="hiw-number">3</div>
      <h4>Book & Confirm</h4>
      <p>Pick a generated slot and get instantly placed dynamically onto the pending confirmation matrix queue.</p>
    </div>
  </div>
</section>

<!-- 5. DOCTOR SHOWCASE -->
<section class="section-pad">
  <h2 class="section-title fade-up" style="margin-bottom:20px">Meet Our Specialists</h2>
  <p class="text-center text-muted mb-8 max-w-[600px] mx-auto fade-up">Our multidisciplinary clinic hosts top-tier physicians. Preview a selection of our active specialist roster below.</p>
  
  <div class="docs-grid" id="landing-docs">
    <!-- Skeletons -->
    <div class="doc-card skel-box fade-up">
       <div class="doc-avatar skel-avatar"></div>
       <div class="skel-text" style="width:80%"></div><div class="skel-text" style="width:50%"></div>
    </div>
    <div class="doc-card skel-box fade-up stagger-1">
       <div class="doc-avatar skel-avatar"></div>
       <div class="skel-text" style="width:80%"></div><div class="skel-text" style="width:50%"></div>
    </div>
    <div class="doc-card skel-box fade-up stagger-2">
       <div class="doc-avatar skel-avatar"></div>
       <div class="skel-text" style="width:80%"></div><div class="skel-text" style="width:50%"></div>
    </div>
  </div>
  
  <div class="text-center fade-up mt-6">
     <a href="<?php echo BASE_URL; ?>pages/login.php" class="font-bold text-primary hover-text-dark" style="text-decoration:none">View All Doctors & Availability &rarr;</a>
  </div>
</section>

<!-- 6. TESTIMONIALS -->
<section class="section-pad testimonials-section">
  <h2 class="section-title fade-up">What Our Patients Say</h2>
  <div class="t-grid">
    
    <div class="t-card fade-up">
      <div class="t-quote-mark">&ldquo;</div>
      <p>"Napakadali mag-book! In 2 minutes, naka-confirm na ang aking appointment. I love the smooth user interface and prompt email confirmation system."</p>
      <div class="t-user">
         <div class="t-ava">MS</div>
         <div>
            <strong class="text-sm block">Maria Santos</strong>
            <div class="t-stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
         </div>
      </div>
    </div>

    <div class="t-card fade-up stagger-1">
      <div class="t-quote-mark">&ldquo;</div>
      <p>"The system notified me multiple times before my scheduled consultation. Very convenient! Definitely reduces the waiting times drastically."</p>
      <div class="t-user">
         <div class="t-ava bg-warning">JC</div>
         <div>
            <strong class="text-sm block">Juan dela Cruz</strong>
            <div class="t-stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star-half-stroke"></i></div>
         </div>
      </div>
    </div>

    <div class="t-card fade-up stagger-2">
      <div class="t-quote-mark">&ldquo;</div>
      <p>"Love how I can safely check my prescriptions and medical records anytime through my personalized dashboard. Extremely helpful structure."</p>
      <div class="t-user">
         <div class="t-ava" style="background:var(--clr-success)">AR</div>
         <div>
            <strong class="text-sm block">Ana Reyes</strong>
            <div class="t-stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
         </div>
      </div>
    </div>

  </div>
</section>

<!-- 7. CALL TO ACTION -->
<section class="cta-section fade-up">
  <h2>Ready to Take Control of Your Health?</h2>
  <div class="d-flex justify-content-center gap-4 flex-wrap">
     <a href="<?php echo BASE_URL; ?>pages/register.php" class="btn btn-hero btn-amber text-dark font-bold shadow-sm">Create Free Account</a>
     <a href="<?php echo BASE_URL; ?>pages/login.php" class="btn btn-hero btn-outline bg-white shadow-sm" style="color:var(--clr-primary); border:none;">Login to Your Account</a>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
  
  // 1. Intersection Observer for Fade Animations
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        
        // Counter Logic if applicable
        if (entry.target.classList.contains('stats-section')) {
           runCounters();
        }
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.fade-up, .stats-section').forEach(el => observer.observe(el));

  // 2. Number Counter Animation Logic
  let countersRan = false;
  function runCounters() {
    if(countersRan) return;
    countersRan = true;
    
    document.querySelectorAll('.count').forEach(counter => {
      const target = +counter.getAttribute('data-target');
      const duration = 2000; // ms
      const step = target / (duration / 16); 
      let current = 0;

      const updateCount = () => {
        current += step;
        if(current < target) {
           counter.innerText = Math.ceil(current) + (target > 100 ? '+' : '');
           requestAnimationFrame(updateCount);
        } else {
           counter.innerText = target + (target > 90 ? (target===98?'%':'+') : '');
        }
      };
      updateCount();
    });
  }

  // 3. Dynamic Doctor Loading
  const docContainer = document.getElementById('landing-docs');
  fetch('<?php echo BASE_URL; ?>api/doctors/list.php?limit=3')
    .then(r => r.json())
    .then(res => {
       if(!res.success || !res.data.doctors || res.data.doctors.length === 0) {
          docContainer.innerHTML = '<p class="text-center text-muted col-span-full w-100 p-8">Currently onboarding specialists. Check back soon!</p>';
          return;
       }
       
       let html = '';
       let stC = 0;
       res.data.doctors.forEach(doc => {
          let spec = doc.specialization ? utils._escapeHtml(doc.specialization) : 'General Practice';
          let inits = doc.full_name.charAt(0);
          
          html += `
            <div class="doc-card fade-up stagger-${stC} visible" style="opacity:1; transform:none">
               <div class="doc-avatar">${inits}</div>
               <h4 class="m-0 mb-1 text-md text-primary">Dr. ${utils._escapeHtml(doc.full_name)}</h4>
               <p class="text-sm text-muted mb-2 font-bold">${spec}</p>
               <div class="text-warning text-xs mb-4"><i class="fa-solid fa-star"></i> ${doc.avg_rating > 0 ? doc.avg_rating : 'New'} Rating</div>
               <a href="<?php echo BASE_URL; ?>pages/login.php" class="btn btn-outline btn-sm w-100">Book with Dr. ${utils._escapeHtml(doc.full_name.split(' ')[0])}</a>
            </div>
          `;
          stC++;
       });
       docContainer.innerHTML = html;
    })
    .catch(() => {
       docContainer.innerHTML = '';
    });

});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
