/* ============================================================
   MediQueue — Dashboard Shared JavaScript
   Particle system, sidebar, modals, interactions
   ============================================================ */

/* ─── Particle System (matching Login2) ───────────────────── */

const canvas = document.getElementById('particleCanvas');
const ctx = canvas.getContext('2d');

let particles = [];
const PARTICLE_COUNT = 70;
const CONNECTION_DIST = 120;

function resizeCanvas() {
  canvas.width = window.innerWidth;
  canvas.height = window.innerHeight;
}

class Particle {
  constructor() { this.init(); }

  init() {
    this.x = Math.random() * canvas.width;
    this.y = Math.random() * canvas.height;
    this.size = Math.random() * 1.6 + 0.4;
    this.vx = (Math.random() - 0.5) * 0.3;
    this.vy = (Math.random() - 0.5) * 0.3 - 0.06;
    this.opacity = Math.random() * 0.22 + 0.05;
    this.targetO = Math.random() * 0.22 + 0.05;
    this.fadeSpd = Math.random() * 0.005 + 0.002;
    const hue = 200 + Math.random() * 20;
    this.color = `hsl(${hue}, 55%, 84%)`;
  }

  update() {
    this.x += this.vx;
    this.y += this.vy;

    if (this.opacity < this.targetO) {
      this.opacity += this.fadeSpd;
    } else {
      this.opacity -= this.fadeSpd;
      if (this.opacity <= 0.03) {
        this.targetO = Math.random() * 0.35 + 0.06;
      }
    }

    if (this.y < -10) this.y = canvas.height + 10;
    if (this.x < -10) this.x = canvas.width + 10;
    if (this.x > canvas.width + 10) this.x = -10;
    if (this.y > canvas.height + 10) this.y = -10;
  }

  draw() {
    ctx.save();
    ctx.globalAlpha = Math.max(0, this.opacity);
    ctx.fillStyle = this.color;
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
      const dx = particles[i].x - particles[j].x;
      const dy = particles[i].y - particles[j].y;
      const dist = Math.sqrt(dx * dx + dy * dy);
      if (dist < CONNECTION_DIST) {
        const alpha = (1 - dist / CONNECTION_DIST) * 0.04;
        ctx.save();
        ctx.globalAlpha = alpha;
        ctx.strokeStyle = 'rgba(210,235,250,0.65)';
        ctx.lineWidth = 0.5;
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

/* Mouse-reactive particles */
document.addEventListener('mousemove', (e) => {
  const mouseX = e.clientX;
  const mouseY = e.clientY;
  particles.forEach(p => {
    const dx = p.x - mouseX;
    const dy = p.y - mouseY;
    const dist = Math.sqrt(dx * dx + dy * dy);
    if (dist < 80) {
      const force = (80 - dist) / 80;
      p.vx += (dx / dist) * force * 0.04;
      p.vy += (dy / dist) * force * 0.04;
      const speed = Math.sqrt(p.vx * p.vx + p.vy * p.vy);
      if (speed > 1) { p.vx = (p.vx / speed); p.vy = (p.vy / speed); }
    }
  });
});

/* ─── Sidebar Toggle (Mobile) ─────────────────────────────── */

function initSidebar() {
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.querySelector('.sidebar-overlay');
  const menuToggle = document.querySelector('.menu-toggle');

  if (menuToggle) {
    menuToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      overlay.classList.toggle('active');
    });
  }

  if (overlay) {
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('active');
    });
  }

  // Active nav item highlight
  const navItems = document.querySelectorAll('.nav-item');
  navItems.forEach(item => {
    item.addEventListener('click', function (e) {
      if (this.getAttribute('href') === '#') {
        e.preventDefault();
      }
      navItems.forEach(n => n.classList.remove('active'));
      this.classList.add('active');

      // Close sidebar on mobile
      if (window.innerWidth <= 900) {
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
      }
    });
  });
}

/* ─── Modal System ────────────────────────────────────────── */

function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }
}

function initModals() {
  // Close modal on overlay click
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function (e) {
      if (e.target === this) {
        this.classList.remove('active');
        document.body.style.overflow = '';
      }
    });
  });

  // Close buttons
  document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', function () {
      this.closest('.modal-overlay').classList.remove('active');
      document.body.style.overflow = '';
    });
  });
}

/* ─── Tab System ──────────────────────────────────────────── */

function initTabs() {
  document.querySelectorAll('.tabs').forEach(tabGroup => {
    const tabs = tabGroup.querySelectorAll('.tab');
    tabs.forEach(tab => {
      tab.addEventListener('click', function () {
        tabs.forEach(t => t.classList.remove('active'));
        this.classList.add('active');

        const target = this.dataset.tab;
        if (target) {
          const parent = tabGroup.parentElement;
          parent.querySelectorAll('.tab-content').forEach(content => {
            content.style.display = 'none';
            content.style.opacity = '0';
          });
          const activeContent = parent.querySelector(`#${target}`);
          if (activeContent) {
            activeContent.style.display = 'block';
            setTimeout(() => { activeContent.style.opacity = '1'; }, 10);
          }
        }
      });
    });
  });
}

/* ─── Animated Counters ──────────────────────────────────── */

function animateCounters() {
  const counters = document.querySelectorAll('[data-count]');
  counters.forEach(counter => {
    const target = parseInt(counter.dataset.count, 10);
    const duration = 1500;
    const start = performance.now();

    function update(now) {
      const elapsed = now - start;
      const progress = Math.min(elapsed / duration, 1);
      const ease = 1 - Math.pow(1 - progress, 3);
      counter.textContent = Math.round(target * ease).toLocaleString();
      if (progress < 1) requestAnimationFrame(update);
    }

    requestAnimationFrame(update);
  });
}

/* ─── Chart Bars Animation ───────────────────────────────── */

function animateChartBars() {
  const bars = document.querySelectorAll('.chart-bar[data-height]');
  bars.forEach((bar, i) => {
    setTimeout(() => {
      bar.style.height = bar.dataset.height;
    }, 200 + i * 80);
  });
}

/* ─── Progress Bars Animation ─────────────────────────────── */

function animateProgressBars() {
  const bars = document.querySelectorAll('.progress-fill[data-width]');
  bars.forEach((bar, i) => {
    setTimeout(() => {
      bar.style.width = bar.dataset.width;
    }, 300 + i * 150);
  });
}

/* ─── Star Rating ─────────────────────────────────────────── */

function initStarRatings() {
  document.querySelectorAll('.star-rating').forEach(container => {
    const stars = container.querySelectorAll('.star');
    stars.forEach((star, idx) => {
      star.addEventListener('click', () => {
        stars.forEach((s, i) => {
          s.classList.toggle('filled', i <= idx);
        });
        container.dataset.rating = idx + 1;
      });

      star.addEventListener('mouseenter', () => {
        stars.forEach((s, i) => {
          s.style.color = i <= idx ? '#f59e0b' : '';
        });
      });
    });

    container.addEventListener('mouseleave', () => {
      stars.forEach((s, i) => {
        s.style.color = s.classList.contains('filled') ? '#f59e0b' : '';
      });
    });
  });
}

/* ─── Ripple Effect ───────────────────────────────────────── */

function createRipple(e) {
  const btn = e.currentTarget;
  const rect = btn.getBoundingClientRect();
  const size = Math.max(rect.width, rect.height);
  const ripple = document.createElement('span');
  ripple.style.cssText = `
    position: absolute;
    border-radius: 50%;
    background: rgba(255,255,255,0.22);
    width: ${size}px;
    height: ${size}px;
    left: ${e.clientX - rect.left - size / 2}px;
    top: ${e.clientY - rect.top - size / 2}px;
    transform: scale(0);
    animation: rippleBurst 0.6s linear;
    pointer-events: none;
  `;
  btn.appendChild(ripple);
  ripple.addEventListener('animationend', () => ripple.remove());
}

/* Add ripple keyframe */
const rippleStyle = document.createElement('style');
rippleStyle.textContent = `
  @keyframes rippleBurst {
    to { transform: scale(4.5); opacity: 0; }
  }
`;
document.head.appendChild(rippleStyle);

function initRipples() {
  document.querySelectorAll('.btn').forEach(btn => {
    btn.addEventListener('click', createRipple);
  });
}

/* ─── Notification Dropdown ───────────────────────────────── */

function initNotificationDropdown() {
  const btn = document.querySelector('.notification-btn');
  const dropdown = document.querySelector('.notification-dropdown');
  if (!btn || !dropdown) return;

  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    dropdown.classList.toggle('show');
  });

  document.addEventListener('click', () => {
    dropdown.classList.remove('show');
  });
}

/* ─── Calendar Navigation ─────────────────────────────────── */

function initCalendar() {
  const today = new Date();
  let currentMonth = today.getMonth();
  let currentYear = today.getFullYear();

  const monthEl = document.querySelector('.calendar-month');
  const daysEl = document.querySelector('.calendar-days');
  const prevBtn = document.querySelector('.calendar-prev');
  const nextBtn = document.querySelector('.calendar-next');

  if (!monthEl || !daysEl) return;

  const months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
  ];

  function renderCalendar() {
    monthEl.textContent = `${months[currentMonth]} ${currentYear}`;
    daysEl.innerHTML = '';

    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
    const daysInPrevMonth = new Date(currentYear, currentMonth, 0).getDate();

    // Previous month days
    for (let i = firstDay - 1; i >= 0; i--) {
      const day = document.createElement('div');
      day.className = 'calendar-day other-month';
      day.textContent = daysInPrevMonth - i;
      daysEl.appendChild(day);
    }

    // Current month days
    for (let i = 1; i <= daysInMonth; i++) {
      const day = document.createElement('div');
      day.className = 'calendar-day';
      day.textContent = i;

      if (i === today.getDate() && currentMonth === today.getMonth() && currentYear === today.getFullYear()) {
        day.classList.add('today');
      }

      // Simulate some appointment days
      if ([5, 12, 18, 23, 27].includes(i)) {
        day.classList.add('has-appointment');
      }

      day.addEventListener('click', () => {
        daysEl.querySelectorAll('.calendar-day').forEach(d => d.classList.remove('selected'));
        day.classList.add('selected');
      });

      daysEl.appendChild(day);
    }

    // Next month days
    const totalCells = firstDay + daysInMonth;
    const remaining = totalCells <= 35 ? 35 - totalCells : 42 - totalCells;
    for (let i = 1; i <= remaining; i++) {
      const day = document.createElement('div');
      day.className = 'calendar-day other-month';
      day.textContent = i;
      daysEl.appendChild(day);
    }
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      currentMonth--;
      if (currentMonth < 0) { currentMonth = 11; currentYear--; }
      renderCalendar();
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      currentMonth++;
      if (currentMonth > 11) { currentMonth = 0; currentYear++; }
      renderCalendar();
    });
  }

  renderCalendar();
}

/* ─── Toggle Switches ─────────────────────────────────────── */

function initToggles() {
  document.querySelectorAll('.toggle-switch input').forEach(toggle => {
    toggle.addEventListener('change', function () {
      const label = this.closest('.schedule-toggle');
      if (label) {
        const dayText = label.querySelector('.toggle-day');
        if (dayText) {
          dayText.style.opacity = this.checked ? '1' : '0.5';
        }
      }
    });
  });
}

/* ─── Logout handler ──────────────────────────────────────── */

function initLogout() {
  const logoutBtn = document.querySelector('.sidebar-logout');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', () => {
      if (confirm('Are you sure you want to log out?')) {
        window.location.href = '../../WEBPROJECT/Login2.html';
      }
    });
  }
}

/* ─── Dark Mode ───────────────────────────────────────────── */

function initDarkMode() {
  // Apply saved preference immediately (before paint) to avoid flash
  const saved = localStorage.getItem('mediqueue-theme');
  if (saved === 'dark') {
    document.body.classList.add('dark');
  }

  const toggle = document.getElementById('darkModeToggle');
  if (!toggle) return;

  toggle.addEventListener('click', () => {
    const isDark = document.body.classList.toggle('dark');
    localStorage.setItem('mediqueue-theme', isDark ? 'dark' : 'light');

    // Brief press-down visual feedback
    toggle.style.transform = 'scale(0.88)';
    setTimeout(() => { toggle.style.transform = ''; }, 150);

    // Update particle colors to match theme
    const hue    = isDark ? 210 : 200;
    const sat    = isDark ? '65%' : '55%';
    const lum    = isDark ? '70%' : '84%';
    particles.forEach(p => {
      const h = hue + Math.random() * 20;
      p.color = `hsl(${h}, ${sat}, ${lum})`;
    });
  });
}

/* ─── Initialize Everything ──────────────────────────────── */

// Apply dark mode ASAP (before DOM ready) to prevent flash
(function () {
  if (localStorage.getItem('mediqueue-theme') === 'dark') {
    document.documentElement.style.visibility = 'hidden';
  }
})();

document.addEventListener('DOMContentLoaded', () => {
  // Reveal page after theme class applied
  document.documentElement.style.visibility = '';

  initDarkMode();
  initSidebar();
  initModals();
  initTabs();
  initRipples();
  initStarRatings();
  initNotificationDropdown();
  initCalendar();
  initToggles();
  initLogout();

  // Delay counter animation for visual effect
  setTimeout(animateCounters, 800);
  setTimeout(animateChartBars, 1000);
  setTimeout(animateProgressBars, 1000);
});
