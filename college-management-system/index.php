<?php
/**
 * Smart College Management System - Landing Page
 */
$is_landing = true;
define('PAGE_TITLE', 'Home');
require_once __DIR__ . '/includes/header.php';
?>

<style>
.navbar-landing {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    padding: 1rem 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: all var(--transition-base);
    background: transparent;
}
.navbar-landing.scrolled {
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--glass-border);
    box-shadow: var(--glass-shadow);
    padding: 0.6rem 2rem;
}
.navbar-brand {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #fff;
    font-weight: 800;
    font-size: 1.25rem;
}
.navbar-brand .brand-logo {
    width: 40px;
    height: 40px;
    background: var(--gradient-primary);
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    color: white;
}
.navbar-links {
    display: flex;
    align-items: center;
    gap: 2rem;
    list-style: none;
    margin: 0;
    padding: 0;
}
.navbar-links a {
    color: rgba(255,255,255,0.8);
    font-weight: 500;
    font-size: 0.9rem;
    transition: color var(--transition-fast);
    position: relative;
}
.navbar-links a::after {
    content: '';
    position: absolute;
    bottom: -4px;
    left: 0;
    width: 0;
    height: 2px;
    background: var(--gradient-primary);
    transition: width var(--transition-base);
    border-radius: 2px;
}
.navbar-links a:hover { color: #fff; }
.navbar-links a:hover::after { width: 100%; }
.navbar-actions { display: flex; align-items: center; gap: 1rem; }

.section-title {
    font-size: clamp(1.75rem, 4vw, 2.5rem);
    font-weight: 800;
    text-align: center;
    margin-bottom: 0.75rem;
    color: var(--text);
}
.section-subtitle {
    text-align: center;
    color: var(--text-muted);
    max-width: 600px;
    margin: 0 auto 3rem;
    font-size: 1.05rem;
}

.about-section {
    padding: 6rem 2rem;
    background: var(--bg);
}
.about-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4rem;
    max-width: 1200px;
    margin: 0 auto;
    align-items: center;
}
.about-image {
    position: relative;
    border-radius: var(--radius-xl);
    overflow: hidden;
    box-shadow: var(--shadow-xl);
}
.about-image img {
    width: 100%;
    height: auto;
    display: block;
}
.about-image::before {
    content: '';
    position: absolute;
    inset: 0;
    background: var(--gradient-primary);
    opacity: 0.1;
    z-index: 1;
}
.about-image .about-icon-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 6rem;
    color: rgba(255,255,255,0.15);
    z-index: 1;
}
.about-content h2 {
    font-size: 2rem;
    font-weight: 800;
    margin-bottom: 1rem;
    color: var(--text);
}
.about-content p {
    color: var(--text-secondary);
    line-height: 1.8;
    margin-bottom: 1.5rem;
}
.about-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin-top: 2rem;
}
.about-stat {
    text-align: center;
    padding: 1.25rem;
    background: var(--bg-alt);
    border-radius: var(--radius-md);
    border: 1px solid var(--border);
}
.about-stat .number {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--primary);
}
.about-stat .label {
    font-size: 0.8rem;
    color: var(--text-muted);
    margin-top: 0.25rem;
}

.testimonials-section {
    padding: 6rem 2rem;
    background: var(--bg-alt);
    overflow: hidden;
}
.testimonials-carousel {
    max-width: 800px;
    margin: 0 auto;
    position: relative;
}
.testimonial-card {
    padding: 2.5rem;
    text-align: center;
    display: none;
    animation: fadeInUp 0.5s ease forwards;
}
.testimonial-card.active { display: block; }
.testimonial-card .quote-icon {
    font-size: 2rem;
    color: var(--primary);
    opacity: 0.3;
    margin-bottom: 1rem;
}
.testimonial-card blockquote {
    font-size: 1.1rem;
    color: var(--text-secondary);
    line-height: 1.8;
    font-style: italic;
    margin-bottom: 1.5rem;
}
.testimonial-card .testimonial-author {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
}
.testimonial-card .testimonial-author .avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--gradient-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
}
.testimonial-card .testimonial-author .info h6 {
    font-weight: 700;
    color: var(--text);
    margin: 0;
}
.testimonial-card .testimonial-author .info span {
    font-size: 0.8rem;
    color: var(--text-muted);
}
.testimonial-controls {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-top: 2rem;
}
.testimonial-controls button {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--bg-card);
    border: 1px solid var(--border);
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all var(--transition-fast);
    cursor: pointer;
}
.testimonial-controls button:hover {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}
.testimonial-dots {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 1rem;
}
.testimonial-dots .dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--border);
    cursor: pointer;
    transition: all var(--transition-fast);
}
.testimonial-dots .dot.active {
    background: var(--primary);
    width: 28px;
    border-radius: 5px;
}

.contact-section {
    padding: 6rem 2rem;
    background: var(--bg);
}
.contact-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    max-width: 1100px;
    margin: 0 auto;
}
.contact-form-wrapper .form-group { margin-bottom: 1.25rem; }
.contact-form-wrapper textarea { min-height: 120px; resize: vertical; }
.contact-info-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
}
.contact-info-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.25rem;
}
.contact-info-card .info-icon {
    width: 48px;
    height: 48px;
    border-radius: var(--radius-md);
    background: var(--gradient-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
    flex-shrink: 0;
}
.contact-info-card .info-content h6 {
    font-weight: 700;
    color: var(--text);
    margin: 0 0 0.2rem;
}
.contact-info-card .info-content p {
    font-size: 0.85rem;
    color: var(--text-muted);
    margin: 0;
}
.map-placeholder {
    margin-top: 1rem;
    height: 200px;
    border-radius: var(--radius-lg);
    background: var(--bg-alt);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-muted);
    border: 1px solid var(--border);
    font-size: 0.9rem;
}

@media (max-width: 992px) {
    .about-grid { grid-template-columns: 1fr; gap: 2rem; }
    .contact-grid { grid-template-columns: 1fr; }
    .navbar-links { display: none; }
    .navbar-landing { padding: 0.75rem 1rem; }
}
@media (max-width: 768px) {
    .about-stats { grid-template-columns: 1fr; }
    .stat-number { font-size: 2rem; }
}
</style>

<!-- Navigation Bar -->
<nav class="navbar-landing" id="navbarLanding">
    <div class="navbar-brand">
        <div class="brand-logo"><i class="fas fa-graduation-cap"></i></div>
        <span><?php echo SITE_NAME; ?></span>
    </div>
    <ul class="navbar-links" id="navbarLinks">
        <li><a href="#hero" class="active">Home</a></li>
        <li><a href="#about">About</a></li>
        <li><a href="#features">Features</a></li>
        <li><a href="#contact">Contact</a></li>
    </ul>
    <div class="navbar-actions">
        <button class="btn btn-outline btn-sm dark-toggle-btn" id="landingDarkToggle" style="border-color:rgba(255,255,255,0.3);color:#fff;padding:0.5rem 0.75rem;">
            <i class="fas fa-moon"></i>
        </button>
        <a href="<?php echo SITE_URL; ?>login.php" class="btn gradient-btn btn-sm">
            <i class="fas fa-sign-in-alt"></i> Login
        </a>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero" id="hero">
    <div class="particles-container">
        <?php for ($i = 1; $i <= 20; $i++): ?>
        <div class="particle" style="left:<?php echo rand(2,98); ?>%;animation-delay:<?php echo rand(0,50)/10; ?>s;animation-duration:<?php echo rand(15,28); ?>s;width:<?php echo rand(3,10); ?>px;height:<?php echo rand(3,10); ?>px;"></div>
        <?php endfor; ?>
    </div>

    <div class="floating-icons">
        <i class="fas fa-book floating-icon"></i>
        <i class="fas fa-graduation-cap floating-icon"></i>
        <i class="fas fa-calculator floating-icon"></i>
        <i class="fas fa-flask floating-icon"></i>
        <i class="fas fa-atom floating-icon"></i>
        <i class="fas fa-pencil-alt floating-icon"></i>
        <i class="fas fa-chart-line floating-icon"></i>
        <i class="fas fa-laptop-code floating-icon"></i>
    </div>

    <div class="hero-content">
        <div class="typing-container">
            <span class="typing-text">Welcome to Smart College Management</span>
        </div>
        <h1>WELCOME TO <span class="highlight">SMART COLLEGE</span><br>MANAGEMENT SYSTEM</h1>
        <p>Everything Students, Faculty, and Administration Need in One Intelligent Digital Platform.</p>
        <div class="hero-buttons">
            <a href="<?php echo SITE_URL; ?>login.php" class="btn gradient-btn btn-lg ripple-btn">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
            <a href="<?php echo SITE_URL; ?>login.php?role=student" class="btn btn-outline btn-lg ripple-btn">
                <i class="fas fa-user-graduate"></i> Student Portal
            </a>
            <a href="<?php echo SITE_URL; ?>login.php?role=faculty" class="btn btn-outline btn-lg ripple-btn">
                <i class="fas fa-chalkboard-teacher"></i> Faculty Portal
            </a>
            <a href="#features" class="btn btn-outline btn-lg ripple-btn smooth-scroll">
                <i class="fas fa-compass"></i> Explore Dashboard
            </a>
        </div>
    </div>
</section>

<!-- Stats Counter Section -->
<section class="stats-section" id="stats">
    <div class="stats-grid">
        <div class="stat-item glass" data-aos="fade-up" data-aos-delay="100">
            <div class="stat-number"><span class="counter" data-target="5000">0</span>+</div>
            <div class="stat-label"><i class="fas fa-users me-2"></i>Students</div>
        </div>
        <div class="stat-item glass" data-aos="fade-up" data-aos-delay="200">
            <div class="stat-number"><span class="counter" data-target="500">0</span>+</div>
            <div class="stat-label"><i class="fas fa-chalkboard-teacher me-2"></i>Faculty</div>
        </div>
        <div class="stat-item glass" data-aos="fade-up" data-aos-delay="300">
            <div class="stat-number"><span class="counter" data-target="200">0</span>+</div>
            <div class="stat-label"><i class="fas fa-book-open me-2"></i>Courses</div>
        </div>
        <div class="stat-item glass" data-aos="fade-up" data-aos-delay="400">
            <div class="stat-number"><span class="counter" data-target="95">0</span>%</div>
            <div class="stat-label"><i class="fas fa-briefcase me-2"></i>Placements</div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features-section" id="features">
    <h2 class="section-title" data-aos="fade-up">Powerful <span class="text-gradient">Features</span></h2>
    <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Everything you need to manage your college journey in one place</p>
    <div class="features-grid">
        <div class="feature-card glass-card" data-aos="fade-up" data-aos-delay="100">
            <div class="feature-icon"><i class="fas fa-calendar-check"></i></div>
            <h3>Attendance Tracking</h3>
            <p>Real-time attendance monitoring with automated notifications and detailed analytics for students and faculty.</p>
        </div>
        <div class="feature-card glass-card" data-aos="fade-up" data-aos-delay="200">
            <div class="feature-icon"><i class="fas fa-chart-bar"></i></div>
            <h3>Results Management</h3>
            <p>Instant access to exam results, GPA calculations, performance analytics, and semester-wise progress tracking.</p>
        </div>
        <div class="feature-card glass-card" data-aos="fade-up" data-aos-delay="300">
            <div class="feature-icon"><i class="fas fa-money-bill-wave"></i></div>
            <h3>Fees Management</h3>
            <p>Online fee payment, payment history, invoice generation, and automated due date reminders.</p>
        </div>
        <div class="feature-card glass-card" data-aos="fade-up" data-aos-delay="400">
            <div class="feature-icon"><i class="fas fa-book"></i></div>
            <h3>Study Materials</h3>
            <p>Access course notes, lecture recordings, reference books, and previous year question papers anytime.</p>
        </div>
        <div class="feature-card glass-card" data-aos="fade-up" data-aos-delay="500">
            <div class="feature-icon"><i class="fas fa-globe"></i></div>
            <h3>NPTEL Courses</h3>
            <p>Enroll in NPTEL online courses, track progress, earn certificates, and enhance your skills.</p>
        </div>
        <div class="feature-card glass-card" data-aos="fade-up" data-aos-delay="600">
            <div class="feature-icon"><i class="fas fa-brain"></i></div>
            <h3>Focus Mode</h3>
            <p>Pomodoro timer, ambient sounds, task management, and motivational quotes for productive study sessions.</p>
        </div>
    </div>
</section>

<!-- About Section -->
<section class="about-section" id="about">
    <div class="about-grid">
        <div class="about-image" data-aos="fade-right">
            <div class="about-icon-overlay">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='600' height='400' viewBox='0 0 600 400'%3E%3Crect width='600' height='400' fill='%231E3A5F'/%3E%3Ccircle cx='150' cy='150' r='60' fill='%232563EB' opacity='0.3'/%3E%3Ccircle cx='450' cy='250' r='80' fill='%2306B6D4' opacity='0.2'/%3E%3Ccircle cx='300' cy='300' r='100' fill='%2310B981' opacity='0.15'/%3E%3Crect x='200' y='140' width='200' height='120' rx='12' fill='rgba(255,255,255,0.08)'/%3E%3Cline x1='230' y1='170' x2='370' y2='170' stroke='rgba(255,255,255,0.2)' stroke-width='3' stroke-linecap='round'/%3E%3Cline x1='230' y1='195' x2='340' y2='195' stroke='rgba(255,255,255,0.15)' stroke-width='3' stroke-linecap='round'/%3E%3Cline x1='230' y1='220' x2='310' y2='220' stroke='rgba(255,255,255,0.1)' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E"
                 alt="College illustration">
        </div>
        <div class="about-content" data-aos="fade-left">
            <h2>Transforming <span class="text-gradient">Education</span> Through Technology</h2>
            <p>Smart College Management System is a comprehensive digital platform designed to streamline every aspect of college administration, academics, and student life. Our intelligent system connects students, faculty, and administrators on a single unified platform.</p>
            <p>With features ranging from automated attendance tracking to real-time result management, we empower educational institutions to focus on what truly matters — delivering quality education and nurturing future leaders.</p>
            <div class="about-stats">
                <div class="about-stat">
                    <div class="number">10+</div>
                    <div class="label">Years Experience</div>
                </div>
                <div class="about-stat">
                    <div class="number">50+</div>
                    <div class="label">Partner Colleges</div>
                </div>
                <div class="about-stat">
                    <div class="number">99.9%</div>
                    <div class="label">Uptime Guarantee</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section" id="testimonials">
    <h2 class="section-title" data-aos="fade-up">What <span class="text-gradient">Students</span> Say</h2>
    <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Hear from our community of learners and educators</p>

    <div class="testimonials-carousel" data-aos="fade-up" data-aos-delay="200">
        <div class="testimonial-card glass-card active" data-index="0">
            <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
            <blockquote>"This platform has completely transformed how I manage my studies. Attendance tracking, results, and study materials all in one place — it's incredibly convenient!"</blockquote>
            <div class="testimonial-author">
                <div class="avatar">PR</div>
                <div class="info">
                    <h6>Priya Sharma</h6>
                    <span>B.Tech CSE, Third Year</span>
                </div>
            </div>
        </div>
        <div class="testimonial-card glass-card" data-index="1">
            <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
            <blockquote>"The Focus Mode with Pomodoro timer has been a game-changer for my exam preparation. I've never been more productive!"</blockquote>
            <div class="testimonial-author">
                <div class="avatar">AK</div>
                <div class="info">
                    <h6>Arun Kumar</h6>
                    <span>M.Sc Mathematics, Final Year</span>
                </div>
            </div>
        </div>
        <div class="testimonial-card glass-card" data-index="2">
            <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
            <blockquote>"As faculty, the automated attendance and result management save me hours every week. The analytics dashboard gives me clear insights into student performance."</blockquote>
            <div class="testimonial-author">
                <div class="avatar">DJ</div>
                <div class="info">
                    <h6>Dr. James Wilson</h6>
                    <span>Professor, Dept. of Physics</span>
                </div>
            </div>
        </div>
    </div>

    <div class="testimonial-dots" id="testimonialDots">
        <span class="dot active" data-index="0"></span>
        <span class="dot" data-index="1"></span>
        <span class="dot" data-index="2"></span>
    </div>
    <div class="testimonial-controls">
        <button id="prevTestimonial"><i class="fas fa-chevron-left"></i></button>
        <button id="nextTestimonial"><i class="fas fa-chevron-right"></i></button>
    </div>
</section>

<!-- Contact Section -->
<section class="contact-section" id="contact">
    <h2 class="section-title" data-aos="fade-up">Get In <span class="text-gradient">Touch</span></h2>
    <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Have questions? We'd love to hear from you. Send us a message.</p>

    <div class="contact-grid">
        <div class="contact-form-wrapper" data-aos="fade-right">
            <form id="contactForm" class="glass-card p-4">
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="contactName" name="name" placeholder="Your Name" required>
                    </div>
                </div>
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="contactEmail" name="email" placeholder="Your Email" required>
                    </div>
                </div>
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-tag input-icon"></i>
                        <input type="text" id="contactSubject" name="subject" placeholder="Subject">
                    </div>
                </div>
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-comment input-icon" style="top:1rem;transform:none;"></i>
                        <textarea id="contactMessage" name="message" placeholder="Your Message" required></textarea>
                    </div>
                </div>
                <button type="submit" class="btn gradient-btn w-100">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </form>
        </div>
        <div data-aos="fade-left">
            <div class="contact-info-grid">
                <div class="contact-info-card glass-card">
                    <div class="info-icon"><i class="fas fa-envelope"></i></div>
                    <div class="info-content">
                        <h6>Email Us</h6>
                        <p><?php echo ADMIN_EMAIL; ?></p>
                    </div>
                </div>
                <div class="contact-info-card glass-card">
                    <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                    <div class="info-content">
                        <h6>Call Us</h6>
                        <p>+91 1800-123-4567</p>
                    </div>
                </div>
                <div class="contact-info-card glass-card">
                    <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div class="info-content">
                        <h6>Visit Us</h6>
                        <p>123 Education Lane, Knowledge Park, New Delhi - 110001</p>
                    </div>
                </div>
            </div>
            <div class="map-placeholder mt-3 glass-card">
                <i class="fas fa-map-marked-alt me-2"></i> Interactive Map Coming Soon
            </div>
        </div>
    </div>
</section>

<script>
// Navbar scroll effect
const navbar = document.getElementById('navbarLanding');
window.addEventListener('scroll', function() {
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});

// Smooth scroll for anchor links
document.querySelectorAll('.smooth-scroll').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
});
document.querySelectorAll('.navbar-links a').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
});

// Counter animation with Intersection Observer
const counters = document.querySelectorAll('.counter');
const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const el = entry.target;
            const target = parseInt(el.dataset.target);
            const duration = 2000;
            const step = Math.max(1, Math.floor(target / 60));
            let current = 0;
            const increment = setInterval(() => {
                current += step;
                if (current >= target) {
                    el.textContent = target;
                    clearInterval(increment);
                } else {
                    el.textContent = current;
                }
            }, duration / (target / step));
            counterObserver.unobserve(el);
        }
    });
}, { threshold: 0.3 });
counters.forEach(c => counterObserver.observe(c));

// Testimonials carousel
const testimonialCards = document.querySelectorAll('.testimonial-card');
const dots = document.querySelectorAll('.testimonial-dots .dot');
let currentTestimonial = 0;
let testimonialInterval;

function showTestimonial(index) {
    testimonialCards.forEach(c => c.classList.remove('active'));
    dots.forEach(d => d.classList.remove('active'));
    testimonialCards[index].classList.add('active');
    dots[index].classList.add('active');
    currentTestimonial = index;
}

function nextTestimonial() {
    showTestimonial((currentTestimonial + 1) % testimonialCards.length);
}

function prevTestimonial() {
    showTestimonial((currentTestimonial - 1 + testimonialCards.length) % testimonialCards.length);
}

document.getElementById('nextTestimonial').addEventListener('click', function() {
    nextTestimonial();
    resetTestimonialAuto();
});
document.getElementById('prevTestimonial').addEventListener('click', function() {
    prevTestimonial();
    resetTestimonialAuto();
});
dots.forEach(dot => {
    dot.addEventListener('click', function() {
        showTestimonial(parseInt(this.dataset.index));
        resetTestimonialAuto();
    });
});

function resetTestimonialAuto() {
    clearInterval(testimonialInterval);
    testimonialInterval = setInterval(nextTestimonial, 5000);
}
testimonialInterval = setInterval(nextTestimonial, 5000);

// Contact form
document.getElementById('contactForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    setTimeout(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Message Sent!';
        showLandingToast('Thank you! Your message has been sent successfully.', 'success');
        this.reset();
        setTimeout(() => { btn.innerHTML = original; }, 3000);
    }, 1500);
});

// Dark mode toggle on landing
const darkToggle = document.getElementById('landingDarkToggle');
darkToggle.addEventListener('click', function() {
    document.body.classList.toggle('dark-mode');
    const icon = this.querySelector('i');
    if (document.body.classList.contains('dark-mode')) {
        icon.className = 'fas fa-sun';
    } else {
        icon.className = 'fas fa-moon';
    }
});

// Ripple effect on buttons
document.querySelectorAll('.ripple-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        const rect = this.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        const ripple = document.createElement('span');
        ripple.className = 'ripple-effect';
        ripple.style.left = x + 'px';
        ripple.style.top = y + 'px';
        ripple.style.width = ripple.style.height = '20px';
        this.appendChild(ripple);
        setTimeout(() => ripple.remove(), 600);
    });
});

// Landing page toast
function showLandingToast(message, type) {
    const container = document.getElementById('toastContainer') || (function() {
        const c = document.createElement('div');
        c.id = 'toastContainer';
        c.className = 'toast-container';
        document.body.appendChild(c);
        return c;
    })();
    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-circle', info: 'fa-info-circle' };
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.innerHTML = '<div class="toast-icon"><i class="fas ' + (icons[type] || icons.info) + '"></i></div>' +
        '<div class="toast-content"><div class="toast-title">' + type.charAt(0).toUpperCase() + type.slice(1) + '</div>' +
        '<div class="toast-message">' + message + '</div></div>' +
        '<button class="toast-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>';
    container.appendChild(toast);
    setTimeout(() => {
        if (toast.parentElement) {
            toast.classList.add('removing');
            setTimeout(() => toast.remove(), 300);
        }
    }, 4000);
}

// Active nav link on scroll
const sections = document.querySelectorAll('section[id]');
const navLinks = document.querySelectorAll('.navbar-links a');
window.addEventListener('scroll', function() {
    let current = '';
    sections.forEach(section => {
        const top = section.offsetTop - 150;
        if (window.scrollY >= top) current = section.getAttribute('id');
    });
    navLinks.forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('href') === '#' + current) link.classList.add('active');
    });
});
</script>

<div id="toastContainer" class="toast-container"></div>

<?php include __DIR__ . '/includes/footer.php'; ?>
