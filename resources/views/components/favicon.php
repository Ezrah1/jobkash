<?php
// Favicon Component
// Includes all necessary favicon links for different devices and browsers

// Determine the correct base path for favicons
$isLocalhost = (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false);
$faviconBase = $isLocalhost ? '/Jobkash' : '';
?>
<!-- Root favicon for automatic detection -->
<link rel="icon" href="<?= $faviconBase ?>/favicon.ico" type="image/x-icon">
<link rel="shortcut icon" href="<?= $faviconBase ?>/favicon.ico" type="image/x-icon">

<!-- SVG favicons for modern browsers -->
<link rel="icon" type="image/svg+xml" href="<?= $faviconBase ?>/favicon.svg">
<link rel="icon" type="image/svg+xml" href="<?= $faviconBase ?>/favicon-16x16.svg" sizes="16x16">
<link rel="icon" type="image/svg+xml" href="<?= $faviconBase ?>/favicon-32x32.svg" sizes="32x32">

<!-- Apple Touch Icon -->
<link rel="apple-touch-icon" href="<?= $faviconBase ?>/favicon-32x32.svg">

<!-- Theme color for mobile browsers -->
<meta name="theme-color" content="#0ea5e9">
