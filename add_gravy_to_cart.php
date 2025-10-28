<?php
session_start();
require 'database/db.php';
$db = new DB();
$conn = $db->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $gravy_id = isset($_POST['gravy_id']) ? (int)$_POST['gravy_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    $food_id = isset($_POST['food_id']) ? (int)$_POST['food_id'] : 0;
    
    if ($gravy_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid gravy']);
        exit();
    }
    
    // Get gravy details
    $gravy_query = $conn->prepare("SELECT * FROM gravies WHERE gravy_id = ?");
    $gravy_query->bind_param("i", $gravy_id);
    $gravy_query->execute();
    $gravy_result = $gravy_query->get_result();
    
    if ($gravy_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Gravy not found']);
        exit();
    }
    
    $gravy = $gravy_result->fetch_assoc();
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Check if this gravy is already in cart
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['type'] === 'gravy' && $item['gravy_id'] === $gravy_id) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }
    
    // If not found, add new item
    if (!$found) {
        $cart_item = [
            'type' => 'gravy',
            'gravy_id' => $gravy_id,
            'food_id' => $food_id,
            'name' => $gravy['gravy_name'],
            'price' => $gravy['price'],
            'quantity' => $quantity
        ];
        $_SESSION['cart'][] = $cart_item;
    }
    
    echo json_encode(['success' => true, 'message' => 'Gravy added to cart', 'cart_count' => count($_SESSION['cart'])]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>