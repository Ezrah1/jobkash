<?php
// JobKash Logo Component
// Modern logo with "Job" in teal/light blue and "Kash" in darker blue
// The /Jobkash prefix only applies to local XAMPP dev; production uses root.
$isLocalhost = (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false);
$logoHome = $isLocalhost ? '/Jobkash/' : '/';
?>
<div class="flex items-center">
    <a href="<?= $logoHome ?>" class="text-2xl font-bold">
        <span class="text-teal-400">Job</span><span class="text-blue-600">Kash</span>
    </a>
</div>
