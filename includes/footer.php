<?php
// ============================================================
// includes/footer.php — Site footer + JS scripts
// ============================================================
$rootPath = $rootPath ?? '';
?>

<!-- ==================== FOOTER ==================== -->
<footer class="border-t mt-20" style="border-color:var(--border);background:rgba(15,23,42,0.8);">
    <div class="max-w-7xl mx-auto px-6 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
            <!-- Brand -->
            <div class="md:col-span-2">
                <div class="flex items-center gap-2 mb-3">
                    <span style="font-size:1.5rem;">🔒</span>
                    <span class="text-xl font-bold gradient-text">SecureStart</span>
                </div>
                <p class="text-sm" style="color:var(--text-muted);max-width:300px;line-height:1.8;">
                    A production-ready PHP authentication starter with beautiful UI, OTP verification, and enterprise-grade security.
                </p>
                <div class="flex items-center gap-3 mt-4">
                    <span class="badge badge-success">✓ Open Source</span>
                    <span class="badge badge-primary">PHP 8.0+</span>
                </div>
            </div>
            <!-- Pages -->
            <div>
                <p class="text-xs font-bold uppercase tracking-widest mb-4" style="color:var(--primary-light);">Pages</p>
                <ul class="space-y-2">
                    <?php $links = ['Home'=>'index.php','About'=>'about.php','Features'=>'features.php','Contact'=>'contact.php']; ?>
                    <?php foreach($links as $label => $href): ?>
                    <li><a href="<?= $rootPath . $href ?>" class="text-sm nav-link"><?= $label ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <!-- Account -->
            <div>
                <p class="text-xs font-bold uppercase tracking-widest mb-4" style="color:var(--primary-light);">Account</p>
                <ul class="space-y-2">
                    <li><a href="<?= $rootPath ?>login.php"    class="text-sm nav-link">Login</a></li>
                    <li><a href="<?= $rootPath ?>register.php" class="text-sm nav-link">Register</a></li>
                    <?php if (!empty($_SESSION['user_id'])): ?>
                    <li><a href="<?= $rootPath ?>dashboard.php" class="text-sm nav-link">Dashboard</a></li>
                    <li><a href="<?= $rootPath ?>logout.php"   class="text-sm nav-link">Logout</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="border-t pt-6 flex flex-col md:flex-row items-center justify-between gap-3" style="border-color:var(--border);">
            <p class="text-xs" style="color:var(--text-muted);">
                &copy; <?= date('Y') ?> SecureStart. Built for developers.
            </p>
            <div class="flex items-center gap-4">
                <span class="text-xs" style="color:var(--text-muted);">Dark Mode</span>
                <button id="dark-toggle" class="dark-toggle" aria-label="Toggle dark mode"></button>
            </div>
        </div>
    </div>
</footer>

<!-- Main JavaScript -->
<script src="<?= $rootPath ?>assets/js/app.js"></script>
</body>
</html>