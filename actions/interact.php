<?php
// actions/interact.php
// This file handles AJAX requests for Liking and Saving recipes
session_start();
require '../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please log in to perform this action.']);
    exit;
}

$action = $_POST['action'] ?? '';
$recipe_id = filter_input(INPUT_POST, 'recipe_id', FILTER_VALIDATE_INT);
$user_id = $_SESSION['user_id'];

if (!$recipe_id) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid recipe ID.']);
    exit;
}

try {
    if ($action === 'like') {
        // Check if the user already liked this recipe
        $stmt = $pdo->prepare("SELECT id FROM recipe_likes WHERE user_id = ? AND recipe_id = ?");
        $stmt->execute([$user_id, $recipe_id]);
        
        if ($stmt->fetch()) {
            // Already liked -> Remove the like (Unlike)
            $stmt = $pdo->prepare("DELETE FROM recipe_likes WHERE user_id = ? AND recipe_id = ?");
            $stmt->execute([$user_id, $recipe_id]);
            echo json_encode(['status' => 'success', 'action' => 'unliked']);
        } else {
            // Not liked -> Add the like
            $stmt = $pdo->prepare("INSERT INTO recipe_likes (user_id, recipe_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $recipe_id]);
            echo json_encode(['status' => 'success', 'action' => 'liked']);
        }
    } elseif ($action === 'save') {
        // Check if the user already saved this to their wishlist
        $stmt = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? AND recipe_id = ?");
        $stmt->execute([$user_id, $recipe_id]);
        
        if ($stmt->fetch()) {
            // Already saved -> Remove from wishlist
            $stmt = $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND recipe_id = ?");
            $stmt->execute([$user_id, $recipe_id]);
            echo json_encode(['status' => 'success', 'action' => 'unsaved']);
        } else {
            // Not saved -> Add to wishlist
            $stmt = $pdo->prepare("INSERT INTO wishlists (user_id, recipe_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $recipe_id]);
            echo json_encode(['status' => 'success', 'action' => 'saved']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred.']);
}