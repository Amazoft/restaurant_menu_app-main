<?php
require '../../database/db.php';
$db = new DB();
$conn = $db->connect();
session_start();
date_default_timezone_set('Asia/Colombo');
$currentDate = date('Y-m-d H:i:s');

$output = [];
$foodList = array();

if (isset($_POST['category_id'])) {
    $category_id = (int)$_POST['category_id'];
    
    $query = "SELECT f.*, c.category_name, 
                     GROUP_CONCAT(CONCAT_WS('|', fs.f_size_id, fs.price_l, fs.price_m, fs.price_h) SEPARATOR ';') as size_data
              FROM tbl_foods f
              LEFT JOIN tbl_category c ON f.food_category = c.category_id
              LEFT JOIN food_size fs ON f.food_id = fs.f_size_id
              WHERE f.status = 1";
    
    if ($category_id > 0) {
        $query .= " AND f.food_category = $category_id";
    }

    $query .= " GROUP BY f.food_id";
    $get_foods = $conn->query($query);

    while ($gf = $get_foods->fetch_assoc()) {
        // Parse size data
        $size_data = [];
        if (!empty($gf['size_data'])) {
            $sizes = explode(';', $gf['size_data']);
            foreach ($sizes as $size) {
                $parts = explode('|', $size);
                if (count($parts) >= 4) {
                    $size_data[] = [
                        'price_l' => $parts[1],
                        'price_m' => $parts[2],
                        'price_h' => $parts[3]
                    ];
                }
            }
        }
        $gf['size_data'] = $size_data;
        array_push($foodList, $gf);
    }
    
    $output['result'] = true;
    $output['data'] = $foodList;
} else {
    $output['result'] = false;
    $output['msg'] = "Required fields are not provided.";
}

echo json_encode($output);