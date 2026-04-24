<?php
// ============================================================
// includes/navbar.php — Public navigation bar
// ============================================================
$rootPath   = $rootPath   ?? '';
$activePage = $activePage ?? '';
?>
<nav class="navbar" id="main-navbar">
    <div class="max-w-7xl mx-auto px-6 flex items-center justify-between">
        <!-- Brand logo -->
        <a href="<?= $rootPath ?>index.php" class="flex items-center gap-2 text-white no-underline" style="text-decoration:none;">
            <span style="font-size:1.4rem;">🔒</span>
            <span class="text-lg font-bold gradient-text">SecureStart</span>
        </a>

        <!-- Desktop links -->
        <div class="nav-links flex items-center gap-1" id="nav-links">
            <?php
            $navItems = [
                'index.php'    => 'Home',
                'about.php'    => 'About',
                'features.php' => 'Features',
                'contact.php'  => 'Contact',
            ];
            foreach ($navItems as $href => $label):
                $isActive = ($activePage === $href) ? 'active' : '';
            ?>
            <a href="<?= $rootPath . $href ?>" class="nav-link <?= $isActive ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>

        <!-- Auth buttons / user menu -->
        <div class="flex items-center gap-3">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="<?= $rootPath ?>dashboard.php" class="flex items-center gap-2 nav-link">
                    <div class="avatar avatar-sm"
                         style="background:<?= e($_SESSION['avatar_color'] ?? '#6366f1') ?>;">
                        <?= e(avatarInitials($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'U')) ?>
                    </div>
                    <span class="text-sm font-medium hidden md:inline"><?= e($_SESSION['username']) ?></span>
                </a>
                <a href="<?= $rootPath ?>logout.php" class="btn-ghost text-sm">Logout</a>
            <?php else: ?>
                <a href="<?= $rootPath ?>login.php"    class="nav-link text-sm">Login</a>
                <a href="<?= $rootPath ?>register.php" class="btn-primary text-sm">Get Started</a>
            <?php endif; ?>

            <!-- Mobile hamburger -->
            <button class="hamburger" id="mobile-menu-btn" aria-label="Menu">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <!-- Mobile dropdown -->
    <div id="mobile-menu" style="display:none;background:rgba(15,23,42,0.97);border-top:1px solid var(--border);">
        <div class="px-6 py-4 flex flex-col gap-2">
            <?php foreach ($navItems as $href => $label): ?>
            <a href="<?= $rootPath . $href ?>" class="nav-link py-2 block"><?= $label ?></a>
            <?php endforeach; ?>
            <?php if (empty($_SESSION['user_id'])): ?>
            <div class="flex gap-2 pt-2">
                <a href="<?= $rootPath ?>login.php"    class="btn-ghost text-sm flex-1 justify-center">Login</a>
                <a href="<?= $rootPath ?>register.php" class="btn-primary text-sm flex-1 justify-center">Register</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
// Mobile menu toggle
document.getElementById('mobile-menu-btn')?.addEventListener('click', () => {
    const menu = document.getElementById('mobile-menu');
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
});
</script>