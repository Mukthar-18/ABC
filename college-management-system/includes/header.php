<?php
/**
 * Smart College Management System - HTML Header
 */

require_once __DIR__ . '/session.php';

$auth = new Auth();
$dashboard_link = '#';
$userRole = $auth->getUserRole();

if ($userRole === 'admin') {
    $dashboard_link = SITE_URL . 'admin/dashboard.php';
} elseif ($userRole === 'faculty') {
    $dashboard_link = SITE_URL . 'faculty/dashboard.php';
} elseif ($userRole === 'student') {
    $dashboard_link = SITE_URL . 'student/dashboard.php';
}

$socialLinks = getSocialLinks();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Smart College Management System - Streamlining administration, faculty, and student workflows">
    <meta name="author" content="College Management System">
    <title><?php echo defined('PAGE_TITLE') ? htmlspecialchars(PAGE_TITLE) . ' | ' : ''; ?><?php echo SITE_NAME; ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div id="loading-screen">
        <div class="loader">
            <div class="spinner"></div>
            <p>Loading...</p>
        </div>
    </div>

<?php if ($auth->isLoggedIn() && !isset($is_landing)): ?>
    <div class="sidebar glassmorphism" id="sidebar">
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>

        <div class="sidebar-header">
            <div class="user-avatar">
                <i class="fas fa-user-circle fa-3x"></i>
            </div>
            <h5 class="user-name mt-2"><?php echo htmlspecialchars($auth->getUserName()); ?></h5>
            <span class="user-role badge bg-primary"><?php echo htmlspecialchars(ucfirst($auth->getUserRole())); ?></span>
        </div>

        <ul class="nav flex-column sidebar-nav">
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>index.php">
                    <i class="fas fa-home"></i> <span>Home</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo $dashboard_link; ?>">
                    <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/attendance.php">
                    <i class="fas fa-calendar-check"></i> <span>Attendance</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/results.php">
                    <i class="fas fa-chart-bar"></i> <span>Results</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/fees.php">
                    <i class="fas fa-money-bill-wave"></i> <span>Fees</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/notices.php">
                    <i class="fas fa-bullhorn"></i> <span>Notices</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/timetable.php">
                    <i class="fas fa-table"></i> <span>Timetable</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/studymaterials.php">
                    <i class="fas fa-book"></i> <span>Study Materials</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/nptel.php">
                    <i class="fas fa-graduation-cap"></i> <span>NPTEL</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/focus.php">
                    <i class="fas fa-brain"></i> <span>Focus Mode</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/profile.php">
                    <i class="fas fa-user"></i> <span>Profile</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/settings.php">
                    <i class="fas fa-cog"></i> <span>Settings</span>
                </a>
            </li>
            <li class="nav-item mt-3">
                <div class="dark-mode-toggle">
                    <button id="darkModeToggle" class="btn btn-outline-light w-100">
                        <i class="fas fa-moon"></i> <span>Dark Mode</span>
                    </button>
                </div>
            </li>
            <li class="nav-item mt-2">
                <a class="nav-link text-danger" href="<?php echo SITE_URL; ?>logout.php">
                    <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="main-content" id="mainContent">
<?php endif; ?>

<?php if (isset($is_landing)): ?>
<style>
body { background: var(--bg); }
.main-content-landing { min-height: 100vh; }
</style>
<div class="main-content-landing">
<?php endif; ?>
