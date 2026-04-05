/* ============================================================
   MediQueue — Login Page JavaScript
   Handles: particle canvas, ripple effect, password toggle,
            form submission, input interactions
   ============================================================ */

/* ─── Particle System ─────────────────────────────────────── */

const canvas = document.getElementById('particleCanvas');
const ctx    = canvas.getContext('2d');

let particles = [];
const PARTICLE_COUNT  = 90;
const CONNECTION_DIST = 130;

function resizeCanvas() {
  canvas.width  = window.innerWidth;
  canvas.height = window.innerHeight;
}

class Particle {
  constructor() { this.init(); }

  init() {
    this.x       = Math.random() * canvas.width;
    this.y       = Math.random() * canvas.height;
    this.size    = Math.random() * 1.8 + 0.4;
    this.vx      = (Math.random() - 0.5) * 0.35;
    this.vy      = (Math.random() - 0.5) * 0.35 - 0.08;
    this.opacity = Math.random() * 0.28 + 0.07;
    this.targetO = Math.random() * 0.28 + 0.07;
    this.fadeSpd = Math.random() * 0.006 + 0.002;
    // Light pale blue to float above the medium-blue background
    const hue    = 200 + Math.random() * 20;
    this.color   = `hsl(${hue}, 55%, 84%)`;
  }

  update() {
    this.x += this.vx;
    this.y += this.vy;

    // Pulsate opacity
    if (this.opacity < this.targetO) {
      this.opacity += this.fadeSpd;
    } else {
      this.opacity -= this.fadeSpd;
      if (this.opacity <= 0.04) {
        this.targetO = Math.random() * 0.45 + 0.08;
      }
    }

    // Wrap edges
    if (this.y < -10)               this.y = canvas.height + 10;
    if (this.x < -10)               this.x = canvas.width  + 10;
    if (this.x > canvas.width  + 10) this.x = -10;
    if (this.y > canvas.height + 10) this.y = -10;
  }

  draw() {
    ctx.save();
    ctx.globalAlpha = Math.max(0, this.opacity);
    ctx.fillStyle   = this.color;
    ctx.shadowBlur  = 0;
    ctx.beginPath();
    ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
  }
}

function initParticles() {
  particles = [];
  for (let i = 0; i < PARTICLE_COUNT; i++) {
    particles.push(new Particle());
  }
}

function drawConnections() {
  for (let i = 0; i < particles.length; i++) {
    for (let j = i + 1; j < particles.length; j++) {
      const dx   = particles[i].x - particles[j].x;
      const dy   = particles[i].y - particles[j].y;
      const dist = Math.sqrt(dx * dx + dy * dy);

      if (dist < CONNECTION_DIST) {
        const alpha = (1 - dist / CONNECTION_DIST) * 0.055;
        ctx.save();
        ctx.globalAlpha = alpha;
        ctx.strokeStyle = 'rgba(210,235,250,0.65)';
        ctx.lineWidth   = 0.5;
        ctx.beginPath();
        ctx.moveTo(particles[i].x, particles[i].y);
        ctx.lineTo(particles[j].x, particles[j].y);
        ctx.stroke();
        ctx.restore();
      }
    }
  }
}

function animateParticles() {
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  particles.forEach(p => { p.update(); p.draw(); });
  drawConnections();
  requestAnimationFrame(animateParticles);
}

window.addEventListener('resize', () => {
  resizeCanvas();
  initParticles();
});

resizeCanvas();
initParticles();
animateParticles();

/* ─── Mouse-reactive particles ────────────────────────────── */

let mouseX = -1000, mouseY = -1000;

document.addEventListener('mousemove', (e) => {
  mouseX = e.clientX;
  mouseY = e.clientY;

  // Slightly push nearby particles
  particles.forEach(p => {
    const dx   = p.x - mouseX;
    const dy   = p.y - mouseY;
    const dist = Math.sqrt(dx * dx + dy * dy);
    if (dist < 80) {
      const force = (80 - dist) / 80;
      p.vx += (dx / dist) * force * 0.06;
      p.vy += (dy / dist) * force * 0.06;

      // Clamp velocity
      const speed = Math.sqrt(p.vx * p.vx + p.vy * p.vy);
      if (speed > 1.2) { p.vx = (p.vx / speed) * 1.2; p.vy = (p.vy / speed) * 1.2; }
    }
  });
});

/* ─── Password Toggle ─────────────────────────────────────── */

const togglePasswordBtn = document.getElementById('togglePassword');
const passwordInput     = document.getElementById('password');
const eyeIconEl         = document.getElementById('eyeIcon');

const EYE_OPEN = `
  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
  <circle cx="12" cy="12" r="3"/>`;

const EYE_CLOSED = `
  <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
  <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
  <line x1="1" y1="1" x2="23" y2="23"/>`;

togglePasswordBtn.addEventListener('click', () => {
  const isPass = passwordInput.type === 'password';
  passwordInput.type       = isPass ? 'text' : 'password';
  eyeIconEl.innerHTML      = isPass ? EYE_CLOSED : EYE_OPEN;
  togglePasswordBtn.setAttribute('aria-label', isPass ? 'Hide password' : 'Show password');
});

/* ─── Ripple Effect ────────────────────────────────────────── */

function createRipple(btn, e) {
  const rect   = btn.getBoundingClientRect();
  const size   = Math.max(rect.width, rect.height);
  const ripple = document.createElement('span');
  ripple.className = 'ripple-effect';
  ripple.style.cssText = `
    width:  ${size}px;
    height: ${size}px;
    left:   ${e.clientX - rect.left  - size / 2}px;
    top:    ${e.clientY - rect.top   - size / 2}px;
  `;
  btn.appendChild(ripple);
  ripple.addEventListener('animationend', () => ripple.remove());
}

/* ─── Input focus micro-effects ──────────────────────────────*/

document.querySelectorAll('.input-group input').forEach(input => {
  input.addEventListener('focus', () => {
    input.closest('.input-group').classList.add('focused');
  });
  input.addEventListener('blur', () => {
    input.closest('.input-group').classList.remove('focused');
  });
});

/* ─── Form Submission ─────────────────────────────────────── */

const loginForm = document.getElementById('loginForm');
const loginBtn  = document.getElementById('loginBtn');

loginBtn.addEventListener('click', (e) => createRipple(loginBtn, e));

loginForm.addEventListener('submit', async (e) => {
  e.preventDefault();

  const username = document.getElementById('username').value.trim();
  const password = passwordInput.value.trim();

  // Basic front-end validation
  if (!username || !password) {
    shakeCard();
    highlightEmpty(username, 'username', 'usernameGroup');
    highlightEmpty(password, 'password', 'passwordGroup');
    return;
  }

  // Loading state
  setLoadingState(true);

  // Simulate async login (replace with real fetch call)
  await simulateLogin(1500);

  setLoadingState(false, true);
});

function setLoadingState(isLoading, success = false) {
  const btnText  = loginBtn.querySelector('.btn-text');
  const btnArrow = loginBtn.querySelector('.btn-arrow');

  if (isLoading) {
    btnText.textContent  = 'Signing in…';
    btnArrow.innerHTML   = '<span class="btn-spinner"></span>';
    loginBtn.disabled    = true;
    loginBtn.style.opacity = '0.85';
  } else if (success) {
    btnText.textContent  = 'Success!';
    btnArrow.innerHTML   = successCheckSVG();
    loginBtn.style.background = 'linear-gradient(135deg, #00897b, #00b4d8)';
    loginBtn.style.boxShadow  = '0 8px 30px rgba(0,137,123,0.45)';
    loginBtn.style.opacity    = '1';
    loginBtn.disabled = false;
  } else {
    btnText.textContent = 'Sign In';
    btnArrow.innerHTML  = arrowSVG();
    loginBtn.disabled   = false;
    loginBtn.style.opacity = '1';
    loginBtn.style.background = '';
  }
}

function successCheckSVG() {
  return `<svg width="18" height="18" viewBox="0 0 24 24" fill="none"
    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="20 6 9 17 4 12"/></svg>`;
}

function arrowSVG() {
  return `<svg width="18" height="18" viewBox="0 0 24 24" fill="none"
    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <path d="M5 12h14M12 5l7 7-7 7"/></svg>`;
}

function simulateLogin(ms) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

function shakeCard() {
  const card = document.querySelector('.login-card');
  card.style.animation = 'none';
  card.classList.add('shake');
  card.addEventListener('animationend', () => card.classList.remove('shake'), { once: true });
}

function highlightEmpty(value, inputId, groupId) {
  if (!value) {
    const group = document.getElementById(groupId);
    group.classList.add('error-shake');
    const input = document.getElementById(inputId);
    input.style.borderColor = 'rgba(255, 100, 100, 0.5)';
    input.style.boxShadow   = '0 0 0 3px rgba(255,80,80,0.08)';

    input.addEventListener('input', () => {
      input.style.borderColor = '';
      input.style.boxShadow   = '';
    }, { once: true });

    group.addEventListener('animationend', () => group.classList.remove('error-shake'), { once: true });
  }
}

/* ─── Social login buttons (placeholder handlers) ─────────── */

document.querySelectorAll('.social-btn').forEach(btn => {
  btn.addEventListener('click', (e) => createRipple(btn, e));
});

/* ─── Add shake keyframe dynamically ─────────────────────── */

const shakeStyle = document.createElement('style');
shakeStyle.textContent = `
  @keyframes shake {
    0%,100% { transform: translateX(0);   }
    15%     { transform: translateX(-7px); }
    30%     { transform: translateX( 7px); }
    45%     { transform: translateX(-5px); }
    60%     { transform: translateX( 5px); }
    75%     { transform: translateX(-3px); }
    90%     { transform: translateX( 3px); }
  }
  .login-card.shake {
    animation: shake 0.55s cubic-bezier(.36,.07,.19,.97) both !important;
  }
  .input-group.error-shake {
    animation: shake 0.45s cubic-bezier(.36,.07,.19,.97) both;
  }
`;
document.head.appendChild(shakeStyle);
