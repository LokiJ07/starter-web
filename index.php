<?php
// ============================================================
// index.php — SecureStart Homepage
// ============================================================
require_once 'otp/auth.php';

$pageTitle  = 'Home';
$activePage = 'index.php';
$rootPath   = '';

include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- Floating particles -->
<div class="particles" id="particles"></div>

<!-- ==================== HERO ==================== -->
<section class="relative min-h-screen flex items-center justify-center px-6 pt-20">
    <div class="max-w-5xl mx-auto text-center relative z-10">

        <div class="hero-badge fade-up">
            <span>🚀</span> Now with OTP Verification
        </div>

        <h1 class="text-5xl md:text-7xl font-extrabold leading-tight mb-6 fade-up stagger-1">
            Build Secure Apps<br>
            <span class="gradient-text">Without Limits</span>
        </h1>

        <p class="text-lg md:text-xl max-w-2xl mx-auto mb-10 fade-up stagger-2"
           style="color:var(--text-muted);">
            A production-ready PHP authentication starter with glassmorphism UI, OTP verification, brute-force protection, and everything you need to launch fast.
        </p>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-4 fade-up stagger-3">
            <a href="register.php" class="btn-primary text-lg px-8 py-4 glow-primary">
                🔐 Get Started Free
            </a>
            <a href="features.php" class="btn-ghost text-lg px-8 py-4">
                Explore Features →
            </a>
        </div>

        <!-- Trust badges -->
        <div class="flex flex-wrap items-center justify-center gap-4 mt-10 fade-up stagger-4">
            <span class="badge badge-success">✓ No Email Required</span>
            <span class="badge badge-primary">✓ OTP Verification</span>
            <span class="badge badge-warning">✓ Brute Force Protection</span>
            <span class="badge badge-success">✓ CSRF Protection</span>
        </div>
    </div>

    <!-- Hero visual -->
    <div class="absolute bottom-0 left-0 right-0 h-32 pointer-events-none"
         style="background:linear-gradient(to top, var(--dark), transparent);">
    </div>
</section>

<!-- ==================== STATS ==================== -->
<section class="py-16 px-6">
    <div class="max-w-4xl mx-auto">
        <div class="glass-card p-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                <div class="fade-up">
                    <div class="counter-number" data-counter="10000" data-suffix="+">0</div>
                    <p class="text-sm mt-1" style="color:var(--text-muted);">Developers</p>
                </div>
                <div class="fade-up stagger-1">
                    <div class="counter-number" data-counter="99" data-suffix="%">0</div>
                    <p class="text-sm mt-1" style="color:var(--text-muted);">Security Score</p>
                </div>
                <div class="fade-up stagger-2">
                    <div class="counter-number" data-counter="5" data-suffix=" min">0</div>
                    <p class="text-sm mt-1" style="color:var(--text-muted);">Setup Time</p>
                </div>
                <div class="fade-up stagger-3">
                    <div class="counter-number" data-counter="100" data-suffix="%">0</div>
                    <p class="text-sm mt-1" style="color:var(--text-muted);">Open Source</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== FEATURES ==================== -->
<section class="py-20 px-6">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-14 fade-up">
            <p class="section-label">⚡ Features</p>
            <h2 class="text-3xl md:text-4xl font-bold mb-4">
                Everything You Need,<br><span class="gradient-text">Nothing You Don't</span>
            </h2>
            <p style="color:var(--text-muted);" class="max-w-xl mx-auto">
                SecureStart ships with a carefully chosen set of features designed for real-world applications.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php
            $features = [
                ['🔐', 'OTP Verification',      'In-app 6-digit OTP with 5-minute expiry, resend cooldown, and max-attempt limits. No email server needed.'],
                ['🛡️', 'Brute Force Guard',     'Automatic account lockout after 5 failed attempts. IP-based and identifier-based rate limiting.'],
                ['🔑', 'Remember Me',            'Secure 30-day remember-me token stored in DB with cookie. Auto-login on return visits.'],
                ['💅', 'Premium UI',             'Glassmorphism cards, gradient text, smooth animations, and toast notifications out of the box.'],
                ['📱', 'Fully Responsive',       'Mobile-first design using Tailwind CSS. Looks great on every screen size.'],
                ['🔒', 'CSRF Protection',        'Every form is protected with CSRF tokens. SQL injection prevented with prepared statements.'],
                ['🎨', 'Dark / Light Mode',      'Toggle between dark and light themes. Preference is saved to localStorage automatically.'],
                ['👤', 'User Dashboard',         'Profile card, security status, last login info, activity log, and account management.'],
                ['🔄', 'Forgot Password',        'Secure password reset via in-app OTP — no email dependency, works offline.'],
            ];
            foreach ($features as $i => [$icon, $title, $desc]):
            ?>
            <div class="feature-card fade-up" style="transition-delay:<?= $i * 0.07 ?>s">
                <div class="feature-icon"><?= $icon ?></div>
                <h3 class="font-bold text-lg mb-2"><?= $title ?></h3>
                <p class="text-sm" style="color:var(--text-muted);line-height:1.7;"><?= $desc ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==================== WHY CHOOSE US ==================== -->
<section class="py-20 px-6" style="background:rgba(99,102,241,0.04);border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
    <div class="max-w-6xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
            <div class="fade-up">
                <p class="section-label">💎 Why SecureStart</p>
                <h2 class="text-3xl md:text-4xl font-bold mb-6">
                    Security First,<br><span class="gradient-text">Always</span>
                </h2>
                <p class="mb-8" style="color:var(--text-muted);line-height:1.8;">
                    Most starter kits cut corners on security. SecureStart was built from the ground up with OWASP best practices baked in — so you can focus on building features, not plugging holes.
                </p>
                <ul class="space-y-4">
                    <?php
                    $points = [
                        ['✓', 'password_hash() with bcrypt — passwords stored safely'],
                        ['✓', 'PDO prepared statements — SQL injection impossible'],
                        ['✓', 'CSRF tokens on every form — forgery blocked'],
                        ['✓', 'Session ID regenerated on login — fixation prevented'],
                        ['✓', 'XSS output escaping — always htmlspecialchars()'],
                        ['✓', 'OTP max attempts — prevents brute force on codes'],
                    ];
                    foreach ($points as [$icon, $text]):
                    ?>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 text-sm font-bold" style="color:var(--success);"><?= $icon ?></span>
                        <span class="text-sm" style="color:#cbd5e1;"><?= $text ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Code preview card -->
            <div class="fade-up stagger-2">
                <div class="glass-card p-6 font-mono text-sm">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="w-3 h-3 rounded-full bg-red-500 opacity-80"></div>
                        <div class="w-3 h-3 rounded-full bg-yellow-500 opacity-80"></div>
                        <div class="w-3 h-3 rounded-full bg-green-500 opacity-80"></div>
                        <span class="ml-2 text-xs" style="color:var(--text-muted);">securestart/config/auth.php</span>
                    </div>
                    <pre style="color:#e2e8f0;line-height:1.7;font-size:0.8rem;overflow-x:auto;"><span style="color:#818cf8;">function</span> <span style="color:#6ee7b7;">loginUser</span>(<span style="color:#fcd34d;">array</span> $user): <span style="color:#fcd34d;">void</span> {
  <span style="color:#94a3b8;">// Prevent session fixation</span>
  session_regenerate_id(<span style="color:#fb923c;">true</span>);

  $_SESSION[<span style="color:#a5f3fc;">'user_id'</span>]  = $user[<span style="color:#a5f3fc;">'id'</span>];
  $_SESSION[<span style="color:#a5f3fc;">'username'</span>] = $user[<span style="color:#a5f3fc;">'username'</span>];

  <span style="color:#94a3b8;">// Log the login with IP</span>
  $ip = getUserIP();
  $pdo-&gt;prepare(<span style="color:#a5f3fc;">"UPDATE users
    SET last_login = NOW(),
        last_login_ip = ?
    WHERE id = ?"</span>)
    -&gt;execute([$ip, $user[<span style="color:#a5f3fc;">'id'</span>]]);
}</pre>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== TESTIMONIALS ==================== -->
<section class="py-20 px-6">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-14 fade-up">
            <p class="section-label">💬 Testimonials</p>
            <h2 class="text-3xl font-bold">Loved by Developers</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php
            $testimonials = [
                ['Maria S.', 'Full Stack Dev', 'This saved me 2 weeks of setup. The OTP system works perfectly and the UI looks professional out of the box.', 5],
                ['James L.', 'PHP Developer', 'Finally a starter that actually follows security best practices. CSRF tokens, prepared statements, bcrypt — all done right.', 5],
                ['Aisha P.', 'Freelancer', 'My clients love the login page. The glassmorphism design feels premium and the code is clean enough to customize easily.', 5],
            ];
            foreach ($testimonials as $i => [$name, $role, $quote, $stars]):
            ?>
            <div class="testimonial-card fade-up" style="transition-delay:<?= $i * 0.1 ?>s">
                <div class="flex items-center gap-1 mb-3">
                    <?php for($s=0;$s<$stars;$s++): ?><span class="star">★</span><?php endfor; ?>
                </div>
                <p class="text-sm mb-4" style="color:#cbd5e1;line-height:1.8;">"<?= $quote ?>"</p>
                <div class="flex items-center gap-3">
                    <div class="avatar avatar-sm"
                         style="background:<?= ['#6366f1','#8b5cf6','#ec4899'][$i] ?>;">
                        <?= strtoupper($name[0]) ?>
                    </div>
                    <div>
                        <p class="font-semibold text-sm"><?= $name ?></p>
                        <p class="text-xs" style="color:var(--text-muted);"><?= $role ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==================== CTA ==================== -->
<section class="py-20 px-6">
    <div class="max-w-4xl mx-auto">
        <div class="cta-section p-12 text-center fade-up">
            <h2 class="text-3xl md:text-4xl font-bold mb-4">
                Ready to Build Something Secure?
            </h2>
            <p class="mb-8 max-w-xl mx-auto" style="color:var(--text-muted);">
                Get started in minutes. Import the SQL file, configure your database, and you're live.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="register.php" class="btn-primary text-lg px-10 py-4 glow-primary">
                    🚀 Create Free Account
                </a>
                <a href="about.php" class="btn-ghost text-lg px-8 py-4">
                    Learn More
                </a>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
// Generate particles
(function() {
    const container = document.getElementById('particles');
    if (!container) return;
    for (let i = 0; i < 20; i++) {
        const p = document.createElement('div');
        p.className = 'particle';
        const size = Math.random() * 4 + 2;
        p.style.cssText = `
            width:${size}px;height:${size}px;
            left:${Math.random()*100}%;
            background:${['#6366f1','#8b5cf6','#ec4899'][Math.floor(Math.random()*3)]};
            animation-duration:${Math.random()*20+15}s;
            animation-delay:${Math.random()*10}s;
        `;
        container.appendChild(p);
    }
})();
</script>