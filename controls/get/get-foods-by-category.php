<?php
session_start();
require '../../database/db.php';
$db = new DB();
$conn = $db->connect();
header('Content-Type: application/json');

$category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

try {
    $query = "
        SELECT f.*, c.category_name, 
               fs.price_h, fs.price_m, fs.price_l
        FROM tbl_foods f
        LEFT JOIN tbl_category c ON f.food_category = c.category_id
        LEFT JOIN food_size fs ON f.food_id = fs.f_size_id
        WHERE f.status = 1
    ";
    
    if ($category_id > 0) {
        $query .= " AND f.food_category = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
    
    $foods = [];
    while ($row = $result->fetch_assoc()) {
        // Format prices
        $row['price'] = isset($row['price']) ? number_format((float)$row['price'], 2) : '0.00';
        $row['price_h'] = isset($row['price_h']) ? number_format((float)$row['price_h'], 2) : $row['price'];
        $row['price_m'] = isset($row['price_m']) ? number_format((float)$row['price_m'], 2) : $row['price'];
        $row['price_l'] = isset($row['price_l']) ? number_format((float)$row['price_l'], 2) : $row['price'];
        $foods[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'foods' => $foods,
        'count' => count($foods)
    ], JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}