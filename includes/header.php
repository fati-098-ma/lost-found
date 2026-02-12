<?php
require_once __DIR__ . '/config.php';

// Start session if not already started (handled in config.php)

// Define authentication state
$is_logged_in = isset($_SESSION['user_id']);  // Check if user is logged in

// Initialize unread count
$unread_count = 0;
if ($is_logged_in) {
    // Only count unread messages if user is logged in
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = :user_id AND is_read = 0");
        $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $stmt->execute();
        $unread_count = $stmt->fetchColumn();
    } catch (PDOException $e) {
        // Log error but don't break the page
        error_log("Message count error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riphah Lost & Found System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
     <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
   <style>
        :root {
            --university-blue: #0d4b9e;
            --university-gold: #d4af37;
            --university-navy: #1a3d7c;
            --university-cream: #f8f5e4;
            --university-maroon: #8b0000;
            --light: #f8f9fa;
            --dark: #212529;
            
            /* Animation timings */
            --transition-fast: 0.3s;
            --transition-medium: 0.5s;
            --transition-slow: 0.8s;
        }

        body {
            background-color: var(--university-cream);
            padding-top: 70px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            /* Smooth scrolling */
            scroll-behavior: smooth;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--university-blue) 0%, var(--university-navy) 100%) !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 0.5rem 0;
            /* Animation for navbar */
            transition: all var(--transition-fast) ease;
        }
        
        .university-logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
            transition: transform var(--transition-fast) ease;
        }
        
        .navbar-brand:hover .university-logo-text {
            transform: scale(1.03);
        }
        
        .university-main {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--university-gold);
            letter-spacing: 1px;
            font-family: 'Georgia', serif;
            transition: color var(--transition-fast) ease;
        }
        
        .university-sub {
            font-size: 0.75rem;
            color: white;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: color var(--transition-fast) ease;
        }
        
        .navbar-nav .nav-link {
            color: rgba(255, 255, 255, 0.85) !important;
            transition: all var(--transition-fast) ease;
            position: relative;
            overflow: hidden;
            padding: 0.5rem 1rem;
        }
        
        /* Navbar link hover animation */
        .navbar-nav .nav-link::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background-color: var(--university-gold);
            transform: translateX(-50%);
            transition: width var(--transition-fast) ease;
        }
        
        .navbar-nav .nav-link:hover {
            color: var(--university-gold) !important;
            transform: translateY(-2px);
        }
        
        .navbar-nav .nav-link:hover::before {
            width: 80%;
        }
        
        .navbar-nav .active {
            color: var(--university-gold) !important;
            font-weight: 600;
        }
        
        .navbar-nav .active::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 80%;
            height: 2px;
            background-color: var(--university-gold);
            transform: translateX(-50%);
        }
        
        .dropdown-menu {
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border: 1px solid rgba(0,0,0,0.05);
            /* Dropdown animation */
            animation: fadeInDown var(--transition-fast) ease-out;
            transform-origin: top;
            display: block;
            opacity: 0;
            visibility: hidden;
            transition: all var(--transition-fast) ease;
        }
        
        .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .dropdown-item {
            transition: all var(--transition-fast) ease;
            position: relative;
            overflow: hidden;
        }
        
        .dropdown-item:hover {
            background-color: var(--university-gold);
            color: var(--dark) !important;
            transform: translateX(5px);
        }
        
        /* Notification badge animation */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .badge-gold {
            background-color: var(--university-gold);
            color: var(--dark);
            animation: pulse 1.5s infinite;
        }
        
        .messages-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 0.7rem;
            padding: 0.25em 0.4em;
            min-width: 1.25em;
            animation: pulse 1.5s infinite;
        }
        
        /* New layout styles */
        .navbar-container {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            width: 100%;
        }
        
        .navbar-brand-section {
            flex: 0 0 auto;
            transform: translateZ(0); /* Enable GPU acceleration */
        }
        
        .navbar-nav-center {
            flex: 1 1 auto;
            justify-content: center;
            margin: 0 2rem;
        }
        
        .navbar-nav-right {
            flex: 0 0 auto;
            margin-left: auto;
        }
        
        /* Toggle button animation */
        .navbar-toggler {
            transition: all var(--transition-fast) ease;
        }
        
        .navbar-toggler:focus {
            box-shadow: 0 0 0 0.25rem rgba(212, 175, 55, 0.25);
        }
        
        @media (max-width: 992px) {
            .navbar-nav-center {
                margin: 0;
                order: 3;
                width: 100%;
                margin-top: 0.5rem;
                /* Animation for mobile menu */
                max-height: 0;
                overflow: hidden;
                transition: max-height var(--transition-medium) ease;
            }
            
            .navbar-nav-center.show {
                max-height: 500px;
            }
            
            .navbar-nav-right {
                margin-left: 0;
            }
            
            .navbar-nav .nav-link {
                padding-left: 1.5rem;
                opacity: 0;
                transform: translateX(-20px);
                animation: fadeInLeft var(--transition-fast) forwards;
            }
            
            @keyframes fadeInLeft {
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
            
            /* Delay animations for each nav item */
            .navbar-nav .nav-link:nth-child(1) { animation-delay: 0.1s; }
            .navbar-nav .nav-link:nth-child(2) { animation-delay: 0.2s; }
            .navbar-nav .nav-link:nth-child(3) { animation-delay: 0.3s; }
            .navbar-nav .nav-link:nth-child(4) { animation-delay: 0.4s; }
        }
        
        /* Page content animation */
        main {
            animation: fadeInUp var(--transition-medium) ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Alert animations */
        .alert {
            animation: slideInRight var(--transition-fast) ease-out;
            transition: all var(--transition-fast) ease;
        }
        
        .alert.alert-dismissible.hide {
            transform: translateX(100%);
            opacity: 0;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Add to header.php CSS */
.form-feedback {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    max-width: 400px;
    padding: 15px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    background: white;
    display: flex;
    align-items: center;
    gap: 15px;
    transform: translateX(110%);
    transition: transform 0.4s ease;
}

.form-feedback.show {
    transform: translateX(0);
}

.form-feedback.success {
    border-left: 4px solid #28a745;
}

.form-feedback.error {
    border-left: 4px solid #dc3545;
}

.form-feedback .icon {
    font-size: 1.5rem;
}

.form-feedback.success .icon {
    color: #28a745;
}

.form-feedback.error .icon {
    color: #dc3545;
}
    </style>

   
</head>
<body>
     <div class="page-loader">
        <div class="loader-spinner"></div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <div class="navbar-container">
                <!-- Left: Logo -->
                <div class="navbar-brand-section">
                    <a class="navbar-brand" href="<?= BASE_URL ?>">
                        <div class="university-logo-text">
                            <span class="university-main">RIPHAH</span>
                            <span class="university-sub">INTERNATIONAL UNIVERSITY</span>
                        </div>
                    </a>
                </div>
                
                <!-- Center: Navigation Links -->
                <div class="collapse navbar-collapse navbar-nav-center" id="navbarNav">
                    <ul class="navbar-nav mx-auto">
                        <?php if ($is_logged_in): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= BASE_URL ?>dashboard">
                                    <i class="fa-solid fa-gauge me-1"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= BASE_URL ?>report">
                                    <i class="fa-solid fa-plus me-1"></i> Report Item
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= BASE_URL ?>browse">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Browse Items
                                </a>
                            </li>
                           
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Right: User Profile -->
                <div class="navbar-nav-right">
                    <ul class="navbar-nav">
                        <?php if ($is_logged_in): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" 
                                   data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user me-1"></i> 
                                    <?= safe_html($_SESSION['username'] ?? 'Account') ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                    <li>
                                        <a class="dropdown-item" href="<?= BASE_URL ?>profile">
                                            <i class="fa-solid fa-user-gear me-2"></i> Profile
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?= BASE_URL ?>message">
                                            <i class="fa-solid fa-envelope me-2"></i> Messages
                                            <?php if ($unread_count > 0): ?>
                                                <span class="badge bg-danger float-end"><?= $unread_count ?></span>
                                            <?php endif; ?>
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item" href="<?= BASE_URL ?>logout">
                                            <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= BASE_URL ?>login">
                                    <i class="fa-solid fa-right-to-bracket me-1"></i> Login
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= BASE_URL ?>register">
                                    <i class="fa-solid fa-user-plus me-1"></i> Register
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Mobile Toggle Button -->
                <button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        <!-- Display system messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= safe_html($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= safe_html($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
         <script>
    // Page Loader Script
    window.addEventListener('load', function() {
        const loader = document.querySelector('.page-loader');
        if (loader) {
            setTimeout(() => {
                loader.style.opacity = '0';
                loader.style.visibility = 'hidden';
            }, 500);
        }
    });
    
    // Mobile menu toggle animation
    document.addEventListener('DOMContentLoaded', function() {
        const navbarToggler = document.querySelector('.navbar-toggler');
        const navbarCollapse = document.querySelector('.navbar-nav-center');
        
        if (navbarToggler && navbarCollapse) {
             navbarToggler.addEventListener('click', function() {
                navbarCollapse.classList.toggle('show');
            });
        }
        
        // Add animation delay to mobile nav items
        if (window.innerWidth < 992) {
            const navLinks = document.querySelectorAll('.navbar-nav-center .nav-link');
            navLinks.forEach((link, index) => {
                link.style.animationDelay = `${index * 0.1}s`;
            });
        }
        
        // Fade in main content
        const mainContent = document.querySelector('main');
        if (mainContent) {
            mainContent.style.opacity = '0';
            setTimeout(() => {
                mainContent.style.opacity = '1';
            }, 50);
        }
         // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    window.scrollTo({
                        top: target.offsetTop - 70,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Auto-dismiss alerts with animation
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.classList.add('hide');
                setTimeout(() => {
                    bootstrap.Alert.getOrCreateInstance(alert).close();
                }, 300);
                    }, 5000);
        });
    });
    </script>