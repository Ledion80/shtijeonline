<?php
session_start();
include "config.php";

// Check user access
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "user"){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];

// ========== CREATE CARD PAYMENTS TABLE ==========
$card_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'card_payments'");
if(mysqli_num_rows($card_table_check) == 0){
    mysqli_query($conn, "CREATE TABLE card_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        user_id INT NOT NULL,
        card_holder_name VARCHAR(100) NOT NULL,
        card_number VARCHAR(16) NOT NULL,
        card_expiry VARCHAR(7) NOT NULL,
        card_cvv VARCHAR(4) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(20) DEFAULT 'completed'
    )");
}

// ========== ADD NAME COLUMN IF NOT EXISTS ==========
$check_name_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'name'");
if(mysqli_num_rows($check_name_column) == 0){
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN name VARCHAR(100) AFTER username");
    mysqli_query($conn, "UPDATE users SET name = username WHERE name IS NULL");
}

$check_surname_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'surname'");
if(mysqli_num_rows($check_surname_column) == 0){
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN surname VARCHAR(100) DEFAULT NULL");
}

// ========== FEATURE 1: WISHLIST ==========
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (user_id, product_id)
)");

// Handle add to wishlist
if(isset($_POST['add_to_wishlist'])){
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $check = mysqli_query($conn, "SELECT * FROM wishlist WHERE user_id=$user_id AND product_id=$product_id");
    if(mysqli_num_rows($check) == 0){
        mysqli_query($conn, "INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)");
        $_SESSION['message'] = "Produkti u shtua në wishlist!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Produkti është tashmë në wishlist!";
        $_SESSION['msg_type'] = "info";
    }
    header("Location: user.php");
    exit();
}

// Handle remove from wishlist
if(isset($_GET['remove_from_wishlist'])){
    $product_id = mysqli_real_escape_string($conn, $_GET['remove_from_wishlist']);
    mysqli_query($conn, "DELETE FROM wishlist WHERE user_id=$user_id AND product_id=$product_id");
    $_SESSION['message'] = "Produkti u hoq nga wishlist!";
    $_SESSION['msg_type'] = "success";
    header("Location: user.php#wishlist");
    exit();
}

// ========== FEATURE 2: RATING & REVIEWS (NO PURCHASE REQUIRED) ==========
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
)");

// Handle add review - NO PURCHASE CHECK ANYMORE!
if(isset($_POST['add_review'])){
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $rating = mysqli_real_escape_string($conn, $_POST['rating']);
    $comment = mysqli_real_escape_string($conn, $_POST['comment']);
    
    if(empty($rating) || $rating < 1 || $rating > 5){
        $_SESSION['message'] = "Ju lutem zgjidhni një vlerësim nga 1 deri në 5 yje!";
        $_SESSION['msg_type'] = "error";
        header("Location: user.php");
        exit();
    }
    
    if(empty(trim($comment))){
        $_SESSION['message'] = "Ju lutem shkruani komentin tuaj!";
        $_SESSION['msg_type'] = "error";
        header("Location: user.php");
        exit();
    }
    
    // Check if user already reviewed this product
    $existing = mysqli_query($conn, "SELECT * FROM reviews WHERE user_id=$user_id AND product_id=$product_id");
    if(mysqli_num_rows($existing) == 0){
        // Insert new review
        $insert = mysqli_query($conn, "INSERT INTO reviews (user_id, product_id, rating, comment) VALUES ($user_id, $product_id, $rating, '$comment')");
        if($insert){
            $_SESSION['message'] = "Faleminderit për komentin tuaj! Komenti u shtua me sukses.";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Gabim gjatë shtimit të komentit: " . mysqli_error($conn);
            $_SESSION['msg_type'] = "error";
        }
    } else {
        // Update existing review
        $update = mysqli_query($conn, "UPDATE reviews SET rating=$rating, comment='$comment', updated_at=NOW() WHERE user_id=$user_id AND product_id=$product_id");
        if($update){
            $_SESSION['message'] = "Komenti u përditësua me sukses!";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Gabim gjatë përditësimit të komentit!";
            $_SESSION['msg_type'] = "error";
        }
    }
    header("Location: user.php");
    exit();
}

// Handle delete review
if(isset($_GET['delete_review'])){
    $review_id = mysqli_real_escape_string($conn, $_GET['delete_review']);
    mysqli_query($conn, "DELETE FROM reviews WHERE id=$review_id AND user_id=$user_id");
    $_SESSION['message'] = "Komenti u fshi me sukses!";
    $_SESSION['msg_type'] = "success";
    header("Location: user.php#profile");
    exit();
}

// ========== FEATURE: CATEGORIES ==========
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$cat_check = mysqli_query($conn, "SELECT * FROM categories");
if(mysqli_num_rows($cat_check) == 0){
    mysqli_query($conn, "INSERT INTO categories (name, icon) VALUES 
        ('Maica', 'fas fa-tshirt'),
        ('Pantolla', 'fas fa-shoe-prints'),
        ('Patika', 'fas fa-running'),
        ('Hoodie', 'fas fa-tshirt'),
        ('Firma', 'fas fa-tag')
    ");
}

$col_check = mysqli_query($conn, "SHOW COLUMNS FROM products LIKE 'category_id'");
if(mysqli_num_rows($col_check) == 0){
    mysqli_query($conn, "ALTER TABLE products ADD COLUMN category_id INT DEFAULT NULL");
}

// ========== SHIPPING COST ==========
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'shipping_cost'");
if(mysqli_num_rows($col_check) == 0){
    mysqli_query($conn, "ALTER TABLE orders ADD COLUMN shipping_cost DECIMAL(10,2) DEFAULT 2.00");
}

// ========== NOTIFICATIONS ==========
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) DEFAULT 'info',
    is_read TINYINT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Mark notification as read
if(isset($_POST['mark_notification_read'])){
    $notif_id = mysqli_real_escape_string($conn, $_POST['notification_id']);
    mysqli_query($conn, "UPDATE notifications SET is_read=1 WHERE id=$notif_id AND user_id=$user_id");
    header("Location: user.php");
    exit();
}

// Mark all as read
if(isset($_POST['mark_all_read'])){
    mysqli_query($conn, "UPDATE notifications SET is_read=1 WHERE user_id=$user_id");
    header("Location: user.php");
    exit();
}

// ========== PROFILE PHOTO ==========
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'profile_image'");
if(mysqli_num_rows($col_check) == 0){
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL");
}

// Handle profile photo upload
if(isset($_POST['upload_photo'])){
    if(isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0){
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(in_array($ext, $allowed)){
            $new_filename = "user_" . $user_id . "_" . time() . "." . $ext;
            $upload_path = "uploads/profiles/" . $new_filename;
            
            if(!is_dir("uploads/profiles")){
                mkdir("uploads/profiles", 0777, true);
            }
            
            if(move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)){
                mysqli_query($conn, "UPDATE users SET profile_image='$new_filename' WHERE id=$user_id");
                $_SESSION['message'] = "Foto e profilit u përditësua!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['message'] = "Gabim gjatë ngarkimit të fotos!";
                $_SESSION['msg_type'] = "error";
            }
        } else {
            $_SESSION['message'] = "Formati i fotos nuk lejohet! Përdorni JPG, PNG ose GIF.";
            $_SESSION['msg_type'] = "error";
        }
    }
    header("Location: user.php");
    exit();
}

// ========== THEME PREFERENCE ==========
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'theme_preference'");
if(mysqli_num_rows($col_check) == 0){
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN theme_preference VARCHAR(10) DEFAULT 'light'");
}

// ========== ADDRESS FIELDS ==========
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'address'");
if(mysqli_num_rows($col_check) == 0){
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN address TEXT DEFAULT NULL");
}

$col_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'city'");
if(mysqli_num_rows($col_check) == 0){
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN city VARCHAR(100) DEFAULT NULL");
}

$col_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'postal_code'");
if(mysqli_num_rows($col_check) == 0){
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN postal_code VARCHAR(20) DEFAULT NULL");
}

$col_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'phone'");
if(mysqli_num_rows($col_check) == 0){
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
}

// Handle profile update
if(isset($_POST['update_profile'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $surname = mysqli_real_escape_string($conn, $_POST['surname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $postal_code = mysqli_real_escape_string($conn, $_POST['postal_code']);
    
    $update_query = "UPDATE users SET name='$name', surname='$surname', email='$email', address='$address', phone='$phone', city='$city', postal_code='$postal_code' WHERE id=$user_id";
    
    if(mysqli_query($conn, $update_query)){
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['message'] = "Profili u përditësua me sukses!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Gabim gjatë përditësimit të profilit!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: user.php");
    exit();
}

// Handle password change
if(isset($_POST['change_password'])){
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $result = mysqli_query($conn, "SELECT password FROM users WHERE id=$user_id");
    $user = mysqli_fetch_assoc($result);
    
    if(password_verify($current_password, $user['password'])){
        if($new_password === $confirm_password){
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password='$hashed_password' WHERE id=$user_id");
            $_SESSION['message'] = "Fjalëkalimi u ndryshua me sukses!";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Fjalëkalimet e reja nuk përputhen!";
            $_SESSION['msg_type'] = "error";
        }
    } else {
        $_SESSION['message'] = "Fjalëkalimi aktual është i gabuar!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: user.php");
    exit();
}

// ========== CART MANAGEMENT ==========
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Handle add to cart
if(isset($_POST['add_to_cart'])){
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $quantity = mysqli_real_escape_string($conn, $_POST['quantity']);
    
    $check_cart = mysqli_query($conn, "SELECT * FROM cart WHERE user_id=$user_id AND product_id=$product_id");
    if(mysqli_num_rows($check_cart) > 0){
        $cart_item = mysqli_fetch_assoc($check_cart);
        $new_quantity = $cart_item['quantity'] + $quantity;
        mysqli_query($conn, "UPDATE cart SET quantity=$new_quantity WHERE user_id=$user_id AND product_id=$product_id");
    } else {
        mysqli_query($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)");
    }
    
    mysqli_query($conn, "INSERT INTO notifications (user_id, title, message, type) VALUES ($user_id, 'Produkti u shtua', 'Produkti u shtua në shportë me sukses!', 'success')");
    
    $_SESSION['message'] = "Produkti u shtua në shportë!";
    $_SESSION['msg_type'] = "success";
    header("Location: user.php#cart");
    exit();
}

// Handle remove from cart
if(isset($_GET['remove_from_cart'])){
    $cart_id = mysqli_real_escape_string($conn, $_GET['remove_from_cart']);
    mysqli_query($conn, "DELETE FROM cart WHERE id=$cart_id AND user_id=$user_id");
    $_SESSION['message'] = "Produkti u hoq nga shporta!";
    $_SESSION['msg_type'] = "success";
    header("Location: user.php#cart");
    exit();
}

// Handle update cart quantity
if(isset($_POST['update_cart'])){
    if(isset($_POST['quantity']) && is_array($_POST['quantity'])){
        foreach($_POST['quantity'] as $cart_id => $quantity){
            $cart_id = mysqli_real_escape_string($conn, $cart_id);
            $quantity = mysqli_real_escape_string($conn, $quantity);
            if($quantity <= 0){
                mysqli_query($conn, "DELETE FROM cart WHERE id=$cart_id AND user_id=$user_id");
            } else {
                mysqli_query($conn, "UPDATE cart SET quantity=$quantity WHERE id=$cart_id AND user_id=$user_id");
            }
        }
    }
    $_SESSION['message'] = "Shporta u përditësua!";
    $_SESSION['msg_type'] = "success";
    header("Location: user.php#cart");
    exit();
}

// Handle checkout from cart
if(isset($_POST['checkout'])){
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $surname = mysqli_real_escape_string($conn, $_POST['surname']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $postal_code = mysqli_real_escape_string($conn, $_POST['postal_code']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    $shipping_cost = 2.00;
    
    $cart_items_result = mysqli_query($conn, "SELECT cart.*, products.price, products.title, products.image FROM cart JOIN products ON cart.product_id=products.id WHERE cart.user_id=$user_id");
    
    if(mysqli_num_rows($cart_items_result) > 0){
        $order_ids = [];
        $total_amount = 0;
        
        while($item = mysqli_fetch_assoc($cart_items_result)){
            $total_price = $item['price'] * $item['quantity'];
            $total_amount += $total_price;
            $query = "INSERT INTO orders (
                user_id, product_id, fullname, surname, address, city, postal_code, 
                phone, email, payment_method, notes, total_price, shipping_cost, order_date, status, quantity
            ) VALUES (
                '$user_id', '{$item['product_id']}', '$fullname', '$surname', '$address', 
                '$city', '$postal_code', '$phone', '$email', '$payment_method', 
                '$notes', '$total_price', '$shipping_cost', NOW(), 'Pending', '{$item['quantity']}'
            )";
            mysqli_query($conn, $query);
            $order_ids[] = mysqli_insert_id($conn);
        }
        
        mysqli_query($conn, "DELETE FROM cart WHERE user_id=$user_id");
        
        if($payment_method == 'card'){
            $_SESSION['pending_order_ids'] = $order_ids;
            $_SESSION['payment_amount'] = $total_amount + $shipping_cost;
            header("Location: card_payment.php");
            exit();
        }
        
        mysqli_query($conn, "INSERT INTO notifications (user_id, title, message, type) VALUES ($user_id, 'Porosia u krye', 'Porosia juaj u pranua me sukses! Do të njoftoheni për statusin.', 'success')");
        $_SESSION['message'] = "Porosia u krye me sukses! Do të kontaktojmë së shpejti.";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Shporta është bosh!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: user.php");
    exit();
}

// Handle single buy now
if(isset($_POST['place_order'])){
    $pid = mysqli_real_escape_string($conn, $_POST['product_id']);
    $quantity = mysqli_real_escape_string($conn, $_POST['quantity']);
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $surname = mysqli_real_escape_string($conn, $_POST['surname']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $postal_code = mysqli_real_escape_string($conn, $_POST['postal_code']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    $shipping_cost = 2.00;
    
    $check = mysqli_query($conn, "SELECT * FROM products WHERE id=$pid");
    if(mysqli_num_rows($check) > 0){
        $product = mysqli_fetch_assoc($check);
        $total_price = $product['price'] * $quantity;
        
        $query = "INSERT INTO orders (
            user_id, product_id, fullname, surname, address, city, postal_code, 
            phone, email, payment_method, notes, total_price, shipping_cost, order_date, status, quantity
        ) VALUES (
            '$user_id', '$pid', '$fullname', '$surname', '$address', '$city', 
            '$postal_code', '$phone', '$email', '$payment_method', '$notes', 
            '$total_price', '$shipping_cost', NOW(), 'Pending', '$quantity'
        )";
        
        if(mysqli_query($conn, $query)){
            $order_id = mysqli_insert_id($conn);
            
            if($payment_method == 'card'){
                $_SESSION['pending_order_id'] = $order_id;
                $_SESSION['payment_amount'] = $total_price + $shipping_cost;
                header("Location: card_payment.php");
                exit();
            }
            
            mysqli_query($conn, "INSERT INTO notifications (user_id, title, message, type) VALUES ($user_id, 'Porosia u krye', 'Porosia juaj u pranua me sukses!', 'success')");
            $_SESSION['message'] = "Porosia u krye me sukses! Do të kontaktojmë së shpejti.";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Gabim gjatë kryerjes së porosisë!";
            $_SESSION['msg_type'] = "error";
        }
    }
    header("Location: user.php");
    exit();
}

// Handle cancel order
if(isset($_GET['cancel_order'])){
    $order_id = mysqli_real_escape_string($conn, $_GET['cancel_order']);
    $result = mysqli_query($conn, "SELECT status FROM orders WHERE id=$order_id AND user_id=$user_id");
    $order = mysqli_fetch_assoc($result);
    if($order && $order['status'] == 'Pending'){
        mysqli_query($conn, "UPDATE orders SET status='Canceled' WHERE id=$order_id AND user_id=$user_id");
        mysqli_query($conn, "INSERT INTO notifications (user_id, title, message, type) VALUES ($user_id, 'Porosia u anulua', 'Porosia juaj u anulua me sukses!', 'warning')");
        $_SESSION['message'] = "Porosia u anulua me sukses!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Nuk mund të anulohet kjo porosi!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: user.php#orders");
    exit();
}

// Handle card payment processing
if(isset($_POST['process_card_payment'])){
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $card_holder_name = mysqli_real_escape_string($conn, $_POST['card_holder_name']);
    $card_number = preg_replace('/\s+/', '', $_POST['card_number']);
    $card_expiry = mysqli_real_escape_string($conn, $_POST['card_expiry']);
    $card_cvv = mysqli_real_escape_string($conn, $_POST['card_cvv']);
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    
    if(strlen($card_number) < 13 || strlen($card_number) > 19){
        $_SESSION['message'] = "Numri i kartës është i pavlefshëm!";
        $_SESSION['msg_type'] = "error";
        header("Location: user.php");
        exit();
    }
    
    if(!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $card_expiry)){
        $_SESSION['message'] = "Data e skadencës është e pavlefshme! Formati: MM/YY";
        $_SESSION['msg_type'] = "error";
        header("Location: user.php");
        exit();
    }
    
    if(strlen($card_cvv) < 3 || strlen($card_cvv) > 4){
        $_SESSION['message'] = "CVV është i pavlefshëm!";
        $_SESSION['msg_type'] = "error";
        header("Location: user.php");
        exit();
    }
    
    $order_check = mysqli_query($conn, "SELECT * FROM orders WHERE id=$order_id AND user_id=$user_id AND status='Pending'");
    if(mysqli_num_rows($order_check) > 0){
        $order = mysqli_fetch_assoc($order_check);
        
        mysqli_query($conn, "INSERT INTO card_payments (order_id, user_id, card_holder_name, card_number, card_expiry, card_cvv, amount, status) 
                            VALUES ($order_id, $user_id, '$card_holder_name', '$card_number', '$card_expiry', '$card_cvv', '$amount', 'completed')");
        
        mysqli_query($conn, "UPDATE orders SET status='Approved' WHERE id=$order_id");
        
        mysqli_query($conn, "INSERT INTO notifications (user_id, title, message, type) 
                            VALUES ($user_id, 'Pagesa u krye', 'Pagesa për porosinë #$order_id u krye me sukses!', 'success')");
        
        $_SESSION['message'] = "Pagesa u krye me sukses! Porosia juaj është pranuar.";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Porosia nuk u gjet ose nuk është në pritje!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: user.php#orders");
    exit();
}

// ========== GET DATA FOR DISPLAY ==========
$user_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));

$cart_items = [];
$cart_total = 0;
$cart_count = 0;

$cart_query = mysqli_query($conn, "SELECT cart.*, products.title, products.price, products.image FROM cart JOIN products ON cart.product_id=products.id WHERE cart.user_id=$user_id");
if($cart_query){
    while($item = mysqli_fetch_assoc($cart_query)){
        $cart_items[] = $item;
        $cart_total += $item['price'] * $item['quantity'];
        $cart_count += $item['quantity'];
    }
}

$search_term = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'newest';
$price_min = isset($_GET['price_min']) ? mysqli_real_escape_string($conn, $_GET['price_min']) : '';
$price_max = isset($_GET['price_max']) ? mysqli_real_escape_string($conn, $_GET['price_max']) : '';
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';

$product_query = "SELECT p.*, c.name as category_name, c.icon as category_icon 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE 1=1";
if($search_term != ''){
    $product_query .= " AND (p.title LIKE '%$search_term%' OR p.description LIKE '%$search_term%')";
}
if($price_min != '' && is_numeric($price_min)){
    $product_query .= " AND p.price >= $price_min";
}
if($price_max != '' && is_numeric($price_max)){
    $product_query .= " AND p.price <= $price_max";
}
if($category_filter != ''){
    $product_query .= " AND p.category_id = $category_filter";
}

switch($sort_by){
    case 'price_asc': $product_query .= " ORDER BY p.price ASC"; break;
    case 'price_desc': $product_query .= " ORDER BY p.price DESC"; break;
    default: $product_query .= " ORDER BY p.id DESC"; break;
}

$products = mysqli_query($conn, $product_query);
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

$user_orders = mysqli_query($conn, "SELECT orders.*, products.title, products.image 
FROM orders JOIN products ON orders.product_id=products.id 
WHERE orders.user_id=$user_id ORDER BY orders.order_date DESC");

$wishlist_items = [];
$wishlist_query = mysqli_query($conn, "SELECT w.*, p.title, p.price, p.image FROM wishlist w JOIN products p ON w.product_id=p.id WHERE w.user_id=$user_id");
if($wishlist_query){
    while($item = mysqli_fetch_assoc($wishlist_query)){
        $wishlist_items[] = $item;
    }
}

// Get all reviews for products (for display on product cards)
$all_reviews = mysqli_query($conn, "SELECT product_id, AVG(rating) as avg_rating, COUNT(*) as review_count FROM reviews GROUP BY product_id");
$review_data = [];
while($rev = mysqli_fetch_assoc($all_reviews)){
    $review_data[$rev['product_id']] = ['avg' => round($rev['avg_rating'], 1), 'count' => $rev['review_count']];
}

// Get user's own reviews for profile tab
$user_reviews = mysqli_query($conn, "SELECT r.*, p.title, p.image FROM reviews r JOIN products p ON r.product_id=p.id WHERE r.user_id=$user_id ORDER BY r.created_at DESC");

$notifications = mysqli_query($conn, "SELECT * FROM notifications WHERE user_id=$user_id ORDER BY created_at DESC LIMIT 20");
$unread_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM notifications WHERE user_id=$user_id AND is_read=0");
$unread_count = $unread_result ? mysqli_fetch_assoc($unread_result)['count'] : 0;
$user_theme = $user_data['theme_preference'] ?? 'light';

$total_orders_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE user_id=$user_id");
$total_orders = $total_orders_result ? mysqli_fetch_assoc($total_orders_result)['count'] : 0;

$total_spent_result = mysqli_query($conn, "SELECT SUM(total_price) as total FROM orders WHERE user_id=$user_id AND status='Delivered'");
$total_spent = $total_spent_result ? (mysqli_fetch_assoc($total_spent_result)['total'] ?? 0) : 0;
$wishlist_count = count($wishlist_items);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleStore - Dyqani Yt</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; transition: background-color 0.3s ease, color 0.3s ease; }
        :root {
            --bg-gradient-start: #667eea; --bg-gradient-end: #764ba2; --bg-primary: #ffffff; --bg-secondary: #f8fafc;
            --text-primary: #2d3748; --text-secondary: #718096; --text-muted: #a0aec0; --border-color: #e2e8f0;
            --card-shadow: 0 20px 40px rgba(0,0,0,0.1); --hover-shadow: 0 30px 60px rgba(0,0,0,0.15);
            --navbar-bg: white; --card-bg: white; --input-bg: #f8fafc; --input-border: #e2e8f0; --input-focus: #667eea;
            --welcome-bg: linear-gradient(135deg, #667eea, #764ba2); --welcome-text: white; --product-card-bg: white;
            --modal-bg: white; --cart-bg: #f8fafc; --order-item-bg: #f8fafc; --dashboard-card-bg: white;
        }
        [data-theme="dark"] {
            --bg-gradient-start: #1a202c; --bg-gradient-end: #2d3748; --bg-primary: #1a202c; --bg-secondary: #2d3748;
            --text-primary: #f7fafc; --text-secondary: #cbd5e0; --text-muted: #718096; --border-color: #4a5568;
            --card-shadow: 0 20px 40px rgba(0,0,0,0.3); --hover-shadow: 0 30px 60px rgba(0,0,0,0.4);
            --navbar-bg: #1a202c; --card-bg: #1a202c; --input-bg: #2d3748; --input-border: #4a5568; --input-focus: #90cdf4;
            --welcome-bg: linear-gradient(135deg, #4a5568, #2d3748); --welcome-text: #f7fafc; --product-card-bg: #2d3748;
            --modal-bg: #1a202c; --cart-bg: #2d3748; --order-item-bg: #2d3748; --dashboard-card-bg: #2d3748;
        }
        body { background: linear-gradient(135deg, var(--bg-gradient-start), var(--bg-gradient-end)); min-height: 100vh; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        .dashboard-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--dashboard-card-bg); border-radius: 20px; padding: 20px; text-align: center; box-shadow: var(--card-shadow); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card i { font-size: 2rem; color: #667eea; margin-bottom: 10px; }
        .stat-card h3 { color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 5px; }
        .stat-card .stat-value { font-size: 1.8rem; font-weight: bold; color: var(--text-primary); }
        .navbar { background: var(--navbar-bg); padding: 1rem 2rem; border-radius: 20px; box-shadow: var(--card-shadow); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .navbar-brand { font-size: 1.8rem; font-weight: bold; background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: flex; align-items: center; gap: 10px; }
        .navbar-menu { display: flex; gap: 20px; align-items: center; flex-wrap: wrap; }
        .nav-link { text-decoration: none; color: var(--text-primary); padding: 8px 16px; border-radius: 10px; transition: all 0.3s; display: flex; align-items: center; gap: 8px; position: relative; }
        .nav-link:hover { background: var(--bg-secondary); transform: translateY(-2px); }
        .cart-badge, .notif-badge { background: #f56565; color: white; border-radius: 50%; width: 20px; height: 20px; font-size: 0.7rem; display: inline-flex; align-items: center; justify-content: center; position: absolute; top: -5px; right: -5px; }
        .theme-toggle { background: var(--bg-secondary); border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: var(--text-primary); transition: all 0.3s; }
        .theme-toggle:hover { transform: rotate(180deg); }
        .btn-logout { background: #f56565; color: white; padding: 8px 20px; border-radius: 10px; text-decoration: none; transition: all 0.3s; display: flex; align-items: center; gap: 8px; }
        .btn-logout:hover { background: #c53030; transform: translateY(-2px); }
        .welcome-banner { background: var(--welcome-bg); color: var(--welcome-text); padding: 40px; border-radius: 20px; margin-bottom: 30px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px; }
        .welcome-text h1 { font-size: 2.5rem; margin-bottom: 10px; }
        .profile-photo { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid white; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .section-title { color: white; font-size: 2rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .category-filter { background: var(--card-bg); padding: 15px; border-radius: 20px; margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 10px; }
        .category-btn { padding: 8px 20px; border: none; border-radius: 25px; background: var(--bg-secondary); color: var(--text-primary); cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 8px; }
        .category-btn.active, .category-btn:hover { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .filter-bar { background: var(--card-bg); padding: 20px; border-radius: 20px; margin-bottom: 30px; box-shadow: var(--card-shadow); }
        .filter-form { display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; }
        .filter-group { flex: 1; min-width: 150px; }
        .filter-group label { display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.9rem; }
        .filter-group input, .filter-group select { width: 100%; padding: 10px 15px; border: 2px solid var(--border-color); border-radius: 10px; background: var(--input-bg); color: var(--text-primary); }
        .price-range { display: flex; gap: 10px; }
        .btn-filter { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 25px; border: none; border-radius: 10px; cursor: pointer; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 30px; margin-bottom: 40px; }
        .product-card { background: var(--product-card-bg); border-radius: 20px; overflow: hidden; box-shadow: var(--card-shadow); transition: all 0.3s; position: relative; }
        .product-card:hover { transform: translateY(-10px); box-shadow: var(--hover-shadow); }
        .wishlist-btn { position: absolute; top: 10px; right: 10px; background: rgba(255,255,255,0.9); border: none; width: 35px; height: 35px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: #f56565; z-index: 10; }
        .product-image { width: 100%; height: 200px; object-fit: cover; cursor: pointer; }
        .product-info { padding: 20px; }
        .product-title { font-size: 1.2rem; margin-bottom: 10px; color: var(--text-primary); }
        .product-description { color: var(--text-secondary); margin-bottom: 15px; font-size: 0.9rem; line-height: 1.5; height: 60px; overflow: hidden; }
        .product-price { font-size: 1.5rem; font-weight: bold; background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 15px; }
        .product-category { display: inline-block; padding: 3px 10px; background: var(--bg-secondary); border-radius: 15px; font-size: 0.8rem; margin-bottom: 10px; }
        .product-actions { display: flex; gap: 10px; }
        .btn { padding: 10px 15px; border: none; border-radius: 10px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: all 0.3s; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; flex: 1; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102,126,234,0.3); }
        .btn-outline { background: transparent; border: 2px solid #667eea; color: #667eea; }
        .btn-outline:hover { background: #667eea; color: white; }
        .btn-danger { background: #f56565; color: white; }
        .cart-section { background: var(--card-bg); border-radius: 20px; padding: 30px; margin-bottom: 30px; box-shadow: var(--card-shadow); }
        .cart-table { width: 100%; border-collapse: collapse; }
        .cart-table th, .cart-table td { padding: 15px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-primary); }
        .cart-table th { color: var(--text-secondary); font-weight: 600; }
        .cart-item-image { width: 60px; height: 60px; object-fit: cover; border-radius: 10px; }
        .cart-quantity { width: 70px; padding: 8px; border: 2px solid var(--border-color); border-radius: 8px; background: var(--input-bg); color: var(--text-primary); }
        .cart-total { text-align: right; margin-top: 20px; padding-top: 20px; border-top: 2px solid var(--border-color); }
        .cart-actions { display: flex; gap: 15px; justify-content: flex-end; margin-top: 20px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; overflow-y: auto; padding: 20px; }
        .modal-content { background: var(--modal-bg); max-width: 600px; margin: 30px auto; border-radius: 20px; padding: 30px; animation: modalSlideIn 0.3s ease; }
        @keyframes modalSlideIn { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid var(--border-color); }
        .close-modal { background: none; border: none; font-size: 1.8rem; cursor: pointer; color: var(--text-muted); }
        .rating { display: inline-flex; gap: 5px; margin: 10px 0; cursor: pointer; }
        .star { font-size: 1.2rem; cursor: pointer; color: #ddd; transition: color 0.2s; }
        .star.active, .star:hover { color: #ffc107; }
        .review-item { background: var(--input-bg); padding: 15px; border-radius: 15px; margin-bottom: 15px; }
        .review-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 10px; }
        .notification-dropdown { position: relative; }
        .notification-menu { position: absolute; top: 100%; right: 0; width: 350px; background: var(--card-bg); border-radius: 15px; box-shadow: var(--card-shadow); display: none; z-index: 100; max-height: 400px; overflow-y: auto; }
        .notification-menu.show { display: block; }
        .notification-item { padding: 15px; border-bottom: 1px solid var(--border-color); cursor: pointer; }
        .notification-item:hover { background: var(--bg-secondary); }
        .notification-item.unread { background: var(--bg-secondary); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: var(--text-secondary); font-weight: 600; }
        .form-control { width: 100%; padding: 12px 15px; border: 2px solid var(--border-color); border-radius: 10px; background: var(--input-bg); color: var(--text-primary); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .payment-methods { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 10px; }
        .payment-method { position: relative; }
        .payment-method input { position: absolute; opacity: 0; }
        .payment-method label { display: flex; align-items: center; gap: 10px; padding: 15px; background: var(--input-bg); border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; }
        .payment-method input:checked + label { border-color: #667eea; background: #667eea10; }
        .orders-section { background: var(--card-bg); border-radius: 20px; padding: 30px; margin-bottom: 30px; box-shadow: var(--card-shadow); }
        .order-item { background: var(--order-item-bg); border-radius: 15px; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--border-color); }
        .order-header { padding: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; cursor: pointer; background: var(--bg-secondary); }
        .order-header-left { display: flex; align-items: center; gap: 15px; }
        .order-header-left img { width: 60px; height: 60px; border-radius: 10px; object-fit: cover; }
        .order-status { padding: 5px 15px; border-radius: 25px; font-size: 0.85rem; font-weight: 600; }
        .status-pending { background: #feebc8; color: #c05621; }
        .status-approved { background: #c6f6d5; color: #22543d; }
        .status-rejected { background: #fed7d7; color: #742a2a; }
        .status-shipped { background: #bee3f8; color: #2c5282; }
        .status-delivered { background: #c6f6d5; color: #22543d; }
        .status-canceled { background: #fed7d7; color: #742a2a; }
        .order-details { padding: 20px; border-top: 1px solid var(--border-color); display: none; }
        .order-details.active { display: block; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px; }
        .info-item { padding: 10px; background: var(--input-bg); border-radius: 10px; display: flex; justify-content: space-between; }
        .profile-section { background: var(--card-bg); border-radius: 20px; padding: 30px; margin-bottom: 30px; box-shadow: var(--card-shadow); }
        .profile-tabs { display: flex; gap: 10px; margin-bottom: 25px; border-bottom: 2px solid var(--border-color); flex-wrap: wrap; }
        .tab-btn { padding: 10px 20px; background: none; border: none; cursor: pointer; font-size: 1rem; font-weight: 600; color: var(--text-secondary); transition: all 0.3s; }
        .tab-btn.active { color: #667eea; border-bottom: 2px solid #667eea; margin-bottom: -2px; }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }
        .alert { padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #c6f6d5; color: #22543d; border-left: 5px solid #48bb78; }
        .alert-error { background: #fed7d7; color: #742a2a; border-left: 5px solid #f56565; }
        .alert-info { background: #bee3f8; color: #2c5282; border-left: 5px solid #4299e1; }
        .wishlist-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .delete-review-btn { background: #f56565; color: white; border: none; padding: 5px 12px; border-radius: 8px; cursor: pointer; font-size: 0.8rem; }
        .delete-review-btn:hover { background: #c53030; }
        @media (max-width: 768px) { .form-row, .payment-methods { grid-template-columns: 1fr; } .filter-form { flex-direction: column; } .cart-table, .cart-table tbody, .cart-table tr, .cart-table td { display: block; } .cart-table th { display: none; } .cart-table td { display: flex; justify-content: space-between; padding: 10px; } .welcome-banner { flex-direction: column; text-align: center; } }
    </style>
</head>
<body data-theme="<?php echo $user_theme; ?>">
<div class="container">
    <nav class="navbar">
        <div class="navbar-brand"><i class="fas fa-tshirt"></i> StyleStore</div>
        <div class="navbar-menu">
            <div class="notification-dropdown">
                <button class="nav-link" onclick="toggleNotifications()"><i class="fas fa-bell"></i><?php if($unread_count>0): ?><span class="notif-badge"><?php echo $unread_count; ?></span><?php endif; ?></button>
                <div class="notification-menu" id="notificationMenu">
                    <div style="padding:10px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;"><strong>Njoftimet</strong><form method="POST"><button type="submit" name="mark_all_read" style="background:none;border:none;color:#667eea;cursor:pointer;">Shënoji të gjitha</button></form></div>
                    <?php if(mysqli_num_rows($notifications)>0): while($notif=mysqli_fetch_assoc($notifications)): ?>
                    <div class="notification-item <?php echo $notif['is_read']?'':'unread'; ?>"><form method="POST"><input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>"><button type="submit" name="mark_notification_read" style="background:none;border:none;width:100%;text-align:left;"><div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div><div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div><div class="notification-time"><?php echo date('d M Y H:i',strtotime($notif['created_at'])); ?></div></button></form></div>
                    <?php endwhile; else: ?>
                    <div class="notification-item" style="text-align:center;"><i class="fas fa-inbox"></i> Nuk ka njoftime</div>
                    <?php endif; ?>
                </div>
            </div>
            <button class="theme-toggle" onclick="toggleTheme()"><i class="fas <?php echo $user_theme=='dark'?'fa-sun':'fa-moon'; ?>"></i></button>
            <a href="#" class="nav-link" onclick="showSection('products')"><i class="fas fa-store"></i> Produktet</a>
            <a href="#" class="nav-link" onclick="showSection('wishlist')"><i class="fas fa-heart"></i> Wishlist<?php if($wishlist_count>0): ?><span class="cart-badge"><?php echo $wishlist_count; ?></span><?php endif; ?></a>
            <a href="#" class="nav-link" onclick="showSection('cart')"><i class="fas fa-shopping-cart"></i> Shporta<?php if($cart_count>0): ?><span class="cart-badge"><?php echo $cart_count; ?></span><?php endif; ?></a>
            <a href="#" class="nav-link" onclick="showSection('orders')"><i class="fas fa-history"></i> Porositë</a>
            <a href="#" class="nav-link" onclick="showSection('profile')"><i class="fas fa-user-circle"></i> Profili</a>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Dil</a>
        </div>
    </nav>

    <div class="welcome-banner">
        <div class="welcome-text"><h1><i class="fas fa-hand-peace"></i> Mirë se vini, <?php echo htmlspecialchars($user_data['name'] ?? $user_data['username'] ?? 'User'); ?>!</h1><p>Zbuloni koleksionin më të ri të produkteve tona</p></div>
        <div><?php if(!empty($user_data['profile_image'])): ?><img src="uploads/profiles/<?php echo $user_data['profile_image']; ?>" class="profile-photo"><?php else: ?><img src="https://ui-avatars.com/api/?background=667eea&color=fff&size=80&name=<?php echo urlencode($user_data['name'] ?? $user_data['username'] ?? 'User'); ?>" class="profile-photo"><?php endif; ?></div>
    </div>

    <div class="dashboard-stats">
        <div class="stat-card"><i class="fas fa-shopping-bag"></i><h3>Porositë</h3><div class="stat-value"><?php echo $total_orders; ?></div></div>
        <div class="stat-card"><i class="fas fa-cart-plus"></i><h3>Në Shportë</h3><div class="stat-value"><?php echo $cart_count; ?></div></div>
        <div class="stat-card"><i class="fas fa-heart"></i><h3>Wishlist</h3><div class="stat-value"><?php echo $wishlist_count; ?></div></div>
        <div class="stat-card"><i class="fas fa-dollar-sign"></i><h3>Total Blerje</h3><div class="stat-value">$<?php echo number_format($total_spent,2); ?></div></div>
    </div>

    <?php if(isset($_SESSION['message'])): ?>
    <div class="alert alert-<?php echo $_SESSION['msg_type']; ?>"><i class="fas fa-<?php echo $_SESSION['msg_type']=='success'?'check-circle':($_SESSION['msg_type']=='info'?'info-circle':'exclamation-circle'); ?>"></i><?php echo $_SESSION['message']; unset($_SESSION['message']); unset($_SESSION['msg_type']); ?></div>
    <?php endif; ?>

    <!-- Products Section -->
    <div id="products-section" class="section">
        <div class="category-filter">
            <button class="category-btn <?php echo $category_filter==''?'active':''; ?>" onclick="filterByCategory('')"><i class="fas fa-th-large"></i> Të gjitha</button>
            <?php mysqli_data_seek($categories,0); while($cat=mysqli_fetch_assoc($categories)): ?>
            <button class="category-btn <?php echo $category_filter==$cat['id']?'active':''; ?>" onclick="filterByCategory(<?php echo $cat['id']; ?>)"><i class="<?php echo $cat['icon']; ?>"></i> <?php echo htmlspecialchars($cat['name']); ?></button>
            <?php endwhile; ?>
        </div>
        <div class="filter-bar">
            <form method="GET" class="filter-form" id="filterForm"><input type="hidden" name="category" id="categoryInput" value="<?php echo $category_filter; ?>">
                <div class="filter-group" style="flex:2;"><label><i class="fas fa-search"></i> Kërko</label><input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>"></div>
                <div class="filter-group"><label><i class="fas fa-sort"></i> Rendit</label><select name="sort"><option value="newest" <?php echo $sort_by=='newest'?'selected':''; ?>>Më të rejat</option><option value="price_asc" <?php echo $sort_by=='price_asc'?'selected':''; ?>>Çmimi më i lirë</option><option value="price_desc" <?php echo $sort_by=='price_desc'?'selected':''; ?>>Çmimi më i shtrenjtë</option></select></div>
                <div class="filter-group"><label><i class="fas fa-dollar-sign"></i> Çmimi</label><div class="price-range"><input type="number" name="price_min" placeholder="Min" value="<?php echo htmlspecialchars($price_min); ?>"><span>-</span><input type="number" name="price_max" placeholder="Max" value="<?php echo htmlspecialchars($price_max); ?>"></div></div>
                <div class="filter-group"><button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filtro</button><a href="user.php" class="btn-filter" style="background:#718096;margin-left:5px;"><i class="fas fa-times"></i> Rivendos</a></div>
            </form>
        </div>
        <h2 class="section-title"><i class="fas fa-fire"></i> Produktet tona</h2>
        <div class="product-grid">
            <?php if(mysqli_num_rows($products)>0): while($product=mysqli_fetch_assoc($products)): $in_wishlist=false; foreach($wishlist_items as $w) if($w['product_id']==$product['id']){$in_wishlist=true;break;} $avg_rating = $review_data[$product['id']]['avg'] ?? 0; $review_count = $review_data[$product['id']]['count'] ?? 0; ?>
            <div class="product-card">
                <form method="POST" style="position:absolute;top:10px;right:10px;z-index:10;"><input type="hidden" name="product_id" value="<?php echo $product['id']; ?>"><button type="submit" name="add_to_wishlist" class="wishlist-btn"><i class="fas fa-heart" style="color:<?php echo $in_wishlist?'#f56565':'#ccc'; ?>"></i></button></form>
                <img src="uploads/<?php echo $product['image']?:'default-product.jpg'; ?>" class="product-image" onerror="this.src='https://via.placeholder.com/300x200?text=Produkt'">
                <div class="product-info"><span class="product-category"><i class="<?php echo $product['category_icon']??'fas fa-tag'; ?>"></i> <?php echo htmlspecialchars($product['category_name']??'Pa kategori'); ?></span>
                <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                <div class="rating" onclick="openReviewModal(<?php echo $product['id']; ?>, '<?php echo addslashes($product['title']); ?>')"><?php for($i=1;$i<=5;$i++) echo '<i class="fas fa-star" style="color:'.($i<=$avg_rating?'#ffc107':'#ddd').'"></i>'; ?><span style="font-size:0.8rem;color:var(--text-muted);margin-left:5px;">(<?php echo $review_count; ?>)</span></div>
                <p class="product-description"><?php echo htmlspecialchars(substr($product['description'],0,80)).'...'; ?></p>
                <div class="product-price">$<?php echo number_format($product['price'],2); ?></div>
                <div class="product-actions"><form method="POST" style="flex:1;"><input type="hidden" name="product_id" value="<?php echo $product['id']; ?>"><input type="hidden" name="quantity" value="1"><button type="submit" name="add_to_cart" class="btn btn-outline"><i class="fas fa-cart-plus"></i> Shportë</button></form><button class="btn btn-primary" onclick="openBuyNowModal(<?php echo $product['id']; ?>,'<?php echo addslashes($product['title']); ?>','<?php echo $product['image']; ?>',<?php echo $product['price']; ?>)"><i class="fas fa-bolt"></i> Bli Tani</button></div></div>
            </div>
            <?php endwhile; else: ?>
            <div style="grid-column:1/-1;text-align:center;padding:50px;background:var(--card-bg);border-radius:20px;"><i class="fas fa-box-open fa-4x" style="color:var(--text-muted);"></i><h3 style="color:var(--text-secondary);margin-top:15px;">Nuk u gjetën produkte</h3></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Wishlist Section -->
    <div id="wishlist-section" class="section" style="display:none;"><div class="cart-section"><h2 style="color:var(--text-primary);margin-bottom:25px;"><i class="fas fa-heart"></i> Lista e Dëshirave</h2>
    <?php if(count($wishlist_items)>0): ?><div class="wishlist-grid"><?php foreach($wishlist_items as $item): ?><div class="product-card" style="position:relative;"><a href="?remove_from_wishlist=<?php echo $item['product_id']; ?>" class="wishlist-btn" style="background:#f56565;color:white;" onclick="return confirm('A doni ta hiqni?')"><i class="fas fa-trash"></i></a><img src="uploads/<?php echo $item['image']?:'default-product.jpg'; ?>" class="product-image" style="height:200px;"><div class="product-info"><h3 class="product-title"><?php echo htmlspecialchars($item['title']); ?></h3><div class="product-price">$<?php echo number_format($item['price'],2); ?></div><div class="product-actions"><form method="POST" style="flex:1;"><input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>"><input type="hidden" name="quantity" value="1"><button type="submit" name="add_to_cart" class="btn btn-primary"><i class="fas fa-cart-plus"></i> Shto në Shportë</button></form></div></div></div><?php endforeach; ?></div><?php else: ?><div style="text-align:center;padding:50px;"><i class="fas fa-heart-broken fa-4x" style="color:var(--text-muted);"></i><p style="margin-top:15px;">Lista e dëshirave është bosh</p><a href="#" onclick="showSection('products');return false;" class="btn btn-primary" style="margin-top:20px;"><i class="fas fa-store"></i> Shiko Produktet</a></div><?php endif; ?></div></div>

    <!-- Cart Section -->
    <div id="cart-section" class="section" style="display:none;"><div class="cart-section"><h2 style="color:var(--text-primary);margin-bottom:25px;"><i class="fas fa-shopping-cart"></i> Shporta ime</h2>
    <?php if(count($cart_items)>0): ?><form method="POST"><table class="cart-table"><thead><tr><th>Produkti</th><th>Emri</th><th>Çmimi</th><th>Sasia</th><th>Totali</th><th></th></tr></thead><tbody><?php foreach($cart_items as $item): ?><tr><td><img src="uploads/<?php echo $item['image']?:'default-product.jpg'; ?>" class="cart-item-image"></td><td><?php echo htmlspecialchars($item['title']); ?></td><td>$<?php echo number_format($item['price'],2); ?></td><td><input type="number" name="quantity[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" min="0" class="cart-quantity"></td><td>$<?php echo number_format($item['price']*$item['quantity'],2); ?></td><td><a href="?remove_from_cart=<?php echo $item['id']; ?>" class="btn btn-danger" style="padding:5px 10px;"><i class="fas fa-trash"></i></a></td></tr><?php endforeach; ?></tbody></table><div class="cart-total"><h3>Totali i Produkteve: $<?php echo number_format($cart_total,2); ?></h3><div class="shipping-info"><i class="fas fa-truck"></i> Transporti: $2.00</div><h3 style="color:#48bb78;">Gjithsej: $<?php echo number_format($cart_total+2,2); ?></h3><div class="cart-actions"><button type="submit" name="update_cart" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Përditëso</button><button type="button" class="btn btn-primary" onclick="openCheckoutModal()"><i class="fas fa-credit-card"></i> Vazhdo të Porosis</button></div></div></form><?php else: ?><div style="text-align:center;padding:50px;"><i class="fas fa-shopping-cart fa-4x" style="color:var(--text-muted);"></i><p style="margin-top:15px;">Shporta juaj është bosh</p><a href="#" onclick="showSection('products');return false;" class="btn btn-primary" style="margin-top:20px;"><i class="fas fa-store"></i> Shiko Produktet</a></div><?php endif; ?></div></div>

    <!-- Orders Section -->
    <div id="orders-section" class="section" style="display:none;"><div class="orders-section"><h2 style="color:var(--text-primary);margin-bottom:25px;"><i class="fas fa-history"></i> Historiku i Porosive</h2>
    <?php if(mysqli_num_rows($user_orders)>0): while($order=mysqli_fetch_assoc($user_orders)): ?>
    <div class="order-item"><div class="order-header" onclick="toggleOrderDetails(<?php echo $order['id']; ?>)"><div class="order-header-left"><img src="uploads/<?php echo $order['image']?:'default-product.jpg'; ?>"><div><h4><?php echo htmlspecialchars($order['title']); ?></h4><small>Porosia #<?php echo $order['id']; ?> • <?php echo date('d M Y',strtotime($order['order_date'])); ?></small></div></div><div style="display:flex;align-items:center;gap:15px;"><span class="order-status status-<?php echo strtolower($order['status']); ?>"><?php $sa=['Pending'=>'Në Pritje','Approved'=>'Pranuar','Rejected'=>'Refuzuar','Shipped'=>'Dërguar','Delivered'=>'Dorëzuar','Canceled'=>'Anuluar']; echo $sa[$order['status']]??$order['status']; ?></span><?php if($order['status']=='Pending'): ?><a href="?cancel_order=<?php echo $order['id']; ?>" class="btn btn-danger" style="padding:5px 15px;" onclick="return confirm('Anulo porosinë?')"><i class="fas fa-times"></i> Anulo</a><?php endif; ?><span class="toggle-details"><i class="fas fa-chevron-down"></i></span></div></div>
    <div id="order-details-<?php echo $order['id']; ?>" class="order-details"><div class="info-grid"><div class="info-item"><strong>Emri</strong><span><?php echo htmlspecialchars($order['fullname'].' '.$order['surname']); ?></span></div><div class="info-item"><strong>Telefoni</strong><span><?php echo htmlspecialchars($order['phone']); ?></span></div><div class="info-item"><strong>Email</strong><span><?php echo htmlspecialchars($order['email']); ?></span></div><div class="info-item"><strong>Adresa</strong><span><?php echo htmlspecialchars($order['address'].', '.$order['city'].' '.$order['postal_code']); ?></span></div><div class="info-item"><strong>Sasia</strong><span><?php echo $order['quantity']; ?></span></div><div class="info-item"><strong>Çmimi</strong><span>$<?php echo number_format($order['total_price'],2); ?></span></div><div class="info-item"><strong>Transporti</strong><span>$<?php echo number_format($order['shipping_cost']??2,2); ?></span></div><div class="info-item"><strong>Gjithsej</strong><span style="color:#48bb78;">$<?php echo number_format(($order['total_price']+($order['shipping_cost']??2)),2); ?></span></div><div class="info-item"><strong>Pagesa</strong><span><?php echo $order['payment_method']=='card'?'Kartë Krediti':'Pagesë me Dorëzim'; ?></span></div></div></div></div>
    <?php endwhile; else: ?><div style="text-align:center;padding:50px;"><i class="fas fa-inbox fa-4x" style="color:var(--text-muted);"></i><p style="margin-top:15px;">Nuk keni porosi ende</p><a href="#" onclick="showSection('products');return false;" class="btn btn-primary" style="margin-top:20px;"><i class="fas fa-store"></i> Fillo të Blesh</a></div><?php endif; ?></div></div>

    <!-- Profile Section -->
    <div id="profile-section" class="section" style="display:none;"><div class="profile-section"><h2 style="color:var(--text-primary);margin-bottom:25px;"><i class="fas fa-user-circle"></i> Profili im</h2>
    <div class="profile-tabs"><button class="tab-btn active" onclick="showProfileTab('info')">Të Dhënat</button><button class="tab-btn" onclick="showProfileTab('photo')">Foto</button><button class="tab-btn" onclick="showProfileTab('password')">Fjalëkalimi</button><button class="tab-btn" onclick="showProfileTab('reviews')">Komentet e Mia</button></div>
    <div id="info-tab" class="tab-pane active"><form method="POST"><div class="form-row"><div class="form-group"><label>Emri</label><input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user_data['name'] ?? $user_data['username'] ?? ''); ?>" required></div><div class="form-group"><label>Mbiemri</label><input type="text" name="surname" class="form-control" value="<?php echo htmlspecialchars($user_data['surname'] ?? ''); ?>"></div></div><div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email']); ?>" required></div><div class="form-group"><label>Adresa</label><input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user_data['address']??''); ?>"></div><div class="form-row"><div class="form-group"><label>Qyteti</label><input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($user_data['city']??''); ?>"></div><div class="form-group"><label>Kodi Postar</label><input type="text" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($user_data['postal_code']??''); ?>"></div></div><div class="form-group"><label>Telefoni</label><input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user_data['phone']??''); ?>"></div><button type="submit" name="update_profile" class="btn btn-primary"><i class="fas fa-save"></i> Ruaj</button></form></div>
    <div id="photo-tab" class="tab-pane"><form method="POST" enctype="multipart/form-data"><div style="text-align:center;margin-bottom:20px;"><?php if(!empty($user_data['profile_image'])): ?><img src="uploads/profiles/<?php echo $user_data['profile_image']; ?>" style="width:150px;height:150px;border-radius:50%;object-fit:cover;"><?php else: ?><img src="https://ui-avatars.com/api/?background=667eea&color=fff&size=150&name=<?php echo urlencode($user_data['name'] ?? $user_data['username'] ?? 'User'); ?>" style="width:150px;height:150px;border-radius:50%;"><?php endif; ?></div><div class="form-group"><label>Zgjidh Foton</label><input type="file" name="profile_image" class="form-control" accept="image/*" required></div><button type="submit" name="upload_photo" class="btn btn-primary"><i class="fas fa-upload"></i> Ngarko</button></form></div>
    <div id="password-tab" class="tab-pane"><form method="POST"><div class="form-group"><label>Fjalëkalimi Aktual</label><input type="password" name="current_password" class="form-control" required></div><div class="form-group"><label>Fjalëkalimi i Ri</label><input type="password" name="new_password" class="form-control" required></div><div class="form-group"><label>Konfirmo</label><input type="password" name="confirm_password" class="form-control" required></div><button type="submit" name="change_password" class="btn btn-primary"><i class="fas fa-key"></i> Ndrysho</button></form></div>
    <div id="reviews-tab" class="tab-pane"><?php if(mysqli_num_rows($user_reviews)>0): while($review=mysqli_fetch_assoc($user_reviews)): ?><div class="review-item"><div class="review-header"><div><strong><?php echo htmlspecialchars($review['title']); ?></strong><div class="review-rating"><?php for($i=1;$i<=5;$i++) echo '<i class="fas fa-star" style="color:'.($i<=$review['rating']?'#ffc107':'#ddd').'"></i>'; ?></div></div><a href="?delete_review=<?php echo $review['id']; ?>" class="delete-review-btn" onclick="return confirm('A jeni i sigurt që doni ta fshini këtë koment?')"><i class="fas fa-trash"></i> Fshi</a></div><p><?php echo htmlspecialchars($review['comment']); ?></p><small><?php echo date('d M Y',strtotime($review['created_at'])); ?></small></div><?php endwhile; else: ?><p style="text-align:center;">Nuk keni komente ende. Klikoni në yjet e ndonjë produkti për të lënë një koment!</p><?php endif; ?></div></div></div>
</div>

<!-- Review Modal -->
<div id="reviewModal" class="modal"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-star"></i> Komento Produktin</h2><button class="close-modal" onclick="closeReviewModal()">&times;</button></div><div class="modal-body"><h3 id="reviewProductTitle"></h3><form method="POST"><input type="hidden" name="product_id" id="reviewProductId"><div class="form-group"><label>Vlerësimi (1-5 yje)</label><div class="rating" id="ratingStars"><?php for($i=1;$i<=5;$i++) echo '<i class="fas fa-star star" data-rating="'.$i.'"></i>'; ?></div><input type="hidden" name="rating" id="ratingValue" required></div><div class="form-group"><label>Komenti</label><textarea name="comment" class="form-control" rows="5" placeholder="Shkruani mendimin tuaj për këtë produkt..." required></textarea></div><button type="submit" name="add_review" class="btn btn-primary" style="width:100%"><i class="fas fa-paper-plane"></i> Dërgo Komentin</button></form></div></div></div>

<!-- Buy Now Modal -->
<div id="buyNowModal" class="modal"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-bolt"></i> Bli Tani</h2><button class="close-modal" onclick="closeBuyNowModal()">&times;</button></div><div class="modal-body"><div id="buyNowSummary" style="background:var(--input-bg);padding:15px;border-radius:15px;margin-bottom:20px;display:flex;gap:15px;"></div><form method="POST"><input type="hidden" name="product_id" id="buyNowProductId"><div class="form-group"><label>Sasia</label><input type="number" name="quantity" id="buyNowQuantity" class="form-control" value="1" min="1" required></div><div class="form-row"><div class="form-group"><label>Emri</label><input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($user_data['name'] ?? $user_data['username'] ?? ''); ?>" required></div><div class="form-group"><label>Mbiemri</label><input type="text" name="surname" class="form-control" value="<?php echo htmlspecialchars($user_data['surname'] ?? ''); ?>" required></div></div><div class="form-group"><label>Adresa</label><input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user_data['address']??''); ?>" required></div><div class="form-row"><div class="form-group"><label>Qyteti</label><input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($user_data['city']??''); ?>" required></div><div class="form-group"><label>Kodi Postar</label><input type="text" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($user_data['postal_code']??''); ?>" required></div></div><div class="form-row"><div class="form-group"><label>Telefoni</label><input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user_data['phone']??''); ?>" required></div><div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email']); ?>" required></div></div><div class="form-group"><label>Metoda e Pagesës</label><div class="payment-methods"><div class="payment-method"><input type="radio" name="payment_method" id="card_payment" value="card" checked><label for="card_payment"><i class="fas fa-credit-card"></i> Kartë Krediti</label></div><div class="payment-method"><input type="radio" name="payment_method" id="cash_payment" value="cash"><label for="cash_payment"><i class="fas fa-money-bill-wave"></i> Pagesë me Dorëzim</label></div></div></div><div class="form-group"><label>Shënime</label><textarea name="notes" class="form-control" rows="2"></textarea></div><div id="buyNowTotal" style="background:var(--input-bg);padding:15px;border-radius:15px;margin-bottom:20px;text-align:center;"><strong>Totali: </strong><span id="buyNowProductPrice"></span> + $2.00 transport<br><strong style="color:#48bb78;">Gjithsej: <span id="buyNowGrandTotal"></span></strong></div><button type="submit" name="place_order" class="btn btn-primary" style="width:100%"><i class="fas fa-check-circle"></i> Konfirmo Porosinë</button></form></div></div></div>

<!-- Checkout Modal -->
<div id="checkoutModal" class="modal"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-credit-card"></i> Porosit</h2><button class="close-modal" onclick="closeCheckoutModal()">&times;</button></div><div class="modal-body"><form method="POST"><div class="form-row"><div class="form-group"><label>Emri</label><input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($user_data['name'] ?? $user_data['username'] ?? ''); ?>" required></div><div class="form-group"><label>Mbiemri</label><input type="text" name="surname" class="form-control" value="<?php echo htmlspecialchars($user_data['surname'] ?? ''); ?>" required></div></div><div class="form-group"><label>Adresa</label><input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user_data['address']??''); ?>" required></div><div class="form-row"><div class="form-group"><label>Qyteti</label><input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($user_data['city']??''); ?>" required></div><div class="form-group"><label>Kodi Postar</label><input type="text" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($user_data['postal_code']??''); ?>" required></div></div><div class="form-row"><div class="form-group"><label>Telefoni</label><input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user_data['phone']??''); ?>" required></div><div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email']); ?>" required></div></div><div class="form-group"><label>Metoda e Pagesës</label><div class="payment-methods"><div class="payment-method"><input type="radio" name="payment_method" id="checkout_card" value="card" checked><label for="checkout_card"><i class="fas fa-credit-card"></i> Kartë Krediti</label></div><div class="payment-method"><input type="radio" name="payment_method" id="checkout_cash" value="cash"><label for="checkout_cash"><i class="fas fa-money-bill-wave"></i> Pagesë me Dorëzim</label></div></div></div><div class="form-group"><label>Shënime</label><textarea name="notes" class="form-control" rows="2"></textarea></div><div style="background:var(--input-bg);padding:15px;border-radius:15px;margin-bottom:20px;text-align:center;"><strong>Totali: $<?php echo number_format($cart_total,2); ?></strong><br><small>Transporti: $2.00</small><hr><strong style="color:#48bb78;">Gjithsej: $<?php echo number_format($cart_total+2,2); ?></strong></div><button type="submit" name="checkout" class="btn btn-primary" style="width:100%"><i class="fas fa-check-circle"></i> Porosit</button></form></div></div></div>

<script>
let currentRating=0;
function toggleTheme(){let b=document.body,n=b.getAttribute('data-theme')==='light'?'dark':'light';b.setAttribute('data-theme',n);fetch('save_theme.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'theme='+n});document.querySelector('.theme-toggle i').className=n==='dark'?'fas fa-sun':'fas fa-moon';}
function showSection(s){document.querySelectorAll('.section').forEach(s=>s.style.display='none');document.getElementById(s+'-section').style.display='block';window.location.hash=s;}
if(window.location.hash)showSection(window.location.hash.substring(1));else showSection('products');
function showProfileTab(t){document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));document.getElementById(t+'-tab').classList.add('active');event.currentTarget.classList.add('active');}
function toggleOrderDetails(id){let d=document.getElementById('order-details-'+id);d.classList.toggle('active');event.currentTarget.querySelector('.toggle-details i').className=d.classList.contains('active')?'fas fa-chevron-up':'fas fa-chevron-down';}
function openReviewModal(id,title){document.getElementById('reviewProductId').value=id;document.getElementById('reviewProductTitle').innerHTML=title;document.getElementById('reviewModal').style.display='flex';currentRating=0;document.querySelectorAll('#ratingStars .star').forEach(s=>{s.style.color='#ddd';s.classList.remove('active');});document.getElementById('ratingValue').value='';}
function closeReviewModal(){document.getElementById('reviewModal').style.display='none';}
document.querySelectorAll('#ratingStars .star').forEach(star=>{star.addEventListener('click',function(){currentRating=parseInt(this.getAttribute('data-rating'));document.querySelectorAll('#ratingStars .star').forEach((s,i)=>{if(i<currentRating){s.style.color='#ffc107';s.classList.add('active');}else{s.style.color='#ddd';s.classList.remove('active');}});document.getElementById('ratingValue').value=currentRating;});});
function openBuyNowModal(id,title,image,price){document.getElementById('buyNowProductId').value=id;document.getElementById('buyNowSummary').innerHTML='<img src="uploads/'+image+'" style="width:80px;height:80px;border-radius:10px"><div><h3>'+title+'</h3><p>$'+price+'</p></div>';document.getElementById('buyNowProductPrice').innerHTML='$'+price;updateBuyNowTotal();document.getElementById('buyNowModal').style.display='flex';document.getElementById('buyNowQuantity').onchange=updateBuyNowTotal;}
function updateBuyNowTotal(){let p=parseFloat(document.getElementById('buyNowProductPrice').innerText.replace('$',''))||0;let q=parseInt(document.getElementById('buyNowQuantity').value)||1;document.getElementById('buyNowGrandTotal').innerHTML='$'+((p*q+2).toFixed(2));}
function closeBuyNowModal(){document.getElementById('buyNowModal').style.display='none';}
function openCheckoutModal(){document.getElementById('checkoutModal').style.display='flex';}
function closeCheckoutModal(){document.getElementById('checkoutModal').style.display='none';}
function toggleNotifications(){document.getElementById('notificationMenu').classList.toggle('show');}
function filterByCategory(c){document.getElementById('categoryInput').value=c;document.getElementById('filterForm').submit();}
window.onclick=function(e){if(e.target==document.getElementById('reviewModal'))closeReviewModal();if(e.target==document.getElementById('buyNowModal'))closeBuyNowModal();if(e.target==document.getElementById('checkoutModal'))closeCheckoutModal();if(!e.target.closest('.notification-dropdown'))document.getElementById('notificationMenu').classList.remove('show');}
</script>
</body>
</html>