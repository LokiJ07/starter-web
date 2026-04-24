<?php
// ============================================================
// includes/header.php — HTML <head> section
// Loads Tailwind CSS CDN, Google Fonts, custom CSS
// ============================================================

// $pageTitle should be set before including this file
$pageTitle = $pageTitle ?? 'SecureStart';
$rootPath  = $rootPath  ?? '';   // e.g. '../' when in subfolders
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SecureStart — Secure modern authentication starter kit">
    <meta name="theme-color" content="#6366f1">
    <title><?= e($pageTitle) ?> | SecureStart</title>

    <!-- Favicon (SVG inline) -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🔒</text></svg>">

    <!-- Google Fonts: Sora -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            DEFAULT: '#6366f1',
                            dark:    '#4f46e5',
                            light:   '#818cf8',
                        },
                        secondary: '#8b5cf6',
                        accent:    '#ec4899',
                    },
                    fontFamily: {
                        sans: ['Sora', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Custom CSS (glassmorphism, animations, components) -->
    <link rel="stylesheet" href="<?= $rootPath ?>assets/css/style.css">
</head>
<body class="bg-mesh">
<!-- Toast container for JS notifications -->
<div id="toast-container"></div>

<!-- Flash message data (read by app.js) -->
<?php
$flash = getFlash();
if ($flash):
?>
<div id="flash-data"
     data-type="<?= e($flash['type']) ?>"
     data-message="<?= e($flash['message']) ?>"
     style="display:none;"></div>
<?php endif; ?>