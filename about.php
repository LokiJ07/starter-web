<?php
// about.php
$page_title = "About Us - SecureStart";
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
        <div class="row">
            <div class="col-lg-6 fade-in-up">
                <h1 class="display-4 fw-bold mb-4">About <span class="gradient-text">SecureStart</span></h1>
                <p class="lead mb-4">We're on a mission to make authentication secure, simple, and accessible for everyone.</p>
                <p>Founded in 2024, SecureStart has quickly become the go-to authentication solution for developers worldwide. Our platform combines enterprise-grade security with beautiful design, making it easy to implement robust authentication in any web application.</p>
                <div class="mt-4">
                    <h5 class="fw-bold">Our Values</h5>
                    <div class="row mt-3">
                        <div class="col-md-6 mb-3">
                            <i class="fas fa-lock text-primary me-2"></i> Security First
                        </div>
                        <div class="col-md-6 mb-3">
                            <i class="fas fa-code text-primary me-2"></i> Developer Experience
                        </div>
                        <div class="col-md-6 mb-3">
                            <i class="fas fa-rocket text-primary me-2"></i> Innovation
                        </div>
                        <div class="col-md-6 mb-3">
                            <i class="fas fa-users text-primary me-2"></i> Community Driven
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 fade-in-up">
                <div class="glass-card p-4">
                    <img src="https://placehold.co/600x400/4F46E5/white?text=SecureStart+Team" 
                         class="img-fluid rounded-3 mb-3" alt="Team">
                    <div class="text-center">
                        <i class="fas fa-quote-left text-primary opacity-50 me-2"></i>
                        <em>Building the future of web authentication, one secure login at a time.</em>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-5 pt-5">
            <div class="col-12 text-center mb-5">
                <h2 class="fw-bold">Trusted by Industry Leaders</h2>
            </div>
            <div class="col-md-3 col-6 text-center mb-4">
                <i class="fab fa-microsoft fa-3x text-muted"></i>
            </div>
            <div class="col-md-3 col-6 text-center mb-4">
                <i class="fab fa-google fa-3x text-muted"></i>
            </div>
            <div class="col-md-3 col-6 text-center mb-4">
                <i class="fab fa-amazon fa-3x text-muted"></i>
            </div>
            <div class="col-md-3 col-6 text-center mb-4">
                <i class="fab fa-apple fa-3x text-muted"></i>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>