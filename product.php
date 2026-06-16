<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'connection.php';

// Fetch categories for filter
$category_query = "SELECT * FROM categories ORDER BY category_name ASC";
$category_result = mysqli_query($con, $category_query);
$categories = [];
while ($row = mysqli_fetch_assoc($category_result)) {
    $categories[] = $row;
}

// Fetch logged-in customer details for auto-fill
$logged_user = null;
if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer') {
  $uid = (int)$_SESSION['user_id'];
  $u_res = mysqli_query($con, "SELECT first_name, last_name, email, phone_no, address FROM `register` WHERE id = $uid");
  if ($u_res && $row = mysqli_fetch_assoc($u_res)) {
    $logged_user = [
      'name' => $row['first_name'] . ' ' . $row['last_name'],
      'email' => $row['email'],
      'phone' => $row['phone_no'] ?? '',
      'address' => $row['address'] ?? ''
    ];
  }
}

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['full_name'], $_POST['email'], $_POST['address'], $_POST['city'], $_POST['payment_method'], $_POST['delivery_type'], $_POST['cart_items'], $_POST['total_amount'])) {

  $full_name = mysqli_real_escape_string($con, trim($_POST['full_name']));
  $email = mysqli_real_escape_string($con, trim($_POST['email']));
  $phone = mysqli_real_escape_string($con, trim($_POST['phone'] ?? ''));
  $address = mysqli_real_escape_string($con, trim($_POST['address']));
  $city = mysqli_real_escape_string($con, trim($_POST['city']));
  $payment_method = mysqli_real_escape_string($con, trim($_POST['payment_method']));
  $delivery_type = mysqli_real_escape_string($con, trim($_POST['delivery_type']));
  $cart_items_raw = $_POST['cart_items'];
  $total_amount = floatval($_POST['total_amount']);

  $cart = json_decode($cart_items_raw, true);
  if (!$cart || !is_array($cart)) {
    echo "<script>alert('Invalid cart data.');</script>";
    exit;
  }
  
  $simplified_cart = array_map(function ($item) {
    return [
      'name' => $item['name'] ?? 'Unknown',
      'quantity' => (int)($item['quantity'] ?? 1)
    ];
  }, $cart);
  $cart_items = mysqli_real_escape_string($con, json_encode($simplified_cart));

  if (empty($full_name) || empty($email) || empty($address) || empty($city) || empty($payment_method) || empty($delivery_type) || empty($cart_items) || $total_amount <= 0) {
    echo "<script>alert('Please fill in all required fields.');</script>";
    exit;
  }

  $full_address = $address . ', ' . $city;
  $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
  $order_number = 'MAO-' . date('Ymd') . '-' . rand(1000, 9999);
  $order_date = date('Y-m-d');
  $order_time = date('H:i:s');

  $insert_query = "INSERT INTO `customer_orders` 
    (order_number, user_id, customer_name, customer_email, customer_phone, customer_address, 
     items_json, total_amount, payment_method, delivery_type, order_date, order_time) 
    VALUES 
    ('$order_number', $user_id, '$full_name', '$email', '$phone', '$full_address', 
     '$cart_items', '$total_amount', '$payment_method', '$delivery_type', '$order_date', '$order_time')";

  if (mysqli_query($con, $insert_query)) {
    echo "<script>
        alert('✅ Order placed successfully!\\nOrder Number: $order_number');
        localStorage.removeItem('maozaeCart');
        window.location.href = 'viewpro.php';
    </script>";
    exit();
  } else {
    echo "<script>alert('Failed to place order: " . addslashes(mysqli_error($con)) . "');</script>";
  }
}

// Fetch products from database
$products = [];
$result = mysqli_query($con, "SELECT * FROM manage_product ORDER BY id DESC");
if ($result) {
  while ($row = mysqli_fetch_assoc($result)) {
    $products[] = [
      'id' => (int)$row['id'],
      'name' => htmlspecialchars($row['product_name'], ENT_QUOTES),
      'category' => htmlspecialchars($row['product_category'] ?? 'Uncategorized', ENT_QUOTES),
      'price' => (float)$row['product_price'],
      'desc' => htmlspecialchars($row['product_description'], ENT_QUOTES),
      'image' => !empty($row['product_image']) ? 'uploads/' . htmlspecialchars($row['product_image'], ENT_QUOTES) : 'https://via.placeholder.com/600x400?text=No+Image',
      'badge' => '',
      'fullDescription' => htmlspecialchars($row['product_description'], ENT_QUOTES)
    ];
  }
}
$js_products = json_encode($products, JSON_UNESCAPED_SLASHES);
$js_logged_user = json_encode($logged_user);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>MAOZAE | Shop</title>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    :root {
      /* Primary Colors */
      --primary-dark: #0F0718;
      --primary-deep: #1A0F2E;
      --primary-purple: #8B5CF6;
      --primary-purple-light: #A78BFA;
      --primary-purple-glow: rgba(139, 92, 246, 0.3);

      /* Secondary Colors */
      --secondary-gold: #FBBF24;
      --secondary-amber: #F59E0B;
      --secondary-rose: #EC4899;

      /* Accents */
      --accent-lavender: #C084FC;
      --accent-fuchsia: #D946EF;
      --accent-indigo: #6366F1;

      /* Backgrounds */
      --bg-primary: #0B0520;
      --bg-elevated: #150C2A;
      --bg-card: rgba(30, 20, 50, 0.7);
      --bg-glass: rgba(15, 10, 30, 0.85);

      /* Gradients */
      --gradient-hero: linear-gradient(135deg, #0B0520 0%, #1A0F2E 50%, #8B5CF6 100%);
      --gradient-card: linear-gradient(145deg, rgba(40, 25, 70, 0.9), rgba(30, 20, 50, 0.8));
      --gradient-gold: linear-gradient(135deg, #FBBF24, #F59E0B, #FBBF24);
      --gradient-primary: linear-gradient(135deg, #8B5CF6, #A78BFA, #8B5CF6);
      --gradient-aura: radial-gradient(circle at 30% 20%, rgba(139, 92, 246, 0.15), transparent 70%);

      /* Text Colors */
      --text-primary: #F3E8FF;
      --text-secondary: #D4C4E0;
      --text-muted: #9B8BA8;
      --text-gold: #FDE68A;

      /* Effects */
      --shadow-sm: 0 4px 20px rgba(0, 0, 0, 0.3);
      --shadow-md: 0 8px 30px rgba(139, 92, 246, 0.2);
      --shadow-lg: 0 20px 50px rgba(139, 92, 246, 0.15);
      --shadow-glow: 0 0 30px rgba(139, 92, 246, 0.4);
      --border-glow: 1px solid rgba(139, 92, 246, 0.3);
      --border-gold: 1px solid rgba(251, 191, 36, 0.3);

      /* Animations */
      --transition-fast: 0.2s cubic-bezier(0.4, 0, 0.2, 1);
      --transition-base: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      --transition-slow: 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    body {
      background: var(--bg-primary);
      font-family: "Inter", sans-serif;
      color: var(--text-primary);
      line-height: 1.6;
      overflow-x: hidden;
      position: relative;
    }

    /* Animated Background Effect */
    body::before {
      content: '';
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: var(--gradient-aura);
      pointer-events: none;
      z-index: -2;
    }

    body::after {
      content: '';
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.03"><path fill="none" d="M10,50 L90,50 M50,10 L50,90" stroke="%23FFFFFF" stroke-width="0.5"/><circle cx="50" cy="50" r="30" stroke="%23FFFFFF" stroke-width="0.5" fill="none"/></svg>');
      background-size: 60px 60px;
      pointer-events: none;
      z-index: -1;
      animation: slowRotate 120s linear infinite;
    }

    @keyframes slowRotate {
      from {
        transform: rotate(0deg);
      }

      to {
        transform: rotate(360deg);
      }
    }

    h1,
    h2,
    h3,
    h4,
    .logo,
    .nav-links a,
    .product-card h3,
    .btn,
    .filter-btn {
      font-family: "Space Grotesk", sans-serif;
      font-weight: 600;
      letter-spacing: -0.02em;
    }

    .container {
      max-width: 1400px;
      margin: 0 auto;
      padding: 0 40px;
      position: relative;
    }

    /* Glassmorphism Navbar */
    .site-header {
      padding: 20px 0;
      position: sticky;
      top: 0;
      width: 100%;
      z-index: 100;
      backdrop-filter: blur(20px);
      background: var(--bg-glass);
      border-bottom: var(--border-glow);
      transition: var(--transition-base);
    }

    .site-header.scrolled {
      padding: 12px 0;
      box-shadow: var(--shadow-md);
    }

    .header-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 20px;
    }

    .logo-area h1 {
      font-size: 1.8rem;
      font-weight: 700;
      background: var(--gradient-primary);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      animation: pulseGlow 3s ease-in-out infinite;
    }

    @keyframes pulseGlow {

      0%,
      100% {
        opacity: 1;
      }

      50% {
        opacity: 0.8;
        filter: drop-shadow(0 0 10px var(--primary-purple));
      }
    }

    .logo-area p {
      font-size: 0.7rem;
      letter-spacing: 3px;
      color: var(--text-gold);
      text-transform: uppercase;
      margin-top: 4px;
    }

    .nav-links {
      display: flex;
      gap: 36px;
      align-items: center;
      flex-wrap: wrap;
    }

    .nav-links a {
      text-decoration: none;
      color: var(--text-secondary);
      transition: var(--transition-fast);
      font-size: 0.9rem;
      cursor: pointer;
      text-transform: uppercase;
      letter-spacing: 1px;
      position: relative;
    }

    .nav-links a::after {
      content: '';
      position: absolute;
      bottom: -8px;
      left: 0;
      width: 0;
      height: 2px;
      background: var(--gradient-primary);
      transition: var(--transition-base);
    }

    .nav-links a:hover::after,
    .nav-links a.active::after {
      width: 100%;
    }

    .nav-links a:hover,
    .nav-links a.active {
      color: var(--text-primary);
    }

    .cart-icon {
      position: relative;
      cursor: pointer;
    }

    .cart-count {
      position: absolute;
      top: -8px;
      right: -12px;
      background: var(--gradient-primary);
      color: white;
      font-size: 0.7rem;
      font-weight: 600;
      padding: 2px 6px;
      border-radius: 20px;
      min-width: 18px;
      text-align: center;
    }

    /* Page Hero */
    .page-hero {
      padding: 160px 0 80px;
      background: var(--gradient-hero);
      position: relative;
      overflow: hidden;
      text-align: center;
    }

    .page-hero::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -20%;
      width: 80%;
      height: 150%;
      background: radial-gradient(circle, var(--primary-purple-glow), transparent);
      border-radius: 50%;
      animation: floatParticle 15s ease-in-out infinite;
    }

    @keyframes floatParticle {

      0%,
      100% {
        transform: translate(0, 0) scale(1);
      }

      50% {
        transform: translate(-30px, -30px) scale(1.05);
      }
    }

    .page-hero h1 {
      font-size: 3.5rem;
      font-weight: 700;
      margin-bottom: 16px;
      background: linear-gradient(135deg, var(--text-primary) 0%, var(--text-gold) 50%, var(--primary-purple-light) 100%);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      position: relative;
      z-index: 2;
    }

    .page-hero p {
      color: var(--text-secondary);
      max-width: 600px;
      margin: 0 auto;
      position: relative;
      z-index: 2;
    }

    /* Filters Section */
    .filters-section {
      padding: 30px 0 20px;
      border-bottom: var(--border-glow);
      background: var(--bg-elevated);
      position: sticky;
      top: 80px;
      z-index: 50;
      backdrop-filter: blur(10px);
    }

    .filters-wrapper {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 20px;
    }

    .filter-group {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      align-items: center;
    }

    .filter-btn {
      background: transparent;
      border: var(--border-glow);
      color: var(--primary-purple-light);
      padding: 8px 20px;
      border-radius: 40px;
      cursor: pointer;
      transition: var(--transition-fast);
      font-size: 0.85rem;
      font-weight: 500;
      margin:5px;
    }

    .filter-btn:hover,
    .filter-btn.active {
      background: var(--gradient-primary);
      color: white;
      border-color: transparent;
      box-shadow: var(--shadow-glow);
    }

    .sort-select {
      background: var(--bg-card);
      backdrop-filter: blur(10px);
      border: var(--border-glow);
      color: var(--text-primary);
      padding: 8px 16px;
      border-radius: 40px;
      cursor: pointer;
      font-family: "Inter", sans-serif;
    }

    .search-input {
      background: var(--bg-card);
      backdrop-filter: blur(10px);
      border: var(--border-glow);
      color: var(--text-primary);
      padding: 12px 20px;
      border-radius: 40px;
      width: 460px;
      outline: none;
      font-family: "Inter", sans-serif;
    }

    .search-input:focus {
      border-color: var(--primary-purple);
      box-shadow: 0 0 0 3px var(--primary-purple-glow);
    }

    .search-input::placeholder {
      color: var(--text-muted);
    }

    /* Products Section */
    .products-section {
      padding: 60px 0 80px;
    }

    .products-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 32px;
    }

    /* Product Cards */
    .product-card {
      background: var(--bg-card);
      backdrop-filter: blur(12px);
      border-radius: 28px;
      overflow: hidden;
      border: var(--border-glow);
      transition: var(--transition-base);
      cursor: pointer;
      box-shadow: var(--shadow-sm);
    }

    .product-card:hover {
      transform: translateY(-12px);
      border-color: var(--primary-purple);
      box-shadow: var(--shadow-glow);
    }

    .product-image {
      height: 280px;
      overflow: hidden;
      position: relative;
    }

    .product-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.6s ease;
    }

    .product-card:hover .product-image img {
      transform: scale(1.08);
    }

    .product-badge {
      position: absolute;
      top: 16px;
      right: 16px;
      background: var(--gradient-primary);
      color: white;
      padding: 4px 12px;
      border-radius: 30px;
      font-size: 0.7rem;
      font-weight: 600;
    }

    .product-info {
      padding: 24px;
    }

    .product-category {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 2px;
      color: var(--text-gold);
      margin-bottom: 8px;
    }

    .product-card h3 {
      font-size: 1.4rem;
      font-weight: 600;
      margin-bottom: 10px;
      color: var(--text-primary);
    }

    .product-desc {
      font-size: 0.85rem;
      color: var(--text-secondary);
      margin-bottom: 16px;
      line-height: 1.5;
    }

    .product-price {
      font-size: 1.4rem;
      font-weight: 700;
      color: var(--primary-purple-light);
      margin-bottom: 16px;
    }

    .product-actions {
      display: flex;
      gap: 12px;
    }

    .btn-cart {
      flex: 1;
      background: var(--gradient-primary);
      color: white;
      border: none;
      padding: 12px 16px;
      border-radius: 40px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: var(--transition-base);
    }

    .btn-cart:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-glow);
      gap: 12px;
    }

    .btn-wishlist {
      background: transparent;
      border: var(--border-glow);
      color: var(--primary-purple-light);
      width: 48px;
      border-radius: 40px;
      cursor: pointer;
      transition: var(--transition-base);
    }

    .btn-wishlist:hover {
      background: rgba(139, 92, 246, 0.2);
      transform: scale(1.05);
      color: var(--secondary-rose);
    }

    /* Load More Button */
    .load-more {
      text-align: center;
      margin-top: 60px;
    }

    .btn-load {
      background: transparent;
      border: var(--border-glow);
      color: var(--primary-purple-light);
      padding: 14px 48px;
      border-radius: 60px;
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
      transition: var(--transition-base);
    }

    .btn-load:hover {
      background: rgba(139, 92, 246, 0.1);
      border-color: var(--primary-purple);
      transform: translateY(-2px);
      box-shadow: var(--shadow-glow);
    }

    /* Modals */
    .product-modal,
    .checkout-modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.9);
      backdrop-filter: blur(15px);
      z-index: 1000;
      opacity: 0;
      transition: opacity 0.3s ease;
      overflow-y: auto;
    }

    .product-modal.active,
    .checkout-modal.active {
      display: block;
      opacity: 1;
    }

    .modal-container {
      max-width: 1200px;
      margin: 40px auto;
      background: var(--bg-elevated);
      border-radius: 32px;
      position: relative;
      transform: scale(0.95);
      transition: transform 0.3s ease;
      border: var(--border-glow);
      box-shadow: var(--shadow-lg);
    }

    .product-modal.active .modal-container,
    .checkout-modal.active .modal-container {
      transform: scale(1);
    }

    .modal-close {
      position: absolute;
      top: 20px;
      right: 24px;
      width: 44px;
      height: 44px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: var(--transition-fast);
      z-index: 10;
      font-size: 1.2rem;
      color: var(--text-secondary);
    }

    .modal-close:hover {
      background: var(--secondary-rose);
      color: white;
      transform: rotate(90deg);
    }

    .modal-content {
      padding: 40px;
    }

    .modal-detail-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 50px;
    }

    .modal-main-image {
      border-radius: 24px;
      overflow: hidden;
      border: var(--border-glow);
    }

    .modal-main-image img {
      width: 100%;
      height: auto;
      display: block;
    }

    .modal-badge {
      display: inline-block;
      background: rgba(139, 92, 246, 0.2);
      color: var(--text-gold);
      padding: 4px 12px;
      border-radius: 30px;
      font-size: 0.7rem;
      margin-bottom: 16px;
    }

    .modal-title {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 12px;
      background: linear-gradient(135deg, var(--text-primary) 0%, var(--text-gold) 50%, var(--primary-purple-light) 100%);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    .modal-category {
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 2px;
      color: var(--text-muted);
      margin-bottom: 16px;
    }

    .modal-price {
      font-size: 1.8rem;
      font-weight: 700;
      color: var(--primary-purple-light);
      margin-bottom: 20px;
    }

    .modal-description {
      color: var(--text-secondary);
      margin-bottom: 24px;
      line-height: 1.6;
    }

    .modal-quantity {
      margin-bottom: 24px;
    }

    .modal-quantity label {
      color: var(--text-secondary);
      font-size: 0.85rem;
      margin-bottom: 8px;
      display: block;
    }

    .modal-quantity-selector {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .modal-qty-btn {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--bg-card);
      border: var(--border-glow);
      color: var(--primary-purple-light);
      font-size: 1.2rem;
      cursor: pointer;
      transition: var(--transition-fast);
    }

    .modal-qty-btn:hover {
      background: var(--gradient-primary);
      color: white;
    }

    .modal-quantity-input {
      width: 50px;
      text-align: center;
      background: transparent;
      border: none;
      color: var(--text-primary);
      font-size: 1.1rem;
      font-weight: 600;
    }

    .modal-actions {
      display: flex;
      gap: 12px;
    }

    .modal-btn-primary {
      flex: 1;
      background: var(--gradient-primary);
      color: white;
      border: none;
      padding: 14px 24px;
      border-radius: 60px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: var(--transition-base);
    }

    .modal-btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-glow);
      gap: 12px;
    }

    /* Checkout Modal */
    .checkout-container {
      max-width: 600px;
      margin: 40px auto;
    }

    .checkout-header {
      margin-bottom: 32px;
      text-align: center;
    }

    .checkout-header h2 {
      font-size: 1.8rem;
      margin-bottom: 8px;
      color: var(--text-primary);
    }

    .checkout-header p {
      color: var(--text-secondary);
    }

    .form-group {
      margin-bottom: 24px;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      color: var(--text-secondary);
      font-size: 0.85rem;
    }

    .form-group input,
    .form-group textarea {
      width: 100%;
      padding: 14px 16px;
      background: var(--bg-card);
      border: var(--border-glow);
      border-radius: 16px;
      color: var(--text-primary);
      font-family: "Inter", sans-serif;
      transition: var(--transition-fast);
    }

    .form-group input:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: var(--primary-purple);
      box-shadow: 0 0 0 3px var(--primary-purple-glow);
    }

    .row-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }

    .toggle-section {
      margin-bottom: 28px;
    }

    .toggle-label {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
      color: var(--text-primary);
      font-weight: 500;
    }

    .toggle-options {
      display: flex;
      gap: 16px;
      margin-top: 12px;
      flex-wrap: wrap;
    }

    .toggle-option {
      flex: 1;
      padding: 12px;
      text-align: center;
      background: var(--bg-card);
      border-radius: 16px;
      border: var(--border-glow);
      cursor: pointer;
      transition: var(--transition-fast);
      color: var(--text-secondary);
    }

    .toggle-option.active {
      background: var(--gradient-primary);
      color: white;
      border-color: transparent;
      box-shadow: var(--shadow-glow);
    }

    .order-summary {
      background: var(--bg-card);
      border-radius: 24px;
      padding: 20px;
      margin: 24px 0;
      border: var(--border-glow);
    }

    .order-summary h3 {
      margin-bottom: 16px;
      font-size: 1.2rem;
      color: var(--text-primary);
    }

    .summary-row {
      display: flex;
      justify-content: space-between;
      padding: 8px 0;
      color: var(--text-secondary);
    }

    .summary-total {
      border-top: var(--border-glow);
      margin-top: 8px;
      padding-top: 12px;
      font-weight: 700;
      font-size: 1.2rem;
      color: var(--primary-purple-light);
    }

    .checkout-btn {
      width: 100%;
      background: var(--gradient-primary);
      color: white;
      border: none;
      padding: 16px;
      border-radius: 40px;
      font-weight: 700;
      font-size: 1rem;
      cursor: pointer;
      transition: var(--transition-base);
    }

    .checkout-btn:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-glow);
    }

    /* Cart Sidebar */
    .cart-modal {
      display: none;
      position: fixed;
      top: 0;
      right: 0;
      width: 100%;
      max-width: 500px;
      height: 100%;
      background: var(--bg-elevated);
      z-index: 1001;
      transform: translateX(100%);
      transition: transform 0.3s ease;
      border-left: var(--border-glow);
    }

    .cart-modal.active {
      display: block;
      transform: translateX(0);
    }

    .cart-overlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.7);
      backdrop-filter: blur(5px);
      z-index: 1000;
    }

    .cart-overlay.active {
      display: block;
    }

    .cart-header {
      padding: 24px;
      border-bottom: var(--border-glow);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .cart-header h2 {
      font-size: 1.5rem;
      color: var(--text-primary);
    }

    .cart-close {
      width: 40px;
      height: 40px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: var(--transition-fast);
    }

    .cart-close:hover {
      background: var(--secondary-rose);
      color: white;
    }

    .cart-items {
      padding: 24px;
      max-height: calc(100vh - 280px);
      overflow-y: auto;
    }

    .cart-item {
      display: flex;
      gap: 16px;
      margin-bottom: 20px;
      padding-bottom: 20px;
      border-bottom: var(--border-glow);
    }

    .cart-item-image {
      width: 80px;
      height: 80px;
      border-radius: 16px;
      overflow: hidden;
      background: var(--bg-card);
    }

    .cart-item-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .cart-item-details {
      flex: 1;
    }

    .cart-item-title {
      font-weight: 600;
      margin-bottom: 4px;
      color: var(--text-primary);
    }

    .cart-item-price {
      color: var(--primary-purple-light);
      font-size: 0.9rem;
    }

    .cart-item-actions {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-top: 8px;
    }

    .cart-qty-btn {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      background: var(--bg-card);
      border: var(--border-glow);
      color: var(--primary-purple-light);
      cursor: pointer;
      transition: var(--transition-fast);
    }

    .cart-qty-btn:hover {
      background: var(--gradient-primary);
      color: white;
    }

    .cart-item-remove {
      color: var(--secondary-rose);
      cursor: pointer;
      font-size: 0.8rem;
      margin-left: 8px;
      transition: var(--transition-fast);
    }

    .cart-item-remove:hover {
      opacity: 0.7;
    }

    .cart-footer {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      padding: 24px;
      background: var(--bg-elevated);
      border-top: var(--border-glow);
    }

    .cart-total {
      display: flex;
      justify-content: space-between;
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: 16px;
      color: var(--text-primary);
    }

    .cart-checkout-btn {
      width: 100%;
      background: var(--gradient-primary);
      color: white;
      border: none;
      padding: 14px;
      border-radius: 40px;
      font-weight: 600;
      cursor: pointer;
      transition: var(--transition-base);
    }

    .cart-checkout-btn:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-glow);
    }

    .empty-cart {
      text-align: center;
      padding: 60px 24px;
      color: var(--text-secondary);
    }

    .empty-cart i {
      font-size: 3rem;
      margin-bottom: 16px;
      color: var(--text-muted);
    }

    /* Scrollbar */
    ::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    ::-webkit-scrollbar-track {
      background: var(--bg-elevated);
    }

    ::-webkit-scrollbar-thumb {
      background: var(--primary-purple);
      border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: var(--primary-purple-light);
    }

    /* Responsive */
    @media (max-width: 1024px) {
      .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 24px;
      }

      .page-hero h1 {
        font-size: 2.8rem;
      }
    }

    @media (max-width: 768px) {
      .container {
        padding: 0 24px;
      }

      .page-hero {
        padding: 120px 0 60px;
      }

      .page-hero h1 {
        font-size: 2rem;
      }

      .filters-section {
        top: 70px;
      }

      .filters-wrapper {
        flex-direction: column;
        align-items: stretch;
      }

      .filter-group {
        justify-content: center;
      }

      .search-input {
        width: 100%;
      }

      .products-grid {
        grid-template-columns: 1fr;
        gap: 20px;
      }

      .modal-detail-grid {
        grid-template-columns: 1fr;
        gap: 30px;
      }

      .modal-content {
        padding: 24px;
      }

      .modal-title {
        font-size: 1.5rem;
      }

      .row-2 {
        grid-template-columns: 1fr;
      }

      .cart-modal {
        max-width: 100%;
      }

      .header-inner {
        flex-direction: column;
        text-align: center;
      }

      .nav-links {
        justify-content: center;
        gap: 20px;
      }
    }

    @media (max-width: 480px) {
      .page-hero h1 {
        font-size: 1.8rem;
      }

      .product-card h3 {
        font-size: 1.2rem;
      }

      .product-price {
        font-size: 1.2rem;
      }

      .toggle-options {
        flex-direction: column;
      }

      .btn-cart {
        padding: 10px 12px;
        font-size: 0.8rem;
      }
    }

    /* Hamburger Menu Button (Hidden on Desktop) */
    .hamburger {
      display: none;
      flex-direction: column;
      cursor: pointer;
      gap: 5px;
      z-index: 1001;
    }

    .hamburger span {
      width: 25px;
      height: 2px;
      background: var(--text-primary);
      transition: var(--transition-fast);
      border-radius: 2px;
    }

    .hamburger.active span:nth-child(1) {
      transform: rotate(45deg) translate(5px, 5px);
    }

    .hamburger.active span:nth-child(2) {
      opacity: 0;
    }

    .hamburger.active span:nth-child(3) {
      transform: rotate(-45deg) translate(5px, -5px);
    }

    /* Mobile Menu Overlay */
    .mobile-menu-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.7);
      z-index: 998;
      display: none;
    }

    .mobile-menu-overlay.active {
      display: block;
    }

    /* Mobile Menu */
    .mobile-menu {
      position: fixed;
      top: 0;
      right: -100%;
      width: 70%;
      max-width: 300px;
      height: 100vh;
      background: var(--bg-elevated);
      backdrop-filter: blur(20px);
      z-index: 999;
      transition: right 0.3s ease;
      padding: 80px 30px 30px;
      box-shadow: -5px 0 30px rgba(0, 0, 0, 0.5);
    }

    .mobile-menu.active {
      right: 0;
    }

    .mobile-menu a {
      display: block;
      color: var(--text-secondary);
      text-decoration: none;
      padding: 15px 0;
      font-size: 1rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      border-bottom: 1px solid rgba(139, 92, 246, 0.2);
      transition: var(--transition-fast);
    }

    .mobile-menu a:hover {
      color: var(--primary-purple-light);
      padding-left: 10px;
    }

    .mobile-menu a i {
      margin-right: 10px;
      width: 25px;
    }

        /* Responsive Navbar */
    @media (max-width: 768px) {
      .nav-links {
        display: none;
      }
      
      .hamburger {
        display: flex;
      }
      
      .logo-area h1 {
        font-size: 1.4rem;
      }
      
      .logo-area p {
        font-size: 0.6rem;
        letter-spacing: 2px;
      }
      
      .site-header {
        padding: 15px 0;
      }
    }

    @media (max-width: 480px) {
      .logo-area h1 {
        font-size: 1.2rem;
      }
      
      .logo-area p {
        font-size: 0.5rem;
      }
      
      .mobile-menu {
        width: 80%;
      }
    }

    /* Responsive */
    @media (max-width: 1024px) {
      .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 24px;
      }

      .page-hero h1 {
        font-size: 2.8rem;
      }
    }

    @media (max-width: 768px) {
      .container {
        padding: 0 24px;
      }

      .page-hero {
        padding: 120px 0 60px;
      }

      .page-hero h1 {
        font-size: 2rem;
      }

      .filters-section {
        top: 70px;
      }

      .filters-wrapper {
        flex-direction: column;
        align-items: stretch;
      }

      .filter-group {
        justify-content: center;
        flex-wrap: wrap;
      }

      .search-input {
        width: 100%;
      }

      .products-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
      }

      .product-card {
        min-height: auto;
      }

      .product-image {
        height: 180px;
      }

      .product-info {
        padding: 16px;
      }

      .product-card h3 {
        font-size: 1rem;
        margin-bottom: 6px;
      }

      .product-desc {
        font-size: 0.7rem;
        display: -webkit-box;
        /* -webkit-line-clamp: 2; */
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin-bottom: 10px;
      }

      .product-price {
        font-size: 1.1rem;
        margin-bottom: 10px;
      }

      .btn-cart {
        padding: 8px 12px;
        font-size: 0.7rem;
      }

      .btn-wishlist {
        width: 38px;
      }

      .modal-detail-grid {
        grid-template-columns: 1fr;
        gap: 30px;
      }

      .modal-content {
        padding: 24px;
      }

      .modal-title {
        font-size: 1.5rem;
      }

      .row-2 {
        grid-template-columns: 1fr;
      }

      .cart-modal {
        max-width: 100%;
      }

      .header-inner {
        flex-direction: row;
        text-align: center;
      }

      .nav-links {
        justify-content: center;
        gap: 20px;
      }
    }

    @media (max-width: 576px) {
      .products-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
      }

      .product-image {
        height: 140px;
      }

      .product-info {
        padding: 12px;
      }

      .product-card h3 {
        font-size: 0.85rem;
      }

      .product-desc {
        display: none;
      }

      .product-price {
        font-size: 0.9rem;
      }

      .btn-cart {
        padding: 6px 8px;
        font-size: 0.65rem;
      }

      .btn-cart i {
        font-size: 0.7rem;
      }

      .btn-wishlist {
        width: 32px;
      }

      .filter-btn {
        padding: 6px 14px;
        font-size: 0.75rem;
      }
    }

    @media (max-width: 480px) {
      .page-hero h1 {
        font-size: 1.8rem;
      }

      .product-card h3 {
        font-size: 0.8rem;
      }

      .product-price {
        font-size: 0.85rem;
      }

      .toggle-options {
        flex-direction: column;
      }

      .btn-cart {
        padding: 5px 6px;
        font-size: 0.6rem;
      }
    }

        /* Responsive Add to Cart Button - Mobile Optimized */
    @media (max-width: 768px) {
      .product-actions {
        flex-direction: row;
        gap: 8px;
      }
      
      .btn-cart {
        padding: 10px 12px;
        font-size: 0.75rem;
        gap: 6px;
      }
      
      .btn-cart i {
        font-size: 0.7rem;
      }
      
      .btn-wishlist {
        width: 42px;
        font-size: 0.8rem;
      }
    }

    @media (max-width: 576px) {
      .product-actions {
        flex-direction: column;
        gap: 8px;
      }
      
      .btn-cart {
        width: 100%;
        padding: 10px 8px;
        font-size: 0.7rem;
        justify-content: center;
      }
      
      .btn-cart i {
        font-size: 0.65rem;
      }
      
      .btn-wishlist {
        width: 100%;
        padding: 8px;
        font-size: 0.7rem;
      }
      
      .btn-wishlist i {
        font-size: 0.7rem;
      }
    }

    @media (max-width: 480px) {
      .product-actions {
        flex-direction: column;
        gap: 6px;
      }
      
      .btn-cart {
        padding: 8px 6px;
        font-size: 0.65rem;
      }
      
      .btn-cart i {
        font-size: 0.6rem;
      }
      
      .btn-wishlist {
        padding: 6px;
        font-size: 0.65rem;
      }
    }

        /* Horizontal Scrollable Filter Buttons - Modern Mobile Design */
       /* ========== COLLAPSIBLE FILTER SECTION FOR MOBILE ========== */
    
    /* Mobile Filter Toggle Button */
    .filter-toggle-btn {
      display: none;
      background: var(--gradient-primary);
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 40px;
      font-weight: 600;
      font-size: 0.85rem;
      cursor: pointer;
      align-items: center;
      justify-content: center;
      gap: 8px;
      width: 100%;
    }
    
    .filter-toggle-btn i {
      transition: transform 0.3s ease;
    }
    
    .filter-toggle-btn.active i {
      transform: rotate(180deg);
    }
    
    /* Mobile Filter Content */
    .filter-content {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 20px;
      transition: all 0.3s ease;
    }
    
    @media (max-width: 768px) {
      .filter-toggle-btn {
        display: flex;
      }
      
      .filter-content {
        display: none;
        flex-direction: column;
        width: 100%;
        margin-top: 15px;
      }
      
      .filter-content.show {
        display: flex;
      }
      
      .filters-wrapper {
        flex-direction: column;
        gap: 0;
      }
      
      .filter-group {
        width: 100%;
        flex-direction: column;
        align-items: stretch;
      }
      
      .filter-buttons-wrapper {
        justify-content: flex-start;
        overflow-x: auto;
        flex-wrap: nowrap;
        padding-bottom: 5px;
      }
      
      .filter-btn {
        flex-shrink: 0;
      }
      
      .search-input {
        width: 100%;
        margin-top: 10px;
      }
      
      .sort-select {
        width: 100%;
        margin-top: 10px;
      }
    }

  </style>
</head>

<body>
    <header class="site-header">
    <div class="container header-inner">
      <div class="logo-area">
        <h1>Bazzar</h1>
        <p>AVANT-GARDE BAZAAR</p>
      </div>
      <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="product.php" class="active">Product</a>
        <a href="index.php#about-us">About us</a>
        <a href="index.php#contact-us">Contact us</a>
        <a class="cart-icon" id="cartIcon"><i class="fas fa-shopping-bag"></i><span class="cart-count" id="cartCount">0</span></a>
        <a href="viewpro.php"><i class="fas fa-user"></i></a>
      </div>
      <!-- Hamburger Menu Button -->
      <div class="hamburger" id="hamburger">
        <span></span>
        <span></span>
        <span></span>
      </div>
    </div>
  </header>

  <!-- Mobile Menu Overlay -->
  <div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>

  <!-- Mobile Menu -->
  <div class="mobile-menu" id="mobileMenu">
    <a href="index.php"><i class="fas fa-home"></i> Home</a>
    <a href="product.php"><i class="fas fa-box"></i> Product</a>
    <a href="index.php#about-us"><i class="fas fa-info-circle"></i> About Us</a>
    <a href="index.php#contact-us"><i class="fas fa-envelope"></i> Contact Us</a>
    <a href="#" id="mobileCartIcon"><i class="fas fa-shopping-bag"></i> Cart</a>
    <a href="viewpro.php"><i class="fas fa-user"></i> Account</a>
  </div>

  <main>
    <!-- <section class="page-hero">
      <div class="container">
        <h1>Product Collection</h1>
        <p>Discover rare handcrafted objects, steel sculptures, and contemporary masterpieces</p>
      </div>
    </section> -->
<section class="filters-section">
  <div class="container filters-wrapper">
    <button class="filter-toggle-btn" id="filterToggleBtn">
      <i class="fas fa-filter"></i> Filter & Sort <i class="fas fa-chevron-down"></i>
    </button>
    <div class="filter-content" id="filterContent">
      <div class="filter-group">
        <div class="filter-buttons-wrapper" id="filterButtons">
          <button class="filter-btn active" data-category="all">All</button>
          <?php if (!empty($categories)): ?>
            <?php foreach ($categories as $category): ?>
              <button class="filter-btn" data-category="<?php echo strtolower(htmlspecialchars($category['category_slug'])); ?>">
                <?php echo htmlspecialchars($category['category_name']); ?>
              </button>
            <?php endforeach; ?>
          <?php else: ?>
            <!-- Fallback message if no categories -->
            <button class="filter-btn disabled" disabled>No categories found</button>
          <?php endif; ?>
        </div>
        <input class="search-input" type="text" placeholder="Search products 🔍" id="searchInput">
      </div>
      <select class="sort-select" id="sortSelect">
        <option value="default">Sort by: Featured</option>
        <option value="price-low">Price: Low to High</option>
        <option value="price-high">Price: High to Low</option>
      </select>
    </div>
  </div>
</section>
    <section class="products-section" id="products-section">
      <div class="container">
        <div class="products-grid" id="productsGrid"></div>
        <div class="load-more" id="loadMoreBtn"><button class="btn-load" id="loadMoreButton">Load More <i class="fas fa-arrow-down"></i></button></div>
      </div>
    </section>
  </main>

  <?php include "footer.php"; ?>

  <!-- Product Modal -->
  <div class="product-modal" id="productModal">
    <div class="modal-container">
      <div class="modal-close" id="modalClose"><i class="fas fa-times"></i></div>
      <div class="modal-content" id="modalContent">
        <div style="text-align:center;padding:60px;"><i class="fas fa-spinner fa-pulse" style="font-size:2rem;color:#00A19B;"></i>
          <p>Loading...</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Shopping Cart Modal -->
  <div class="cart-overlay" id="cartOverlay"></div>
  <div class="cart-modal" id="cartModal">
    <div class="cart-header">
      <h2><i class="fas fa-shopping-bag"></i> Your Cart</h2>
      <div class="cart-close" id="cartClose"><i class="fas fa-times"></i></div>
    </div>
    <div class="cart-items" id="cartItems"></div>
    <div class="cart-footer" id="cartFooter">
      <div class="cart-total"><span>Total:</span><span id="cartTotal">$0 USD</span></div><button class="cart-checkout-btn" id="proceedCheckoutBtn">Proceed to Checkout <i class="fas fa-arrow-right"></i></button>
    </div>
  </div>

  <!-- CHECKOUT MODAL POPUP -->
  <div class="checkout-modal" id="checkoutModal">
    <div class="modal-container checkout-container">
      <div class="modal-close" id="checkoutClose"><i class="fas fa-times"></i></div>
      <div class="modal-content">
        <div class="checkout-header">
          <h2><i class="fas fa-credit-card"></i> Checkout</h2>
          <p>Complete your purchase</p>
        </div>
        <form id="checkoutForm" method="POST">
          <input type="hidden" name="cart_items" id="cartItemsInput">
          <input type="hidden" name="total_amount" id="totalAmountInput">
          <input type="hidden" name="payment_method" id="paymentMethodInput">
          <input type="hidden" name="delivery_type" id="deliveryTypeInput">
          <div class="form-group"><label>Full Name</label><input type="text" name="full_name" id="fullName" required></div>
          <div class="form-group"><label>Email</label><input type="email" name="email" id="email" required></div>
          <div class="row-2">
            <div class="form-group"><label>Phone</label><input type="tel" name="phone" id="phone"></div>
            <div class="form-group"><label>City</label><input type="text" name="city" id="city"></div>
          </div>
          <div class="form-group"><label>Address</label><textarea rows="2" name="address" id="address"></textarea></div>
          <div class="toggle-section">
            <div class="toggle-label"><span><i class="fas fa-credit-card"></i> Payment Method</span></div>
            <div id="paymentOptions">
              <div class="toggle-options">
                <div class="toggle-option active" data-payment="cod">💵 Cash on Delivery</div>
                <div class="toggle-option" data-payment="card">💳 Card</div>
              </div>
            </div>
          </div>
          <div class="toggle-section">
            <div class="toggle-label"><span><i class="fas fa-truck"></i> Delivery Type</span></div>
            <!-- <div id="deliveryOptions">
              <div class="toggle-options">
                <div class="toggle-option active" data-delivery="standard">📦 Standard (10-15 days)</div>
                <div class="toggle-option" data-delivery="express">⚡ Express (4-5 days)</div>
                <div class="toggle-option" data-delivery="pickup">🏪 Store Pickup</div>
              </div>
            </div> -->
          </div>
          <div class="order-summary">
            <h3>Order Summary</h3>
            <div id="checkoutSummary"></div>
            <div class="summary-row summary-total"><span>Total Amount</span><span id="checkoutTotalAmount">$0 USD</span></div>
          </div>
          <button type="submit" name="place_order" class="checkout-btn"><i class="fas fa-check-circle"></i> Place Order</button>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.13.0/gsap.min.js"></script>
  <script>
    const allProducts = <?php echo $js_products; ?>;
    const loggedUser = <?php echo $js_logged_user; ?>;
    let cart = [];
    let currentFilter = "all";
    let currentSearch = "";
    let currentSort = "default";
    const normalizeCategory = (value) => (value || "").toString().trim().toLowerCase();
    const categoryAliases = {
      bag: "fashion",
      bags: "fashion",
      fashion: "fashion",
      pen: "stationery",
      pens: "stationery",
      brush: "stationery",
      brushes: "stationery",
      color: "stationery",
      colors: "stationery",
      canvas: "art",
      eraser: "stationery"
    };
    const getUniqueCategories = () => {
      const seen = new Set();
      const ordered = [];
      allProducts.forEach((p) => {
        const normalized = normalizeCategory(p.category);
        if (!normalized || seen.has(normalized)) return;
        seen.add(normalized);
        ordered.push({
          value: normalized,
          label: p.category
        });
      });
      return ordered;
    };
    const availableCategories = getUniqueCategories();
    const availableCategoryValues = availableCategories.map((c) => c.value);

    function resolveCategory(requestedCategory) {
      const normalizedRequested = normalizeCategory(requestedCategory);
      if (!normalizedRequested || normalizedRequested === "all") return "all";
      if (availableCategoryValues.includes(normalizedRequested)) return normalizedRequested;

      const aliasTarget = normalizeCategory(categoryAliases[normalizedRequested]);
      if (aliasTarget && availableCategoryValues.includes(aliasTarget)) {
        return aliasTarget;
      }

      const partialMatch = availableCategoryValues.find(
        (value) =>
        value.includes(normalizedRequested) || normalizedRequested.includes(value)
      );
      return partialMatch || "all";
    }

    function renderCategoryButtons() {
      const filterGroup = document.getElementById("filterButtons");
      const searchInput = document.getElementById("searchInput");
      if (!filterGroup || !searchInput) return;

      filterGroup.innerHTML = "";
      const allButton = document.createElement("button");
      allButton.className = "filter-btn";
      allButton.dataset.category = "all";
      allButton.textContent = "All";
      filterGroup.appendChild(allButton);

      availableCategories.forEach((category) => {
        const button = document.createElement("button");
        button.className = "filter-btn";
        button.dataset.category = category.value;
        button.textContent = category.label;
        filterGroup.appendChild(button);
      });

      filterGroup.appendChild(searchInput);
      bindFilterButtonEvents();
    }

    function bindFilterButtonEvents() {
      document.querySelectorAll(".filter-btn").forEach((btn) => {
        btn.addEventListener("click", () => {
          document.querySelectorAll(".filter-btn").forEach((b) => b.classList.remove("active"));
          btn.classList.add("active");
          currentFilter = resolveCategory(btn.dataset.category);
          renderProducts();
        });
      });
    }

    function saveCart() {
      localStorage.setItem('maozaeCart', JSON.stringify(cart));
      updateCartCount();
      renderCart();
    }

    function loadCart() {
      const saved = localStorage.getItem('maozaeCart');
      if (saved) {
        cart = JSON.parse(saved);
      }
      updateCartCount();
      renderCart();
    }

    function updateCartCount() {
      const total = cart.reduce((sum, i) => sum + i.quantity, 0);
      document.getElementById("cartCount").innerText = total;
    }

    function addToCart(productId, qty = 1) {
      const p = allProducts.find(p => p.id === productId);
      if (!p) return;
      const existing = cart.find(i => i.id === productId);
      if (existing) existing.quantity += qty;
      else cart.push({
        ...p,
        quantity: qty
      });
      saveCart();
      showToast(`✓ ${qty} × ${p.name} added to cart`);
    }

    function removeFromCart(id) {
      cart = cart.filter(i => i.id !== id);
      saveCart();
    }

    function updateQuantity(id, newQty) {
      if (newQty <= 0) removeFromCart(id);
      else {
        const item = cart.find(i => i.id === id);
        if (item) item.quantity = newQty;
        saveCart();
      }
    }

    function renderCart() {
      const cartDiv = document.getElementById('cartItems');
      const footer = document.getElementById('cartFooter');
      if (!cartDiv) return;
      if (cart.length === 0) {
        cartDiv.innerHTML = `<div class="empty-cart"><i class="fas fa-shopping-bag" style="font-size:3rem;margin-bottom:16px;"></i><p>Your cart is empty</p></div>`;
        footer.style.display = 'none';
        return;
      }
      footer.style.display = 'block';
      cartDiv.innerHTML = cart.map(item => `<div class="cart-item"><div class="cart-item-image"><img src="${item.image}" alt="${item.name}"></div><div class="cart-item-details"><div class="cart-item-title">${item.name}</div><div class="cart-item-price">$${item.price.toLocaleString()} USD</div><div class="cart-item-actions"><button class="cart-qty-btn" onclick="updateQuantity(${item.id}, ${item.quantity - 1})">−</button><span class="cart-item-qty">${item.quantity}</span><button class="cart-qty-btn" onclick="updateQuantity(${item.id}, ${item.quantity + 1})">+</button><span class="cart-item-remove" onclick="removeFromCart(${item.id})"><i class="fas fa-trash-alt"></i> Remove</span></div></div></div>`).join('');
      const total = cart.reduce((s, i) => s + (i.price * i.quantity), 0);
      document.getElementById('cartTotal').innerHTML = `$${total.toLocaleString()} USD`;
    }

    function showToast(msg) {
      const t = document.createElement('div');
      t.innerText = msg;
      t.style.cssText = 'position:fixed;bottom:20px;right:20px;background:#00A19B;color:white;padding:12px 24px;border-radius:40px;z-index:1002;font-weight:600;';
      document.body.appendChild(t);
      gsap.to(t, {
        opacity: 1,
        y: 0,
        duration: 0.3
      });
      setTimeout(() => {
        gsap.to(t, {
          opacity: 0,
          y: -20,
          duration: 0.3,
          onComplete: () => t.remove()
        });
      }, 2000);
    }

    function getFilteredProducts() {
      let filtered = currentFilter === 'all' ?
        [...allProducts] :
        allProducts.filter(p => normalizeCategory(p.category) === normalizeCategory(currentFilter));
      if (currentSearch.trim()) {
        filtered = filtered.filter(p => p.name.toLowerCase().includes(currentSearch.toLowerCase()) || p.desc.toLowerCase().includes(currentSearch.toLowerCase()));
      }
      if (currentSort === 'price-low') filtered.sort((a, b) => a.price - b.price);
      else if (currentSort === 'price-high') filtered.sort((a, b) => b.price - a.price);
      return filtered;
    }

    function applyInitialCategoryFromUrl() {
      const params = new URLSearchParams(window.location.search);
      const requestedCategory = normalizeCategory(params.get('category'));
      if (!requestedCategory) return;
      currentFilter = resolveCategory(requestedCategory);
      document.querySelectorAll(".filter-btn").forEach((btn) => {
        btn.classList.toggle("active", normalizeCategory(btn.dataset.category) === currentFilter);
      });
    }

    function renderProducts() {
      const filtered = getFilteredProducts();
      const grid = document.getElementById('productsGrid');
      const loadMoreDiv = document.getElementById('loadMoreBtn');
      if (!grid) return;
      grid.innerHTML = '';
      if (filtered.length === 0) {
        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:60px;color:#6a6a6a;">No products found.</div>';
        if (loadMoreDiv) loadMoreDiv.style.display = 'none';
        return;
      }
      filtered.forEach(p => {
        const card = document.createElement('div');
        card.className = 'product-card';
        card.setAttribute('data-id', p.id);
        card.innerHTML = `<div class="product-image"><img src="${p.image}" alt="${p.name}" loading="lazy">${p.badge ? `<span class="product-badge">${p.badge}</span>` : ''}</div><div class="product-info"><div class="product-category">${p.category.toUpperCase()}</div><h3>${p.name}</h3><div class="product-desc">${p.desc}</div><div class="product-price">$${p.price.toLocaleString()} USD</div><div class="product-actions"><button class="btn-cart" data-id="${p.id}"><i class="fas fa-shopping-cart"></i> Add to Cart</button><button class="btn-wishlist" data-id="${p.id}"><i class="far fa-heart"></i></button></div></div>`;
        grid.appendChild(card);
      });
      if (loadMoreDiv) loadMoreDiv.style.display = 'none';
      gsap.from(".product-card", {
        opacity: 0,
        y: 40,
        duration: 0.5,
        stagger: 0.05,
        clearProps: "all"
      });
      document.querySelectorAll(".btn-cart").forEach(btn => {
        btn.addEventListener("click", (e) => {
          e.stopPropagation();
          addToCart(parseInt(btn.dataset.id), 1);
        });
      });
      document.querySelectorAll(".product-card").forEach(card => {
        card.addEventListener("click", (e) => {
          if (e.target.classList.contains("btn-cart") || e.target.classList.contains("btn-wishlist")) return;
          openProductModal(parseInt(card.dataset.id));
        });
      });
    }

    function openProductModal(id) {
      const p = allProducts.find(p => p.id === id);
      if (!p) return;
      const modalContent = document.getElementById('modalContent');
      modalContent.innerHTML = `<div class="modal-detail-grid"><div><div class="modal-main-image"><img src="${p.image.replace('600&h=400','800&h=600')}" alt="${p.name}"></div></div><div><span class="modal-badge">${p.badge || "Original"}</span><h2 class="modal-title">${p.name}</h2><div class="modal-category">${p.category.toUpperCase()}</div><div class="modal-price">$${p.price.toLocaleString()} USD</div><p class="modal-description">${p.fullDescription || p.desc}</p><div class="modal-quantity"><label>Quantity</label><div class="modal-quantity-selector"><button class="modal-qty-btn" id="mqm">−</button><input type="text" class="modal-quantity-input" id="mq" value="1" readonly><button class="modal-qty-btn" id="mqp">+</button></div></div><div class="modal-actions"><button class="modal-btn-primary" id="modalAddCart"><i class="fas fa-shopping-cart"></i> Add to Cart</button></div></div></div>`;
      let qty = 1;
      const qtyInp = document.getElementById('mq');
      document.getElementById('mqm').onclick = () => {
        if (qty > 1) {
          qty--;
          qtyInp.value = qty;
        }
      };
      document.getElementById('mqp').onclick = () => {
        qty++;
        qtyInp.value = qty;
      };
      document.getElementById('modalAddCart').onclick = () => {
        addToCart(p.id, qty);
        document.getElementById('productModal').classList.remove('active');
        document.body.style.overflow = '';
      };
      document.getElementById('productModal').classList.add('active');
      document.body.style.overflow = 'hidden';
      gsap.fromTo('.modal-container', {
        scale: 0.9,
        opacity: 0
      }, {
        scale: 1,
        opacity: 1,
        duration: 0.3
      });
    }

    let selectedPayment = 'cod';
    let selectedDelivery = 'standard';

    function openCheckoutModal() {
      if (cart.length === 0) {
        showToast('Your cart is empty!');
        return;
      }
      const modal = document.getElementById('checkoutModal');
      modal.classList.add('active');
      document.body.style.overflow = 'hidden';
      updateCheckoutSummary();
      if (loggedUser && loggedUser.name) {
        document.getElementById('fullName').value = loggedUser.name;
        document.getElementById('email').value = loggedUser.email;
        document.getElementById('phone').value = loggedUser.phone || '';
        const addrParts = (loggedUser.address || '').split(',');
        document.getElementById('address').value = addrParts[0] || '';
        document.getElementById('city').value = addrParts[1] ? addrParts[1].trim() : '';
      }
      gsap.fromTo('.checkout-modal .modal-container', {
        scale: 0.9,
        opacity: 0
      }, {
        scale: 1,
        opacity: 1,
        duration: 0.3
      });
    }

    function updateCheckoutSummary() {
      const summaryDiv = document.getElementById('checkoutSummary');
      const total = cart.reduce((s, i) => s + (i.price * i.quantity), 0);
      summaryDiv.innerHTML = cart.map(i => `<div class="summary-row"><span>${i.name} x${i.quantity}</span><span>$${(i.price * i.quantity).toLocaleString()} USD</span></div>`).join('');
      document.getElementById('checkoutTotalAmount').innerHTML = `$${total.toLocaleString()} USD`;
    }

    document.getElementById('proceedCheckoutBtn')?.addEventListener('click', openCheckoutModal);
    document.getElementById('checkoutClose')?.addEventListener('click', () => {
      document.getElementById('checkoutModal').classList.remove('active');
      document.body.style.overflow = '';
    });
    document.querySelectorAll('[data-payment]').forEach(opt => {
      opt.addEventListener('click', () => {
        document.querySelectorAll('[data-payment]').forEach(o => o.classList.remove('active'));
        opt.classList.add('active');
        selectedPayment = opt.dataset.payment;
      });
    });
    document.querySelectorAll('[data-delivery]').forEach(opt => {
      opt.addEventListener('click', () => {
        document.querySelectorAll('[data-delivery]').forEach(o => o.classList.remove('active'));
        opt.classList.add('active');
        selectedDelivery = opt.dataset.delivery;
      });
    });

    // FIXED: Complete working checkout form submission
    document.getElementById('checkoutForm')?.addEventListener('submit', function(e) {
      e.preventDefault();

      console.log('Form submitted, cart length:', cart.length);

      if (cart.length === 0) {
        showToast('Your cart is empty!');
        return;
      }

      const name = document.getElementById('fullName')?.value;
      const email = document.getElementById('email')?.value;

      if (!name || !email) {
        showToast('Please enter your name and email');
        return;
      }

      // Set hidden input values
      document.getElementById('cartItemsInput').value = JSON.stringify(cart);
      document.getElementById('totalAmountInput').value = cart.reduce((s, i) => s + (i.price * i.quantity), 0);
      document.getElementById('paymentMethodInput').value = selectedPayment;
      document.getElementById('deliveryTypeInput').value = selectedDelivery;

      console.log('Submitting order:', {
        cart: cart,
        total: cart.reduce((s, i) => s + (i.price * i.quantity), 0),
        payment: selectedPayment,
        delivery: selectedDelivery
      });

      // Submit the form
      this.submit();
    });

    document.getElementById('searchInput')?.addEventListener('input', (e) => {
      currentSearch = e.target.value;
      renderProducts();
    });
    document.getElementById("sortSelect")?.addEventListener("change", (e) => {
      currentSort = e.target.value;
      renderProducts();
    });

    const cartModal = document.getElementById('cartModal'),
      cartOverlay = document.getElementById('cartOverlay'),
      cartIcon = document.getElementById('cartIcon'),
      cartClose = document.getElementById('cartClose');
    cartIcon?.addEventListener('click', () => {
      cartModal.classList.add('active');
      cartOverlay.classList.add('active');
      document.body.style.overflow = 'hidden';
      renderCart();
    });

    function closeCart() {
      cartModal.classList.remove('active');
      cartOverlay.classList.remove('active');
      document.body.style.overflow = '';
    }
    cartClose?.addEventListener('click', closeCart);
    cartOverlay?.addEventListener('click', closeCart);
    document.getElementById('modalClose')?.addEventListener('click', () => {
      document.getElementById('productModal').classList.remove('active');
      document.body.style.overflow = '';
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        document.getElementById('productModal')?.classList.remove('active');
        closeCart();
        document.getElementById('checkoutModal')?.classList.remove('active');
        document.body.style.overflow = '';
      }
    });

    renderCategoryButtons();
    applyInitialCategoryFromUrl();
    loadCart();
    renderProducts();
    gsap.from(".page-hero h1", {
      opacity: 0,
      y: 30,
      duration: 0.8
    });
    gsap.from(".page-hero p", {
      opacity: 0,
      y: 20,
      duration: 0.8,
      delay: 0.2
    });


        // Hamburger Menu Functionality
    const hamburger = document.getElementById('hamburger');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
    const mobileCartIcon = document.getElementById('mobileCartIcon');

    function toggleMobileMenu() {
      hamburger.classList.toggle('active');
      mobileMenu.classList.toggle('active');
      mobileMenuOverlay.classList.toggle('active');
      document.body.style.overflow = mobileMenu.classList.contains('active') ? 'hidden' : '';
    }

    if (hamburger) {
      hamburger.addEventListener('click', toggleMobileMenu);
    }

    if (mobileMenuOverlay) {
      mobileMenuOverlay.addEventListener('click', toggleMobileMenu);
    }

    // Close menu when clicking a link
    document.querySelectorAll('.mobile-menu a').forEach(link => {
      link.addEventListener('click', () => {
        if (mobileMenu.classList.contains('active')) {
          toggleMobileMenu();
        }
      });
    });

    // Mobile cart icon - open cart
    if (mobileCartIcon) {
      mobileCartIcon.addEventListener('click', (e) => {
        e.preventDefault();
        if (mobileMenu.classList.contains('active')) {
          toggleMobileMenu();
        }
        // Open cart modal
        const cartModal = document.getElementById('cartModal');
        const cartOverlay = document.getElementById('cartOverlay');
        if (cartModal && cartOverlay) {
          cartModal.classList.add('active');
          cartOverlay.classList.add('active');
          document.body.style.overflow = 'hidden';
          renderCart();
        }
      });
    }

    // Close menu on window resize (if open and screen becomes desktop)
    window.addEventListener('resize', function() {
      if (window.innerWidth > 768 && mobileMenu && mobileMenu.classList.contains('active')) {
        toggleMobileMenu();
      }
    });

        // Mobile Filter Toggle
    const filterToggleBtn = document.getElementById('filterToggleBtn');
    const filterContent = document.getElementById('filterContent');
    
    if (filterToggleBtn && filterContent) {
      filterToggleBtn.addEventListener('click', () => {
        filterToggleBtn.classList.toggle('active');
        filterContent.classList.toggle('show');
      });
      
      // Close filter when window resizes to desktop
      window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
          filterContent.classList.remove('show');
          filterToggleBtn.classList.remove('active');
        }
      });
    }


  </script>
</body>

</html>