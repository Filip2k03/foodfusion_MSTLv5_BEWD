<?php
// includes/functions.php

/**
 * Safely redirects the user to a specified URL.
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Checks if the user is currently authenticated/logged in.
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Route protection: Kicks unauthenticated users back to the homepage and triggers the login modal.
 */
function require_login() {
    if (!is_logged_in()) {
        redirect('index.php?login=required');
    }
}

/**
 * Aborts the current request and displays a beautiful HTTP error page.
 * Example usages: abort(404), abort(403), abort(500)
 */
function abort($code = 404) {
    http_response_code($code);
    
    // Pass the error code globally so the error page knows what to render
    $GLOBALS['error_code'] = $code;
    
    // Include the unified error view
    require __DIR__ . '/../error.php';
    exit();
}
?>