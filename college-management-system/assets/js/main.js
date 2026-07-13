/**
 * Smart College Management System - Main JavaScript
 * Handles all interactivity, animations, and API calls
 */

// ============================================================
// DOM Ready
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
  initApp();
  initDarkMode();
  initSidebar();
  initLoadingScreen();
  initLandingPage();
  initDashboard();
  initModulePage();
  initFocusMode();
  initAdminPanel();
  initCommonFeatures();
});

// ============================================================
// UTILITY FUNCTIONS
// ============================================================
function debounce(func, delay = 300) {
  let timeout;
  return (...args) => {
    clearTimeout(timeout);
    timeout = setTimeout(() => func(...args), delay);
  };
}

function formatNumber(num) {
  if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toString();
}

function formatDate(dateString) {
  const options = { year: 'numeric', month: 'short', day: 'numeric' };
  return new Date(dateString).toLocaleDateString('en-US', options);
}

function timeAgo(dateString) {
  const now = new Date();
  const date = new Date(dateString);
  const seconds = Math.floor((now - date) / 1000);
  const intervals = [
    { label: 'year', seconds: 31536000 },
    { label: 'month', seconds: 2592000 },
    { label: 'week', seconds: 604800 },
    { label: 'day', seconds: 86400 },
    { label: 'hour', seconds: 3600 },
    { label: 'minute', seconds: 60 },
  ];
  for (const interval of intervals) {
    const count = Math.floor(seconds / interval.seconds);
    if (count >= 1) return count === 1 ? `1 ${interval.label} ago` : `${count} ${interval.label}s ago`;
  }
  return 'Just now';
}

function generateId() {
  return Date.now().toString(36) + Math.random().toString(36).substr(2, 5);
}

function getQueryParam(name) {
  const params = new URLSearchParams(window.location.search);
  return params.get(name);
}

function validateEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function validatePhone(phone) {
  return /^\+?[\d\s-]{10,15}$/.test(phone);
}

function showLoading(show) {
  const loader = document.getElementById('global-loader');
  if (!loader) return;
  loader.style.display = show ? 'flex' : 'none';
}

function confirmAction(message) {
  return new Promise((resolve) => {
    const modal = document.getElementById('confirm-modal');
    if (!modal) return resolve(confirm(message));
    const msgEl = modal.querySelector('.confirm-message');
    const yesBtn = modal.querySelector('.btn-confirm-yes');
    const noBtn = modal.querySelector('.btn-confirm-no');
    if (msgEl) msgEl.textContent = message;
    modal.classList.add('active');
    const cleanup = () => {
      modal.classList.remove('active');
      yesBtn.removeEventListener('click', onYes);
      noBtn.removeEventListener('click', onNo);
    };
    function onYes() { cleanup(); resolve(true); }
    function onNo() { cleanup(); resolve(false); }
    yesBtn.addEventListener('click', onYes);
    noBtn.addEventListener('click', onNo);
  });
}

// ============================================================
// TOAST NOTIFICATION SYSTEM
// ============================================================
function showToast(message, type = 'info', duration = 4000) {
  const container = document.getElementById('toast-container');
  if (!container) return;
  const icons = {
    success: 'fa-check-circle',
    error: 'fa-times-circle',
    warning: 'fa-exclamation-triangle',
    info: 'fa-info-circle',
  };
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `
    <i class="fas ${icons[type] || icons.info} toast-icon"></i>
    <span class="toast-message">${message}</span>
    <button class="toast-close"><i class="fas fa-times"></i></button>
  `;
  container.appendChild(toast);
  requestAnimationFrame(() => toast.classList.add('toast-show'));
  const closeBtn = toast.querySelector('.toast-close');
  const removeToast = () => {
    toast.classList.remove('toast-show');
    toast.classList.add('toast-hide');
    setTimeout(() => toast.remove(), 300);
  };
  closeBtn.addEventListener('click', removeToast);
  if (duration > 0) setTimeout(removeToast, duration);
}

// ============================================================
// 1. DARK MODE TOGGLE
// ============================================================
function initDarkMode() {
  const toggleBtn = document.getElementById('dark-mode-toggle');
  if (!toggleBtn) return;
  const stored = localStorage.getItem('darkMode');
  if (stored === 'true') document.body.classList.add('dark-mode');
  updateDarkModeIcon();
  toggleBtn.addEventListener('click', toggleDarkMode);
}

function toggleDarkMode() {
  document.body.classList.toggle('dark-mode');
  const isDark = document.body.classList.contains('dark-mode');
  localStorage.setItem('darkMode', isDark);
  updateDarkModeIcon();
}

function updateDarkModeIcon() {
  const icon = document.querySelector('#dark-mode-toggle i');
  if (!icon) return;
  const isDark = document.body.classList.contains('dark-mode');
  icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
}

// ============================================================
// 2. SIDEBAR FUNCTIONALITY
// ============================================================
function initSidebar() {
  const toggleBtn = document.getElementById('sidebar-toggle');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebar-overlay');
  if (!sidebar) return;
  if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
  if (overlay) overlay.addEventListener('click', closeSidebar);
  highlightActiveLink();
  window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
      if (overlay) overlay.classList.remove('active');
      sidebar.classList.remove('mobile-open');
    }
  });
}

function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebar-overlay');
  if (!sidebar) return;
  if (window.innerWidth <= 768) {
    sidebar.classList.toggle('mobile-open');
    if (overlay) overlay.classList.toggle('active');
  } else {
    sidebar.classList.toggle('collapsed');
  }
}

function closeSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebar-overlay');
  if (sidebar) sidebar.classList.remove('mobile-open');
  if (overlay) overlay.classList.remove('active');
}

function highlightActiveLink() {
  const currentPath = window.location.pathname;
  document.querySelectorAll('#sidebar .nav-link').forEach((link) => {
    const href = link.getAttribute('href');
    if (href && currentPath.includes(href.replace('.html', ''))) {
      link.classList.add('active');
    }
  });
}

// ============================================================
// 3. LOADING SCREEN
// ============================================================
function initLoadingScreen() {
  const loader = document.getElementById('loading-screen');
  if (!loader) return;
  window.addEventListener('load', () => {
    setTimeout(hideLoadingScreen, 800);
  });
  setTimeout(() => {
    if (loader.style.display !== 'none') hideLoadingScreen();
  }, 5000);
}

function hideLoadingScreen() {
  const loader = document.getElementById('loading-screen');
  if (!loader) return;
  loader.classList.add('loading-fade-out');
  setTimeout(() => {
    loader.style.display = 'none';
    loader.classList.remove('loading-fade-out');
  }, 500);
}

// ============================================================
// 4. LANDING PAGE ANIMATIONS
// ============================================================
function initLandingPage() {
  if (!document.querySelector('.landing-page')) return;
  initAOS();
  initTypewriter();
  initCounters();
  initParticles();
  initFloatingIcons();
  initGradientBackground();
  initRippleEffect();
  initCardGlow();
  initScrollReveal();
  initSmoothTransitions();
}

function initAOS() {
  if (typeof AOS !== 'undefined') {
    AOS.init({
      duration: 800,
      easing: 'ease-in-out',
      once: true,
      mirror: false,
      offset: 100,
    });
  }
}

function initTypewriter() {
  const el = document.querySelector('.typewriter-text');
  if (!el) return;
  const words = el.dataset.words
    ? JSON.parse(el.dataset.words)
    : ['Smart Learning', 'Digital Campus', 'Future Ready'];
  let wordIndex = 0;
  let charIndex = 0;
  let isDeleting = false;
  function type() {
    const current = words[wordIndex];
    if (!isDeleting) {
      el.textContent = current.substring(0, charIndex + 1);
      charIndex++;
      if (charIndex === current.length) {
        isDeleting = true;
        setTimeout(type, 2000);
        return;
      }
    } else {
      el.textContent = current.substring(0, charIndex - 1);
      charIndex--;
      if (charIndex === 0) {
        isDeleting = false;
        wordIndex = (wordIndex + 1) % words.length;
      }
    }
    setTimeout(type, isDeleting ? 50 : 100);
  }
  type();
}

function initCounters() {
  document.querySelectorAll('.counter-number').forEach((counter) => {
    const target = parseInt(counter.dataset.target, 10);
    const suffix = counter.dataset.suffix || '';
    const duration = parseInt(counter.dataset.duration, 10) || 2000;
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            animateCounter(counter, target, suffix, duration);
            observer.unobserve(counter);
          }
        });
      },
      { threshold: 0.5 }
    );
    observer.observe(counter);
  });
}

function animateCounter(el, target, suffix, duration) {
  const startTime = performance.now();
  function update(currentTime) {
    const elapsed = currentTime - startTime;
    const progress = Math.min(elapsed / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    const current = Math.floor(eased * target);
    el.textContent = current.toLocaleString() + suffix;
    if (progress < 1) requestAnimationFrame(update);
    else el.textContent = target.toLocaleString() + suffix;
  }
  requestAnimationFrame(update);
}

function initParticles() {
  const canvas = document.getElementById('particles-canvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  let particles = [];
  let animationId;

  function resize() {
    canvas.width = canvas.parentElement.offsetWidth;
    canvas.height = canvas.parentElement.offsetHeight;
  }
  resize();
  window.addEventListener('resize', resize);

  class Particle {
    constructor() {
      this.reset();
    }
    reset() {
      this.x = Math.random() * canvas.width;
      this.y = Math.random() * canvas.height;
      this.size = Math.random() * 3 + 1;
      this.speedX = (Math.random() - 0.5) * 1;
      this.speedY = (Math.random() - 0.5) * 1;
      this.opacity = Math.random() * 0.5 + 0.3;
    }
    update() {
      this.x += this.speedX;
      this.y += this.speedY;
      if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
      if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;
    }
    draw() {
      ctx.beginPath();
      ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(99, 102, 241, ${this.opacity})`;
      ctx.fill();
    }
  }

  const particleCount = Math.min(80, Math.floor((canvas.width * canvas.height) / 8000));
  for (let i = 0; i < particleCount; i++) particles.push(new Particle());

  function connectParticles() {
    for (let i = 0; i < particles.length; i++) {
      for (let j = i + 1; j < particles.length; j++) {
        const dx = particles[i].x - particles[j].x;
        const dy = particles[i].y - particles[j].y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        if (dist < 150) {
          ctx.beginPath();
          ctx.moveTo(particles[i].x, particles[i].y);
          ctx.lineTo(particles[j].x, particles[j].y);
          ctx.strokeStyle = `rgba(99, 102, 241, ${0.1 * (1 - dist / 150)})`;
          ctx.lineWidth = 0.5;
          ctx.stroke();
        }
      }
    }
  }

  function animate() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    particles.forEach((p) => {
      p.update();
      p.draw();
    });
    connectParticles();
    animationId = requestAnimationFrame(animate);
  }
  animate();

  const cleanup = () => cancelAnimationFrame(animationId);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) cleanup();
    else animate();
  });
}

function initFloatingIcons() {
  document.querySelectorAll('.floating-icon').forEach((icon, i) => {
    const delay = i * 1.5;
    const duration = 4 + Math.random() * 3;
    icon.style.animationDelay = `${delay}s`;
    icon.style.animationDuration = `${duration}s`;
  });
}

function initGradientBackground() {
  const el = document.querySelector('.animated-gradient');
  if (!el) return;
  let angle = 0;
  function animateGradient() {
    angle = (angle + 0.1) % 360;
    el.style.background = `linear-gradient(${angle}deg, #6366f1, #8b5cf6, #ec4899, #6366f1)`;
    el.style.backgroundSize = '400% 400%';
    requestAnimationFrame(animateGradient);
  }
  requestAnimationFrame(animateGradient);
}

function initRippleEffect() {
  document.querySelectorAll('.btn-ripple').forEach((btn) => {
    btn.addEventListener('click', function (e) {
      const rect = this.getBoundingClientRect();
      const ripple = document.createElement('span');
      ripple.className = 'ripple-effect';
      const size = Math.max(rect.width, rect.height);
      ripple.style.width = ripple.style.height = `${size}px`;
      ripple.style.left = `${e.clientX - rect.left - size / 2}px`;
      ripple.style.top = `${e.clientY - rect.top - size / 2}px`;
      this.appendChild(ripple);
      setTimeout(() => ripple.remove(), 600);
    });
  });
}

function initCardGlow() {
  document.querySelectorAll('.card-glow').forEach((card) => {
    card.addEventListener('mousemove', (e) => {
      const rect = card.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;
      card.style.setProperty('--mouse-x', `${x}px`);
      card.style.setProperty('--mouse-y', `${y}px`);
    });
  });
}

function initScrollReveal() {
  document.querySelectorAll('.reveal').forEach((el) => {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            el.classList.add('reveal-visible');
            observer.unobserve(el);
          }
        });
      },
      { threshold: 0.1 }
    );
    observer.observe(el);
  });
}

function initSmoothTransitions() {
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener('click', (e) => {
      const target = document.querySelector(anchor.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });
}

// ============================================================
// 5. DASHBOARD ANIMATIONS
// ============================================================
function initDashboard() {
  if (!document.querySelector('.dashboard-page')) return;
  initProgressRings();
  initDashboardCounters();
  initCardEffects();
  initFloatingIconAnimations();
  initCharts();
  initDashboardGrid();
}

function initProgressRings() {
  document.querySelectorAll('.progress-ring').forEach((ring) => {
    const circle = ring.querySelector('.progress-ring-circle');
    const input = ring.querySelector('.progress-ring-input');
    if (!circle) return;
    const radius = circle.r.baseVal.value;
    const circumference = 2 * Math.PI * radius;
    const percent = parseInt(input ? input.value : ring.dataset.percent, 10) || 0;
    circle.style.strokeDasharray = `${circumference}`;
    circle.style.strokeDashoffset = circumference;
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const offset = circumference - (percent / 100) * circumference;
            circle.style.transition = 'stroke-dashoffset 1.5s ease-in-out';
            circle.style.strokeDashoffset = offset;
            observer.unobserve(ring);
          }
        });
      },
      { threshold: 0.3 }
    );
    observer.observe(ring);
  });
}

function initDashboardCounters() {
  document.querySelectorAll('.dashboard-stat .stat-number').forEach((el) => {
    const target = parseInt(el.dataset.target, 10) || 0;
    const suffix = el.dataset.suffix || '';
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            animateCounter(el, target, suffix, 1500);
            observer.unobserve(el);
          }
        });
      },
      { threshold: 0.3 }
    );
    observer.observe(el);
  });
}

function initCardEffects() {
  document.querySelectorAll('.dashboard-card').forEach((card) => {
    card.addEventListener('mouseenter', () => {
      card.style.transform = 'translateY(-5px)';
      card.style.boxShadow = '0 20px 40px rgba(0,0,0,0.12)';
    });
    card.addEventListener('mouseleave', () => {
      card.style.transform = '';
      card.style.boxShadow = '';
    });
  });
}

function initFloatingIconAnimations() {
  document.querySelectorAll('.card-icon-animated').forEach((icon) => {
    icon.style.animation = `floatIcon ${3 + Math.random() * 2}s ease-in-out infinite`;
    icon.style.animationDelay = `${Math.random() * 2}s`;
  });
}

function initCharts() {
  if (typeof Chart === 'undefined') return;
  document.querySelectorAll('[data-chart]').forEach((canvas) => {
    const type = canvas.dataset.chart;
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const values = JSON.parse(canvas.dataset.values || '[]');
    const label = canvas.dataset.label || 'Data';
    const colors = [
      '#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981',
      '#3b82f6', '#ef4444', '#14b8a6', '#f97316', '#84cc16',
    ];
    const commonOptions = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true } },
      },
    };
    const configs = {
      line: {
        type: 'line',
        data: {
          labels,
          datasets: [{
            label,
            data: values,
            borderColor: colors[0],
            backgroundColor: `${colors[0]}20`,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: colors[0],
          }],
        },
        options: { ...commonOptions, elements: { point: { radius: 4 } } },
      },
      bar: {
        type: 'bar',
        data: {
          labels,
          datasets: [{
            label,
            data: values,
            backgroundColor: colors.slice(0, values.length),
            borderRadius: 4,
          }],
        },
        options: commonOptions,
      },
      pie: {
        type: 'pie',
        data: {
          labels,
          datasets: [{ data: values, backgroundColor: colors.slice(0, values.length) }],
        },
        options: commonOptions,
      },
      doughnut: {
        type: 'doughnut',
        data: {
          labels,
          datasets: [{ data: values, backgroundColor: colors.slice(0, values.length) }],
        },
        options: commonOptions,
      },
    };
    const config = configs[type];
    if (config) new Chart(canvas, config);
  });
}

function initDashboardGrid() {
  const grid = document.querySelector('.dashboard-grid');
  if (!grid) return;
  const saved = localStorage.getItem('dashboardLayout');
  if (saved) {
    try {
      const order = JSON.parse(saved);
      order.forEach((id) => {
        const el = document.getElementById(id);
        if (el) grid.appendChild(el);
      });
    } catch (e) { /* ignore */ }
  }
}

// ============================================================
// 6. MODULE PAGE FEATURES
// ============================================================
function initModulePage() {
  if (!document.querySelector('.module-page')) return;
  initSearchFilter();
  initBulkSelect();
  initFormValidation();
  initFileUploadPreview();
  initImagePreview();
  initDatePicker();
  initDynamicDropdowns();
}

function initSearchFilter() {
  document.querySelectorAll('.search-input').forEach((input) => {
    input.addEventListener(
      'input',
      debounce((e) => {
        const query = e.target.value.toLowerCase().trim();
        const target = input.dataset.target;
        const container = target ? document.getElementById(target) : input.closest('.table-container') || document.body;
        if (!container) return;
        container.querySelectorAll('.searchable-item').forEach((item) => {
          const text = item.textContent.toLowerCase();
          item.style.display = text.includes(query) ? '' : 'none';
        });
      }, 300)
    );
  });
}

function initBulkSelect() {
  const masterCheck = document.getElementById('select-all');
  if (!masterCheck) return;
  masterCheck.addEventListener('change', () => {
    document.querySelectorAll('.bulk-checkbox').forEach((cb) => {
      cb.checked = masterCheck.checked;
    });
  });
  document.querySelectorAll('.bulk-checkbox').forEach((cb) => {
    cb.addEventListener('change', () => {
      const all = document.querySelectorAll('.bulk-checkbox');
      const checked = document.querySelectorAll('.bulk-checkbox:checked');
      masterCheck.checked = all.length === checked.length;
      masterCheck.indeterminate = checked.length > 0 && checked.length < all.length;
    });
  });
}

function initFormValidation() {
  document.querySelectorAll('.needs-validation').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!form.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
        form.querySelectorAll(':invalid').forEach((el) => {
          const feedback = el.nextElementSibling;
          if (feedback && feedback.classList.contains('invalid-feedback')) {
            feedback.style.display = 'block';
          }
        });
      }
      form.classList.add('was-validated');
    });
  });
}

function initFileUploadPreview() {
  document.querySelectorAll('.file-upload-input').forEach((input) => {
    input.addEventListener('change', () => {
      const preview = document.getElementById(input.dataset.preview);
      if (!preview || !input.files.length) return;
      preview.innerHTML = '';
      Array.from(input.files).forEach((file) => {
        const item = document.createElement('div');
        item.className = 'file-preview-item';
        item.innerHTML = `
          <span class="file-name">${file.name}</span>
          <span class="file-size">${(file.size / 1024).toFixed(1)} KB</span>
        `;
        preview.appendChild(item);
      });
    });
  });
}

function initImagePreview() {
  document.querySelectorAll('.image-upload-input').forEach((input) => {
    input.addEventListener('change', () => {
      const preview = document.getElementById(input.dataset.preview);
      if (!preview || !input.files.length) return;
      preview.innerHTML = '';
      Array.from(input.files).forEach((file) => {
        const reader = new FileReader();
        reader.onload = (e) => {
          const img = document.createElement('img');
          img.src = e.target.result;
          img.className = 'image-preview-thumb';
          img.alt = file.name;
          preview.appendChild(img);
        };
        reader.readAsDataURL(file);
      });
    });
  });
}

function initDatePicker() {
  document.querySelectorAll('.date-picker-input').forEach((input) => {
    if (!input.type === 'date') {
      input.setAttribute('type', 'date');
    }
    if (input.dataset.min) input.setAttribute('min', input.dataset.min);
    if (input.dataset.max) input.setAttribute('max', input.dataset.max);
  });
}

function initDynamicDropdowns() {
  const chains = document.querySelectorAll('[data-dropdown-chain]');
  if (!chains.length) return;
  const data = {
    departments: {
      'Computer Science': ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Sem 6'],
      'Mathematics': ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Sem 6'],
      'Physics': ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Sem 6'],
    },
    semesters: {
      'Sem 1': ['Mathematics I', 'Physics', 'Chemistry', 'Programming Basics'],
      'Sem 2': ['Mathematics II', 'Data Structures', 'Digital Logic', 'English'],
      'Sem 3': ['Algorithms', 'Database Systems', 'Computer Networks', 'OS'],
      'Sem 4': ['Software Engineering', 'Web Technologies', 'AI Basics', 'Compiler Design'],
      'Sem 5': ['Machine Learning', 'Cloud Computing', 'Cyber Security', 'Major Project I'],
      'Sem 6': ['Deep Learning', 'DevOps', 'Blockchain', 'Major Project II'],
    },
  };
  chains.forEach((chain) => {
    const levels = JSON.parse(chain.dataset.dropdownChain);
    const selects = levels.map((id) => document.getElementById(id)).filter(Boolean);
    if (selects.length < 2) return;
    selects.forEach((select, index) => {
      if (index === 0) {
        select.addEventListener('change', () => {
          const selected = select.value;
          const next = selects[1];
          if (!next) return;
          next.innerHTML = '<option value="">Select...</option>';
          const options = data[select.dataset.source || 'departments']?.[selected] || [];
          options.forEach((opt) => {
            const option = document.createElement('option');
            option.value = opt;
            option.textContent = opt;
            next.appendChild(option);
          });
          for (let i = 2; i < selects.length; i++) {
            selects[i].innerHTML = '<option value="">Select...</option>';
          }
        });
      } else if (index < levels.length - 1) {
        select.addEventListener('change', () => {
          const selected = select.value;
          const next = selects[index + 1];
          if (!next) return;
          next.innerHTML = '<option value="">Select...</option>';
          const options = data[select.dataset.source || 'semesters']?.[selected] || [];
          options.forEach((opt) => {
            const option = document.createElement('option');
            option.value = opt;
            option.textContent = opt;
            next.appendChild(option);
          });
        });
      }
    });
  });
}

// ============================================================
// 7. FOCUS MODE FEATURES
// ============================================================
const focusState = {
  mode: 'pomodoro',
  pomodoro: { work: 25 * 60, break: 5 * 60 },
  custom: { time: 25 * 60 },
  currentTime: 25 * 60,
  isRunning: false,
  isBreak: false,
  interval: null,
  sessionsCompleted: 0,
  totalStudyTime: 0,
  dailyGoal: 4,
  tasksCompleted: 0,
  quoteIndex: 0,
  soundEnabled: false,
  soundVolume: 0.5,
  ambientAudio: null,
};

const focusQuotes = [
  'The secret of getting ahead is getting started. — Mark Twain',
  'Focus on being productive instead of busy. — Tim Ferriss',
  'The key is not to prioritize what\'s on your schedule, but to schedule your priorities. — Stephen Covey',
  'Do the hard jobs first. The easy jobs will take care of themselves. — Dale Carnegie',
  'Concentrate all your thoughts upon the work in hand. — Alexander Graham Bell',
  'It is not enough to be busy; so are the ants. The question is: what are we busy about? — Henry David Thoreau',
  'The only way to do great work is to love what you do. — Steve Jobs',
  'Don\'t watch the clock; do what it does. Keep going. — Sam Levenson',
  'Work hard in silence, let your success make the noise. — Frank Ocean',
  'The difference between ordinary and extraordinary is that little extra. — Jimmy Johnson',
  'Success is the sum of small efforts, repeated day in and day out. — Robert Collier',
  'You don\'t have to be extreme, just consistent. — Unknown',
];

function initFocusMode() {
  if (!document.querySelector('.focus-mode-page')) return;
  loadFocusStats();
  initTimerControls();
  initTaskChecklist();
  initQuoteDisplay();
  initAmbientSounds();
  initFullscreenToggle();
  initPomodoroTabs();
  document.querySelector('.focus-mode-page').addEventListener('click', (e) => {
    const target = e.target.closest('.btn-start-session, .btn-pause-session, .btn-reset-session');
    if (target) {
          if (target.classList.contains('btn-start-session')) startTimer();
          else if (target.classList.contains('btn-pause-session')) pauseTimer();
          else if (target.classList.contains('btn-reset-session')) resetTimer();
        }
  });
}

function loadFocusStats() {
  const saved = localStorage.getItem('focusStats');
  if (saved) {
    try {
      const stats = JSON.parse(saved);
      focusState.sessionsCompleted = stats.sessionsCompleted || 0;
      focusState.totalStudyTime = stats.totalStudyTime || 0;
      focusState.dailyGoal = stats.dailyGoal || 4;
      const today = new Date().toDateString();
      if (stats.date === today) {
        focusState.tasksCompleted = stats.tasksCompleted || 0;
      } else {
        focusState.tasksCompleted = 0;
        localStorage.setItem('focusStats', JSON.stringify({ ...stats, date: today, tasksCompleted: 0 }));
      }
    } catch (e) { /* ignore */ }
  }
  updateFocusStatsUI();
}

function saveFocusStats() {
  const today = new Date().toDateString();
  const stats = {
    sessionsCompleted: focusState.sessionsCompleted,
    totalStudyTime: focusState.totalStudyTime,
    dailyGoal: focusState.dailyGoal,
    tasksCompleted: focusState.tasksCompleted,
    date: today,
  };
  localStorage.setItem('focusStats', JSON.stringify(stats));
}

function updateFocusStatsUI() {
  const sessionsEl = document.getElementById('sessions-count');
  const timeEl = document.getElementById('total-time');
  const goalEl = document.getElementById('daily-goal-progress');
  if (sessionsEl) sessionsEl.textContent = focusState.sessionsCompleted;
  if (timeEl) {
    const hours = Math.floor(focusState.totalStudyTime / 3600);
    const mins = Math.floor((focusState.totalStudyTime % 3600) / 60);
    timeEl.textContent = `${hours}h ${mins}m`;
  }
  if (goalEl) {
    const progress = focusState.dailyGoal > 0 ? Math.min(focusState.sessionsCompleted / focusState.dailyGoal * 100, 100) : 0;
    goalEl.style.width = `${progress}%`;
    goalEl.textContent = `${Math.round(progress)}%`;
  }
}

function initTimerControls() {
  const display = document.getElementById('timer-display');
  if (!display) return;
  const svgCircle = display.querySelector('.timer-circle');
  if (svgCircle) {
    const radius = svgCircle.r.baseVal.value;
    const circumference = 2 * Math.PI * radius;
    svgCircle.style.strokeDasharray = `${circumference}`;
    svgCircle.style.strokeDashoffset = '0';
    focusState._circumference = circumference;
    focusState._svgCircle = svgCircle;
  }
  focusState.currentTime = focusState.pomodoro.work;
  updateTimerDisplay();
}

function updateTimerDisplay() {
  const display = document.getElementById('timer-display');
  if (!display) return;
  const timeEl = display.querySelector('.timer-time');
  const labelEl = display.querySelector('.timer-label');
  const mins = Math.floor(focusState.currentTime / 60);
  const secs = focusState.currentTime % 60;
  if (timeEl) timeEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
  if (labelEl) {
    labelEl.textContent = focusState.isBreak ? 'Break Time' : 'Focus Time';
    labelEl.className = `timer-label ${focusState.isBreak ? 'text-green' : 'text-primary'}`;
  }
  const total = focusState.isBreak ? focusState.pomodoro.break : focusState.pomodoro.work;
  if (focusState._svgCircle && focusState._circumference) {
    const offset = focusState._circumference * (1 - focusState.currentTime / total);
    focusState._svgCircle.style.strokeDashoffset = offset;
  }
}

function startTimer() {
  if (focusState.isRunning) return;
  focusState.isRunning = true;
  focusState.interval = setInterval(() => {
    focusState.currentTime--;
    updateTimerDisplay();
    if (focusState.currentTime <= 0) {
      clearInterval(focusState.interval);
      focusState.isRunning = false;
      timerComplete();
    }
  }, 1000);
  document.querySelectorAll('.btn-start-session').forEach((btn) => btn.classList.add('d-none'));
  document.querySelectorAll('.btn-pause-session').forEach((btn) => btn.classList.remove('d-none'));
}

function pauseTimer() {
  if (!focusState.isRunning) return;
  clearInterval(focusState.interval);
  focusState.isRunning = false;
  document.querySelectorAll('.btn-pause-session').forEach((btn) => btn.classList.add('d-none'));
  document.querySelectorAll('.btn-start-session').forEach((btn) => btn.classList.remove('d-none'));
}

function resetTimer() {
  clearInterval(focusState.interval);
  focusState.isRunning = false;
  focusState.isBreak = false;
  focusState.currentTime = focusState.pomodoro.work;
  updateTimerDisplay();
  document.querySelectorAll('.btn-pause-session').forEach((btn) => btn.classList.add('d-none'));
  document.querySelectorAll('.btn-start-session').forEach((btn) => btn.classList.remove('d-none'));
}

function timerComplete() {
  if (focusState.isBreak) {
    focusState.isBreak = false;
    focusState.currentTime = focusState.pomodoro.work;
    showToast('Break over! Time to focus.', 'info');
  } else {
    focusState.isBreak = true;
    focusState.currentTime = focusState.pomodoro.break;
    focusState.sessionsCompleted++;
    focusState.totalStudyTime += focusState.pomodoro.work;
    saveFocusStats();
    updateFocusStatsUI();
    showToast('Great job! Take a break.', 'success');
  }
  playTimerNotification();
  updateTimerDisplay();
}

function playTimerNotification() {
  if (focusState.soundEnabled) {
    try {
      const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      osc.connect(gain);
      gain.connect(audioCtx.destination);
      osc.frequency.value = 800;
      osc.type = 'sine';
      gain.gain.value = 0.3;
      osc.start();
      osc.stop(audioCtx.currentTime + 0.5);
    } catch (e) { /* silent fallback */ }
  }
  if ('Notification' in window && Notification.permission === 'granted') {
    new Notification('Focus Mode', {
      body: focusState.isBreak ? 'Break time is over!' : 'Pomodoro session complete!',
      icon: '/assets/img/favicon.png',
    });
  }
}

function initTaskChecklist() {
  const container = document.getElementById('task-checklist');
  const input = document.getElementById('task-input');
  const addBtn = document.getElementById('add-task-btn');
  if (!container) return;
  loadTasks();
  if (addBtn && input) {
    addBtn.addEventListener('click', () => addTask(input.value.trim()));
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        addTask(input.value.trim());
      }
    });
  }
  container.addEventListener('click', (e) => {
    const item = e.target.closest('.task-item');
    if (!item) return;
    if (e.target.closest('.task-check')) {
      item.classList.toggle('task-completed');
      if (item.classList.contains('task-completed')) focusState.tasksCompleted++;
      else focusState.tasksCompleted = Math.max(0, focusState.tasksCompleted - 1);
      saveFocusStats();
      updateFocusStatsUI();
      saveTasks();
    } else if (e.target.closest('.task-delete')) {
      if (item.classList.contains('task-completed')) {
        focusState.tasksCompleted = Math.max(0, focusState.tasksCompleted - 1);
        saveFocusStats();
        updateFocusStatsUI();
      }
      item.remove();
      saveTasks();
    }
  });
}

function addTask(text) {
  if (!text) return;
  const container = document.getElementById('task-checklist');
  const input = document.getElementById('task-input');
  if (!container) return;
  const item = document.createElement('div');
  item.className = 'task-item';
  item.innerHTML = `
    <input type="checkbox" class="task-check">
    <span class="task-text">${text}</span>
    <button class="task-delete"><i class="fas fa-trash"></i></button>
  `;
  container.appendChild(item);
  if (input) input.value = '';
  saveTasks();
}

function saveTasks() {
  const container = document.getElementById('task-checklist');
  if (!container) return;
  const tasks = [];
  container.querySelectorAll('.task-item').forEach((item) => {
    tasks.push({
      text: item.querySelector('.task-text')?.textContent || '',
      completed: item.classList.contains('task-completed'),
    });
  });
  localStorage.setItem('focusTasks', JSON.stringify(tasks));
}

function loadTasks() {
  const container = document.getElementById('task-checklist');
  if (!container) return;
  const saved = localStorage.getItem('focusTasks');
  if (!saved) return;
  try {
    const tasks = JSON.parse(saved);
    tasks.forEach((task) => {
      const item = document.createElement('div');
      item.className = `task-item${task.completed ? ' task-completed' : ''}`;
      item.innerHTML = `
        <input type="checkbox" class="task-check" ${task.completed ? 'checked' : ''}>
        <span class="task-text">${task.text}</span>
        <button class="task-delete"><i class="fas fa-trash"></i></button>
      `;
      container.appendChild(item);
    });
  } catch (e) { /* ignore */ }
}

function initQuoteDisplay() {
  const container = document.getElementById('quote-display');
  if (!container) return;
  focusState.quoteIndex = Math.floor(Math.random() * focusQuotes.length);
  container.textContent = focusQuotes[focusState.quoteIndex];
  const nextBtn = document.getElementById('next-quote-btn');
  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      focusState.quoteIndex = (focusState.quoteIndex + 1) % focusQuotes.length;
      container.textContent = focusQuotes[focusState.quoteIndex];
      container.style.opacity = '0';
      requestAnimationFrame(() => {
        container.style.transition = 'opacity 0.5s';
        container.style.opacity = '1';
      });
    });
  }
}

function initAmbientSounds() {
  const playBtn = document.getElementById('ambient-play-btn');
  const volumeSlider = document.getElementById('ambient-volume');
  const soundSelect = document.getElementById('ambient-sound-select');
  if (!playBtn) return;
  const sounds = {
    rain: 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
    ocean: 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3',
    forest: 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3',
    white: 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3',
  };
  playBtn.addEventListener('click', () => {
    if (focusState.ambientAudio) {
      focusState.ambientAudio.pause();
      focusState.ambientAudio = null;
      focusState.soundEnabled = false;
      playBtn.innerHTML = '<i class="fas fa-play"></i> Play';
    } else {
      const selected = soundSelect ? soundSelect.value : 'rain';
      const src = sounds[selected] || sounds.rain;
      focusState.ambientAudio = new Audio(src);
      focusState.ambientAudio.loop = true;
      focusState.ambientAudio.volume = focusState.soundVolume;
      focusState.ambientAudio.play().catch(() => { /* autoplay blocked */ });
      focusState.soundEnabled = true;
      playBtn.innerHTML = '<i class="fas fa-pause"></i> Pause';
    }
  });
  if (volumeSlider) {
    volumeSlider.addEventListener('input', () => {
      focusState.soundVolume = parseFloat(volumeSlider.value);
      if (focusState.ambientAudio) {
        focusState.ambientAudio.volume = focusState.soundVolume;
      }
    });
  }
  if (soundSelect) {
    soundSelect.addEventListener('change', () => {
      if (focusState.ambientAudio) {
        focusState.ambientAudio.pause();
        focusState.ambientAudio = null;
        focusState.soundEnabled = false;
        playBtn.innerHTML = '<i class="fas fa-play"></i> Play';
      }
    });
  }
  if ('Notification' in window && Notification.permission === 'default') {
    Notification.requestPermission();
  }
}

function initFullscreenToggle() {
  const btn = document.getElementById('fullscreen-toggle');
  if (!btn) return;
  btn.addEventListener('click', () => {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen().catch(() => { /* ignore */ });
      btn.innerHTML = '<i class="fas fa-compress"></i>';
    } else {
      document.exitFullscreen().catch(() => { /* ignore */ });
      btn.innerHTML = '<i class="fas fa-expand"></i>';
    }
  });
  document.addEventListener('fullscreenchange', () => {
    const icon = btn.querySelector('i');
    if (icon) {
      icon.className = document.fullscreenElement ? 'fas fa-compress' : 'fas fa-expand';
    }
  });
}

function initPomodoroTabs() {
  document.querySelectorAll('.pomodoro-tab').forEach((tab) => {
    tab.addEventListener('click', () => {
      if (focusState.isRunning) return;
      document.querySelectorAll('.pomodoro-tab').forEach((t) => t.classList.remove('active'));
      tab.classList.add('active');
      const mode = tab.dataset.mode;
      if (mode === 'pomodoro') {
        focusState.currentTime = focusState.pomodoro.work;
      } else if (mode === 'short-break') {
        focusState.currentTime = focusState.pomodoro.break;
      }
      focusState.isBreak = mode === 'short-break';
      updateTimerDisplay();
    });
  });
}

// ============================================================
// 8. ADMIN PANEL FEATURES
// ============================================================
function initAdminPanel() {
  if (!document.querySelector('.admin-panel')) return;
  initCrudForms();
  initBulkDelete();
  initToggleSwitches();
  initDragDropUpload();
  initColorPicker();
  initImagePreview();
  initAdminSearch();
  initExport();
  initImport();
  initDynamicFormFields();
  initConfirmDialogs();
  initSettingsForm();
}

function initCrudForms() {
  document.querySelectorAll('.crud-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(form);
      const action = form.dataset.action || 'create';
      const endpoint = form.dataset.endpoint;
      if (!endpoint) return;
      showLoading(true);
      try {
        const response = await fetch(endpoint, {
          method: action === 'delete' ? 'DELETE' : 'POST',
          body: formData,
        });
        const result = await response.json();
        if (result.success) {
          showToast(result.message || 'Operation successful!', 'success');
          if (form.dataset.redirect) window.location.href = form.dataset.redirect;
        } else {
          showToast(result.message || 'Operation failed.', 'error');
        }
      } catch (err) {
        showToast('An error occurred. Please try again.', 'error');
      } finally {
        showLoading(false);
      }
    });
  });
  document.querySelectorAll('.btn-edit').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      const row = btn.closest('tr');
      if (!row) return;
      document.querySelectorAll('.edit-form-field').forEach((field) => {
        const fieldName = field.dataset.field;
        const cell = row.querySelector(`[data-cell="${fieldName}"]`);
        if (cell) field.value = cell.textContent.trim();
      });
      const form = document.getElementById('edit-form');
      if (form) {
        form.dataset.editId = id;
        form.classList.remove('d-none');
      }
    });
  });
  document.querySelectorAll('.btn-delete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.id;
      const endpoint = btn.dataset.endpoint;
      const confirmed = await confirmAction('Are you sure you want to delete this item?');
      if (!confirmed || !endpoint) return;
      showLoading(true);
      try {
        const response = await fetch(endpoint, {
          method: 'DELETE',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id }),
        });
        const result = await response.json();
        if (result.success) {
          showToast('Deleted successfully!', 'success');
          btn.closest('tr')?.remove();
        } else {
          showToast(result.message || 'Delete failed.', 'error');
        }
      } catch (err) {
        showToast('An error occurred.', 'error');
      } finally {
        showLoading(false);
      }
    });
  });
}

function initBulkDelete() {
  const btn = document.getElementById('bulk-delete-btn');
  if (!btn) return;
  btn.addEventListener('click', async () => {
    const checked = document.querySelectorAll('.bulk-checkbox:checked');
    if (!checked.length) {
      showToast('Select items to delete.', 'warning');
      return;
    }
    const ids = Array.from(checked).map((cb) => cb.value);
    const confirmed = await confirmAction(`Delete ${ids.length} item(s)?`);
    if (!confirmed) return;
    const endpoint = btn.dataset.endpoint;
    if (!endpoint) return;
    showLoading(true);
    try {
      const response = await fetch(endpoint, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ids }),
      });
      const result = await response.json();
      if (result.success) {
        showToast(`${ids.length} item(s) deleted.`, 'success');
        checked.forEach((cb) => cb.closest('tr')?.remove());
      } else {
        showToast(result.message || 'Bulk delete failed.', 'error');
      }
    } catch (err) {
      showToast('An error occurred.', 'error');
    } finally {
      showLoading(false);
    }
  });
}

function initToggleSwitches() {
  document.querySelectorAll('.toggle-switch').forEach((toggle) => {
    toggle.addEventListener('change', async () => {
      const id = toggle.dataset.id;
      const endpoint = toggle.dataset.endpoint;
      const field = toggle.dataset.field || 'status';
      const value = toggle.checked ? 1 : 0;
      if (!endpoint) return;
      try {
        const response = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, field, value }),
        });
        const result = await response.json();
        if (result.success) {
          showToast('Status updated.', 'success');
        } else {
          toggle.checked = !toggle.checked;
          showToast('Update failed.', 'error');
        }
      } catch (err) {
        toggle.checked = !toggle.checked;
        showToast('An error occurred.', 'error');
      }
    });
  });
}

function initDragDropUpload() {
  document.querySelectorAll('.drag-drop-zone').forEach((zone) => {
    const input = zone.querySelector('.file-upload-input');
    const preview = zone.querySelector('.upload-preview');
    zone.addEventListener('dragover', (e) => {
      e.preventDefault();
      zone.classList.add('drag-over');
    });
    zone.addEventListener('dragleave', () => {
      zone.classList.remove('drag-over');
    });
    zone.addEventListener('drop', (e) => {
      e.preventDefault();
      zone.classList.remove('drag-over');
      if (input && e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
      }
    });
    zone.addEventListener('click', () => input?.click());
    if (input) {
      input.addEventListener('change', () => {
        if (!preview || !input.files.length) return;
        preview.innerHTML = '';
        Array.from(input.files).forEach((file) => {
          const reader = new FileReader();
          reader.onload = (e) => {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'upload-thumb';
            preview.appendChild(img);
          };
          reader.readAsDataURL(file);
        });
      });
    }
  });
}

function initColorPicker() {
  document.querySelectorAll('.color-picker-input').forEach((input) => {
    const preview = document.getElementById(input.dataset.preview);
    if (preview) {
      preview.style.backgroundColor = input.value;
      input.addEventListener('input', () => {
        preview.style.backgroundColor = input.value;
      });
    }
  });
}

function initAdminSearch() {
  document.querySelectorAll('.admin-search-input').forEach((input) => {
    input.addEventListener(
      'input',
      debounce((e) => {
        const query = e.target.value.toLowerCase().trim();
        const table = input.closest('.table-container')?.querySelector('table tbody');
        if (!table) return;
        table.querySelectorAll('tr').forEach((row) => {
          const text = row.textContent.toLowerCase();
          row.style.display = text.includes(query) ? '' : 'none';
        });
      }, 300)
    );
  });
}

function initExport() {
  document.querySelectorAll('.btn-export').forEach((btn) => {
    btn.addEventListener('click', () => {
      const table = document.getElementById(btn.dataset.table);
      const format = btn.dataset.format || 'csv';
      if (!table) return;
      const rows = Array.from(table.querySelectorAll('tr'));
      const csv = rows
        .map((row) =>
          Array.from(row.querySelectorAll('th, td'))
            .map((cell) => `"${cell.textContent.trim().replace(/"/g, '""')}"`)
            .join(',')
        )
        .join('\n');
      if (format === 'csv') {
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `${btn.dataset.filename || 'export'}.csv`;
        link.click();
        URL.revokeObjectURL(link.href);
        showToast('Export complete!', 'success');
      }
    });
  });
}

function initImport() {
  const importBtn = document.getElementById('import-btn');
  const importInput = document.getElementById('import-file-input');
  if (!importBtn || !importInput) return;
  importBtn.addEventListener('click', () => importInput.click());
  importInput.addEventListener('change', async () => {
    if (!importInput.files.length) return;
    const file = importInput.files[0];
    const formData = new FormData();
    formData.append('file', file);
    const endpoint = importBtn.dataset.endpoint;
    if (!endpoint) return;
    showLoading(true);
    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        body: formData,
      });
      const result = await response.json();
      if (result.success) {
        showToast('Import successful!', 'success');
        setTimeout(() => window.location.reload(), 1000);
      } else {
        showToast(result.message || 'Import failed.', 'error');
      }
    } catch (err) {
      showToast('An error occurred during import.', 'error');
    } finally {
      showLoading(false);
      importInput.value = '';
    }
  });
}

function initDynamicFormFields() {
  document.querySelectorAll('.dynamic-field-container').forEach((container) => {
    const addBtn = container.querySelector('.add-field-row');
    const tbody = container.querySelector('.dynamic-fields-body');
    if (!addBtn || !tbody) return;
    addBtn.addEventListener('click', () => {
      const template = container.querySelector('.field-row-template');
      if (!template) return;
      const row = template.content.cloneNode(true);
      const rows = tbody.querySelectorAll('.field-row');
      row.querySelectorAll('[name]').forEach((el) => {
        el.name = el.name.replace('__INDEX__', rows.length);
        el.value = '';
      });
      const deleteBtn = row.querySelector('.remove-field-row');
      if (deleteBtn) {
        deleteBtn.addEventListener('click', () => {
          const parentRow = deleteBtn.closest('.field-row');
          if (parentRow) parentRow.remove();
        });
      }
      tbody.appendChild(row);
    });
    tbody.addEventListener('click', (e) => {
      const btn = e.target.closest('.remove-field-row');
      if (btn) {
        const row = btn.closest('.field-row');
        if (row) row.remove();
      }
    });
  });
}

function initConfirmDialogs() {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', async (e) => {
      const message = el.dataset.confirm || 'Are you sure?';
      const confirmed = await confirmAction(message);
      if (!confirmed) e.preventDefault();
    });
  });
}

function initSettingsForm() {
  const form = document.getElementById('settings-form');
  if (!form) return;
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(form);
    const endpoint = form.dataset.endpoint;
    if (!endpoint) return;
    showLoading(true);
    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        body: formData,
      });
      const result = await response.json();
      if (result.success) {
        showToast('Settings saved!', 'success');
      } else {
        showToast(result.message || 'Failed to save settings.', 'error');
      }
    } catch (err) {
      showToast('An error occurred.', 'error');
    } finally {
      showLoading(false);
    }
  });
}

// ============================================================
// 9. COMMON FEATURES
// ============================================================
function initCommonFeatures() {
  initCloseButtons();
  initModals();
  initTooltips();
  initDropdowns();
  initSmoothScroll();
  initBackToTop();
  initToasts();
}

function initCloseButtons() {
  document.querySelectorAll('.close-btn, .btn-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.closest('.modal, .alert, .toast, .popup');
      if (target) {
        target.classList.remove('active', 'show');
        target.style.display = 'none';
      }
    });
  });
}

function initModals() {
  document.querySelectorAll('.modal-trigger').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const targetId = trigger.dataset.modal || trigger.getAttribute('href');
      if (!targetId) return;
      const modal = document.querySelector(targetId);
      if (modal) {
        modal.classList.add('active');
        modal.style.display = 'flex';
      }
    });
  });
  document.querySelectorAll('.modal').forEach((modal) => {
    modal.addEventListener('click', (e) => {
      if (e.target === modal && modal.dataset.closeOnOverlay !== 'false') {
        modal.classList.remove('active');
        modal.style.display = 'none';
      }
    });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal.active').forEach((modal) => {
        modal.classList.remove('active');
        modal.style.display = 'none';
      });
    }
  });
}

function initTooltips() {
  document.querySelectorAll('[data-tooltip]').forEach((el) => {
    let tooltipEl = null;
    el.addEventListener('mouseenter', () => {
      const text = el.dataset.tooltip;
      if (!text) return;
      tooltipEl = document.createElement('div');
      tooltipEl.className = 'custom-tooltip';
      tooltipEl.textContent = text;
      document.body.appendChild(tooltipEl);
      const rect = el.getBoundingClientRect();
      tooltipEl.style.left = `${rect.left + rect.width / 2 - tooltipEl.offsetWidth / 2}px`;
      tooltipEl.style.top = `${rect.top - tooltipEl.offsetHeight - 8}px`;
    });
    el.addEventListener('mouseleave', () => {
      if (tooltipEl) {
        tooltipEl.remove();
        tooltipEl = null;
      }
    });
  });
}

function initDropdowns() {
  document.querySelectorAll('.dropdown-toggle').forEach((toggle) => {
    toggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const menu = toggle.nextElementSibling;
      if (menu && menu.classList.contains('dropdown-menu')) {
        menu.classList.toggle('show');
      }
    });
  });
  document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-menu.show').forEach((menu) => {
      menu.classList.remove('show');
    });
  });
}

function initSmoothScroll() {
  document.querySelectorAll('.scroll-link').forEach((link) => {
    link.addEventListener('click', (e) => {
      const target = document.querySelector(link.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });
}

function initBackToTop() {
  const btn = document.getElementById('back-to-top');
  if (!btn) return;
  window.addEventListener('scroll', () => {
    btn.classList.toggle('visible', window.scrollY > 300);
  });
  btn.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
}

function initToasts() {
  const container = document.getElementById('toast-container');
  if (!container) {
    const div = document.createElement('div');
    div.id = 'toast-container';
    div.className = 'toast-container';
    document.body.appendChild(div);
  }
}

// ============================================================
// 10. AJAX/API FUNCTIONS
// ============================================================
const API_BASE = window.location.origin + '/college-management-system/api';

async function apiRequest(endpoint, options = {}) {
  const config = {
    headers: { 'Content-Type': 'application/json', ...options.headers },
    ...options,
  };
  if (config.body && typeof config.body === 'object' && !(config.body instanceof FormData)) {
    config.body = JSON.stringify(config.body);
  }
  if (config.body instanceof FormData) {
    delete config.headers['Content-Type'];
  }
  try {
    const response = await fetch(`${API_BASE}/${endpoint}`, config);
    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}));
      throw new Error(errorData.message || `HTTP ${response.status}`);
    }
    return await response.json();
  } catch (error) {
    throw error;
  }
}

async function loginUser(email, password, role = 'student') {
  showLoading(true);
  try {
    const result = await apiRequest('login.php', {
      method: 'POST',
      body: { email, password, role },
    });
    if (result.success) {
      showToast('Login successful!', 'success');
      if (result.redirect) setTimeout(() => { window.location.href = result.redirect; }, 500);
    } else {
      showToast(result.message || 'Invalid credentials.', 'error');
    }
    return result;
  } catch (error) {
    showToast('Login failed. Please try again.', 'error');
    return { success: false, message: error.message };
  } finally {
    showLoading(false);
  }
}

async function logoutUser() {
  showLoading(true);
  try {
    const result = await apiRequest('logout.php', { method: 'POST' });
    if (result.success) {
      showToast('Logged out successfully.', 'success');
      setTimeout(() => { window.location.href = 'login.html'; }, 500);
    }
    return result;
  } catch (error) {
    showToast('Logout failed.', 'error');
    return { success: false };
  } finally {
    showLoading(false);
  }
}

async function fetchDashboardData() {
  try {
    const result = await apiRequest('dashboard.php', { method: 'GET' });
    if (result.success && result.data) {
      updateDashboardUI(result.data);
    }
    return result;
  } catch (error) {
    showToast('Failed to load dashboard data.', 'error');
    return { success: false };
  }
}

async function fetchNotifications() {
  try {
    const result = await apiRequest('notifications.php', { method: 'GET' });
    if (result.success && result.data) {
      renderNotifications(result.data);
    }
    return result;
  } catch (error) {
    return { success: false, data: [] };
  }
}

async function markNotificationRead(id) {
  try {
    return await apiRequest('notifications.php', {
      method: 'POST',
      body: { action: 'mark_read', id },
    });
  } catch (error) {
    return { success: false };
  }
}

function updateDashboardUI(data) {
  Object.keys(data).forEach((key) => {
    const el = document.getElementById(`stat-${key}`);
    if (el) el.textContent = formatNumber(data[key]);
  });
}

function renderNotifications(notifications) {
  const container = document.getElementById('notifications-list');
  if (!container) return;
  if (!notifications.length) {
    container.innerHTML = '<li class="notification-empty">No notifications</li>';
    return;
  }
  container.innerHTML = notifications
    .map(
      (n) => `
      <li class="notification-item ${n.read ? '' : 'unread'}" data-id="${n.id}">
        <div class="notification-content">
          <p>${n.message}</p>
          <small>${timeAgo(n.created_at)}</small>
        </div>
        ${n.read ? '' : '<button class="mark-read-btn"><i class="fas fa-circle"></i></button>'}
      </li>`
    )
    .join('');
  container.querySelectorAll('.mark-read-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const item = btn.closest('.notification-item');
      if (!item) return;
      await markNotificationRead(item.dataset.id);
      item.classList.remove('unread');
      btn.remove();
    });
  });
}

// Expose to global scope for inline HTML usage
window.toggleDarkMode = toggleDarkMode;
window.toggleSidebar = toggleSidebar;
window.closeSidebar = closeSidebar;
window.loginUser = loginUser;
window.logoutUser = logoutUser;
window.showToast = showToast;
window.confirmAction = confirmAction;
window.showLoading = showLoading;
window.formatNumber = formatNumber;
window.formatDate = formatDate;
window.timeAgo = timeAgo;
window.generateId = generateId;
window.getQueryParam = getQueryParam;
window.validateEmail = validateEmail;
window.validatePhone = validatePhone;
