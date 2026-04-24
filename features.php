<?php
// features.php
$page_title = "Features - SecureStart";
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
    
    <div class="container py-5">
        <div class="text-center mb-5 fade-in-up">
            <h1 class="display-4 fw-bold mb-3">Powerful Features for <span class="gradient-text">Modern Apps</span></h1>
            <p class="lead">Everything you need to implement secure authentication in one package</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-6 col-lg-4 fade-in-up">
                <div class="feature-card text-center p-4 h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-shield-alt fa-3x"></i>
                    </div>
                    <h4>Enterprise Security</h4>
                    <p>Bank-level encryption, brute force protection, and advanced threat detection.</p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4 fade-in-up" style="animation-delay: 0.1s">
                <div class="feature-card text-center p-4 h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-mobile-alt fa-3x"></i>
                    </div>
                    <h4>Responsive Design</h4>
                    <p>Beautiful UI that works perfectly on desktop, tablet, and mobile devices.</p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4 fade-in-up" style="animation-delay: 0.2s">
                <div class="feature-card text-center p-4 h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-code-branch fa-3x"></i>
                    </div>
                    <h4>Easy Integration</h4>
                    <p>Simple copy-paste setup with extensive documentation and examples.</p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4 fade-in-up">
                <div class="feature-card text-center p-4 h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-database fa-3x"></i>
                    </div>
                    <h4>MySQL Ready</h4>
                    <p>Optimized database queries with prepared statements for maximum security.</p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4 fade-in-up" style="animation-delay: 0.1s">
                <div class="feature-card text-center p-4 h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-chart-line fa-3x"></i>
                    </div>
                    <h4>Analytics Ready</h4>
                    <p>Built-in activity logging and user tracking for insights.</p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4 fade-in-up" style="animation-delay: 0.2s">
                <div class="feature-card text-center p-4 h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-cloud-upload-alt fa-3x"></i>
                    </div>
                    <h4>Cloud Ready</h4>
                    <p>Works with any hosting provider, including shared hosting and VPS.</p>
                </div>
            </div>
        </div>
        
        <div class="row mt-5 pt-4">
            <div class="col-12 text-center">
                <a href="register.php" class="btn btn-gradient btn-lg">
                    Get Started Now <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>