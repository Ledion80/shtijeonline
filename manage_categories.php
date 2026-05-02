<?php
session_start();
include "config.php";

// Check admin access
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "admin"){
    header("Location: login.php");
    exit();
}

// Add category
if(isset($_POST['add_category'])){
    $name = mysqli_real_escape_string($conn, $_POST['category_name']);
    $icon = mysqli_real_escape_string($conn, $_POST['category_icon'] ?? 'fas fa-tag');
    
    mysqli_query($conn, "INSERT INTO categories (name, icon) VALUES ('$name', '$icon')");
    $_SESSION['message'] = "Kategoria u shtua me sukses!";
    $_SESSION['msg_type'] = "success";
    header("Location: admin.php#categories");
    exit();
}

// Delete category
if(isset($_GET['delete_category'])){
    $id = mysqli_real_escape_string($conn, $_GET['delete_category']);
    
    // Update products in this category to have no category
    mysqli_query($conn, "UPDATE products SET category_id = NULL WHERE category_id = $id");
    
    // Delete category
    mysqli_query($conn, "DELETE FROM categories WHERE id = $id");
    
    $_SESSION['message'] = "Kategoria u fshi me sukses!";
    $_SESSION['msg_type'] = "success";
    header("Location: admin.php#categories");
    exit();
}

header("Location: admin.php");
?>
