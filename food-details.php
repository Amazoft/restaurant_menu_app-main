<?php
session_start();
require 'database/db.php';
$db = new DB();
$conn = $db->connect();
date_default_timezone_set('Asia/Colombo');
$currentDate = date('Y-m-d');

// Check if food_id is provided in the URL
if (!isset($_GET['food_id']) || !is_numeric($_GET['food_id'])) {
    header("Location: index.php");
    exit();
}

$food_id = (int)$_GET['food_id'];

// Get food details with category information
$food_query = $conn->prepare("
    SELECT f.*, c.category_name, fs.price_h, fs.price_m, fs.price_l, fd.*
    FROM tbl_foods f
    LEFT JOIN tbl_category c ON f.food_category = c.category_id
    LEFT JOIN food_size fs ON f.food_id = fs.f_size_id
    LEFT JOIN food_details fd ON f.food_id = fd.food_id
    WHERE f.food_id = ? AND f.status = 1
");
$food_query->bind_param("i", $food_id);
$food_query->execute();
$food_result = $food_query->get_result();

if ($food_result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$food = $food_result->fetch_assoc();

// Get food images
$images_query = $conn->prepare("SELECT * FROM food_images WHERE food_id = ? ORDER BY image_id");
$images_query->bind_param("i", $food_id);
$images_query->execute();
$images_result = $images_query->get_result();

// Get related products (foods from the same category)
$related_foods = $conn->query("
    SELECT f.*, fs.price_h, fs.price_m, fs.price_l
    FROM tbl_foods f
    LEFT JOIN food_size fs ON f.food_id = fs.f_size_id
    WHERE f.food_category = {$food['food_category']} AND f.food_id != {$food_id} AND f.status = 1
    ORDER BY RAND() LIMIT 5
");

// Get related gravies for this food item
$gravies_query = $conn->prepare("
    SELECT g.* 
    FROM gravies g
    JOIN food_gravies fg ON g.gravy_id = fg.gravy_id
    WHERE fg.food_id = ?
    ORDER BY fg.is_recommended DESC
");
$gravies_query->bind_param("i", $food_id);
$gravies_query->execute();
$gravies_result = $gravies_query->get_result();

?>

<!DOCTYPE html>
<html lang="zxx">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($food['food_name']); ?> - Restaurant</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <!-- Page Preloder -->
    <?php include_once 'header.php'; ?>
    <!-- Header Section End -->

    <!-- Breadcrumb Begin -->
    <div class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-6">
                    <div class="breadcrumb__text">
                        <h2>Product detail</h2>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6">
                    <div class="breadcrumb__links">
                        <a href="./index.php">Menu</a>
                        <span><?php echo htmlspecialchars($food['food_name']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb End -->

    <!-- Shop Details Section Begin -->
    <section class="product-details spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <div class="product__details__img">
                        <div class="product__details__big__img">
                            <?php if ($images_result->num_rows > 0): 
                                $primary_image = null;
                                $other_images = [];
                                while ($image = $images_result->fetch_assoc()) {
                                    if ($image['is_primary']) {
                                        $primary_image = $image;
                                    } else {
                                        $other_images[] = $image;
                                    }
                                }
                                // If no primary image found, use the first one
                                if (!$primary_image && count($other_images) > 0) {
                                    $primary_image = $other_images[0];
                                    array_shift($other_images);
                                }
                            ?>
                                <img class="big_img" src="<?php echo htmlspecialchars($primary_image['image_url']); ?>" alt="<?php echo htmlspecialchars($food['food_name']); ?>">
                            <?php else: ?>
                                <img class="big_img" src="img/shop/product-default.jpg" alt="<?php echo htmlspecialchars($food['food_name']); ?>">
                            <?php endif; ?>
                        </div>
                        <div class="product__details__thumb">
                            <?php if ($images_result->num_rows > 0): 
                                // Reset pointer if needed
                                $images_result->data_seek(0);
                                $first = true;
                                while ($image = $images_result->fetch_assoc()): ?>
                                <div class="pt__item <?php echo $first ? 'active' : ''; ?>">
                                    <img data-imgbigurl="<?php echo htmlspecialchars($image['image_url']); ?>" src="<?php echo htmlspecialchars($image['image_url']); ?>" alt="">
                                </div>
                                <?php $first = false; ?>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="pt__item active">
                                    <img data-imgbigurl="img/shop/product-default.jpg" src="img/shop/product-default-thumb.jpg" alt="">
                                </div>
                                <?php for ($i = 1; $i <= 4; $i++): ?>
                                <div class="pt__item">
                                    <img data-imgbigurl="img/shop/product-default.jpg" src="img/shop/product-default-thumb.jpg" alt="">
                                </div>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product__details__text">
                        <div class="product__label"><?php echo htmlspecialchars($food['category_name']); ?></div>
                        <h4><?php echo htmlspecialchars($food['food_name']); ?></h4>
                        <h5>Rs. <?php echo number_format($food['price_l'], 2); ?></h5>
                        <p><?php echo htmlspecialchars($food['title']); ?></p>
                        <ul>
                            <li>Weight: <span><?php echo htmlspecialchars($food['weight'] ?? 'N/A'); ?></span></li>
                            <li>Taste: <span><?php echo htmlspecialchars($food['taste'] ?? 'N/A'); ?></span></li>
                            <li>Nutrition: <span><?php echo htmlspecialchars($food['nutrition'] ?? 'N/A'); ?></span></li>
                            <li>Ingredients: <span><?php echo htmlspecialchars($food['ingredients'] ?? 'N/A'); ?></span></li>
                            <li>Is vegetarian: <span><?php echo $food['is_vegetarian'] ? 'Yes' : 'No'; ?></span></li>
                            <li>Spice level: <span><?php echo htmlspecialchars($food['spice_level'] ?? 'N/A'); ?></span></li>
                        </ul>
                        <div class="product__details__option">
                            <div class="quantity">
                                <div class="pro-qty">
                                    <input type="text" value="1" id="quantity">
                                </div>
                            </div>
                            <a href="#" class="primary-btn" id="add-to-cart">Add to cart</a>
                            <a href="#" class="heart__btn"><span class="icon_heart_alt"></span></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="product__details__tab">
                <div class="col-lg-12">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="tab" href="#tabs-1" role="tab">Description</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#tabs-2" role="tab">How To Make</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#tabs-3" role="tab">Reviews</a>
                        </li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane active" id="tabs-1" role="tabpanel">
                            <div class="row d-flex justify-content-center">
                                <div class="col-lg-8">
                                    <p><?php echo htmlspecialchars($food['food_description']); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane" id="tabs-2" role="tabpanel">
                            <div class="row d-flex justify-content-center">
                                <div class="col-lg-8">
                                    <p><?php echo nl2br(htmlspecialchars($food['how_to_make'] ?? 'Preparation instructions not available.')); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane" id="tabs-3" role="tabpanel">
                            <div class="row d-flex justify-content-center">
                                <div class="col-lg-8">
                                    <p><?php echo nl2br(htmlspecialchars($food['reviews'] ?? 'No reviews yet.')); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Shop Details Section End -->


    <?php if ($gravies_result->num_rows > 0): ?>
<section class="related-products spad">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 text-center">
                <div class="section-title">
                    <h2>Recommended Gravy</h2>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="related__products__slider owl-carousel">
                <?php while ($gravy = $gravies_result->fetch_assoc()): ?>
                <div class="col-lg-3">
                    <div class="product__item">
                        <div class="product__item__pic set-bg" data-setbg="<?php echo !empty($gravy['image_url']) ? htmlspecialchars($gravy['image_url']) : 'img/shop/gravy-default.jpg'; ?>">
                            <div class="product__label">
                                <span>Gravy</span>
                            </div>
                        </div>
                        <div class="product__item__text">
                            <h6><a href="gravy-details.php?gravy_id=<?php echo $gravy['gravy_id']?>&food_id=<?php echo $food_id?>"><?php echo htmlspecialchars($gravy['gravy_name']); ?></a></h6>
                            <div class="product__item__price">Rs. <?php echo number_format($gravy['price'], 2); ?></div>
                            <div class="cart_add">
                                <a href="#" class="add-gravy" data-gravy-id="<?php echo $gravy['gravy_id']; ?>" data-food-id="<?php echo $food_id; ?>">Add to order</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
    <!-- Gravy Section End -->

    

    <!-- Related Products Section Begin -->
    <?php if ($related_foods->num_rows > 0): ?>
    <section class="related-products spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <div class="section-title">
                        <h2>Related Products</h2>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="related__products__slider owl-carousel">
                    <?php while ($related = $related_foods->fetch_assoc()): ?>
                    <div class="col-lg-3">
                        <div class="product__item">
                            <div class="product__item__pic set-bg" data-setbg="<?php echo !empty($related['image']) ? htmlspecialchars($related['image']) : 'img/shop/product-default.jpg'; ?>">
                                <div class="product__label">
                                    <span><?php echo htmlspecialchars($food['category_name']); ?></span>
                                </div>
                            </div>
                            <div class="product__item__text">
                                <h6><a href="food-details.php?food_id=<?php echo $related['food_id']; ?>"><?php echo htmlspecialchars($related['food_name']); ?></a></h6>
                                <div class="product__item__price">Rs. <?php echo number_format($related['price_l'], 2); ?></div>
                                <div class="cart_add">
                                    <a href="food-details.php?food_id=<?php echo $related['food_id']; ?>">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
    <!-- Related Products Section End -->

    <!-- Footer Section Begin -->
    <?php include_once 'footer.php'; ?>
    <!-- Footer Section End -->

    <!-- Search Begin -->
    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch">+</div>
            <form class="search-model-form">
                <input type="text" id="search-input" placeholder="Search here.....">
            </form>
        </div>
    </div>
    <!-- Search End -->

    <!-- Js Plugins -->
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery.barfiller.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/jquery.nicescroll.min.js"></script>
    <script src="js/main.js"></script>
    
    <script>
        $(document).ready(function() {
            // Image thumbnail click handler
            $('.product__details__thumb .pt__item').on('click', function() {
                $('.product__details__thumb .pt__item').removeClass('active');
                $(this).addClass('active');
                var imgbigurl = $(this).find('img').data('imgbigurl');
                $('.product__details__big__img img').attr('src', imgbigurl);
            });
            
            // Quantity controls
            $('.pro-qty').prepend('<span class="dec qtybtn"></span>');
            $('.pro-qty').append('<span class="inc qtybtn"></span>');
            $('.qtybtn').on('click', function() {
                var $button = $(this);
                var oldValue = $button.parent().find('input').val();
                if ($button.hasClass('inc')) {
                    var newVal = parseFloat(oldValue) ;
                } else {
                    if (oldValue > 1) {
                        var newVal = parseFloat(oldValue);
                    } else {
                        newVal = 1;
                    }
                }
                $button.parent().find('input').val(newVal);
            });

            // Add gravy to order
            $('.add-gravy').on('click', function(e) {
                e.preventDefault();
                var gravyId = $(this).data('gravy-id');
                var foodId = $(this).data('food-id');
                
                // Here you would typically make an AJAX call to add gravy to order
                alert('Added accompaniment to your order');
                
                // Example AJAX call (uncomment and implement server-side handling)
                /*
                $.ajax({
                    url: 'add_gravy_to_order.php',
                    method: 'POST',
                    data: {
                        food_id: foodId,
                        gravy_id: gravyId
                    },
                    success: function(response) {
                        alert('Accompaniment added to order!');
                    },
                    error: function() {
                        alert('Error adding accompaniment to order.');
                    }
                });
                */
            });
        });
            
            // Add to cart functionality
            $('#add-to-cart').on('click', function(e) {
                e.preventDefault();
                var foodId = <?php echo $food_id; ?>;
                var quantity = $('#quantity').val();
                
                // Here you would typically make an AJAX call to add to cart
                alert('Added to cart: ' + quantity + ' x ' + '<?php echo htmlspecialchars($food['food_name']); ?>');
                
                // Example AJAX call (uncomment and implement server-side handling)
                /*
                $.ajax({
                    url: 'add_to_cart.php',
                    method: 'POST',
                    data: {
                        food_id: foodId,
                        quantity: quantity
                    },
                    success: function(response) {
                        alert('Item added to cart!');
                    },
                    error: function() {
                        alert('Error adding item to cart.');
                    }
                });
                */
            });
        });
    </script>
</body>
</html>