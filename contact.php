<?php
// contact.php
session_start();
require_once 'config/functions.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCSRFToken($_POST['csrf_token'] ?? '');
        // In a real application, you would send an email here
        $success = "Thank you for contacting us! We'll get back to you within 24 hours.";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - SecureStart</title>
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
                <div class="glass-card p-4 h-100">
                    <h2 class="fw-bold mb-4">Get in Touch</h2>
                    <p class="mb-4">Have questions? We'd love to hear from you. Send us a message and we'll respond as soon as possible.</p>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" rows="5" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-gradient w-100">Send Message</button>
                    </form>
                </div>
            </div>
            
            <div class="col-lg-6 fade-in-up" style="animation-delay: 0.1s">
                <div class="glass-card p-4 h-100">
                    <h2 class="fw-bold mb-4">Contact Information</h2>
                    <div class="mb-4">
                        <i class="fas fa-envelope text-primary me-3 fa-lg"></i>
                        <span>support@securestart.com</span>
                    </div>
                    <div class="mb-4">
                        <i class="fas fa-phone text-primary me-3 fa-lg"></i>
                        <span>+1 (555) 123-4567</span>
                    </div>
                    <div class="mb-4">
                        <i class="fas fa-map-marker-alt text-primary me-3 fa-lg"></i>
                        <span>123 Security Blvd, Silicon Valley, CA 94025</span>
                    </div>
                    <div class="mt-4">
                        <h5>Follow Us</h5>
                        <div class="social-links mt-3">
                            <a href="#" class="me-3"><i class="fab fa-twitter fa-2x text-primary"></i></a>
                            <a href="#" class="me-3"><i class="fab fa-github fa-2x text-primary"></i></a>
                            <a href="#" class="me-3"><i class="fab fa-linkedin fa-2x text-primary"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>