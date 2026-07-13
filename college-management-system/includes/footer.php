<?php
/**
 * Smart College Management System - HTML Footer
 */

$auth = new Auth();
$socialLinks = getSocialLinks();
?>
<?php if (isset($is_landing)): ?>
    </div>
<?php elseif ($auth->isLoggedIn()): ?>
    </div>
<?php endif; ?>

    <footer class="footer">
        <div class="footer-wave">
            <svg viewBox="0 0 1440 100" preserveAspectRatio="none">
                <path class="wave-1" d="M0,50 C360,100 720,0 1080,50 C1260,75 1350,50 1440,50 L1440,100 L0,100 Z"></path>
                <path class="wave-2" d="M0,60 C240,20 600,80 960,40 C1140,20 1290,60 1440,60 L1440,100 L0,100 Z"></path>
            </svg>
        </div>
        <div class="footer-content">
            <div class="container text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <div class="social-floating-buttons">
        <?php if (!empty($socialLinks)): ?>
            <?php foreach ($socialLinks as $link): ?>
                <?php
                $iconClass = '';
                $platform = strtolower($link['platform'] ?? $link['name'] ?? '');
                $platformIcons = [
                    'instagram' => 'fab fa-instagram',
                    'facebook' => 'fab fa-facebook-f',
                    'linkedin' => 'fab fa-linkedin-in',
                    'youtube' => 'fab fa-youtube',
                    'whatsapp' => 'fab fa-whatsapp',
                    'telegram' => 'fab fa-telegram-plane',
                    'github' => 'fab fa-github',
                    'twitter' => 'fab fa-x-twitter',
                    'x' => 'fab fa-x-twitter',
                ];
                $iconClass = $platformIcons[$platform] ?? 'fas fa-link';
                ?>
                <a href="<?php echo htmlspecialchars($link['url']); ?>"
                   class="social-btn social-<?php echo htmlspecialchars($platform); ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="<?php echo htmlspecialchars(ucfirst($platform)); ?>">
                    <i class="<?php echo $iconClass; ?>"></i>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="<?php echo SITE_URL; ?>assets/js/main.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true
        });
    </script>
</body>
</html>
