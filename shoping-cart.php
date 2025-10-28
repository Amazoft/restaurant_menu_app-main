<?php
session_start();
require 'database/db.php';
$db = new DB();
$conn = $db->connect();
date_default_timezone_set('Asia/Colombo');
$currentDate = date('Y-m-d');

// Get cart items from session or database
$cartItems = [];
$subtotal = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $foodId = $item['food_id'];
        $size = $item['size'];
        $quantity = $item['quantity'];
        
        // Get food details from database
        $foodQuery = $conn->query("
            SELECT f.*, c.category_name, 
                   fs.price_h, fs.price_m, fs.price_l
            FROM tbl_foods f
            LEFT JOIN tbl_category c ON f.food_category = c.category_id
            LEFT JOIN food_size fs ON f.food_id = fs.f_size_id
            WHERE f.food_id = $foodId AND f.status = 1
        ");
        
        if ($foodQuery && $foodQuery->num_rows > 0) {
            $food = $foodQuery->fetch_assoc();
            
            // Determine price based on size
            $price = 0;
            switch ($size) {
                case 'H': $price = $food['price_h']; break;
                case 'M': $price = $food['price_m']; break;
                case 'L': $price = $food['price_l']; break;
                default: $price = $food['price_h']; // Default to medium
            }
            
            $itemTotal = $price * $quantity;
            $subtotal += $itemTotal;
            
            $cartItems[] = [
                'id' => $foodId,
                'name' => $food['food_name'],
                'image' => !empty($food['image']) ? $food['image'] : 'img/shop/default.jpg',
                'size' => $size,
                'price' => $price,
                'quantity' => $quantity,
                'total' => $itemTotal
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zxx">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .shopping-cart {
            padding: 60px 0;
        }
        
        .shopping__cart__table {
            margin-bottom: 30px;
        }
        
        .shopping__cart__table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .shopping__cart__table thead {
            border-bottom: 1px solid #e1e1e1;
        }
        
        .shopping__cart__table thead th {
            font-size: 16px;
            font-weight: 700;
            color: #111111;
            text-transform: uppercase;
            padding-bottom: 25px;
            text-align: left;
        }
        
        .shopping__cart__table tbody tr {
            border-bottom: 1px solid #e1e1e1;
        }
        
        .product__cart__item {
            display: flex;
            align-items: center;
            padding: 25px 0;
        }
        
        .product__cart__item__pic {
            float: left;
            margin-right: 30px;
        }
        
        .product__cart__item__pic img {
            height: 90px;
            width: 90px;
            object-fit: cover;
            border-radius: 5px;
        }
        
        .product__cart__item__text h6 {
            color: #111111;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .product__cart__item__text h5 {
            color: #7fad39;
            font-weight: 700;
            font-size: 16px;
        }
        
        .quantity__item {
            padding: 25px 0;
        }
        
        .quantity {
            display: inline-block;
            position: relative;
        }
        
        .pro-qty {
            width: 120px;
            height: 40px;
            border: 1px solid #e1e1e1;
            border-radius: 5px;
            padding: 0 20px;
        }
        
        .pro-qty input {
            color: #111111;
            font-size: 16px;
            font-weight: 700;
            width: 50px;
            border: none;
            text-align: center;
            background: transparent;
        }
        
        .pro-qty .qtybtn {
            font-size: 16px;
            color: #6f6f6f;
            position: absolute;
            right: 15px;
            top: 2px;
            height: 10px;
            line-height: 10px;
            width: 10px;
            cursor: pointer;
        }
        
        .pro-qty .qtybtn.dec {
            top: auto;
            bottom: 2px;
        }
        
        .cart__price {
            font-size: 18px;
            color: #111111;
            font-weight: 700;
            padding: 25px 0;
        }
        
        .cart__close {
            text-align: right;
            padding: 25px 0;
        }
        
        .cart__close span {
            font-size: 18px;
            color: #6f6f6f;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .cart__close span:hover {
            color: #7fad39;
        }
        
        .continue__btn a {
            font-size: 14px;
            font-weight: 700;
            color: #6f6f6f;
            letter-spacing: 2px;
            text-transform: uppercase;
            display: inline-block;
            padding: 14px 30px;
            background: #f5f5f5;
            border-radius: 50px;
        }
        
        .continue__btn a:hover {
            background: #7fad39;
            color: #ffffff;
        }
        
        .update__btn a {
            font-size: 14px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 2px;
            text-transform: uppercase;
            display: inline-block;
            padding: 14px 30px;
            background: #7fad39;
            border-radius: 50px;
        }
        
        .update__btn a:hover {
            background: #6b9e30;
        }
        
        .cart__discount {
            margin-bottom: 30px;
        }
        
        .cart__discount h6 {
            color: #111111;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        
        .cart__discount form {
            position: relative;
        }
        
        .cart__discount form input {
            height: 50px;
            width: 100%;
            border: 1px solid #e1e1e1;
            font-size: 14px;
            color: #6f6f6f;
            padding-left: 20px;
            margin-bottom: 15px;
        }
        
        .cart__discount form button {
            position: absolute;
            right: 0;
            top: 0;
            height: 50px;
            padding: 0 30px;
            background: #7fad39;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            border: none;
            cursor: pointer;
        }
        
        .cart__total {
            background: #f5f5f5;
            padding: 30px;
        }
        
        .cart__total h6 {
            color: #111111;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e1e1e1;
        }
        
        .cart__total ul {
            margin-bottom: 25px;
        }
        
        .cart__total ul li {
            list-style: none;
            font-size: 16px;
            color: #111111;
            line-height: 40px;
            display: flex;
            justify-content: space-between;
        }
        
        .cart__total ul li span {
            color: #7fad39;
            font-weight: 700;
        }
        
        .primary-btn {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #ffffff;
            text-transform: uppercase;
            letter-spacing: 2px;
            padding: 14px 30px;
            background: #7fad39;
            border-radius: 50px;
            text-align: center;
            border: none;
            cursor: pointer;
        }
        
        .primary-btn:hover {
            background: #6b9e30;
            color: #ffffff;
        }
    </style>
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
                        <h2>Shopping cart</h2>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6">
                    <div class="breadcrumb__links">
                        <a href="./index.php">Home</a>
                        <span>Shopping cart</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb End -->

    <!-- Shopping Cart Section Begin -->
    <section class="shopping-cart spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="shopping__cart__table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Size</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($cartItems)): ?>
                                    <?php foreach ($cartItems as $item): ?>
                                    <tr data-item-id="<?php echo $item['id']; ?>" data-size="<?php echo $item['size']; ?>">
                                        <td class="product__cart__item">
                                            <div class="product__cart__item__pic">
                                                <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
                                            </div>
                                            <div class="product__cart__item__text">
                                                <h6><?php echo htmlspecialchars($item['name']); ?></h6>
                                                <h5>Size: <?php echo $item['size']; ?></h5>
                                            </div>
                                        </td>
                                        <td class="size__item">
                                            <?php echo $item['size']; ?>
                                        </td>
                                        <td class="price__item">
                                            Rs. <?php echo number_format($item['price'], 2); ?>
                                        </td>
                                        <td class="quantity__item">
                                            <div class="quantity">
                                                <div class="pro-qty">
                                                    <span class="dec qtybtn" onclick="updateQuantity(this, -1, <?php echo $item['id']; ?>, '<?php echo $item['size']; ?>')">-</span>
                                                    <input type="text" value="<?php echo $item['quantity']; ?>" 
                                                           onchange="updateQuantityInput(this, <?php echo $item['id']; ?>, '<?php echo $item['size']; ?>')">
                                                    <span class="inc qtybtn" onclick="updateQuantity(this, 1, <?php echo $item['id']; ?>, '<?php echo $item['size']; ?>')">+</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="cart__price">Rs. <?php echo number_format($item['total'], 2); ?></td>
                                        <td class="cart__close">
                                            <span class="icon_close" onclick="removeItem(<?php echo $item['id']; ?>, '<?php echo $item['size']; ?>')"></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 30px 0;">
                                            <h5>Your cart is empty</h5>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-sm-6">
                            <div class="continue__btn">
                                <a href="menu.php">Continue Shopping</a>
                            </div>
                        </div>
                        <?php if (!empty($cartItems)): ?>
                        <div class="col-lg-6 col-md-6 col-sm-6">
                            <div class="continue__btn update__btn">
                                <a href="#" onclick="updateCart()"><i class="fa fa-spinner"></i> Update cart</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="cart__discount">
                        <h6>Discount codes</h6>
                        <form action="#" method="post">
                            <input type="text" name="coupon_code" placeholder="Coupon code">
                            <button type="submit">Apply</button>
                        </form>
                    </div>
                    <div class="cart__total">
                        <h6>Cart total</h6>
                        <ul>
                            <li>Subtotal <span>Rs. <?php echo number_format($subtotal, 2); ?></span></li>
                            <li>Total <span>Rs. <?php echo number_format($subtotal, 2); ?></span></li>
                        </ul>
                        <?php if (!empty($cartItems)): ?>
                        <a href="checkout.php" class="primary-btn">Proceed to checkout</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Shopping Cart Section End -->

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
    function updateQuantity(button, change, foodId, size) {
        var input = $(button).siblings('input');
        var newValue = parseInt(input.val()) + change;
        
        if (newValue < 1) newValue = 1;
        if (newValue > 99) newValue = 99;
        
        input.val(newValue);
        updateCartItem(foodId, size, newValue);
    }
    
    function updateQuantityInput(input, foodId, size) {
        var value = parseInt($(input).val());
        if (isNaN(value) || value < 1) value = 1;
        if (value > 99) value = 99;
        
        $(input).val(value);
        updateCartItem(foodId, size, value);
    }
    
    function updateCartItem(foodId, size, quantity) {
        $.ajax({
            url: 'controls/update-cart-item.php',
            type: 'POST',
            data: { 
                food_id: foodId,
                size: size,
                quantity: quantity
            },
            success: function(response) {
                try {
                    var data = JSON.parse(response);
                    if (data.success) {
                        // Update the row total
                        var row = $('tr[data-item-id="' + foodId + '"][data-size="' + size + '"]');
                        var price = parseFloat(row.find('.price__item').text().replace('Rs. ', ''));
                        var total = price * quantity;
                        row.find('.cart__price').text('Rs. ' + total.toFixed(2));
                        
                        // Update subtotal and total
                        updateCartTotals();
                        
                        // Update cart count
                        var cartCount = $('.cart-count');
                        if (cartCount.length) cartCount.text(data.cart_count);
                    } else {
                        alert('Error: ' + (data.message || 'Unable to update item'));
                    }
                } catch (e) {
                    console.error('Error parsing response', e);
                }
            },
            error: function(xhr, status, error) {
                alert('Error updating quantity. Please try again.');
                console.error(error);
            }
        });
    }
    
    function removeItem(foodId, size) {
        if (confirm('Are you sure you want to remove this item from your cart?')) {
            $.ajax({
                url: 'controls/remove-from-cart.php',
                type: 'POST',
                data: { 
                    food_id: foodId,
                    size: size
                },
                success: function(response) {
                    try {
                        var data = JSON.parse(response);
                        if (data.success) {
                            // Remove the row from the table
                            $('tr[data-item-id="' + foodId + '"][data-size="' + size + '"]').remove();
                            
                            // Update subtotal and total
                            updateCartTotals();
                            
                            // Update cart count
                            var cartCount = $('.cart-count');
                            if (cartCount.length) cartCount.text(data.cart_count);
                            
                            // If cart is empty, show message
                            if ($('tbody tr').length === 1) { // Only the empty message row remains
                                $('tbody').html('<tr><td colspan="6" style="text-align: center; padding: 30px 0;"><h5>Your cart is empty</h5></td></tr>');
                                $('.update__btn').hide();
                                $('.primary-btn').hide();
                            }
                        } else {
                            alert('Error: ' + (data.message || 'Unable to remove item'));
                        }
                    } catch (e) {
                        console.error('Error parsing response', e);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Error removing item. Please try again.');
                    console.error(error);
                }
            });
        }
    }
    
    function updateCartTotals() {
        var subtotal = 0;
        
        // Calculate new subtotal from all items
        $('tbody tr[data-item-id]').each(function() {
            var totalText = $(this).find('.cart__price').text();
            var total = parseFloat(totalText.replace('Rs. ', ''));
            subtotal += total;
        });
        
        // Update the display
        $('.cart__total li span').first().text('Rs. ' + subtotal.toFixed(2));
        $('.cart__total li span').last().text('Rs. ' + subtotal.toFixed(2));
    }
    
    function updateCart() {
        // This function can be used to update all quantities at once if needed
        var updates = [];
        
        $('tbody tr[data-item-id]').each(function() {
            var foodId = $(this).data('item-id');
            var size = $(this).data('size');
            var quantity = parseInt($(this).find('input').val());
            
            updates.push({
                food_id: foodId,
                size: size,
                quantity: quantity
            });
        });
        
        $.ajax({
            url: 'controls/update-cart.php',
            type: 'POST',
            data: { updates: updates },
            success: function(response) {
                try {
                    var data = JSON.parse(response);
                    if (data.success) {
                        alert('Cart updated successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Unable to update cart'));
                    }
                } catch (e) {
                    console.error('Error parsing response', e);
                }
            },
            error: function(xhr, status, error) {
                alert('Error updating cart. Please try again.');
                console.error(error);
            }
        });
    }
    </script>
    
</body>
</html>