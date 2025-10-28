<?php
session_start();
require '../../database/db.php';
$db = new DB();
$conn = $db->connect();

header('Content-Type: application/json');

$output = ['success' => false, 'message' => '', 'cart_count' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required fields
    if (!isset($_POST['food_id'])) {
        $output['message'] = 'Food ID is required';
        echo json_encode($output);
        exit;
    }

    $food_id = (int)$_POST['food_id'];
    $size = isset($_POST['size']) ? $_POST['size'] : 'M';
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0;

    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Create a unique key that combines food_id and size
    $cart_key = $food_id . '_' . $size;

    // Get food details from database
    $stmt = $conn->prepare("
        SELECT f.food_id, f.food_name, f.image, 
               COALESCE(fs.price_h, f.price) as price_h,
               COALESCE(fs.price_m, f.price) as price_m,
               COALESCE(fs.price_l, f.price) as price_l
        FROM tbl_foods f
        LEFT JOIN food_size fs ON f.food_id = fs.f_size_id
        WHERE f.food_id = ? AND f.status = 1
    ");
    $stmt->bind_param("i", $food_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $food = $result->fetch_assoc();

        // Determine price based on size
        switch ($size) {
            case 'H': $price = $food['price_h']; break;
            case 'M': $price = $food['price_m']; break;
            case 'L': $price = $food['price_l']; break;
            default: $price = $food['price_m'];
        }

        // Add/update item in cart
        if (isset($_SESSION['cart'][$cart_key])) {
            $_SESSION['cart'][$cart_key]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$cart_key] = [
                'id' => $food['food_id'],
                'name' => $food['food_name'],
                'image' => $food['image'] ?? 'img/shop/default.jpg',
                'size' => $size,
                'price' => $price,
                'quantity' => $quantity
            ];
        }

        // Calculate total items in cart
        $total_items = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total_items += $item['quantity'];
        }

        $output['success'] = true;
        $output['cart_count'] = $total_items;
        $output['message'] = 'Item added to cart successfully';
    } else {
        $output['message'] = 'Product not found or not available';
    }
} else {
    $output['message'] = 'Invalid request method';
}


echo json_encode($output);
exit;
?>