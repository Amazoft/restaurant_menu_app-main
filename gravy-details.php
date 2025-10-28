<?php
session_start();
require 'database/db.php';
$db = new DB();
$conn = $db->connect();
date_default_timezone_set('Asia/Colombo');
$currentDate = date('Y-m-d');

// Check if gravy_id is provided in the URL
if (!isset($_GET['gravy_id']) || !is_numeric($_GET['gravy_id'])) {
    header("Location: index.php");
    exit();
}

$gravy_id = (int)$_GET['gravy_id'];

// Get gravy details
$gravy_query = $conn->prepare("
    SELECT g.*, gd.*
    FROM gravies g
    LEFT JOIN gravy_details gd ON g.gravy_id = gd.gravy_id
    WHERE g.gravy_id = ?
");
$gravy_query->bind_param("i", $gravy_id);
$gravy_query->execute();
$gravy_result = $gravy_query->get_result();

if ($gravy_result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$gravy = $gravy_result->fetch_assoc();

// Get gravy images
$images_query = $conn->prepare("SELECT * FROM gravy_images WHERE gravy_id = ? ORDER BY gravy_image_id");
$images_query->bind_param("i", $gravy_id);
$images_query->execute();
$images_result = $images_query->get_result();

// Get the most commonly paired food with this gravy
$paired_food_query = $conn->prepare("
    SELECT f.food_id, f.food_name, COUNT(*) as pair_count
    FROM food_gravies fg
    JOIN tbl_foods f ON fg.food_id = f.food_id
    WHERE fg.gravy_id = ?
    GROUP BY f.food_id, f.food_name
    ORDER BY pair_count DESC
    LIMIT 1
");
$paired_food_query->bind_param("i", $gravy_id);
$paired_food_query->execute();
$paired_food_result = $paired_food_query->get_result();
$paired_food = $paired_food_result->fetch_assoc();

// Get recommended gravies (other gravies excluding the current one)
$recommended_gravies = $conn->query("
    SELECT g.* 
    FROM gravies g
    WHERE g.gravy_id != $gravy_id
    ORDER BY RAND() LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="zxx">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($gravy['gravy_name']); ?> - Restaurant</title>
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
                        <h2>Gravy detail</h2>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6">
                    <div class="breadcrumb__links">
                        <a href="./index.php">Home</a>
                        <?php if (isset($paired_food)): ?>
                            <a href="./food-details.php?food_id=<?php echo $paired_food['food_id']; ?>">Shop</a>
                        <?php else: ?>
                            <a href="./shop.php">Shop</a>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($gravy['gravy_name']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb End -->

    <!-- Gravy Details Section Begin -->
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
                                <img class="big_img" src="<?php echo htmlspecialchars($primary_image['image_url']); ?>" alt="<?php echo htmlspecialchars($gravy['gravy_name']); ?>">
                            <?php else: ?>
                                <img class="big_img" src="img/shop/gravy-default.jpg" alt="<?php echo htmlspecialchars($gravy['gravy_name']); ?>">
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
                                    <img data-imgbigurl="img/shop/gravy-default.jpg" src="img/shop/gravy-default-thumb.jpg" alt="">
                                </div>
                                <?php for ($i = 1; $i <= 4; $i++): ?>
                                <div class="pt__item">
                                    <img data-imgbigurl="img/shop/gravy-default.jpg" src="img/shop/gravy-default-thumb.jpg" alt="">
                                </div>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product__details__text">
                        <div class="product__label">Traditional Accompaniment</div>
                        <h4><?php echo htmlspecialchars($gravy['gravy_name']); ?></h4>
                        <h5>Rs. <?php echo number_format($gravy['price'], 2); ?></h5>
                        <p><?php echo htmlspecialchars($gravy['description']); ?></p>
                        <ul>
                            <li>Weight: <span><?php echo htmlspecialchars($gravy['weight'] ?? 'N/A'); ?></span></li>
                            <li>Taste: <span><?php echo htmlspecialchars($gravy['taste'] ?? 'N/A'); ?></span></li>
                            <li>Nutrition: <span><?php echo htmlspecialchars($gravy['nutrition'] ?? 'N/A'); ?></span></li>
                            <li>Ingredients: <span><?php echo htmlspecialchars($gravy['ingredients'] ?? 'N/A'); ?></span></li>
                            <li>Is vegetarian: <span><?php echo $gravy['is_vegetarian'] ? 'Yes' : 'No'; ?></span></li>
                            <li>Spice level: <span><?php echo htmlspecialchars($gravy['spice_level'] ?? 'N/A'); ?></span></li>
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
                                    <p><?php echo htmlspecialchars($gravy['description']); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane" id="tabs-2" role="tabpanel">
                            <div class="row d-flex justify-content-center">
                                <div class="col-lg-8">
                                    <p><?php echo nl2br(htmlspecialchars($gravy['how_to_make'] ?? 'Preparation instructions not available.')); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane" id="tabs-3" role="tabpanel">
                            <div class="row d-flex justify-content-center">
                                <div class="col-lg-8">
                                    <p><?php echo nl2br(htmlspecialchars($gravy['reviews'] ?? 'No reviews yet.')); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Gravy Details Section End -->

    <!-- Recommended Gravy Section Begin -->
    <?php if ($recommended_gravies->num_rows > 0): ?>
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
                    <?php while ($recommended = $recommended_gravies->fetch_assoc()): ?>
                    <div class="col-lg-3">
                        <div class="product__item">
                            <div class="product__item__pic set-bg" data-setbg="<?php echo !empty($recommended['image_url']) ? htmlspecialchars($recommended['image_url']) : 'img/shop/gravy-default.jpg'; ?>">
                                <div class="product__label">
                                    <span>Gravy</span>
                                </div>
                            </div>
                            <div class="product__item__text">
                                <h6><a href="gravy-details.php?gravy_id=<?php echo $recommended['gravy_id']; ?>"><?php echo htmlspecialchars($recommended['gravy_name']); ?></a></h6>
                                <div class="product__item__price">Rs. <?php echo number_format($recommended['price'], 2); ?></div>
                                <div class="cart_add">
                                    <a href="gravy-details.php?gravy_id=<?php echo $recommended['gravy_id']; ?>">View Details</a>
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
    <!-- Recommended Gravy Section End -->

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
                    var newVal = parseFloat(oldValue) + 1;
                } else {
                    if (oldValue > 1) {
                        var newVal = parseFloat(oldValue) - 1;
                    } else {
                        newVal = 1;
                    }
                }
                $button.parent().find('input').val(newVal);
            });
            
            // Add to cart functionality
            $('#add-to-cart').on('click', function(e) {
                e.preventDefault();
                var gravyId = <?php echo $gravy_id; ?>;
                var quantity = $('#quantity').val();
                
                // Here you would typically make an AJAX call to add to cart
                alert('Added to cart: ' + quantity + ' x ' + '<?php echo htmlspecialchars($gravy['gravy_name']); ?>');
                
                // Example AJAX call (uncomment and implement server-side handling)
                /*
                $.ajax({
                    url: 'add_gravy_to_cart.php',
                    method: 'POST',
                    data: {
                        gravy_id: gravyId,
                        quantity: quantity
                    },
                    success: function(response) {
                        alert('Gravy added to cart!');
                    },
                    error: function() {
                        alert('Error adding gravy to cart.');
                    }
                });
                */
            });
        });
    </script>
</body>
</html>