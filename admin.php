<?php
session_start();
include "config.php";

// Check admin access
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "admin"){
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['user']['id'];

// ========== CREATE NOTIFICATIONS TABLE ==========
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'notifications'");
if(mysqli_num_rows($table_check) == 0){
    mysqli_query($conn, "CREATE TABLE notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        admin_id INT,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'info',
        status VARCHAR(20) DEFAULT 'unread',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} else {
    $col_check = mysqli_query($conn, "SHOW COLUMNS FROM notifications LIKE 'status'");
    if(mysqli_num_rows($col_check) == 0){
        mysqli_query($conn, "ALTER TABLE notifications ADD COLUMN status VARCHAR(20) DEFAULT 'unread'");
    }
}

// Function to add notification
function addNotification($conn, $user_id, $message, $type = 'info') {
    $user_id = mysqli_real_escape_string($conn, $user_id);
    $message = mysqli_real_escape_string($conn, $message);
    $type = mysqli_real_escape_string($conn, $type);
    
    $query = "INSERT INTO notifications (user_id, message, type, status) 
              VALUES ('$user_id', '$message', '$type', 'unread')";
    return mysqli_query($conn, $query);
}

// Get unread notifications for admin
$unread_notifications = mysqli_query($conn, "SELECT * FROM notifications 
    WHERE status='unread' 
    ORDER BY created_at DESC LIMIT 50");
$unread_count = $unread_notifications ? mysqli_num_rows($unread_notifications) : 0;

// Mark notification as read
if(isset($_POST['mark_read'])){
    $notif_id = mysqli_real_escape_string($conn, $_POST['notification_id']);
    mysqli_query($conn, "UPDATE notifications SET status='read' WHERE id=$notif_id");
    header("Location: admin.php");
    exit();
}

// Mark all as read
if(isset($_POST['mark_all_read'])){
    mysqli_query($conn, "UPDATE notifications SET status='read' WHERE status='unread'");
    header("Location: admin.php");
    exit();
}

// ========== PRODUCT MANAGEMENT ==========
// Handle product addition
if(isset($_POST['add'])){
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);
    $category_id = mysqli_real_escape_string($conn, $_POST['category_id'] ?? 0);
    
    $image = 'default-product.jpg';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $target_dir . $image;
        move_uploaded_file($_FILES['image']['tmp_name'], $target_file);
    }

    mysqli_query($conn, "INSERT INTO products(title, description, price, image, category_id) 
    VALUES('$title', '$desc', '$price', '$image', '$category_id')");
    
    $users = mysqli_query($conn, "SELECT id FROM users WHERE role='user'");
    while($user = mysqli_fetch_assoc($users)){
        addNotification($conn, $user['id'], "Produkt i ri: $title është shtuar në dyqan!", "product");
    }
    
    $_SESSION['message'] = "Produkti u shtua me sukses!";
    $_SESSION['msg_type'] = "success";
    header("Location: admin.php");
    exit();
}

// Handle product edit
if(isset($_POST['edit_product'])){
    $id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);
    $category_id = mysqli_real_escape_string($conn, $_POST['category_id'] ?? 0);
    
    $result = mysqli_query($conn, "SELECT image FROM products WHERE id=$id");
    $current = mysqli_fetch_assoc($result);
    $image = $current['image'];
    
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        if($image != 'default-product.jpg' && file_exists($target_dir . $image)){
            unlink($target_dir . $image);
        }
        $image = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $target_dir . $image;
        move_uploaded_file($_FILES['image']['tmp_name'], $target_file);
    }

    mysqli_query($conn, "UPDATE products SET title='$title', description='$desc', price='$price', image='$image', category_id='$category_id' WHERE id=$id");
    
    $_SESSION['message'] = "Produkti u ndryshua me sukses!";
    $_SESSION['msg_type'] = "success";
    header("Location: admin.php");
    exit();
}

// Handle product deletion
if(isset($_GET['delete_product'])){
    $id = mysqli_real_escape_string($conn, $_GET['delete_product']);
    
    $result = mysqli_query($conn, "SELECT image, title FROM products WHERE id=$id");
    $product = mysqli_fetch_assoc($result);
    
    if($product['image'] != 'default-product.jpg' && file_exists("uploads/".$product['image'])){
        unlink("uploads/".$product['image']);
    }
    
    mysqli_query($conn, "DELETE FROM products WHERE id=$id");
    
    $_SESSION['message'] = "Produkti u fshi me sukses!";
    $_SESSION['msg_type'] = "success";
    header("Location: admin.php");
    exit();
}

// ========== ORDER MANAGEMENT ==========
if(isset($_GET['update_order_status'])){
    $id = mysqli_real_escape_string($conn, $_GET['update_order_status']);
    $new_status = mysqli_real_escape_string($conn, $_GET['status']);
    $valid_statuses = ['Pending', 'Approved', 'Rejected', 'Shipped', 'Delivered', 'Canceled'];
    
    if(in_array($new_status, $valid_statuses)){
        $order_result = mysqli_query($conn, "SELECT user_id, product_id, total_price FROM orders WHERE id=$id");
        $order = mysqli_fetch_assoc($order_result);
        
        mysqli_query($conn, "UPDATE orders SET status='$new_status' WHERE id=$id");
        
        $status_messages = [
            'Approved' => "Porosia juaj #$id është pranuar! Do të njoftoheni për dërgesën.",
            'Shipped' => "Porosia juaj #$id është dërguar! Priteni brenda 2-3 ditëve.",
            'Delivered' => "Porosia juaj #$id u dorëzua me sukses! Faleminderit për blerjen.",
            'Rejected' => "Porosia juaj #$id u refuzua. Ju lutemi kontaktoni supportin.",
            'Canceled' => "Porosia juaj #$id u anulua sipas kërkesës suaj."
        ];
        
        if(isset($status_messages[$new_status])){
            addNotification($conn, $order['user_id'], $status_messages[$new_status], "order");
        }
        
        $_SESSION['message'] = "Statusi i porosisë u ndryshua në '$new_status'!";
        $_SESSION['msg_type'] = "success";
    }
    header("Location: admin.php");
    exit();
}

// ========== USER MANAGEMENT ==========
// Handle Add User
if(isset($_POST['add_user'])){
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username='$username' OR email='$email'");
    if(mysqli_num_rows($check) == 0){
        mysqli_query($conn, "INSERT INTO users (username, email, password, role, created_at) 
                            VALUES ('$username', '$email', '$password', 'user', NOW())");
        $new_user_id = mysqli_insert_id($conn);
        addNotification($conn, $new_user_id, "Mirë se vini! Llogaria juaj u krijua nga administratori.", "welcome");
        $_SESSION['message'] = "Përdoruesi u shtua me sukses!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Përdoruesi ose email-i ekziston tashmë!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: admin.php?section=users");
    exit();
}

// Handle Edit User
if(isset($_POST['edit_user'])){
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    $check = mysqli_query($conn, "SELECT id FROM users WHERE (username='$username' OR email='$email') AND id != $user_id");
    if(mysqli_num_rows($check) == 0){
        mysqli_query($conn, "UPDATE users SET username='$username', email='$email' WHERE id=$user_id");
        $_SESSION['message'] = "Përdoruesi u përditësua me sukses!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Emri i përdoruesit ose emaili është në përdorim!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: admin.php?section=users");
    exit();
}

// Handle Delete User
if(isset($_GET['delete_user'])){
    $user_id = mysqli_real_escape_string($conn, $_GET['delete_user']);
    
    if($user_id == $admin_id){
        $_SESSION['message'] = "Nuk mund të fshini llogarinë tuaj!";
        $_SESSION['msg_type'] = "error";
    } else {
        $has_orders = mysqli_query($conn, "SELECT id FROM orders WHERE user_id=$user_id LIMIT 1");
        if(mysqli_num_rows($has_orders) > 0){
            $_SESSION['message'] = "Nuk mund të fshihet përdoruesi sepse ka porosi!";
            $_SESSION['msg_type'] = "error";
        } else {
            mysqli_query($conn, "DELETE FROM cart WHERE user_id=$user_id");
            mysqli_query($conn, "DELETE FROM wishlist WHERE user_id=$user_id");
            mysqli_query($conn, "DELETE FROM reviews WHERE user_id=$user_id");
            mysqli_query($conn, "DELETE FROM notifications WHERE user_id=$user_id");
            mysqli_query($conn, "DELETE FROM users WHERE id=$user_id");
            $_SESSION['message'] = "Përdoruesi u fshi me sukses!";
            $_SESSION['msg_type'] = "success";
        }
    }
    header("Location: admin.php?section=users");
    exit();
}

// ========== STATISTICS ==========
$total_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM products"))['count'] ?? 0;
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='user'"))['count'] ?? 0;
$total_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM orders"))['count'] ?? 0;
$pending_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE status='Pending'"))['count'] ?? 0;
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM orders WHERE status IN ('Approved','Shipped','Delivered')"))['total'] ?? 0;
$total_wishlist = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM wishlist"))['count'] ?? 0;

// Payment statistics
$payment_stats = mysqli_query($conn, "SELECT payment_method, COUNT(*) as count, SUM(total_price) as total FROM orders WHERE status IN ('Approved','Shipped','Delivered') GROUP BY payment_method");
$total_paid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM orders WHERE status IN ('Approved','Shipped','Delivered')"))['total'] ?? 0;
$total_payments = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE status IN ('Approved','Shipped','Delivered')"))['count'] ?? 0;

// Get orders with correct column names
$check_columns = mysqli_query($conn, "SHOW COLUMNS FROM users");
$user_columns = [];
while($col = mysqli_fetch_assoc($check_columns)){
    $user_columns[] = $col['Field'];
}

$user_select = "users.username";
if(in_array('name', $user_columns)){
    $user_select .= ", users.name as user_name";
} elseif(in_array('fullname', $user_columns)){
    $user_select .= ", users.fullname as user_name";
} else {
    $user_select .= ", users.username as user_name";
}
if(in_array('email', $user_columns)) $user_select .= ", users.email";
if(in_array('phone', $user_columns)) $user_select .= ", users.phone";
if(in_array('address', $user_columns)) $user_select .= ", users.address";
if(in_array('city', $user_columns)) $user_select .= ", users.city";

$orders_query = "SELECT orders.*, $user_select, products.title, products.image 
FROM orders 
JOIN users ON orders.user_id=users.id
JOIN products ON orders.product_id=products.id
ORDER BY orders.order_date DESC
LIMIT 50";

$orders = mysqli_query($conn, $orders_query);

// Get all orders with payment info
$all_orders = mysqli_query($conn, "
    SELECT o.*, u.username, p.title as product_title
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN products p ON o.product_id = p.id
    ORDER BY o.order_date DESC
");

// Get categories
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

// Product search
$search_term = isset($_GET['search_product']) ? mysqli_real_escape_string($conn, $_GET['search_product']) : '';
$price_filter = isset($_GET['price_filter']) ? mysqli_real_escape_string($conn, $_GET['price_filter']) : '';
$category_filter = isset($_GET['category_filter']) ? mysqli_real_escape_string($conn, $_GET['category_filter']) : '';

$product_query = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
if($search_term != ''){
    $product_query .= " AND (p.title LIKE '%$search_term%' OR p.id LIKE '%$search_term%')";
}
if($price_filter != ''){
    if($price_filter == 'under50'){
        $product_query .= " AND p.price < 50";
    } elseif($price_filter == '50to100'){
        $product_query .= " AND p.price BETWEEN 50 AND 100";
    } elseif($price_filter == 'over100'){
        $product_query .= " AND p.price > 100";
    }
}
if($category_filter != '' && is_numeric($category_filter)){
    $product_query .= " AND p.category_id = $category_filter";
}
$product_query .= " ORDER BY p.id DESC";

$products = mysqli_query($conn, $product_query);

// Get recent activity
$recent_wishlist = mysqli_query($conn, "SELECT w.*, u.username, p.title 
    FROM wishlist w 
    JOIN users u ON w.user_id=u.id 
    JOIN products p ON w.product_id=p.id 
    ORDER BY w.created_at DESC LIMIT 10");

$recent_reviews = mysqli_query($conn, "SELECT r.*, u.username, p.title 
    FROM reviews r 
    JOIN users u ON r.user_id=u.id 
    JOIN products p ON r.product_id=p.id 
    ORDER BY r.created_at DESC LIMIT 10");

// Get current section from URL
$current_section = isset($_GET['section']) ? $_GET['section'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paneli Admin - StyleStore</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --text-primary: #2d3748;
            --text-secondary: #718096;
            --text-muted: #a0aec0;
            --border-color: #e2e8f0;
            --card-shadow: 0 20px 40px rgba(0,0,0,0.1);
            --hover-shadow: 0 30px 60px rgba(0,0,0,0.15);
            --stat-bg: white;
            --input-bg: #f8fafc;
            --input-border: #e2e8f0;
            --input-focus: #667eea;
            --order-bg: #f8fafc;
            --modal-bg: white;
            --sidebar-bg: #1a202c;
            --sidebar-text: #f7fafc;
        }

        [data-theme="dark"] {
            --bg-primary: #1a202c;
            --bg-secondary: #2d3748;
            --text-primary: #f7fafc;
            --text-secondary: #cbd5e0;
            --text-muted: #718096;
            --border-color: #4a5568;
            --card-shadow: 0 20px 40px rgba(0,0,0,0.3);
            --hover-shadow: 0 30px 60px rgba(0,0,0,0.4);
            --stat-bg: #2d3748;
            --input-bg: #2d3748;
            --input-border: #4a5568;
            --input-focus: #90cdf4;
            --order-bg: #2d3748;
            --modal-bg: #2d3748;
        }

        body {
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            padding: 30px 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s;
        }

        .sidebar-logo {
            font-size: 1.5rem;
            font-weight: bold;
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 30px;
        }

        .sidebar-logo i {
            color: #667eea;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 10px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: var(--sidebar-text);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s;
        }

        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(102, 126, 234, 0.2);
            color: #667eea;
        }

        .sidebar-menu a i {
            width: 24px;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 20px;
        }

        .top-bar {
            background: var(--bg-primary);
            border-radius: 20px;
            padding: 15px 25px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--card-shadow);
        }

        .page-title {
            font-size: 1.5rem;
            color: var(--text-primary);
        }

        .top-bar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
        }

        .notification-bell i {
            font-size: 1.3rem;
            color: var(--text-primary);
        }

        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #f56565;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-dropdown {
            position: absolute;
            top: 40px;
            right: 0;
            width: 350px;
            background: var(--bg-primary);
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            display: none;
            z-index: 1000;
            max-height: 400px;
            overflow-y: auto;
        }

        .notification-dropdown.show {
            display: block;
        }

        .notification-header {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-item {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            transition: background 0.3s;
        }

        .notification-item:hover {
            background: var(--bg-secondary);
        }

        .notification-item.unread {
            background: rgba(102, 126, 234, 0.1);
        }

        .notification-title {
            font-weight: bold;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .notification-message {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        .notification-time {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 5px;
        }

        .theme-toggle {
            background: var(--bg-secondary);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: var(--text-primary);
            transition: all 0.3s;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--stat-bg);
            padding: 20px;
            border-radius: 20px;
            text-align: center;
            box-shadow: var(--card-shadow);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--text-primary);
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.85rem;
        }

        .card {
            background: var(--bg-primary);
            border-radius: 20px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 25px;
        }

        .card-title {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--text-primary);
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 10px;
        }

        .card-title i {
            color: #667eea;
            margin-right: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            background: var(--input-bg);
            color: var(--text-primary);
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.3);
        }

        .btn-success {
            background: #48bb78;
            color: white;
        }

        .btn-warning {
            background: #ed8936;
            color: white;
        }

        .btn-info {
            background: #4299e1;
            color: white;
        }

        .btn-danger {
            background: #f56565;
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th, .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .data-table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-secondary);
        }

        .data-table tr:hover {
            background: var(--bg-secondary);
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-completed { background: #c6f6d5; color: #22543d; }
        .status-pending { background: #feebc8; color: #c05621; }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .product-card {
            background: var(--bg-secondary);
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .product-info {
            padding: 15px;
        }

        .product-title {
            font-size: 1.1rem;
            margin-bottom: 8px;
            color: var(--text-primary);
        }

        .product-price {
            color: #48bb78;
            font-weight: bold;
            font-size: 1.2rem;
            margin: 10px 0;
        }

        .product-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .product-actions .btn {
            flex: 1;
            padding: 8px;
            font-size: 0.85rem;
        }

        .order-item {
            background: var(--order-bg);
            border-radius: 15px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
        }

        .order-header {
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            flex-wrap: wrap;
            gap: 15px;
        }

        .order-header-left {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .order-header-left img {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            object-fit: cover;
        }

        .order-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-pending { background: #feebc8; color: #c05621; }
        .status-approved { background: #c6f6d5; color: #22543d; }
        .status-rejected { background: #fed7d7; color: #742a2a; }
        .status-shipped { background: #bee3f8; color: #2c5282; }
        .status-delivered { background: #c6f6d5; color: #22543d; }
        .status-canceled { background: #fed7d7; color: #742a2a; }

        .order-details {
            padding: 20px;
            border-top: 1px solid var(--border-color);
            display: none;
        }

        .order-details.active {
            display: block;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail-section {
            background: var(--bg-secondary);
            padding: 15px;
            border-radius: 12px;
        }

        .detail-section h5 {
            margin-bottom: 10px;
            color: var(--text-primary);
        }

        .order-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .filter-bar {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 10px 15px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--text-primary);
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-secondary);
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 600;
            color: var(--text-primary);
        }

        .activity-time {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--modal-bg);
            border-radius: 20px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #c6f6d5;
            color: #22543d;
        }

        .alert-error {
            background: #fed7d7;
            color: #742a2a;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            .data-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body data-theme="light">
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-logo">
                <i class="fas fa-crown"></i> StyleStore<br>
                <small style="font-size: 0.8rem;">Admin Panel</small>
            </div>
            <ul class="sidebar-menu">
                <li><a href="?section=dashboard" class="<?php echo $current_section == 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="?section=products" class="<?php echo $current_section == 'products' ? 'active' : ''; ?>"><i class="fas fa-box"></i> Produktet</a></li>
                <li><a href="?section=add-product" class="<?php echo $current_section == 'add-product' ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Shto Produkt</a></li>
                <li><a href="?section=orders" class="<?php echo $current_section == 'orders' ? 'active' : ''; ?>"><i class="fas fa-shopping-bag"></i> Porositë</a></li>
                <li><a href="?section=users" class="<?php echo $current_section == 'users' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Përdoruesit</a></li>
                <li><a href="?section=payments" class="<?php echo $current_section == 'payments' ? 'active' : ''; ?>"><i class="fas fa-credit-card"></i> Pagesat</a></li>
                <li><a href="?section=categories" class="<?php echo $current_section == 'categories' ? 'active' : ''; ?>"><i class="fas fa-tags"></i> Kategoritë</a></li>
                <li><a href="?section=reviews" class="<?php echo $current_section == 'reviews' ? 'active' : ''; ?>"><i class="fas fa-star"></i> Komentet</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Dil</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <h2 class="page-title">
                    <?php
                        $titles = [
                            'dashboard' => 'Dashboard',
                            'products' => 'Menaxhimi i Produkteve',
                            'add-product' => 'Shto Produkt të Ri',
                            'orders' => 'Menaxhimi i Porosive',
                            'users' => 'Menaxhimi i Përdoruesve',
                            'payments' => 'Menaxhimi i Pagesave',
                            'categories' => 'Kategoritë',
                            'reviews' => 'Komentet'
                        ];
                        echo $titles[$current_section] ?? 'Dashboard';
                    ?>
                </h2>
                <div class="top-bar-right">
                    <button class="theme-toggle" onclick="toggleTheme()">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="notification-bell" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <?php if($unread_count > 0): ?>
                            <span class="notification-count"><?php echo $unread_count > 9 ? '9+' : $unread_count; ?></span>
                        <?php endif; ?>
                        <div class="notification-dropdown" id="notificationDropdown">
                            <div class="notification-header">
                                <strong><i class="fas fa-bell"></i> Njoftimet</strong>
                                <form method="POST" style="margin:0;">
                                    <button type="submit" name="mark_all_read" class="btn-link" style="background:none; border:none; color:#667eea; cursor:pointer; font-size:0.8rem;">
                                        Shënoji të gjitha
                                    </button>
                                </form>
                            </div>
                            <?php if(mysqli_num_rows($unread_notifications) > 0): ?>
                                <?php while($notif = mysqli_fetch_assoc($unread_notifications)): ?>
                                    <div class="notification-item unread">
                                        <form method="POST" style="margin:0;">
                                            <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                                            <button type="submit" name="mark_read" style="background:none; border:none; width:100%; text-align:left; cursor:pointer;">
                                                <div class="notification-title">
                                                    <?php 
                                                        $icon = match($notif['type']) {
                                                            'order' => '🛒',
                                                            'review' => '⭐',
                                                            'wishlist' => '❤️',
                                                            'product' => '📦',
                                                            'welcome' => '👋',
                                                            default => '🔔'
                                                        };
                                                        echo $icon . ' ' . ($notif['type'] == 'order' ? 'Porosi e re' : ($notif['type'] == 'review' ? 'Koment i ri' : 'Njoftim'));
                                                    ?>
                                                </div>
                                                <div class="notification-message"><?php echo htmlspecialchars(substr($notif['message'], 0, 80)); ?></div>
                                                <div class="notification-time"><?php echo date('d M H:i', strtotime($notif['created_at'])); ?></div>
                                            </button>
                                        </form>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="notification-item" style="text-align:center; color:var(--text-muted);">
                                    <i class="fas fa-inbox"></i> Nuk ka njoftime të pa lexuara
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['user']['username']); ?></span>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if(isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['msg_type']; ?>">
                <i class="fas fa-<?php echo $_SESSION['msg_type'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php 
                    echo $_SESSION['message'];
                    unset($_SESSION['message']);
                    unset($_SESSION['msg_type']);
                ?>
            </div>
            <?php endif; ?>

            <!-- Dashboard Section -->
            <?php if($current_section == 'dashboard'): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-users" style="color: #667eea;"></i>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Përdorues</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-box" style="color: #48bb78;"></i>
                    <div class="stat-number"><?php echo $total_products; ?></div>
                    <div class="stat-label">Produkte</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-shopping-cart" style="color: #ed8936;"></i>
                    <div class="stat-number"><?php echo $total_orders; ?></div>
                    <div class="stat-label">Porosi</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock" style="color: #f56565;"></i>
                    <div class="stat-number"><?php echo $pending_orders; ?></div>
                    <div class="stat-label">Në Pritje</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-dollar-sign" style="color: #4299e1;"></i>
                    <div class="stat-number">$<?php echo number_format($total_revenue, 2); ?></div>
                    <div class="stat-label">Të Ardhura</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-credit-card" style="color: #48bb78;"></i>
                    <div class="stat-number">$<?php echo number_format($total_paid, 2); ?></div>
                    <div class="stat-label">Pagesa të Kryera</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-receipt" style="color: #9f7aea;"></i>
                    <div class="stat-number"><?php echo $total_payments; ?></div>
                    <div class="stat-label">Transaksione</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-heart" style="color: #f687b3;"></i>
                    <div class="stat-number"><?php echo $total_wishlist; ?></div>
                    <div class="stat-label">Wishlist</div>
                </div>
            </div>

            <div class="card">
                <h3 class="card-title"><i class="fas fa-chart-pie"></i> Statistikat e Pagesave</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <?php while($ps = mysqli_fetch_assoc($payment_stats)): ?>           
                        <div class="stat-card" style="padding: 15px;">
                            <i class="fas <?php echo $ps['payment_method'] == 'card' ? 'fa-credit-card' : 'fa-money-bill-wave'; ?>" style="font-size: 1.5rem;"></i>
                            <div class="stat-number"><?php echo $ps['count']; ?></div>
                            <div class="stat-label"><?php echo $ps['payment_method'] == 'card' ? 'Pagesa me Kartë' : 'Pagesa me Dorëzim'; ?></div>
                            <div class="stat-label">$<?php echo number_format($ps['total'], 2); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <div class="card">
                <h3 class="card-title"><i class="fas fa-history"></i> Aktivitetet e Fundit</h3>
                <div class="activity-list">
                    <?php while($wish = mysqli_fetch_assoc($recent_wishlist)): ?>
                        <div class="activity-item">
                            <div class="activity-icon" style="background:#f687b320; color:#f687b3;">
                                <i class="fas fa-heart"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title"><?php echo htmlspecialchars($wish['username']); ?> shtoi në wishlist</div>
                                <div class="activity-time">Produkti: <?php echo htmlspecialchars($wish['title']); ?></div>
                            </div>
                            <div class="activity-time"><?php echo date('d M H:i', strtotime($wish['created_at'])); ?></div>
                        </div>
                    <?php endwhile; ?>
                    <?php while($review = mysqli_fetch_assoc($recent_reviews)): ?>
                        <div class="activity-item">
                            <div class="activity-icon" style="background:#ffc10720; color:#ffc107;">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title"><?php echo htmlspecialchars($review['username']); ?> komentoi</div>
                                <div class="activity-time">Produkti: <?php echo htmlspecialchars($review['title']); ?> - Vlerësim: <?php echo str_repeat('⭐', $review['rating']); ?></div>
                            </div>
                            <div class="activity-time"><?php echo date('d M H:i', strtotime($review['created_at'])); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Products Section -->
            <?php if($current_section == 'products'): ?>
            <div class="card">
                <h3 class="card-title"><i class="fas fa-box"></i> Lista e Produkteve</h3>
                <div class="filter-bar">
                    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; width:100%;">
                        <input type="hidden" name="section" value="products">
                        <input type="text" name="search_product" placeholder="Kërko produkt..." value="<?php echo htmlspecialchars($search_term); ?>" style="flex:2; padding:10px; border:2px solid var(--border-color); border-radius:10px; background:var(--input-bg); color:var(--text-primary);">
                        <select name="category_filter" class="filter-select">
                            <option value="">Të gjitha kategoritë</option>
                            <?php mysqli_data_seek($categories, 0); while($cat = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                        <select name="price_filter" class="filter-select">
                            <option value="">Të gjithë çmimet</option>
                            <option value="under50" <?php echo $price_filter == 'under50' ? 'selected' : ''; ?>>Nën $50</option>
                            <option value="50to100" <?php echo $price_filter == '50to100' ? 'selected' : ''; ?>>$50 - $100</option>
                            <option value="over100" <?php echo $price_filter == 'over100' ? 'selected' : ''; ?>>Mbi $100</option>
                        </select>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Kërko</button>
                        <a href="?section=products" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Rivendos</a>
                    </form>
                </div>
                <div class="product-grid">
                    <?php if(mysqli_num_rows($products) > 0): ?>
                        <?php while($product = mysqli_fetch_assoc($products)): ?>
                            <div class="product-card">
                                <img src="uploads/<?php echo $product['image'] ?: 'default-product.jpg'; ?>" class="product-image">
                                <div class="product-info">
                                    <div class="product-title"><?php echo htmlspecialchars($product['title']); ?></div>
                                    <div class="product-category" style="font-size:0.8rem; color:var(--text-muted);">
                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category_name'] ?? 'Pa kategori'); ?>
                                    </div>
                                    <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                                    <div class="product-actions">
                                        <button class="btn btn-info" onclick="openEditModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['title'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($product['description'], ENT_QUOTES); ?>', <?php echo $product['price']; ?>, <?php echo $product['category_id'] ?? 0; ?>)">
                                            <i class="fas fa-edit"></i> Ndrysho
                                        </button>
                                        <button class="btn btn-danger" onclick="confirmDelete(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['title'], ENT_QUOTES); ?>')">
                                            <i class="fas fa-trash"></i> Fshi
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="grid-column:1/-1; text-align:center; color:var(--text-secondary);">Nuk u gjetën produkte.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Add Product Section -->
            <?php if($current_section == 'add-product'): ?>
            <div class="card">
                <h3 class="card-title"><i class="fas fa-plus-circle"></i> Shto Produkt të Ri</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <input type="text" name="title" class="form-control" placeholder="Emri i produktit" required>
                    </div>
                    <div class="form-group">
                        <textarea name="description" class="form-control" placeholder="Përshkrimi" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <select name="category_id" class="form-control">
                            <option value="">Zgjidh kategorinë</option>
                            <?php mysqli_data_seek($categories, 0); while($cat = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <input type="number" name="price" class="form-control" placeholder="Çmimi" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Foto e produktit</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" name="add" class="btn btn-primary"><i class="fas fa-plus"></i> Shto Produkt</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Orders Section -->
            <?php if($current_section == 'orders'): ?>
            <div class="card">
                <h3 class="card-title"><i class="fas fa-shopping-bag"></i> Menaxhimi i Porosive</h3>
                <div class="filter-bar">
                    <input type="text" id="orderSearch" placeholder="Kërko sipas emrit, email-it..." class="form-control" style="flex:2;" onkeyup="filterOrders()">
                    <select id="statusFilter" class="filter-select" onchange="filterOrders()">
                        <option value="all">Të gjitha statuset</option>
                        <option value="pending">Në Pritje</option>
                        <option value="approved">Pranuar</option>
                        <option value="rejected">Refuzuar</option>
                        <option value="shipped">Dërguar</option>
                        <option value="delivered">Dorëzuar</option>
                        <option value="canceled">Anuluar</option>
                    </select>
                </div>
                
                <?php if(mysqli_num_rows($orders) > 0): ?>
                    <div id="orderList">
                        <?php while($order = mysqli_fetch_assoc($orders)): ?>
                            <div class="order-item" data-status="<?php echo strtolower($order['status']); ?>">
                                <div class="order-header" onclick="toggleOrderDetails(<?php echo $order['id']; ?>)">
                                    <div class="order-header-left">
                                        <img src="uploads/<?php echo $order['image'] ?: 'default-product.jpg'; ?>">
                                        <div>
                                            <strong><?php echo htmlspecialchars($order['user_name'] ?? $order['username']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($order['email'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                                            <?php 
                                                $status_al = [
                                                    'Pending' => 'Në Pritje',
                                                    'Approved' => 'Pranuar',
                                                    'Rejected' => 'Refuzuar',
                                                    'Shipped' => 'Dërguar',
                                                    'Delivered' => 'Dorëzuar',
                                                    'Canceled' => 'Anuluar'
                                                ];
                                                echo $status_al[$order['status']] ?? $order['status'];
                                            ?>
                                        </span>
                                        <span class="toggle-details"><i class="fas fa-chevron-down"></i></span>
                                    </div>
                                </div>
                                <div id="order-details-<?php echo $order['id']; ?>" class="order-details">
                                    <div class="details-grid">
                                        <div class="detail-section">
                                            <h5><i class="fas fa-user"></i> Klienti</h5>
                                            <p><strong>Emri:</strong> <?php echo htmlspecialchars($order['user_name'] ?? $order['username']); ?></p>
                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email'] ?? ''); ?></p>
                                            <p><strong>Telefoni:</strong> <?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div class="detail-section">
                                            <h5><i class="fas fa-map-marker-alt"></i> Adresa</h5>
                                            <p><?php echo htmlspecialchars($order['address'] ?? 'N/A'); ?></p>
                                            <p><?php echo htmlspecialchars($order['city'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div class="detail-section">
                                            <h5><i class="fas fa-box"></i> Produkti</h5>
                                            <p><strong>Produkti:</strong> <?php echo htmlspecialchars($order['title']); ?></p>
                                            <p><strong>Sasia:</strong> <?php echo $order['quantity']; ?></p>
                                            <p><strong>Çmimi:</strong> $<?php echo number_format($order['total_price'], 2); ?></p>
                                            <p><strong>Metoda e pagesës:</strong> <?php echo $order['payment_method'] == 'card' ? 'Kartë Krediti' : 'Pagesë me Dorëzim'; ?></p>
                                        </div>
                                    </div>
                                    <?php if($order['notes']): ?>
                                        <div class="detail-section">
                                            <h5><i class="fas fa-sticky-note"></i> Shënime</h5>
                                            <p><?php echo nl2br(htmlspecialchars($order['notes'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    <div class="order-actions">
                                        <?php if($order['status'] == "Pending"): ?>
                                            <a href="?update_order_status=<?php echo $order['id']; ?>&status=Approved&section=orders" class="btn btn-success"><i class="fas fa-check"></i> Pranoj</a>
                                            <a href="?update_order_status=<?php echo $order['id']; ?>&status=Rejected&section=orders" class="btn btn-warning"><i class="fas fa-times"></i> Refuzoj</a>
                                        <?php elseif($order['status'] == "Approved"): ?>
                                            <a href="?update_order_status=<?php echo $order['id']; ?>&status=Shipped&section=orders" class="btn btn-info"><i class="fas fa-truck"></i> Dërgo</a>
                                            <a href="?update_order_status=<?php echo $order['id']; ?>&status=Canceled&section=orders" class="btn btn-danger"><i class="fas fa-ban"></i> Anulo</a>
                                        <?php elseif($order['status'] == "Shipped"): ?>
                                            <a href="?update_order_status=<?php echo $order['id']; ?>&status=Delivered&section=orders" class="btn btn-success"><i class="fas fa-check-circle"></i> Dorëzuar</a>
                                        <?php endif; ?>
                                        <button class="btn btn-outline" onclick="printOrder(<?php echo $order['id']; ?>)"><i class="fas fa-print"></i> Printo</button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="text-align:center; color:var(--text-secondary);">Nuk ka porosi.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Users Section -->
            <?php if($current_section == 'users'): ?>
            <div class="card">
                <h3 class="card-title"><i class="fas fa-users"></i> Menaxhimi i Përdoruesve</h3>
                
                <!-- Add User Form -->
                <div style="margin-bottom: 30px; padding: 20px; background: var(--bg-secondary); border-radius: 15px;">
                    <h4 style="margin-bottom: 15px; color: var(--text-primary);"><i class="fas fa-user-plus"></i> Shto Përdorues të Ri</h4>
                    <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <input type="text" name="username" class="form-control" placeholder="Emri i përdoruesit" required>
                        <input type="email" name="email" class="form-control" placeholder="Email" required>
                        <input type="password" name="password" class="form-control" placeholder="Fjalëkalimi" required>
                        <button type="submit" name="add_user" class="btn btn-primary"><i class="fas fa-plus"></i> Shto Përdorues</button>
                    </form>
                </div>
                
                <!-- Users Table -->
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Emri</th>
                            <th>Email</th>
                            <th>Porosi</th>
                            <th>Shpenzuar</th>
                            <th>Data e Regjistrimit</th>
                            <th>Veprimet</th>
                        </thead>
                    <tbody>
                        <?php 
                        $users_list = mysqli_query($conn, "SELECT id, username, email, created_at FROM users WHERE role='user' ORDER BY id DESC");
                        while($user = mysqli_fetch_assoc($users_list)): 
                            $user_stats = mysqli_fetch_assoc(mysqli_query($conn, "
                                SELECT COUNT(*) as order_count, IFNULL(SUM(total_price), 0) as total_spent 
                                FROM orders 
                                WHERE user_id={$user['id']} AND status IN ('Approved','Shipped','Delivered')
                            "));
                        ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo $user_stats['order_count'] ?? 0; ?></td>
                            <td>$<?php echo number_format($user_stats['total_spent'] ?? 0, 2); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td class="action-buttons">
                                <button class="btn btn-info btn-sm" onclick="openEditUserModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($user['email'], ENT_QUOTES); ?>')">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete_user=<?php echo $user['id']; ?>&section=users" class="btn btn-danger btn-sm" onclick="return confirm('A jeni i sigurt që doni ta fshini këtë përdorues?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Payments Section -->
            <?php if($current_section == 'payments'): ?>
            <div class="card">
                <h3 class="card-title"><i class="fas fa-credit-card"></i> Menaxhimi i Pagesave</h3>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 25px;">
                    <div class="stat-card">
                        <i class="fas fa-dollar-sign"></i>
                        <div class="stat-number">$<?php echo number_format($total_paid, 2); ?></div>
                        <div class="stat-label">Total Pagesa</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-receipt"></i>
                        <div class="stat-number"><?php echo $total_payments; ?></div>
                        <div class="stat-label">Transaksione</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-clock"></i>
                        <div class="stat-number"><?php echo $pending_orders; ?></div>
                        <div class="stat-label">Pagesa në Pritje</div>
                    </div>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID Porosie</th>
                            <th>Përdoruesi</th>
                            <th>Produkti</th>
                            <th>Shuma</th>
                            <th>Metoda</th>
                            <th>Statusi</th>
                            <th>Data</th>
                        </thead>
                    <tbody>
                        <?php while($order = mysqli_fetch_assoc($all_orders)): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo htmlspecialchars($order['username']); ?></td>
                            <td><?php echo htmlspecialchars($order['product_title']); ?></td>
                            <td>$<?php echo number_format($order['total_price'], 2); ?></td>
                            <td><?php echo $order['payment_method'] == 'card' ? '💳 Kartë' : '💵 Dorëzim'; ?></td>
                            <td>
                                <span class="status-badge <?php echo in_array($order['status'], ['Approved','Shipped','Delivered']) ? 'status-completed' : 'status-pending'; ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Categories Section -->
            <?php if($current_section == 'categories'): ?>
            <div class="card">
                <h3 class="card-title"><i class="fas fa-tags"></i> Menaxhimi i Kategorive</h3>
                <form method="POST" action="manage_categories.php" style="margin-bottom: 30px;">
                    <div class="form-group">
                        <input type="text" name="category_name" class="form-control" placeholder="Emri i kategorisë së re" required>
                    </div>
                    <div class="form-group">
                        <input type="text" name="category_icon" class="form-control" placeholder="Ikona (p.sh. fas fa-tshirt)">
                    </div>
                    <button type="submit" name="add_category" class="btn btn-primary"><i class="fas fa-plus"></i> Shto Kategori</button>
                </form>
                <div class="product-grid">
                    <?php mysqli_data_seek($categories, 0); while($cat = mysqli_fetch_assoc($categories)): ?>
                        <div class="product-card" style="text-align:center; padding:20px;">
                            <i class="<?php echo $cat['icon'] ?: 'fas fa-tag'; ?>" style="font-size:3rem; color:#667eea;"></i>
                            <h4 style="margin:15px 0;"><?php echo htmlspecialchars($cat['name']); ?></h4>
                            <small style="color:var(--text-muted);">ID: <?php echo $cat['id']; ?></small>
                            <div class="product-actions" style="margin-top:15px;">
                                <button class="btn btn-danger" onclick="deleteCategory(<?php echo $cat['id']; ?>)"><i class="fas fa-trash"></i> Fshi</button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Reviews Section -->
            <?php if($current_section == 'reviews'): ?>
            <div class="card">
                <h3 class="card-title"><i class="fas fa-star"></i> Komentet e Produkteve</h3>
                <?php
                $all_reviews = mysqli_query($conn, "SELECT r.*, u.username, p.title, p.image 
                    FROM reviews r 
                    JOIN users u ON r.user_id=u.id 
                    JOIN products p ON r.product_id=p.id 
                    ORDER BY r.created_at DESC");
                ?>
                <?php if(mysqli_num_rows($all_reviews) > 0): ?>
                    <?php while($review = mysqli_fetch_assoc($all_reviews)): ?>
                        <div class="order-item">
                            <div class="order-header">
                                <div class="order-header-left">
                                    <img src="uploads/<?php echo $review['image'] ?: 'default-product.jpg'; ?>">
                                    <div>
                                        <strong><?php echo htmlspecialchars($review['username']); ?></strong><br>
                                        <small>Produkti: <?php echo htmlspecialchars($review['title']); ?></small>
                                    </div>
                                </div>
                                <div>
                                    <span class="order-status" style="background:#ffc10720; color:#ffc107;">
                                        <?php echo str_repeat('⭐', $review['rating']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="order-details" style="display:block;">
                                <p style="color:var(--text-primary);"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                <small style="color:var(--text-muted);"><?php echo date('d M Y H:i', strtotime($review['created_at'])); ?></small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align:center; color:var(--text-secondary);">Nuk ka komente ende.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Ndrysho Produktin</h3>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="product_id" id="edit_product_id">
                <div class="modal-body">
                    <div class="form-group">
                        <input type="text" name="title" id="edit_title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <select name="category_id" id="edit_category" class="form-control">
                            <option value="">Zgjidh kategorinë</option>
                            <?php mysqli_data_seek($categories, 0); while($cat = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <input type="number" name="price" id="edit_price" class="form-control" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Foto e re (opsionale)</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeEditModal()">Anulo</button>
                    <button type="submit" name="edit_product" class="btn btn-primary">Ruaj</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit"></i> Ndrysho Përdoruesin</h3>
                <button class="close-modal" onclick="closeEditUserModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="modal-body">
                    <div class="form-group">
                        <input type="text" name="username" id="edit_username" class="form-control" placeholder="Emri i përdoruesit" required>
                    </div>
                    <div class="form-group">
                        <input type="email" name="email" id="edit_email" class="form-control" placeholder="Email" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeEditUserModal()">Anulo</button>
                    <button type="submit" name="edit_user" class="btn btn-primary">Ruaj Ndryshimet</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Fshi Produktin</h3>
                <button class="close-modal" onclick="closeDeleteModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p id="deleteProductName"></p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeDeleteModal()">Anulo</button>
                <button class="btn btn-danger" onclick="proceedDelete()">Fshi</button>
            </div>
        </div>
    </div>

    <script>
        let deleteId = null;

        function toggleTheme() {
            const body = document.body;
            const theme = body.getAttribute('data-theme');
            const newTheme = theme === 'light' ? 'dark' : 'light';
            body.setAttribute('data-theme', newTheme);
            localStorage.setItem('admin_theme', newTheme);
            const icon = document.querySelector('.theme-toggle i');
            icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }

        const savedTheme = localStorage.getItem('admin_theme');
        if (savedTheme) {
            document.body.setAttribute('data-theme', savedTheme);
            const icon = document.querySelector('.theme-toggle i');
            if (savedTheme === 'dark') icon.className = 'fas fa-sun';
        }

        function toggleOrderDetails(orderId) {
            const details = document.getElementById('order-details-' + orderId);
            const icon = event.currentTarget.querySelector('.toggle-details i');
            details.classList.toggle('active');
            icon.className = details.classList.contains('active') ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
        }

        function filterOrders() {
            const search = document.getElementById('orderSearch').value.toLowerCase();
            const status = document.getElementById('statusFilter').value;
            const orders = document.querySelectorAll('.order-item');
            orders.forEach(order => {
                const text = order.innerText.toLowerCase();
                const orderStatus = order.dataset.status;
                const matchesSearch = text.includes(search);
                const matchesStatus = status === 'all' || orderStatus === status;
                order.style.display = matchesSearch && matchesStatus ? 'block' : 'none';
            });
        }

        function printOrder(orderId) {
            const details = document.getElementById('order-details-' + orderId).cloneNode(true);
            const win = window.open('', '_blank');
            win.document.write(`
                <html>
                    <head><title>Porosia #${orderId}</title>
                    <style>
                        body { font-family: Arial; padding: 40px; }
                        .section { margin-bottom: 20px; }
                        h2 { color: #667eea; }
                    </style>
                    </head>
                    <body>
                        <h2>Detajet e Porosisë #${orderId}</h2>
                        ${details.innerHTML}
                        <button onclick="window.print()">Printo</button>
                    </body>
                </html>
            `);
            win.document.close();
        }

        function toggleNotifications() {
            document.getElementById('notificationDropdown').classList.toggle('show');
        }

        function openEditModal(id, title, desc, price, categoryId) {
            document.getElementById('edit_product_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_description').value = desc;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_category').value = categoryId;
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function openEditUserModal(id, username, email) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_email').value = email;
            document.getElementById('editUserModal').style.display = 'flex';
        }
        
        function closeEditUserModal() {
            document.getElementById('editUserModal').style.display = 'none';
        }

        function confirmDelete(id, productName) {
            deleteId = id;
            document.getElementById('deleteProductName').innerHTML = `A jeni i sigurt që doni të fshini "${productName}"?`;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
            deleteId = null;
        }
        
        function proceedDelete() {
            if (deleteId) {
                window.location.href = '?delete_product=' + deleteId + '&section=products';
            }
        }

        function deleteCategory(id) {
            if(confirm('A jeni i sigurt që doni ta fshini këtë kategori? Produktet në këtë kategori do të mbeten pa kategori.')) {
                window.location.href = 'manage_categories.php?delete_category=' + id;
            }
        }

        window.onclick = function(event) {
            const editModal = document.getElementById('editModal');
            const editUserModal = document.getElementById('editUserModal');
            const deleteModal = document.getElementById('deleteModal');
            const notifDropdown = document.getElementById('notificationDropdown');
            if (event.target == editModal) closeEditModal();
            if (event.target == editUserModal) closeEditUserModal();
            if (event.target == deleteModal) closeDeleteModal();
            if (!event.target.closest('.notification-bell')) {
                notifDropdown.classList.remove('show');
            }
        }
    </script>
</body>
</html>