<?php
session_start();
include "connection.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'employee') {
  header("Location: index.php");
  exit();
}

// Get employee name from session
$employee_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Employee';

// ========== CHECK AND CREATE CATEGORIES TABLE IF NOT EXISTS ==========
$check_cat_table = "SHOW TABLES LIKE 'categories'";
$table_result = mysqli_query($con, $check_cat_table);
if(mysqli_num_rows($table_result) == 0) {
    // Create categories table if not exists
    $create_table = "CREATE TABLE IF NOT EXISTS `categories` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `category_name` varchar(100) NOT NULL,
        `category_slug` varchar(100) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `category_name` (`category_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    mysqli_query($con, $create_table);
    
    // Insert default categories
    $insert_cats = "INSERT IGNORE INTO `categories` (`category_name`, `category_slug`) VALUES
        ('Pens', 'pens'),
        ('Canvas', 'canvas'),
        ('Brushes', 'brushes'),
        ('Jewelry', 'jewelry'),
        ('Bags', 'bags'),
        ('Colors', 'colors')";
    mysqli_query($con, $insert_cats);
}

// Fetch categories for dropdown
$cat_query = "SELECT * FROM categories ORDER BY category_name ASC";
$cat_result = mysqli_query($con, $cat_query);
$categories_list = [];
while ($cat_row = mysqli_fetch_assoc($cat_result)) {
    $categories_list[] = $cat_row;
}

// Fetch products from database with category info
$query = "SELECT p.*, c.category_name as cat_name 
          FROM manage_product p 
          LEFT JOIN categories c ON p.category_id = c.id 
          ORDER BY p.id DESC";
$result = mysqli_query($con, $query);
$products = [];
while ($row = mysqli_fetch_assoc($result)) {
  $products[] = $row;
}

// Transform for JS
$js_products = array();
foreach ($products as $p) {
  // Get category name from either the joined cat_name or product_category
  $category_display = !empty($p['cat_name']) ? $p['cat_name'] : $p['product_category'];
  $js_products[] = [
    'id' => (int) $p['id'],
    'name' => htmlspecialchars($p['product_name']),
    'category' => htmlspecialchars($category_display),
    'category_id' => $p['category_id'] ? (int) $p['category_id'] : 0,
    'price' => (float) $p['product_price'],
    'desc' => htmlspecialchars($p['product_description']),
    'image' => 'uploads/' . $p['product_image']
  ];
}

// Handle delete product
if (isset($_GET['delete_product'])) {
  $id = (int) $_GET['delete_product'];
  $img_query = "SELECT product_image FROM manage_product WHERE id = $id";
  $img_result = mysqli_query($con, $img_query);
  if ($img_row = mysqli_fetch_assoc($img_result)) {
    if (file_exists("uploads/" . $img_row['product_image'])) {
      unlink("uploads/" . $img_row['product_image']);
    }
  }
  $query = "DELETE FROM manage_product WHERE id = $id";
  mysqli_query($con, $query);
  header("Location: employ.php");
  exit();
}

// Handle add/edit product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_product'])) {
  $productId = isset($_POST['productId']) ? (int) $_POST['productId'] : 0;
  $name = mysqli_real_escape_string($con, $_POST['productName']);
  
  // FIX: Use category_id from select dropdown
  $category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
  
  // Get category name from categories table
  $category_name = '';
  if ($category_id > 0) {
    $cat_name_query = "SELECT category_name FROM categories WHERE id = $category_id";
    $cat_name_result = mysqli_query($con, $cat_name_query);
    if ($cat_name_row = mysqli_fetch_assoc($cat_name_result)) {
      $category_name = $cat_name_row['category_name'];
    }
  }
  
  $price = mysqli_real_escape_string($con, $_POST['productPrice']);
  $productDesc = mysqli_real_escape_string($con, $_POST['productDesc']);
  $imageName = '';

  if (isset($_FILES['productImage']) && $_FILES['productImage']['error'] == 0 && $_FILES['productImage']['size'] > 0) {
    $tempName = $_FILES['productImage']['tmp_name'];
    $originalName = $_FILES['productImage']['name'];
    $imageExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (in_array($imageExt, $allowedExt)) {
      if ($_FILES['productImage']['size'] <= 5 * 1024 * 1024) {
        $newImageName = time() . '_' . rand(1000, 9999) . '.' . $imageExt;
        $uploadFolder = "uploads/" . $newImageName;
        if (!is_dir('uploads')) {
          mkdir('uploads', 0777, true);
        }
        if (move_uploaded_file($tempName, $uploadFolder)) {
          $imageName = $newImageName;
          if ($productId > 0) {
            $old_query = "SELECT product_image FROM manage_product WHERE id = $productId";
            $old_result = mysqli_query($con, $old_query);
            if ($old_row = mysqli_fetch_assoc($old_result)) {
              if (file_exists("uploads/" . $old_row['product_image'])) {
                unlink("uploads/" . $old_row['product_image']);
              }
            }
          }
        }
      }
    }
  }

  if ($productId > 0) {
    if (!empty($imageName)) {
      $query = "UPDATE manage_product SET 
                product_name = '$name', 
                product_category = '$category_name', 
                category_id = " . ($category_id > 0 ? $category_id : 'NULL') . ",
                product_price = '$price', 
                product_description = '$productDesc', 
                product_image = '$imageName' 
                WHERE id = $productId";
    } else {
      $query = "UPDATE manage_product SET 
                product_name = '$name', 
                product_category = '$category_name', 
                category_id = " . ($category_id > 0 ? $category_id : 'NULL') . ",
                product_price = '$price', 
                product_description = '$productDesc' 
                WHERE id = $productId";
    }
    $action = 'updated';
  } else {
    if (empty($imageName)) {
      echo "<script>alert('Please select an image for new product.'); window.location.href='employ.php';</script>";
      exit();
    }
    $query = "INSERT INTO manage_product 
              (product_name, product_category, category_id, product_price, product_image, product_description) 
              VALUES ('$name', '$category_name', " . ($category_id > 0 ? $category_id : 'NULL') . ", '$price', '$imageName', '$productDesc')";
    $action = 'added';
  }

  if (mysqli_query($con, $query)) {
    echo "<script>alert('✅ Product $action successfully!'); window.location.href='employ.php';</script>";
    exit();
  } else {
    $db_error = mysqli_error($con);
    echo "<script>alert('Database Error: " . addslashes($db_error) . "'); window.location.href='employ.php';</script>";
  }
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'], $_POST['new_status'])) {
  $order_id = mysqli_real_escape_string($con, $_POST['order_id']);
  $new_status = mysqli_real_escape_string($con, $_POST['new_status']);
  $update_query = "UPDATE customer_orders SET order_status = '$new_status' WHERE order_number = '$order_id'";
  if (mysqli_query($con, $update_query)) {
    echo json_encode(['success' => true]);
  } else {
    echo json_encode(['success' => false, 'error' => mysqli_error($con)]);
  }
  exit();
}

// Fetch orders from database
$orders_query = "SELECT * FROM customer_orders ORDER BY id DESC";
$orders_result = mysqli_query($con, $orders_query);
$orders = [];
while ($row = mysqli_fetch_assoc($orders_result)) {
  $items = json_decode($row['items_json'], true);
  $orders[] = [
    'id' => $row['order_number'],
    'customer' => $row['customer_name'],
    'date' => date('Y-m-d', strtotime($row['order_date'])),
    'total' => $row['total_amount'],
    'status' => $row['order_status'],
    'items' => $items ? array_map(function ($item) {
      return $item['name'];
    }, $items) : []
  ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>Bazzar | Employee Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    :root {
      --primary-dark: #0F0718;
      --primary-deep: #1A0F2E;
      --primary-purple: #8B5CF6;
      --primary-purple-light: #A78BFA;
      --primary-purple-glow: rgba(139, 92, 246, 0.3);
      --secondary-gold: #FBBF24;
      --secondary-amber: #F59E0B;
      --secondary-rose: #EC4899;
      --bg-primary: #0B0520;
      --bg-elevated: #150C2A;
      --bg-card: rgba(30, 20, 50, 0.7);
      --bg-glass: rgba(15, 10, 30, 0.85);
      --gradient-hero: linear-gradient(135deg, #0B0520 0%, #1A0F2E 50%, #8B5CF6 100%);
      --gradient-primary: linear-gradient(135deg, #8B5CF6, #A78BFA, #8B5CF6);
      --gradient-gold: linear-gradient(135deg, #FBBF24, #F59E0B, #FBBF24);
      --text-primary: #F3E8FF;
      --text-secondary: #D4C4E0;
      --text-muted: #9B8BA8;
      --text-gold: #FDE68A;
      --shadow-sm: 0 4px 20px rgba(0, 0, 0, 0.3);
      --shadow-md: 0 8px 30px rgba(139, 92, 246, 0.2);
      --shadow-glow: 0 0 30px rgba(139, 92, 246, 0.4);
      --border-glow: 1px solid rgba(139, 92, 246, 0.3);
      --border-gold: 1px solid rgba(251, 191, 36, 0.3);
      --transition-fast: 0.2s cubic-bezier(0.4, 0, 0.2, 1);
      --transition-base: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    body {
      background: var(--bg-primary);
      font-family: "Inter", sans-serif;
      color: var(--text-primary);
      line-height: 1.6;
      overflow-x: hidden;
      position: relative;
    }

    body::before {
      content: '';
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: radial-gradient(circle at 30% 20%, rgba(139, 92, 246, 0.08), transparent 70%);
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
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }

    .dashboard-container { display: block; }

    /* Header */
    .employee-header {
      background: var(--bg-glass);
      backdrop-filter: blur(20px);
      padding: 16px 32px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
      border-bottom: var(--border-glow);
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .logo h2 {
      background: var(--gradient-primary);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      font-size: 1.5rem;
      font-weight: 700;
    }

    .logo span { color: var(--text-gold); font-size: 0.7rem; }

    .user-info { display: flex; align-items: center; gap: 20px; }

    .role-badge {
      background: rgba(139, 92, 246, 0.2);
      padding: 6px 14px;
      border-radius: 40px;
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--primary-purple-light);
      border: var(--border-glow);
    }

    .employee-name { font-weight: 500; color: var(--text-primary); }

    /* Sidebar */
    .employee-wrapper {
      display: flex;
      min-height: calc(100vh - 70px);
      position: relative;
    }

    .sidebar {
      width: 280px;
      background: var(--bg-elevated);
      backdrop-filter: blur(10px);
      border-right: var(--border-glow);
      padding: 24px 0;
      position: fixed;
      top: 70px;
      left: 0;
      height: calc(100vh - 70px);
      overflow-y: auto;
      z-index: 99;
    }

    .sidebar-item {
      padding: 14px 24px;
      display: flex;
      align-items: center;
      gap: 12px;
      cursor: pointer;
      transition: all 0.2s;
      color: var(--text-secondary);
      font-weight: 500;
      border-left: 3px solid transparent;
    }
    
    .sidebar-item a {
      display: flex;
      align-items: center;
      gap: 12px;
      color: var(--text-secondary);
      text-decoration: none;
      width: 100%;
    }

    .sidebar-item:hover {
      background: rgba(139, 92, 246, 0.1);
      color: var(--primary-purple-light);
    }

    .sidebar-item.active {
      background: rgba(139, 92, 246, 0.15);
      color: var(--primary-purple-light);
      border-left-color: var(--primary-purple);
    }

    .sidebar-item i { width: 24px; }

    /* Main Content */
    .main-content {
      flex: 1;
      padding: 32px;
      overflow-x: auto;
      margin-left: 280px;
    }

    .page-title {
      font-size: 1.8rem;
      margin-bottom: 24px;
      background: linear-gradient(135deg, var(--text-primary) 0%, var(--text-gold) 50%, var(--primary-purple-light) 100%);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    /* Stats Cards */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 24px;
      margin-bottom: 32px;
    }

    .stat-card {
      background: var(--bg-card);
      backdrop-filter: blur(12px);
      border-radius: 24px;
      padding: 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border: var(--border-glow);
      transition: all 0.3s;
      box-shadow: var(--shadow-sm);
    }

    .stat-card:hover {
      border-color: var(--primary-purple);
      transform: translateY(-2px);
      box-shadow: var(--shadow-glow);
    }

    .stat-info h3 { font-size: 0.85rem; color: var(--text-muted); margin-bottom: 8px; }
    .stat-number { font-size: 2rem; font-weight: 800; color: var(--primary-purple-light); }
    .stat-icon { font-size: 2.5rem; color: rgba(139, 92, 246, 0.3); }

    /* Add Product Button */
    .add-product-btn {
      background: var(--gradient-primary);
      color: white;
      border: none;
      padding: 12px 28px;
      border-radius: 40px;
      font-weight: 600;
      cursor: pointer;
      margin-bottom: 24px;
      display: inline-flex;
      align-items: center;
      gap: 10px;
      transition: var(--transition-base);
      box-shadow: var(--shadow-glow);
    }

    .add-product-btn:hover {
      transform: translateY(-2px);
      gap: 14px;
      box-shadow: var(--shadow-md);
    }

    /* Tables */
    .table-container {
      background: var(--bg-card);
      backdrop-filter: blur(12px);
      border-radius: 24px;
      overflow-x: auto;
      border: var(--border-glow);
    }

    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 16px; text-align: left; border-bottom: 1px solid rgba(139, 92, 246, 0.15); }
    th { background: rgba(139, 92, 246, 0.1); font-weight: 600; color: var(--primary-purple-light); }

    .status-badge {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 40px;
      font-size: 0.75rem;
      font-weight: 600;
    }
    .status-pending { background: rgba(255, 152, 0, 0.2); color: #ff9800; }
    .status-processing { background: rgba(33, 150, 243, 0.2); color: #60a5fa; }
    .status-shipped { background: rgba(139, 92, 246, 0.2); color: #a78bfa; }
    .status-delivered { background: rgba(76, 175, 80, 0.2); color: #4ade80; }
    .status-cancelled { background: rgba(244, 67, 54, 0.2); color: #f87171; }

    .btn-icon {
      background: none;
      border: none;
      cursor: pointer;
      padding: 6px 10px;
      border-radius: 8px;
      transition: all 0.2s;
      font-size: 0.85rem;
    }
    .btn-update { color: #60a5fa; }
    .btn-update:hover { background: rgba(96, 165, 250, 0.2); }
    .btn-delete { color: #f87171; }
    .btn-delete:hover { background: rgba(248, 113, 113, 0.2); }

    /* Modal */
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.8);
      backdrop-filter: blur(15px);
      z-index: 1000;
      align-items: center;
      justify-content: center;
    }
    .modal.active { display: flex; }

    .modal-content {
      background: var(--bg-elevated);
      border-radius: 24px;
      padding: 32px;
      max-width: 500px;
      width: 90%;
      border: var(--border-glow);
      box-shadow: var(--shadow-glow);
    }

    .modal-content h3 { margin-bottom: 20px; color: var(--primary-purple-light); }

    .modal-content input,
    .modal-content select,
    .modal-content textarea {
      width: 100%;
      padding: 12px;
      background: var(--bg-card);
      border: var(--border-glow);
      border-radius: 12px;
      margin-bottom: 16px;
      color: var(--text-primary);
      font-family: "Inter", sans-serif;
    }

    .modal-content input:focus,
    .modal-content select:focus,
    .modal-content textarea:focus {
      outline: none;
      border-color: var(--primary-purple);
    }

    .modal-content label {
      display: block;
      margin-bottom: 8px;
      color: var(--text-secondary);
      font-size: 0.85rem;
    }

    .modal-buttons {
      display: flex;
      gap: 12px;
      justify-content: flex-end;
      margin-top: 20px;
    }
    .modal-buttons button {
      padding: 10px 20px;
      border-radius: 40px;
      border: none;
      cursor: pointer;
      font-weight: 600;
    }
    .btn-confirm { background: var(--gradient-primary); color: white; }
    .btn-cancel { background: rgba(139, 92, 246, 0.2); color: var(--text-secondary); border: var(--border-glow); }

    /* Profile Section */
    .profile-card {
      background: var(--bg-card);
      backdrop-filter: blur(12px);
      border-radius: 24px;
      padding: 32px;
      border: var(--border-glow);
      max-width: 600px;
    }

    .profile-avatar {
      width: 100px;
      height: 100px;
      background: var(--gradient-primary);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 24px;
      box-shadow: var(--shadow-glow);
    }
    .profile-avatar i { font-size: 3rem; color: white; }

    .profile-field { margin-bottom: 20px; }
    .profile-field label { display: block; color: var(--text-muted); font-size: 0.8rem; margin-bottom: 4px; }
    .profile-field p { font-size: 1rem; font-weight: 500; color: var(--text-primary); }

    /* Scrollbar */
    ::-webkit-scrollbar { width: 8px; height: 8px; }
    ::-webkit-scrollbar-track { background: var(--bg-elevated); }
    ::-webkit-scrollbar-thumb { background: var(--primary-purple); border-radius: 10px; }

    /* Responsive */
    @media (max-width: 768px) {
      .sidebar { width: 80px; top: 70px; }
      .sidebar-item span { display: none; }
      .sidebar-item i { margin: 0 auto; }
      .employee-header { padding: 12px 16px; }
      .main-content { padding: 16px; margin-left: 80px; }
      .stats-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 480px) {
      .sidebar { width: 70px; }
      .main-content { margin-left: 70px; }
    }
  </style>
</head>

<body>
  <div id="dashboard" class="dashboard-container">
    <div class="employee-header">
      <div class="logo">
        <h2>Bazzar <span>Employee Panel</span></h2>
      </div>
      <div class="user-info">
        <span class="role-badge"><i class="fas fa-user-tie"></i> Employee</span>
        <span class="employee-name"><?php echo htmlspecialchars($employee_name); ?></span>
      </div>
    </div>
    <div class="employee-wrapper">
      <div class="sidebar">
        <div class="sidebar-item active" data-page="dashboard"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></div>
        <div class="sidebar-item" data-page="products"><i class="fas fa-box"></i> <span>Manage Products</span></div>
        <div class="sidebar-item" data-page="orders"><i class="fas fa-truck"></i> <span>Manage Orders</span></div>
        <div class="sidebar-item" data-page="profile"><i class="fas fa-user-circle"></i> <span>My Profile</span></div>
        <div class="sidebar-item" data-page="logout"><a href="index.php"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a></div>
      </div>
      <div class="main-content" id="mainContent"></div>
    </div>
  </div>

  <!-- Order Update Modal -->
  <div id="orderModal" class="modal">
    <div class="modal-content">
      <h3>Update Order Status</h3>
      <input type="hidden" id="orderId">
      <select id="orderStatus">
        <option value="Order Placed">Order Placed</option>
        <option value="processing">Processing</option>
        <option value="shipped">Shipped</option>
        <option value="delivered">Delivered</option>
        <option value="cancelled">Cancelled</option>
      </select>
      <div class="modal-buttons">
        <button class="btn-cancel" onclick="closeOrderModal()">Cancel</button>
        <button class="btn-confirm" onclick="updateOrderStatus()">Update</button>
      </div>
    </div>
  </div>

  <!-- Product Modal -->
  <div id="productModal" class="modal">
    <div class="modal-content">
      <h3 id="productModalTitle">Add Product</h3>
      <form id="productForm" method="POST" action="" enctype="multipart/form-data">
        <input type="hidden" name="productId" id="productId">
        <input type="text" name="productName" id="productName" placeholder="Product Name" required>
        <select name="category_id" id="productCategory" required>
          <option value="">-- Select Category --</option>
          <?php 
          // Reset and fetch categories for dropdown
          $cat_query_fresh = "SELECT * FROM categories ORDER BY category_name ASC";
          $cat_result_fresh = mysqli_query($con, $cat_query_fresh);
          while ($cat_row = mysqli_fetch_assoc($cat_result_fresh)) {
              echo '<option value="' . $cat_row['id'] . '">' . htmlspecialchars($cat_row['category_name']) . '</option>';
          }
          ?>
        </select>
        <input type="number" step="0.01" name="productPrice" id="productPrice" placeholder="Price (USD)" required>
        <textarea name="productDesc" id="productDesc" rows="4" placeholder="Product Description"></textarea>
        <label>Product Image:</label>
        <input type="file" name="productImage" id="productImage" accept="image/*">
        <small style="color: #a0907e;">Leave empty to keep current image (for edit)</small>
        <div class="modal-buttons">
          <button type="button" class="btn-cancel" onclick="closeProductModal()">Cancel</button>
          <button type="submit" name="save_product" class="btn-confirm">Save Product</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // Data from PHP
    let products = <?php echo json_encode($js_products); ?>;
    let orders = <?php echo json_encode($orders); ?>;
    let currentPage = "dashboard";
    let currentEmployee = {
      name: "<?php echo htmlspecialchars($employee_name); ?>",
      email: "employee@maozae.com",
      phone: "+1 (555) 123-4567",
      role: "employee",
      joinDate: "January 15, 2024"
    };

    // Page Navigation
    document.querySelectorAll('.sidebar-item').forEach(item => {
      item.addEventListener('click', (e) => {
        const page = item.getAttribute('data-page');
        if (page === 'logout') {
          return; // Let the link handle navigation
        }
        if (page) {
          loadPage(page);
          document.querySelectorAll('.sidebar-item').forEach(i => i.classList.remove('active'));
          item.classList.add('active');
        }
      });
    });

    function loadPage(page) {
      currentPage = page;
      if (page === 'dashboard') {
        renderDashboard();
      } else if (page === 'orders') {
        renderOrdersPage();
      } else if (page === 'products') {
        renderProductsPage();
      } else if (page === 'profile') {
        renderProfilePage();
      }
    }

    function renderDashboard() {
      const totalProducts = products.length;
      const totalOrders = orders.length;
      const pendingOrders = orders.filter(o => o.status === 'Order Placed' || o.status === 'processing').length;
      const deliveredOrders = orders.filter(o => o.status === 'delivered').length;

      const html = `
        <h1 class="page-title">Welcome back, ${currentEmployee.name}!</h1>
        <div class="stats-grid">
          <div class="stat-card"><div class="stat-info"><h3>Total Products</h3><div class="stat-number">${totalProducts}</div></div><div class="stat-icon"><i class="fas fa-box"></i></div></div>
          <div class="stat-card"><div class="stat-info"><h3>Total Orders</h3><div class="stat-number">${totalOrders}</div></div><div class="stat-icon"><i class="fas fa-shopping-cart"></i></div></div>
          <div class="stat-card"><div class="stat-info"><h3>Pending Orders</h3><div class="stat-number">${pendingOrders}</div></div><div class="stat-icon"><i class="fas fa-clock"></i></div></div>
          <div class="stat-card"><div class="stat-info"><h3>Delivered Orders</h3><div class="stat-number">${deliveredOrders}</div></div><div class="stat-icon"><i class="fas fa-check-circle"></i></div></div>
        </div>
        <div class="table-container">
          <h3 style="padding: 16px; border-bottom: 1px solid rgba(139,92,246,0.15);"><i class="fas fa-truck"></i> Recent Orders</h3>
          <table>
            <thead><tr><th>Order ID</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
              ${orders.slice(0, 5).map(o => `<tr><td>${o.id}</td><td>${o.customer}</td><td>${o.date}</td><td>$${o.total}</td><td><span class="status-badge status-${o.status.toLowerCase().replace(/ /g, '-')}">${o.status.toUpperCase()}</span></td></tr>`).join('')}
            </tbody>
          </table>
        </div>
      `;
      document.getElementById('mainContent').innerHTML = html;
    }

    function renderOrdersPage() {
      const html = `
        <h1 class="page-title"><i class="fas fa-truck"></i> Manage Orders</h1>
        <div class="table-container">
          <table>
            <thead><tr><th>Order ID</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              ${orders.map(o => `<tr><td>${o.id}</td><td>${o.customer}</td><td>${o.date}</td><td>${o.items.slice(0, 2).join(', ')}${o.items.length > 2 ? '...' : ''}</td><td>$${o.total}</td><td><span class="status-badge status-${o.status.toLowerCase().replace(/ /g, '-')}">${o.status.toUpperCase()}</span></td><td><button class="btn-icon btn-update" onclick="openOrderModal('${o.id}')"><i class="fas fa-edit"></i> Update</button></td></tr>`).join('')}
            </tbody>
          </table>
        </div>
      `;
      document.getElementById('mainContent').innerHTML = html;
    }

    function renderProductsPage() {
      const html = `
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
          <h1 class="page-title"><i class="fas fa-box"></i> Manage Products</h1>
          <button class="add-product-btn" onclick="openAddProductModal()"><i class="fas fa-plus"></i> Add Product</button>
        </div>
        <div class="table-container">
          <table>
            <thead><tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Actions</th></tr></thead>
            <tbody>
              ${products.map(p => `<tr><td>${p.id}</td><td><img src="${p.image}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 8px;" onerror="this.src='https://via.placeholder.com/40'"></td><td>${p.name}</td><td>${p.category}</td><td>$${p.price}</td><td><button class="btn-icon btn-update" onclick="editProduct(${p.id})"><i class="fas fa-edit"></i> Edit</button> <button class="btn-icon btn-delete" onclick="deleteProduct(${p.id})"><i class="fas fa-trash"></i> Delete</button></td></tr>`).join('')}
            </tbody>
          </table>
        </div>
      `;
      document.getElementById('mainContent').innerHTML = html;
    }

    function renderProfilePage() {
      const html = `
        <h1 class="page-title"><i class="fas fa-user-circle"></i> My Profile</h1>
        <div class="profile-card">
          <div class="profile-avatar"><i class="fas fa-user"></i></div>
          <div class="profile-field"><label>Full Name</label><p>${currentEmployee.name}</p></div>
          <div class="profile-field"><label>Email Address</label><p>${currentEmployee.email}</p></div>
          <div class="profile-field"><label>Phone Number</label><p>${currentEmployee.phone}</p></div>
          <div class="profile-field"><label>Role</label><p><span class="role-badge">${currentEmployee.role.toUpperCase()}</span></p></div>
          <div class="profile-field"><label>Joined Date</label><p>${currentEmployee.joinDate}</p></div>
        </div>
      `;
      document.getElementById('mainContent').innerHTML = html;
    }

    // Product Management
    function openAddProductModal() {
      document.getElementById('productModalTitle').innerText = 'Add Product';
      document.getElementById('productId').value = '';
      document.getElementById('productName').value = '';
      document.getElementById('productCategory').value = '';
      document.getElementById('productPrice').value = '';
      document.getElementById('productDesc').value = '';
      document.getElementById('productImage').required = true;
      document.getElementById('productModal').classList.add('active');
    }

    function editProduct(id) {
      const product = products.find(p => p.id === id);
      if (product) {
        document.getElementById('productModalTitle').innerText = 'Edit Product';
        document.getElementById('productId').value = product.id;
        document.getElementById('productName').value = product.name;
        
        // Set the category dropdown value
        const categorySelect = document.getElementById('productCategory');
        if (categorySelect && product.category_id) {
          categorySelect.value = product.category_id;
        } else if (categorySelect && product.category) {
          // Fallback: match by category name
          for(let i = 0; i < categorySelect.options.length; i++) {
            if(categorySelect.options[i].text === product.category) {
              categorySelect.selectedIndex = i;
              break;
            }
          }
        }
        
        document.getElementById('productPrice').value = product.price;
        document.getElementById('productDesc').value = product.desc;
        document.getElementById('productImage').required = false;
        document.getElementById('productModal').classList.add('active');
      }
    }

    function deleteProduct(id) {
      if (confirm('Are you sure you want to delete this product?')) {
        window.location.href = 'employ.php?delete_product=' + id;
      }
    }

    function closeProductModal() {
      document.getElementById('productModal').classList.remove('active');
    }

    // Order Management
    let currentOrderId = null;

    function openOrderModal(orderId) {
      currentOrderId = orderId;
      const order = orders.find(o => o.id === orderId);
      if (order) {
        document.getElementById('orderStatus').value = order.status;
        document.getElementById('orderModal').classList.add('active');
      }
    }

    function updateOrderStatus() {
      const newStatus = document.getElementById('orderStatus').value;
      const xhr = new XMLHttpRequest();
      xhr.open('POST', 'employ.php', true);
      xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
      xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
          if (xhr.status === 200) {
            try {
              const result = JSON.parse(xhr.responseText);
              if (result.success) {
                alert('Order status updated successfully!');
              } else {
                alert('Error: ' + result.error);
              }
            } catch(e) {
              alert('Order status updated!');
            }
            closeOrderModal();
            loadPage(currentPage);
          } else {
            alert('Error updating order status');
          }
        }
      };
      xhr.send(`order_id=${currentOrderId}&new_status=${newStatus}`);
    }

    function closeOrderModal() {
      document.getElementById('orderModal').classList.remove('active');
    }

    // Close modals on outside click
    window.onclick = function(event) {
      const productModal = document.getElementById('productModal');
      const orderModal = document.getElementById('orderModal');
      if (event.target === productModal) closeProductModal();
      if (event.target === orderModal) closeOrderModal();
    }

    // Initial load
    renderDashboard();
  </script>
</body>

</html>