<?php
// index.php
session_start();
require_once 'config/functions.php';

$page_title = "SecureStart - Modern Authentication System";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <?php displayToast(); ?>
    
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6 fade-in-up">
                    <div class="hero-content">
                        <h1 class="display-3 fw-bold mb-4">
                            Secure Your Digital Identity with 
                            <span class="gradient-text">SecureStart</span>
                        </h1>
                        <p class="lead mb-4 text-muted">
                            Enterprise-grade authentication system with beautiful UI, 
                            OTP verification, and bank-level security for your web applications.
                        </p>
                        <div class="d-flex gap-3 mb-5">
                            <a href="register.php" class="btn btn-gradient btn-lg px-5">
                                <i class="fas fa-rocket me-2"></i>Get Started Free
                            </a>
                            <a href="features.php" class="btn btn-outline-primary btn-lg px-5">
                                <i class="fas fa-play-circle me-2"></i>Watch Demo
                            </a>
                        </div>
                        <div class="stats-container d-flex gap-5">
                            <div>
                                <div class="stat-number counter" data-target="10000">0</div>
                                <div class="stat-label">Happy Users</div>
                            </div>
                            <div>
                                <div class="stat-number counter" data-target="99.9">0</div>
                                <div class="stat-label">Uptime</div>
                            </div>
                            <div>
                                <div class="stat-number counter" data-target="128">0</div>
                                <div class="stat-label">Countries</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 fade-in-up">
                    <div class="floating-card">
                        <div class="card glass-card shadow-lg p-4">
                            <div class="text-center mb-4">
                                <div class="security-badge mb-3">
                                    <i class="fas fa-shield-alt fa-3x text-primary"></i>
                                </div>
                                <h3>Your Security, Our Priority</h3>
                                <p class="text-muted">Join thousands of developers who trust SecureStart</p>
                            </div>
                            <div class="security-features">
                                <div class="feature-item d-flex align-items-center mb-3">
                                    <i class="fas fa-check-circle text-success me-3"></i>
                                    <span>256-bit Encryption</span>
                                </div>
                                <div class="feature-item d-flex align-items-center mb-3">
                                    <i class="fas fa-check-circle text-success me-3"></i>
                                    <span>Two-Factor Authentication Ready</span>
                                </div>
                                <div class="feature-item d-flex align-items-center mb-3">
                                    <i class="fas fa-check-circle text-success me-3"></i>
                                    <span>Real-time Threat Detection</span>
                                </div>
                                <div class="feature-item d-flex align-items-center mb-3">
                                    <i class="fas fa-check-circle text-success me-3"></i>
                                    <span>GDPR Compliant</span>
                                </div>
                            </div>
                            <hr class="my-4">
                            <div class="testimonial text-center">
                                <i class="fas fa-quote-left text-primary opacity-50 mb-3"></i>
                                <p class="font-italic">"Best authentication system I've ever used. 
                                Setup took 5 minutes!"</p>
                                <div class="rating">
                                    <i class="fas fa-star text-warning"></i>
                                    <i class="fas fa-star text-warning"></i>
                                    <i class="fas fa-star text-warning"></i>
                                    <i class="fas fa-star text-warning"></i>
                                    <i class="fas fa-star text-warning"></i>
                                </div>
                                <small class="text-muted">- Sarah Johnson, Lead Developer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section py-5">
        <div class="container">
            <h2 class="text-center fw-bold mb-5">Why Choose SecureStart?</h2>
            <div class="row g-4">
                <div class="col-md-4 fade-in-up">
                    <div class="feature-card text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-fingerprint fa-3x"></i>
                        </div>
                        <h4>Biometric Ready</h4>
                        <p>Support for modern authentication methods including face ID and fingerprint scanning.</p>
                    </div>
                </div>
                <div class="col-md-4 fade-in-up" style="animation-delay: 0.1s">
                    <div class="feature-card text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-bolt fa-3x"></i>
                        </div>
                        <h4>Lightning Fast</h4>
                        <p>Optimized queries and caching for sub-second response times under heavy load.</p>
                    </div>
                </div>
                <div class="col-md-4 fade-in-up" style="animation-delay: 0.2s">
                    <div class="feature-card text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-code-branch fa-3x"></i>
                        </div>
                        <h4>Developer Friendly</h4>
                        <p>Clean code, comprehensive documentation, and easy integration with any framework.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section py-5">
        <div class="container">
            <div class="cta-card text-center p-5">
                <h2 class="display-5 fw-bold mb-4">Ready to Secure Your Application?</h2>
                <p class="lead mb-4">Join thousands of developers who trust SecureStart for their authentication needs.</p>
                <a href="register.php" class="btn btn-light btn-lg px-5">
                    Start Building Now <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>