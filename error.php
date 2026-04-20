<?php
// error.php
// This page is automatically loaded by the abort() function in functions.php

$code = $GLOBALS['error_code'] ?? 404;

// Define the messaging and icons for different HTTP Error Codes
$errors = [
    403 => [
        'title' => 'Access Denied',
        'message' => 'You do not have permission to access this page or resource.',
        'icon' => 'fa-ban',
        'color' => 'text-red-500'
    ],
    404 => [
        'title' => 'Page Not Found',
        'message' => 'The recipe or page you are looking for could not be found.',
        'icon' => 'fa-magnifying-glass-location',
        'color' => 'text-orange-500'
    ],
    500 => [
        'title' => 'Internal Server Error',
        'message' => 'Oops! Something went wrong on our end. Our developers have been notified.',
        'icon' => 'fa-server',
        'color' => 'text-gray-500'
    ]
];

// Fallback to 404 if an unknown code is passed
$error = $errors[$code] ?? $errors[404];

// Ensure session is started if it hasn't been
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'includes/header.php';
?>

<div class="bg-gray-50 min-h-[70vh] flex flex-col items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 text-center bg-white p-10 rounded-3xl shadow-xl border border-gray-100 relative overflow-hidden">
        
        <!-- Background Decoration -->
        <div class="absolute -top-10 -right-10 opacity-5">
            <i class="fa-solid <?= $error['icon'] ?> text-[150px]"></i>
        </div>

        <div class="relative z-10">
            <div class="mx-auto w-24 h-24 bg-gray-50 rounded-full flex items-center justify-center mb-6 shadow-sm border border-gray-100">
                <i class="fa-solid <?= $error['icon'] ?> text-5xl <?= $error['color'] ?>"></i>
            </div>
            
            <h1 class="text-6xl font-extrabold text-gray-900 tracking-tight mb-2"><?= $code ?></h1>
            <h2 class="text-2xl font-bold text-gray-800 mb-4"><?= $error['title'] ?></h2>
            <p class="text-gray-500 text-base mb-8"><?= $error['message'] ?></p>
            
            <div class="mt-8 flex flex-col gap-3">
                <a href="<?= isset($_SESSION['user_id']) ? 'landing.php' : 'index.php' ?>" class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-bold rounded-xl text-white bg-orange-600 hover:bg-orange-700 transition shadow-lg w-full">
                    <i class="fa-solid fa-house mr-2"></i> Return Home
                </a>
                <button onclick="window.history.back()" class="inline-flex items-center justify-center px-6 py-3 border border-gray-300 text-base font-bold rounded-xl text-gray-700 bg-white hover:bg-gray-50 transition w-full">
                    <i class="fa-solid fa-arrow-left mr-2"></i> Go Back
                </button>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>