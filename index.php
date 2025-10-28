<?php
session_start();
require 'database/db.php';
$db = new DB();
$conn = $db->connect();
date_default_timezone_set('Asia/Colombo');
$currentDate = date('Y-m-d');

// Get food categories
$categories = $conn->query("SELECT * FROM tbl_category ORDER BY category_name");

// Get initial food list with correct joins for all items
$food_list = $conn->query("
    SELECT f.*, c.category_name, c.category_id,
           fp.price as updated_price, fs.price_h, fs.price_m, fs.price_l
    FROM tbl_foods f
    LEFT JOIN tbl_category c ON f.food_category = c.category_id
    LEFT JOIN (
        SELECT item_id, price 
        FROM food_prices 
        WHERE price_id IN (
            SELECT MAX(price_id) 
            FROM food_prices 
            GROUP BY item_id
        )
    ) fp ON f.food_id = fp.item_id
    LEFT JOIN food_size fs ON f.food_id = fs.f_size_id
    WHERE f.status = 1
    ORDER BY c.category_name, f.food_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Menu</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background: url('img/bac2.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
            font-family: 'Open Sans', sans-serif;
            color: #333;
        }

        .hero-section {
            position: relative; 
            height: 300px; 
            background: url('img/hero/home2.jpg') no-repeat center center; 
            background-size: cover; 
            margin-bottom: 40px;
        }

        .hero-overlay {
            position: absolute; 
            top: 0; 
            left: 0; 
            right: 0; 
            bottom: 0; 
            background: rgba(0, 0, 0, 0.5); 
            display: flex; 
            align-items: center; 
            justify-content: center;
        }

        .hero-content {
            text-align: center; 
            color: white;
            padding: 20px;
        }

        .hero-title {
            font-size: 3rem; 
            margin-bottom: 15px; 
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            letter-spacing: 2px;
        }

     
        .menu-container {
            max-width: 900px;
            margin: 0 auto 50px;
            padding: 40px;
            background: rgba(255, 255, 255, 0.9);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            border-radius: 15px;
            overflow: hidden;
        }

        .menu-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #eee;
        }

        .menu-title {
            font-size: 3rem;
            color: #7fad39;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 3px;
            font-weight: bold;
        }

        .category-section {
            margin-bottom: 40px;
        }

        .category-title {
            font-size: 2rem;
            color: #7fad39;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #7fad39;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
        }
        
        
        .menu-items-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .menu-item {
            display: flex;
            justify-content: space-between;
            padding: 18px 0;
            border-bottom: 1px dashed #ddd;
            transition: all 0.3s ease-in-out;
            cursor: pointer;
        }

        .menu-item:last-child {
            border-bottom: none;
        }

        .menu-item:hover {
            background-color: rgb(249, 249, 249);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .item-info {
            flex: 1;
            padding-right: 20px;
        }

        .item-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .item-description {
            font-size: 1rem;
            color: #666;
            line-height: 1.6;
        }

        .item-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: #7fad39;
            min-width: 80px;
            text-align: right;
            padding-top: 5px;
        }

        .category-tabs {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .category-tab {
            padding: 14px 24px;
            background: #f0f0f0;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s ease-in-out;
            font-weight: 600;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .category-tab:hover {
            background: #7fad39;
            color: white;
            transform: scale(1.05);
        }

        .category-tab.active {
            background: #7fad39;
            color: white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <?php include_once 'header.php'; ?>

    <br> <br>
    
    <!-- Hero Section -->
    <!-- <section class="hero-section">
        <div class="hero-overlay">
            <div class="hero-content">
                <h1 class="hero-title">Our Menu</h1>
            </div>
        </div>
    </section> -->
    
    <!-- Menu Container -->
    <div class="menu-container">
        <div class="menu-header">
            <h1 class="menu-title">Menu</h1>
        </div>
        
        <!-- Category Tabs -->
        <div class="category-tabs">
            <?php 
            $firstCategory = true;
            while ($category = $categories->fetch_assoc()): 
            ?>
                <div class="category-tab <?php echo $firstCategory ? 'active' : ''; ?>" 
                     data-category="<?php echo $category['category_id']; ?>">
                    <?php echo htmlspecialchars($category['category_name']); ?>
                </div>
            <?php 
                $firstCategory = false;
            endwhile; 
            ?>
        </div>
        
        <!-- Menu Sections -->
        <?php
        $categories->data_seek(0); // Reset pointer to start
        $firstCategory = true;
        while ($category = $categories->fetch_assoc()):
            // Get foods for this category with updated prices
            $category_foods = $conn->query("
                SELECT f.*, fp.price as updated_price, fs.price_h, fs.price_m, fs.price_l
                FROM tbl_foods f
                LEFT JOIN (
                    SELECT item_id, price 
                    FROM food_prices 
                    WHERE price_id IN (
                        SELECT MAX(price_id) 
                        FROM food_prices 
                        GROUP BY item_id
                    )
                ) fp ON f.food_id = fp.item_id
                LEFT JOIN food_size fs ON f.food_id = fs.f_size_id
                WHERE f.food_category = {$category['category_id']} AND f.status = 1
                ORDER BY f.food_name
            ");
        ?>
            <div class="category-section" id="category-<?php echo $category['category_id']; ?>" 
                 style="<?php echo $firstCategory ? '' : 'display: none;' ?>">
                <h2 class="category-title"><?php echo strtoupper(htmlspecialchars($category['category_name'])); ?></h2>
                
                <ul class="menu-items-list">
                <?php while ($food = $category_foods->fetch_assoc()): 
    // Determine which price to display with proper parentheses
    $display_price = isset($food['updated_price']) ? $food['updated_price'] : 
                    (isset($food['price_l']) ? $food['price_l'] : $food['price']);
?>
    <li class="menu-item" onclick="viewFoodDetails(<?php echo $food['food_id']; ?>)">
        <div class="item-info">
            <div class="item-name"><?php echo htmlspecialchars($food['food_name']); ?></div>
            <div class="item-description"><?php echo htmlspecialchars($food['food_description']); ?></div>
        </div>
        <div class="item-price">
            Rs. <?php echo number_format($display_price, 2); ?>
            <?php if (isset($food['updated_price'])): ?>
                <span style="font-size: 0.8em; color: #666;"></span>
            <?php endif; ?>
        </div>
    </li>
<?php endwhile; ?>
                </ul>
            </div>
        <?php 
            $firstCategory = false;
        endwhile; 
        ?>
    </div>
    
    <?php include_once 'footer.php'; ?>
    
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    
    <script>
        // Function to redirect to food details page
        function viewFoodDetails(foodId) {
            window.location.href = `food-details.php?food_id=${foodId}`;
        }

        // Category tab click handler
        $(document).on('click', '.category-tab', function(e) {
            e.preventDefault();
            var categoryId = $(this).data('category');
            
            // Update active tab
            $('.category-tab').removeClass('active');
            $(this).addClass('active');
            
            // Hide all category sections
            $('.category-section').hide();
            
            // Show selected category section
            $('#category-' + categoryId).show();
        });
        
        // On page load, activate the first category tab and show its section
        $(document).ready(function() {
            var firstTab = $('.category-tab.active').first();
            if (firstTab.length) {
                var firstCategoryId = firstTab.data('category');
                $('#category-' + firstCategoryId).show();
            }
        });
    </script>
</body>
</html>