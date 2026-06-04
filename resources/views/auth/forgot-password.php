<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Forgot Password - Jobkash' ?></title>
    <meta name="description" content="<?= $description ?? 'Reset your Jobkash password.' ?>">
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $getAssetPath('/assets/css/app.css') ?>">
    
    <!-- Favicon -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <a href="<?= $getAssetPath('/') ?>" class="text-3xl font-bold text-blue-600">
                Jobkash
            </a>
            <h2 class="mt-6 text-3xl font-extrabold text-gray-900">
                Forgot your password?
            </h2>
            <p class="mt-2 text-sm text-gray-600">
                Enter your email and we’ll send a reset link.
            </p>
        </div>

        <div class="bg-white py-8 px-6 shadow rounded-lg">
            <?php if (isset($error)): ?>
            <div class="mb-4 bg-red-50 border border-red-200 rounded-md p-4">
                <p class="text-sm text-red-800"><?= htmlspecialchars($error) ?></p>
            </div>
            <?php endif; ?>

            <?php if (isset($success)): ?>
            <div class="mb-4 bg-green-50 border border-green-200 rounded-md p-4">
                <p class="text-sm text-green-800"><?= htmlspecialchars($success) ?></p>
                <?php if (!empty($reset_link)): ?>
                <div class="mt-2">
                    <a href="<?= htmlspecialchars($reset_link) ?>" class="text-blue-600 hover:text-blue-500 text-sm font-medium">
                        Reset your password now
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <form class="space-y-6" method="POST" action="<?= $getAssetPath('/auth/forgot-password') ?>">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">
                        Email address
                    </label>
                    <div class="mt-1">
                        <input id="email" name="email" type="email" autocomplete="email" required
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="Enter your email">
                    </div>
                </div>

                <div>
                    <button type="submit"
                            class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                        Send reset link
                    </button>
                </div>
            </form>
        </div>

        <div class="text-center">
            <a href="<?= $getAssetPath('/auth/login') ?>" class="text-sm font-medium text-blue-600 hover:text-blue-500">
                Back to login
            </a>
        </div>
    </div>
</body>
</html>
