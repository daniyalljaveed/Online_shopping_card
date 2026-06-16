<?php
session_start();
include "connection.php";

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: index.php");
  exit();
}

// Fetch all categories from category table
$category_query = "SELECT * FROM categories ORDER BY category_name ASC";
$category_result = mysqli_query($con, $category_query);
$categories = [];
while ($row = mysqli_fetch_assoc($category_result)) {
    $categories[] = $row;
}

// Add new category
if (isset($_POST['add_category'])) {
    $category_name = mysqli_real_escape_string($con, $_POST['category_name']);
    $category_slug = strtolower(preg_replace('/[^a-zA-Z0-9-]/', '-', $category_name));
    
    $insert_cat = "INSERT INTO categories (category_name, category_slug) VALUES ('$category_name', '$category_slug')";
    if (mysqli_query($con, $insert_cat)) {
        echo "<script>alert('Category added successfully!'); window.location.href='admin.php';</script>";
    } else {
        echo "<script>alert('Error: " . mysqli_error($con) . "');</script>";
    }
}

// Save product with category_id
if (isset($_POST['save_product'])) {
    $productId = isset($_POST['productId']) ? (int)$_POST['productId'] : 0;
    $name = mysqli_real_escape_string($con, $_POST['productName']);
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $price = mysqli_real_escape_string($con, $_POST['productPrice']);
    $productDesc = mysqli_real_escape_string($con, $_POST['productDesc']);
    $imageName = '';
    
    // Get category name for the product_category field
    $cat_name_query = "SELECT category_name FROM categories WHERE id = $category_id";
    $cat_name_result = mysqli_query($con, $cat_name_query);
    $cat_name_row = mysqli_fetch_assoc($cat_name_result);
    $product_category = $cat_name_row ? $cat_name_row['category_name'] : '';
    
    // Handle image upload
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
                      product_category = '$product_category',
                      category_id = '$category_id',
                      product_price = '$price',
                      product_description = '$productDesc',
                      product_image = '$imageName' 
                      WHERE id = $productId";
        } else {
            $query = "UPDATE manage_product SET 
                      product_name = '$name',
                      product_category = '$product_category',
                      category_id = '$category_id',
                      product_price = '$price',
                      product_description = '$productDesc' 
                      WHERE id = $productId";
        }
        $action = 'updated';
    } else {
        $query = "INSERT INTO manage_product 
                  (product_name, product_category, category_id, product_price, product_image, product_description) 
                  VALUES ('$name', '$product_category', '$category_id', '$price', '$imageName', '$productDesc')";
        $action = 'added';
    }
    
    if (mysqli_query($con, $query)) {
        echo "<script>alert('✅ Product $action successfully!'); window.location.href='admin.php';</script>";
        exit();
    } else {
        $db_error = mysqli_error($con);
        echo "<script>alert('Database Error: " . addslashes($db_error) . "');</script>";
    }
}


function get_website_content_value($con, $section, $key, $default = '')
{
  $section = mysqli_real_escape_string($con, $section);
  $key = mysqli_real_escape_string($con, $key);
  $query = "SELECT content_value FROM website_content WHERE section = '$section' AND content_key = '$key' LIMIT 1";
  $result = mysqli_query($con, $query);
  if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    return $row['content_value'];
  }
  return $default;
}

function upsert_website_content($con, $section, $key, $value)
{
  $section = mysqli_real_escape_string($con, $section);
  $key = mysqli_real_escape_string($con, $key);
  $value = mysqli_real_escape_string($con, $value);
  $existsQuery = "SELECT id FROM website_content WHERE section = '$section' AND content_key = '$key' LIMIT 1";
  $existsResult = mysqli_query($con, $existsQuery);

  if ($existsResult && mysqli_num_rows($existsResult) > 0) {
    return mysqli_query($con, "UPDATE website_content SET content_value = '$value' WHERE section = '$section' AND content_key = '$key'");
  }
  return mysqli_query($con, "INSERT INTO website_content (section, content_key, content_value) VALUES ('$section', '$key', '$value')");
}

// Fetch products from database
$query = "SELECT * FROM manage_product ORDER BY id DESC";
$result = mysqli_query($con, $query);
$products = [];
while ($row = mysqli_fetch_assoc($result)) {
  $products[] = $row;
}

// Transform for JS
$js_products = array();
foreach ($products as $p) {
  $js_products[] = [
    'id' => (int) $p['id'],
    'name' => htmlspecialchars($p['product_name']),
    'category' => htmlspecialchars($p['product_category']),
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
  header("Location: admin.php");
  exit();
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_product'])) {
  $productId = isset($_POST['productId']) ? (int) $_POST['productId'] : 0;
  $name = mysqli_real_escape_string($con, $_POST['productName']);
  $category = mysqli_real_escape_string($con, $_POST['productCategory']);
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
      $query = "UPDATE manage_product SET product_name = '$name', product_category = '$category', product_price = '$price', product_description = '$productDesc', product_image = '$imageName' WHERE id = $productId";
    } else {
      $query = "UPDATE manage_product SET product_name = '$name', product_category = '$category', product_price = '$price', product_description = '$productDesc' WHERE id = $productId";
    }
    $action = 'updated';
  } else {
    if (empty($imageName)) {
      echo "<script>alert('Please select an image for new product.'); window.location.href='admin.php';</script>";
      exit();
    }
    $query = "INSERT INTO manage_product (product_name, product_category, product_price, product_image, product_description) VALUES ('$name', '$category', '$price', '$imageName', '$productDesc')";
    $action = 'added';
  }

  if (mysqli_query($con, $query)) {
    echo "<script>alert('✅ Product $action successfully!'); window.location.href='admin.php';</script>";
    exit();
  } else {
    $db_error = mysqli_error($con);
    echo "<script>alert('Database Error: " . addslashes($db_error) . "'); window.location.href='admin.php';</script>";
  }
}

// Employee management
if (isset($_POST['btn-confirm'])) {
  $emp_id = isset($_POST['emp_id']) ? (int) $_POST['emp_id'] : 0;
  $emp_full_name = mysqli_real_escape_string($con, $_POST['emp_full_name']);
  $emp_last_name = mysqli_real_escape_string($con, $_POST['emp_last_name']);
  $emp_email = mysqli_real_escape_string($con, $_POST['emp_email']);
  $emp_phone = mysqli_real_escape_string($con, $_POST['emp_phone']);
  $emp_address = mysqli_real_escape_string($con, $_POST['emp_address']);
  $emp_role = mysqli_real_escape_string($con, $_POST['emp_role']);
  $emp_password = mysqli_real_escape_string($con, $_POST['emp_password']);

  $emailCheckSql = "SELECT id FROM register WHERE email = '$emp_email'";
  if ($emp_id > 0) {
    $emailCheckSql .= " AND id != $emp_id";
  }
  $emailCheckResult = mysqli_query($con, $emailCheckSql);

  if ($emailCheckResult && mysqli_num_rows($emailCheckResult) > 0) {
    echo "<script>alert('This email address is already in use.'); window.location.href='admin.php';</script>";
    exit();
  }

  if ($emp_id > 0) {
    $updateFields = "first_name = '$emp_full_name', last_name = '$emp_last_name', email = '$emp_email', phone_no = '$emp_phone', address = '$emp_address', role = '$emp_role'";
    if (!empty($emp_password)) {
      $updateFields .= ", password = '$emp_password'";
    }
    $query = "UPDATE register SET $updateFields WHERE id = $emp_id";
    $successMessage = 'Employee updated successfully!';
  } else {
    if (empty($emp_password)) {
      echo "<script>alert('Please provide a password.'); window.location.href='admin.php';</script>";
      exit();
    }
    $query = "INSERT INTO `register`(`first_name`, `last_name`, `email`,`phone_no`,`address`,`role`, `password`) VALUES ('$emp_full_name','$emp_last_name','$emp_email','$emp_phone','$emp_address','$emp_role','$emp_password')";
    $successMessage = 'Employee added successfully!';
  }

  if (mysqli_query($con, $query)) {
    echo "<script>alert('$successMessage'); window.location.href='admin.php' </script>";
    exit();
  } else {
    $db_error = mysqli_error($con);
    echo "<script>alert('Database Error: " . addslashes($db_error) . "'); window.location.href='admin.php';</script>";
  }
}

$emp_query = "SELECT id, first_name, last_name, email, Phone_no, role, address FROM register WHERE role='employee'";
$emp_result = mysqli_query($con, $emp_query);
$employees = [];
while ($row = mysqli_fetch_assoc($emp_result)) {
  $employees[] = [
    'id' => (int) $row['id'],
    'name' => $row['first_name'] . ' ' . $row['last_name'],
    'email' => $row['email'],
    'phone' => $row['Phone_no'],
    'role' => $row['role'],
    'address' => $row['address'],
    'status' => 'active'
  ];
}

// Fetch customer orders
$fetch_orders_query = "SELECT * FROM customer_orders ORDER BY id DESC";
$order_resul = mysqli_query($con, $fetch_orders_query);
$orders = [];
while ($row = mysqli_fetch_assoc($order_resul)) {
  $orders[] = [
    'id' => (int) $row['id'],
    'customer_name' => $row['customer_name'],
    'customer_email' => $row['customer_email'],
    'customer_phone' => $row['customer_phone'],
    'customer_address' => $row['customer_address'],
    'order_items' => $row['items_json'],
    'total_price' => (float) $row['total_amount'],
    'status' => $row['order_status'],
    'date' => date('F j, Y', strtotime($row['order_date']))
  ];
}

// Delete employee
if (isset($_GET['deleteEmployee'])) {
  $empId = (int) $_GET['deleteEmployee'];
  $delete_query = "DELETE FROM register WHERE id = $empId AND role='employee'";
  if (mysqli_query($con, $delete_query)) {
    echo "<script> window.location.href='admin.php';</script>";
    exit();
  }
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'], $_POST['new_status'])) {
  $order_id = (int) $_POST['order_id'];
  $new_status = mysqli_real_escape_string($con, $_POST['new_status']);
  $update_query = "UPDATE customer_orders SET order_status = '$new_status' WHERE id = $order_id";
  if (mysqli_query($con, $update_query)) {
    echo json_encode(['success' => true]);
  } else {
    echo json_encode(['success' => false, 'error' => mysqli_error($con)]);
  }
  exit();
}

// Handle website content updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cta'])) {
  $cta_location = $_POST['cta_location'] ?? '';
  $cta_phone = $_POST['cta_phone'] ?? '';
  $cta_email = $_POST['cta_email'] ?? '';
  upsert_website_content($con, 'cta', 'location', $cta_location);
  upsert_website_content($con, 'cta', 'phone', $cta_phone);
  upsert_website_content($con, 'cta', 'email', $cta_email);
  echo "<script>alert('CTA section updated successfully!'); window.location.href='admin.php#website-cta';</script>";
  exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_about'])) {
  $about_title = $_POST['about_title'] ?? '';
  $about_description = $_POST['about_description'] ?? '';
  $feature1_title = $_POST['feature1_title'] ?? '';
  $feature1_desc = $_POST['feature1_desc'] ?? '';
  $feature2_title = $_POST['feature2_title'] ?? '';
  $feature2_desc = $_POST['feature2_desc'] ?? '';
  $feature3_title = $_POST['feature3_title'] ?? '';
  $feature3_desc = $_POST['feature3_desc'] ?? '';
  $feature4_title = $_POST['feature4_title'] ?? '';
  $feature4_desc = $_POST['feature4_desc'] ?? '';
  upsert_website_content($con, 'about', 'title', $about_title);
  upsert_website_content($con, 'about', 'description', $about_description);
  upsert_website_content($con, 'about', 'feature1_title', $feature1_title);
  upsert_website_content($con, 'about', 'feature1_desc', $feature1_desc);
  upsert_website_content($con, 'about', 'feature2_title', $feature2_title);
  upsert_website_content($con, 'about', 'feature2_desc', $feature2_desc);
  upsert_website_content($con, 'about', 'feature3_title', $feature3_title);
  upsert_website_content($con, 'about', 'feature3_desc', $feature3_desc);
  upsert_website_content($con, 'about', 'feature4_title', $feature4_title);
  upsert_website_content($con, 'about', 'feature4_desc', $feature4_desc);
  echo "<script>alert('About section updated successfully!'); window.location.href='admin.php#website-about';</script>";
  exit();
}

// HANDLE FEATURED SECTION UPDATE (UPLOADS TO uploads/featured/)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_featured'])) {
  $featured_title = $_POST['featured_title'] ?? '';
  $featured_subtitle = $_POST['featured_subtitle'] ?? '';
  upsert_website_content($con, 'featured', 'title', $featured_title);
  upsert_website_content($con, 'featured', 'subtitle', $featured_subtitle);

  // Create featured directory if not exists
  if (!is_dir('uploads/featured')) {
    mkdir('uploads/featured', 0777, true);
  }

  for ($i = 1; $i <= 8; $i++) {
    $title = $_POST["featured_title$i"] ?? '';
    $desc = $_POST["featured_desc$i"] ?? '';
    upsert_website_content($con, 'featured', "title$i", $title);
    upsert_website_content($con, 'featured', "desc$i", $desc);

    if (isset($_FILES["featured_image$i"]) && $_FILES["featured_image$i"]['error'] == 0 && $_FILES["featured_image$i"]['size'] > 0) {
      $tempName = $_FILES["featured_image$i"]['tmp_name'];
      $originalName = $_FILES["featured_image$i"]['name'];
      $imageExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
      $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

      if (in_array($imageExt, $allowedExt)) {
        $newImageName = time() . "_featured_$i." . $imageExt;
        $uploadPath = "uploads/featured/" . $newImageName;
        
        if (move_uploaded_file($tempName, $uploadPath)) {
          // Delete old image if exists
          $oldImage = get_website_content_value($con, 'featured', "image$i", '');
          if (!empty($oldImage) && file_exists("uploads/featured/" . $oldImage)) {
            unlink("uploads/featured/" . $oldImage);
          }
          upsert_website_content($con, 'featured', "image$i", $newImageName);
        }
      }
    }
  }

  echo "<script>alert('Featured section updated successfully!'); window.location.href='admin.php#website-featured';</script>";
  exit();
}

// HANDLE CATEGORY SECTION UPDATE (UPLOADS TO uploads/categories/)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_category'])) {
  $category_id = (int) $_POST['category_id'];
  $category_name = $_POST['category_name'] ?? '';
  
  if ($category_name !== '') {
    upsert_website_content($con, 'categories', "name$category_id", $category_name);
  }

  // Create categories directory if not exists
  if (!is_dir('uploads/categories')) {
    mkdir('uploads/categories', 0777, true);
  }

  if (isset($_FILES['category_image']) && $_FILES['category_image']['error'] == 0 && $_FILES['category_image']['size'] > 0) {
    $tempName = $_FILES['category_image']['tmp_name'];
    $originalName = $_FILES['category_image']['name'];
    $imageExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (in_array($imageExt, $allowedExt)) {
      $newImageName = time() . "_category_$category_id." . $imageExt;
      $uploadPath = "uploads/categories/" . $newImageName;
      
      if (move_uploaded_file($tempName, $uploadPath)) {
        // Delete old image if exists
        $oldImage = get_website_content_value($con, 'categories', "image$category_id", '');
        if (!empty($oldImage) && file_exists("uploads/categories/" . $oldImage)) {
          unlink("uploads/categories/" . $oldImage);
        }
        upsert_website_content($con, 'categories', "image$category_id", $newImageName);
      }
    }
  }
  
  echo "<script>alert('Category updated successfully!'); window.location.href='admin.php#website-categories';</script>";
  exit();
}

// Fetch all website content for display
$websiteData = [];
$sections = ['cta', 'about', 'featured', 'categories'];
foreach ($sections as $section) {
  $query = "SELECT content_key, content_value FROM website_content WHERE section = '$section'";
  $result = mysqli_query($con, $query);
  while ($row = mysqli_fetch_assoc($result)) {
    $websiteData[$section][$row['content_key']] = $row['content_value'];
  }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>MAOZAE | Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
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
  --bg-table: rgba(30, 20, 50, 0.5);
  --bg-modal: rgba(15, 10, 30, 0.95);

  /* Gradients */
  --gradient-hero: linear-gradient(135deg, #0B0520 0%, #1A0F2E 50%, #8B5CF6 100%);
  --gradient-card: linear-gradient(145deg, rgba(40, 25, 70, 0.9), rgba(30, 20, 50, 0.8));
  --gradient-gold: linear-gradient(135deg, #FBBF24, #F59E0B, #FBBF24);
  --gradient-primary: linear-gradient(135deg, #8B5CF6, #A78BFA, #8B5CF6);
  --gradient-aura: radial-gradient(circle at 30% 20%, rgba(139, 92, 246, 0.15), transparent 70%);
  --gradient-sidebar: linear-gradient(180deg, rgba(30, 20, 50, 0.95), rgba(20, 10, 40, 0.98));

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
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.dashboard-container {
  display: block;
}

/* Admin Header */
.admin-header {
  background: var(--bg-glass);
  backdrop-filter: blur(20px);
  padding: 20px 32px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px;
  border-bottom: var(--border-glow);
  position: sticky;
  top: 0;
  z-index: 100;
  box-shadow: var(--shadow-sm);
}

.admin-logo h2 {
  background: var(--gradient-primary);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  font-size: 1.8rem;
  font-weight: 700;
  animation: pulseGlow 3s ease-in-out infinite;
}

@keyframes pulseGlow {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.8; filter: drop-shadow(0 0 10px var(--primary-purple)); }
}

.admin-logo span {
  color: var(--text-gold);
  font-size: 0.7rem;
  letter-spacing: 2px;
}

.admin-user {
  display: flex;
  align-items: center;
  gap: 20px;
}

.role-tag {
  background: rgba(139, 92, 246, 0.2);
  padding: 8px 16px;
  border-radius: 40px;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--primary-purple-light);
  border: var(--border-glow);
}

/* Sidebar */
.admin-wrapper {
  display: flex;
  min-height: calc(100vh - 70px);
  align-items: flex-start;
}

.sidebar {
  width: 280px;
  background: var(--gradient-sidebar);
  backdrop-filter: blur(10px);
  border-right: var(--border-glow);
  padding: 24px 0;
  position: sticky;
  top: 70px;
  height: calc(100vh - 70px);
  overflow-y: auto;
}

.sidebar-item {
  padding: 14px 24px;
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  transition: var(--transition-base);
  color: var(--text-secondary);
  font-weight: 500;
  border-left: 3px solid transparent;
  font-size: 1rem;
  margin: 4px 0;
}

.sidebar-item a {
  color: inherit;
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 12px;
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

.sidebar-item i {
  width: 24px;
  font-size: 1.1rem;
}

/* Main Content */
.main-content {
  flex: 1;
  padding: 32px;
  overflow-x: auto;
}

.page-title {
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 28px;
  background: linear-gradient(135deg, var(--text-primary) 0%, var(--text-gold) 50%, var(--primary-purple-light) 100%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

/* Stats Cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 24px;
  margin-bottom: 40px;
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
  transition: var(--transition-base);
  box-shadow: var(--shadow-sm);
}

.stat-card:hover {
  border-color: var(--primary-purple);
  transform: translateY(-4px);
  box-shadow: var(--shadow-glow);
}

.stat-info h3 {
  font-size: 0.85rem;
  color: var(--text-muted);
  margin-bottom: 8px;
  letter-spacing: 1px;
}

.stat-number {
  font-size: 2rem;
  font-weight: 800;
  color: var(--primary-purple-light);
}

.stat-icon {
  font-size: 2.5rem;
  color: rgba(139, 92, 246, 0.3);
}

/* Tables */
.table-container {
  background: var(--bg-card);
  backdrop-filter: blur(12px);
  border-radius: 24px;
  overflow-x: auto;
  border: var(--border-glow);
  box-shadow: var(--shadow-sm);
  transition: var(--transition-base);
}

.table-container:hover {
  box-shadow: var(--shadow-md);
}

table {
  width: 100%;
  border-collapse: collapse;
}

th, td {
  padding: 16px;
  text-align: left;
  border-bottom: 1px solid rgba(139, 92, 246, 0.15);
}

th {
  background: rgba(139, 92, 246, 0.1);
  font-weight: 600;
  color: var(--primary-purple-light);
  letter-spacing: 1px;
}

tr:hover {
  background: rgba(139, 92, 246, 0.05);
}

/* Status Badges */
.status-badge {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 40px;
  font-size: 0.75rem;
  font-weight: 600;
}

.status-active { background: rgba(16, 185, 129, 0.2); color: #34D399; }
.status-inactive { background: rgba(239, 68, 68, 0.2); color: #F87171; }
.status-order-placed { background: rgba(245, 158, 11, 0.2); color: #FBBF24; }
.status-processing { background: rgba(59, 130, 246, 0.2); color: #60A5FA; }
.status-shipped { background: rgba(139, 92, 246, 0.2); color: #A78BFA; }
.status-delivered { background: rgba(16, 185, 129, 0.2); color: #34D399; }
.status-cancelled { background: rgba(239, 68, 68, 0.2); color: #F87171; }

/* Button Icons */
.btn-icon {
  background: none;
  border: none;
  cursor: pointer;
  padding: 6px 12px;
  border-radius: 8px;
  transition: var(--transition-fast);
  margin: 0 4px;
  font-size: 0.85rem;
  font-weight: 500;
}

.btn-edit { color: var(--primary-purple-light); }
.btn-edit:hover { background: rgba(139, 92, 246, 0.2); transform: scale(1.05); }

.btn-delete { color: #F87171; }
.btn-delete:hover { background: rgba(239, 68, 68, 0.2); transform: scale(1.05); }

.btn-update { color: #60A5FA; }
.btn-update:hover { background: rgba(59, 130, 246, 0.2); transform: scale(1.05); }


/* Add Category Button */
.add-category-btn {
    background: transparent;
    border: var(--border-glow);
    color: var(--primary-purple-light);
    padding: 6px 12px;
    border-radius: 40px;
    cursor: pointer;
    font-size: 0.75rem;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 5px;
}

.add-category-btn:hover {
    background: rgba(139, 92, 246, 0.1);
}

/* Category Select Styling */
select#productCategory {
    width: 100%;
    padding: 12px;
    background: #f5f0ea;
    border: 1px solid rgba(0, 0, 0, 0.1);
    border-radius: 12px;
    margin-bottom: 16px;
    color: #2c2c2c;
    font-family: "Inter", sans-serif;
}

select#productCategory:focus {
    outline: none;
    border-color: #00A19B;
}


/* Add Button */
.add-btn {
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

.add-btn:hover {
  transform: translateY(-2px);
  gap: 14px;
  box-shadow: var(--shadow-md);
}

/* Modals */
.modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.9);
  backdrop-filter: blur(15px);
  z-index: 1000;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.modal.active {
  display: flex;
  opacity: 1;
}

.modal-content {
  background: var(--bg-modal);
  backdrop-filter: blur(20px);
  border-radius: 28px;
  padding: 32px;
  max-width: 500px;
  width: 90%;
  border: var(--border-glow);
  box-shadow: var(--shadow-lg);
  transform: scale(0.95);
  transition: transform 0.3s ease;
}

.modal.active .modal-content {
  transform: scale(1);
}

.modal-content h3 {
  margin-bottom: 24px;
  color: var(--primary-purple-light);
  font-size: 1.5rem;
  font-weight: 600;
}

.modal-content input,
.modal-content select,
.modal-content textarea {
  width: 100%;
  padding: 12px 16px;
  background: rgba(15, 25, 35, 0.8);
  border: var(--border-glow);
  border-radius: 12px;
  margin-bottom: 16px;
  color: var(--text-primary);
  font-family: "Inter", sans-serif;
  transition: var(--transition-fast);
}

.modal-content input:focus,
.modal-content select:focus,
.modal-content textarea:focus {
  outline: none;
  border-color: var(--primary-purple);
  box-shadow: 0 0 0 3px var(--primary-purple-glow);
}

.modal-content label {
  color: var(--text-secondary);
  font-size: 0.85rem;
  margin-bottom: 8px;
  display: block;
}

.modal-buttons {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  margin-top: 20px;
}

.modal-buttons button {
  padding: 10px 24px;
  border-radius: 40px;
  border: none;
  cursor: pointer;
  font-weight: 600;
  transition: var(--transition-base);
}

.btn-confirm {
  background: var(--gradient-primary);
  color: white;
  box-shadow: var(--shadow-glow);
}

.btn-confirm:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.btn-cancel {
  background: rgba(139, 92, 246, 0.2);
  color: var(--text-secondary);
  border: var(--border-glow);
}

.btn-cancel:hover {
  background: rgba(139, 92, 246, 0.3);
}

/* Website Management Sections */
.website-sections {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 24px;
  margin-bottom: 32px;
}

.website-section-card {
  background: var(--bg-card);
  backdrop-filter: blur(12px);
  border-radius: 24px;
  padding: 32px 24px;
  text-align: center;
  border: var(--border-glow);
  transition: var(--transition-base);
  cursor: pointer;
  box-shadow: var(--shadow-sm);
}

.website-section-card:hover {
  border-color: var(--primary-purple);
  transform: translateY(-6px);
  box-shadow: var(--shadow-glow);
}

.website-section-card i {
  font-size: 3rem;
  color: var(--primary-purple-light);
  margin-bottom: 16px;
  transition: var(--transition-base);
}

.website-section-card:hover i {
  transform: scale(1.1);
}

.website-section-card h3 {
  font-size: 1.2rem;
  font-weight: 600;
  margin-bottom: 8px;
  color: var(--text-primary);
}

.website-section-card p {
  color: var(--text-muted);
  font-size: 0.85rem;
}

.website-content-area {
  background: var(--bg-card);
  backdrop-filter: blur(12px);
  border-radius: 24px;
  padding: 32px;
  border: var(--border-glow);
  box-shadow: var(--shadow-sm);
}

.website-subsection {
  display: none;
}

.website-subsection h2 {
  font-size: 1.6rem;
  font-weight: 600;
  margin-bottom: 8px;
  color: var(--text-primary);
}

.website-subsection > p {
  color: var(--text-muted);
  margin-bottom: 24px;
}

/* Categories & Featured Grids */
.categories-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 30px;
  margin-top: 20px;
}

.category-item, .featured-item {
  background: rgba(139, 92, 246, 0.08);
  padding: 20px;
  border-radius: 20px;
  text-align: center;
  border: var(--border-glow);
  transition: var(--transition-base);
}

.category-item:hover, .featured-item:hover {
  border-color: var(--primary-purple);
  transform: translateY(-3px);
}

.category-item h4, .featured-item h4 {
  color: var(--primary-purple-light);
  margin-bottom: 12px;
  font-size: 1rem;
}

.preview-img {
  width: 100%;
  height: 150px;
  object-fit: cover;
  border-radius: 12px;
  margin: 10px 0;
  background: var(--bg-elevated);
  border: var(--border-glow);
}

/* Form Elements within Website */
.website-content-area input,
.website-content-area textarea,
.website-content-area select {
  background: rgba(15, 25, 35, 0.8);
  border: var(--border-glow);
  color: var(--text-primary);
  padding: 12px;
  border-radius: 12px;
  width: 100%;
  font-family: "Inter", sans-serif;
  transition: var(--transition-fast);
}

.website-content-area input:focus,
.website-content-area textarea:focus,
.website-content-area select:focus {
  outline: none;
  border-color: var(--primary-purple);
  box-shadow: 0 0 0 3px var(--primary-purple-glow);
}

.website-content-area label {
  color: var(--text-secondary);
  font-size: 0.85rem;
  margin-bottom: 8px;
  display: block;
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
  .stats-grid {
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
  }
  .page-title {
    font-size: 1.6rem;
  }
}

@media (max-width: 768px) {
  .sidebar {
    width: 80px;
  }
  .sidebar-item span {
    display: none;
  }
  .sidebar-item i {
    margin: 0 auto;
  }
  .main-content {
    padding: 20px;
  }
  .stats-grid {
    grid-template-columns: 1fr;
  }
  .admin-header {
    padding: 12px 20px;
  }
  .admin-logo h2 {
    font-size: 1.4rem;
  }
  .page-title {
    font-size: 1.4rem;
  }
  th, td {
    padding: 12px;
    font-size: 0.85rem;
  }
  .categories-grid {
    grid-template-columns: 1fr;
  }
  .website-sections {
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  }
}

@media (max-width: 480px) {
  .main-content {
    padding: 16px;
  }
  .stat-number {
    font-size: 1.5rem;
  }
  .modal-content {
    padding: 24px;
  }
  .add-btn {
    width: 100%;
    justify-content: center;
  }
  .website-section-card {
    padding: 20px;
  }
}
  </style>
</head>

<body>
  <div id="dashboard" class="dashboard-container">
    <div class="admin-header">
      <div class="admin-logo">
        <h2>Bazzar<span>Admin Panel</span></h2>
      </div>
      <div class="admin-user">
        <span class="role-tag"><i class="fas fa-crown"></i> Administrator</span>
      </div>
    </div>
    <div class="admin-wrapper">
      <div class="sidebar">
        <div class="sidebar-item active" data-page="dashboard"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></div>
        <div class="sidebar-item" data-page="employees"><i class="fas fa-users"></i> <span>Manage Employees</span></div>
        <div class="sidebar-item" data-page="products"><i class="fas fa-box"></i> <span>Manage Products</span></div>
        <div class="sidebar-item" data-page="orders"><i class="fas fa-truck"></i> <span>Manage Orders</span></div>
        <div class="sidebar-item" data-page="website"><i class="fas fa-file"></i> <span>Manage Website</span></div>
        <div class="sidebar-item" style="margin-top:16rem;" data-page="logout"><a href="index.php"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a></div>
      </div>
      <div class="main-content" id="mainContent"></div>
    </div>
  </div>

  <!-- Employee Modal -->
  <div id="employeeModal" class="modal">
    <div class="modal-content">
      <form action="" method="POST">
        <h3 id="employeeModalTitle">Add Employee</h3>
        <input type="hidden" name="emp_id" id="employeeId">
        <input type="text" name="emp_full_name" id="employeeName" placeholder="Full Name">
        <input type="text" name="emp_last_name" id="employeeLastName" placeholder="Last Name">
        <input type="email" name="emp_email" id="employeeEmail" placeholder="Email Address">
        <input type="text" name="emp_phone" id="employeePhone" placeholder="Phone Number">
        <input type="text" name="emp_address" id="employeeAddress" placeholder="Address">
        <select name="emp_role" id="employeeRole">
          <option value="employee">Employee</option>
          <option value="admin">Admin</option>
        </select>
        <input type="password" name="emp_password" id="employeePassword" placeholder="Password">
        <div class="modal-buttons">
          <button type="button" class="btn-cancel" onclick="closeEmployeeModal()">Cancel</button>
          <button type="submit" name="btn-confirm" class="btn-confirm">Save</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Product Modal -->
<!-- Product Modal -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <h3 id="productModalTitle">Add Product</h3>
        <form id="productForm" method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="productId" id="productId">
            <input type="text" name="productName" id="productName" placeholder="Product Name" required>
            
            <!-- REPLACE THE CATEGORY INPUT WITH THIS SELECT DROPDOWN -->
            <select name="category_id" id="productCategory" required>
                <option value="">-- Select Category --</option>
                <?php 
                // Fetch categories for dropdown
                $cat_query = "SELECT * FROM categories ORDER BY category_name ASC";
                $cat_result = mysqli_query($con, $cat_query);
                while ($cat_row = mysqli_fetch_assoc($cat_result)) {
                    echo '<option value="' . $cat_row['id'] . '">' . htmlspecialchars($cat_row['category_name']) . '</option>';
                }
                ?>
            </select>
            <button type="button" class="add-category-btn" onclick="openCategoryModal()" style="margin-bottom: 10px;">
                <i class="fas fa-plus"></i> Add New Category
            </button>
            <!-- END OF CATEGORY SELECT -->
            
            <input type="number" step="0.01" name="productPrice" id="productPrice" placeholder="Price (USD)" required>
            <textarea name="productDesc" id="productDesc" rows="4" placeholder="Product Description"></textarea>
            <label style="font-size: 0.8rem;">Product Image:</label>
            <input type="file" name="productImage" id="productImage" accept="image/*">
            <small style="color: #a0907e;">Leave empty to keep current image (for edit)</small>
            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeProductModal()">Cancel</button>
                <button type="submit" name="save_product" class="btn-confirm">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Category Modal -->
<div id="categoryModal" class="modal">
    <div class="modal-content">
        <h3><i class="fas fa-tag"></i> Add New Category</h3>
        <form method="POST" action="">
            <div class="form-group">
                <label>Category Name</label>
                <input type="text" name="category_name" placeholder="Enter category name" required>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeCategoryModal()">Cancel</button>
                <button type="submit" name="add_category" class="btn-confirm">Add Category</button>
            </div>
        </form>
    </div>
</div>

  <!-- Order Status Modal -->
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
        <button class="btn-confirm" onclick="updateOrderStatus()">Update Status</button>
      </div>
    </div>
  </div>

  <script>
    let employees = <?php echo json_encode($employees); ?>;
    let products = <?php echo json_encode($js_products); ?>;
    let orders = <?php echo json_encode($orders); ?>;
    let currentPage = "dashboard";

    // Website data from PHP
    const websiteData = <?php echo json_encode($websiteData); ?>;

    document.querySelectorAll('.sidebar-item').forEach(item => {
      item.addEventListener('click', () => {
        const page = item.getAttribute('data-page');
        if (page === 'logout') return;
        loadPage(page);
        document.querySelectorAll('.sidebar-item').forEach(i => i.classList.remove('active'));
        item.classList.add('active');
      });
    });

    function loadPage(page) {
      currentPage = page;
      if (page === 'dashboard') renderDashboard();
      else if (page === 'employees') renderEmployeesPage();
      else if (page === 'products') renderProductsPage();
      else if (page === 'orders') renderOrdersPage();
      else if (page === 'website') renderWebsitePage();
    }

    function renderDashboard() {
      const totalEmployees = employees.length;
      const totalProducts = products.length;
      const totalOrders = orders.length;
      const pendingOrders = orders.filter(o => o.status === 'Order Placed' || o.status === 'processing').length;
      const totalRevenue = orders.filter(o => o.status === 'delivered').reduce((sum, o) => sum + o.total_price, 0);
      const html = `<h1 class="page-title">Dashboard</h1><div class="stats-grid">
        <div class="stat-card"><div class="stat-info"><h3>Total Employees</h3><div class="stat-number">${totalEmployees}</div></div><div class="stat-icon"><i class="fas fa-users"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>Total Products</h3><div class="stat-number">${totalProducts}</div></div><div class="stat-icon"><i class="fas fa-box"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>Total Orders</h3><div class="stat-number">${totalOrders}</div></div><div class="stat-icon"><i class="fas fa-shopping-cart"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>Pending Orders</h3><div class="stat-number">${pendingOrders}</div></div><div class="stat-icon"><i class="fas fa-clock"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>Revenue</h3><div class="stat-number">$${totalRevenue.toLocaleString()}</div></div><div class="stat-icon"><i class="fas fa-dollar-sign"></i></div></div>
      </div><div class="table-container"><table><thead><tr><th>Order ID</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead><tbody>
        ${orders.slice(0, 5).map(o => `<tr><td>${o.id}</td><td>${o.customer_name}</td><td>${o.date}</td><td>$${o.total_price}</td><td><span class="status-badge status-${o.status.toLowerCase().replace(/\s+/g, '-')}">${o.status.toUpperCase()}</span></td></tr>`).join('')}
      </tbody></table></div>`;
      document.getElementById('mainContent').innerHTML = html;
    }

    function renderEmployeesPage() {
      const html = `<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;"><h1 class="page-title">Manage Employees</h1><button class="add-btn" onclick="openAddEmployeeModal()"><i class="fas fa-user-plus"></i> Add Employee</button></div>
      <div class="table-container"><table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Address</th><th>Actions</th></tr></thead><tbody>
        ${employees.map(e => `<tr><td>${e.id}</td><td>${e.name}</td><td>${e.email}</td><td>${e.phone}</td><td><span class="role-tag">${e.role.toUpperCase()}</span></td><td>${e.address}</td><td><button class="btn-icon btn-edit" onclick="editEmployee(${e.id})"><i class="fas fa-edit"></i> Edit</button><button class="btn-icon btn-delete" onclick="deleteEmployee(${e.id})"><i class="fas fa-trash"></i> Delete</button></td></tr>`).join('')}
      </tbody></table></div>`;
      document.getElementById('mainContent').innerHTML = html;
    }

    function renderProductsPage() {
      const html = `<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;"><h1 class="page-title">Manage Products</h1><button class="add-btn" onclick="openAddProductModal()"><i class="fas fa-plus"></i> Add Product</button></div>
      <div class="table-container"><table><thead><tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Actions</th></tr></thead><tbody>
        ${products.map(p => `<tr><td>${p.id}</td><td><img src="${p.image}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 8px;" onerror="this.src='https://via.placeholder.com/40'"></td><td>${p.name}</td><td>${p.category}</td><td>$${p.price}</td><td><button class="btn-icon btn-edit" onclick="editProduct(${p.id})"><i class="fas fa-edit"></i> Edit</button><button class="btn-icon btn-delete" onclick="deleteProduct(${p.id})"><i class="fas fa-trash"></i> Delete</button></td></tr>`).join('')}
      </tbody></table></div>`;
      document.getElementById('mainContent').innerHTML = html;
    }

    function renderOrdersPage() {
      const html = `<h1 class="page-title">Manage Orders</h1><div class="table-container"><table><thead><tr><th>Order ID</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody>
        ${orders.map(o => { const items = JSON.parse(o.order_items); const itemsDisplay = items.map(i => `${i.name} (${i.quantity})`).join(', '); return `<tr><td>${o.id}</td><td>${o.customer_name}</td><td>${o.date}</td><td>${itemsDisplay}</td><td>$${o.total_price.toFixed(2)}</td><td><span class="status-badge status-${o.status.toLowerCase().replace(/\s+/g, '-')}">${o.status.toUpperCase()}</span></td><td><button class="btn-icon btn-update" onclick="openOrderModal('${o.id}')"><i class="fas fa-truck"></i> Update</button></td></tr>`; }).join('')}
      </tbody></table></div>`;
      document.getElementById('mainContent').innerHTML = html;
    }

    function renderWebsitePage() {
      const ctaData = websiteData.cta || {};
      const aboutData = websiteData.about || {};
      const featuredData = websiteData.featured || {};
      
      const html = `<div class="website-page"><h1 class="page-title">Manage Website</h1>
        <div class="website-sections">
          <div class="website-section-card" onclick="showWebsiteSection('categories')"><i class="fas fa-images"></i><h3>Categories</h3><p>Update category names and images</p></div>
          <div class="website-section-card" onclick="showWebsiteSection('cta')"><i class="fas fa-bullhorn"></i><h3>CTA Section</h3><p>Update call-to-action content</p></div>
          <div class="website-section-card" onclick="showWebsiteSection('about')"><i class="fas fa-info-circle"></i><h3>About Us</h3><p>Update about section details</p></div>
          <div class="website-section-card" onclick="showWebsiteSection('featured')"><i class="fas fa-star"></i><h3>Featured Products</h3><p>Manage featured products (uploads/featured/)</p></div>
        </div>
        <div id="websiteContent" class="website-content-area">
          <!-- Categories Section -->
          <div id="categoriesSection" class="website-subsection">
            <h2>Manage Categories</h2><p style="color:#6a6a6a;margin-bottom:20px;">Images stored in: uploads/categories/</p>
            <div class="categories-grid">
              ${[1,2,3,4,5,6].map(i => { const catName = (websiteData.categories && websiteData.categories[`name${i}`]) || ''; const catImage = (websiteData.categories && websiteData.categories[`image${i}`]) || ''; return `
                <div class="category-item"><h4>Category ${i}</h4>
                  <input type="text" id="category-name-${i}" value="${catName}" placeholder="Category Name" style="width:100%;padding:8px;margin:8px 0;border-radius:6px;border:1px solid #ddd;">
                  <img id="cat-preview-${i}" src="${catImage ? 'uploads/categories/' + catImage : ''}" class="preview-img" onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'">
                  <input type="file" id="category-file-${i}" accept="image/*" style="margin:8px 0;"><br>
                  <button class="btn-confirm" onclick="updateCategory(${i})">Update Category</button>
                </div>`; }).join('')}
            </div>
          </div>
          <!-- CTA Section -->
          <div id="ctaSection" class="website-subsection">
            <h2>Manage CTA Section</h2>
            <form method="POST" action="" onsubmit="return submitCTASection(this)">
              <input type="hidden" name="update_cta" value="1">
              <div style="margin-bottom:15px;"><label>Location</label><input type="text" name="cta_location" value="${ctaData.location || ''}" style="width:100%;padding:12px;border-radius:8px;border:1px solid #ddd;"></div>
              <div style="margin-bottom:15px;"><label>Phone</label><input type="text" name="cta_phone" value="${ctaData.phone || ''}" style="width:100%;padding:12px;border-radius:8px;border:1px solid #ddd;"></div>
              <div style="margin-bottom:15px;"><label>Email</label><input type="email" name="cta_email" value="${ctaData.email || ''}" style="width:100%;padding:12px;border-radius:8px;border:1px solid #ddd;"></div>
              <button type="submit" class="btn-confirm">Update CTA</button>
            </form>
          </div>
          <!-- About Section -->
          <div id="aboutSection" class="website-subsection">
            <h2>Manage About Us</h2>
            <form method="POST" action="" onsubmit="return submitAboutSection(this)">
              <input type="hidden" name="update_about" value="1">
              <div style="margin-bottom:15px;"><label>Title</label><input type="text" name="about_title" value="${aboutData.title || ''}" style="width:100%;padding:12px;border-radius:8px;"></div>
              <div style="margin-bottom:15px;"><label>Description</label><textarea name="about_description" rows="4" style="width:100%;padding:12px;border-radius:8px;">${aboutData.description || ''}</textarea></div>
              ${[1,2,3,4].map(i => `<div style="margin-bottom:15px;"><h4>Feature ${i}</h4><input type="text" name="feature${i}_title" placeholder="Title" value="${aboutData[`feature${i}_title`] || ''}" style="width:100%;padding:8px;margin-bottom:8px;border-radius:6px;"><textarea name="feature${i}_desc" placeholder="Description" rows="2" style="width:100%;padding:8px;border-radius:6px;">${aboutData[`feature${i}_desc`] || ''}</textarea></div>`).join('')}
              <button type="submit" class="btn-confirm">Update About</button>
            </form>
          </div>
          <!-- Featured Section -->
          <div id="featuredSection" class="website-subsection">
            <h2>Manage Featured Products</h2><p style="color:#6a6a6a;margin-bottom:20px;">Images stored in: uploads/featured/</p>
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="return submitFeaturedSection(this)">
              <input type="hidden" name="update_featured" value="1">
              <div style="margin-bottom:15px;"><label>Section Title</label><input type="text" name="featured_title" value="${featuredData.title || ''}" style="width:100%;padding:12px;border-radius:8px;"></div>
              <div style="margin-bottom:15px;"><label>Section Subtitle</label><input type="text" name="featured_subtitle" value="${featuredData.subtitle || ''}" style="width:100%;padding:12px;border-radius:8px;"></div>
              <div class="categories-grid">
                ${[1,2,3,4,5,6,7,8].map(i => { const img = (featuredData[`image${i}`] || ''); return `
                  <div class="featured-item"><h4>Product ${i}</h4>
                    <img id="featured-preview-${i}" src="${img ? 'uploads/featured/' + img : ''}" class="preview-img" onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'">
                    <input type="file" name="featured_image${i}" accept="image/*" style="margin:8px 0;" onchange="previewFeaturedImage(this, ${i})">
                    <input type="text" name="featured_title${i}" placeholder="Title" value="${featuredData[`title${i}`] || ''}" style="width:100%;padding:8px;margin:4px 0;border-radius:6px;">
                    <textarea name="featured_desc${i}" placeholder="Description" rows="2" style="width:100%;padding:8px;border-radius:6px;">${featuredData[`desc${i}`] || ''}</textarea>
                  </div>`; }).join('')}
              </div>
              <button type="submit" class="btn-confirm" style="margin-top:20px;">Update Featured Section</button>
            </form>
          </div>
        </div>
      </div>`;
      document.getElementById('mainContent').innerHTML = html;
    }

    function showWebsiteSection(section) {
      document.querySelectorAll('.website-subsection').forEach(el => el.style.display = 'none');
      document.getElementById(`${section}Section`).style.display = 'block';
    }

    function previewFeaturedImage(input, id) {
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => { document.getElementById(`featured-preview-${id}`).src = e.target.result; };
        reader.readAsDataURL(input.files[0]);
      }
    }

    function updateCategory(catId) {
      const nameInput = document.getElementById(`category-name-${catId}`);
      const fileInput = document.getElementById(`category-file-${catId}`);
      const formData = new FormData();
      formData.append('update_category', '1');
      formData.append('category_id', catId);
      if (nameInput) formData.append('category_name', nameInput.value);
      if (fileInput.files[0]) formData.append('category_image', fileInput.files[0]);
      
      fetch('admin.php', { method: 'POST', body: formData })
        .then(response => response.text())
        .then(() => { alert('Category updated!'); window.location.reload(); })
        .catch(error => alert('Error: ' + error));
    }

    function submitCTASection(form) {
      const formData = new FormData(form);
      fetch('admin.php', { method: 'POST', body: formData })
        .then(() => { alert('CTA updated!'); window.location.reload(); });
      return false;
    }

    function submitAboutSection(form) {
      const formData = new FormData(form);
      fetch('admin.php', { method: 'POST', body: formData })
        .then(() => { alert('About section updated!'); window.location.reload(); });
      return false;
    }

    function submitFeaturedSection(form) {
      const formData = new FormData(form);
      fetch('admin.php', { method: 'POST', body: formData })
        .then(() => { alert('Featured section updated!'); window.location.reload(); });
      return false;
    }

    // Employee functions
    function openAddEmployeeModal() {
      document.getElementById('employeeModalTitle').innerText = 'Add Employee';
      document.getElementById('employeeId').value = '';
      document.getElementById('employeeName').value = '';
      document.getElementById('employeeLastName').value = '';
      document.getElementById('employeeEmail').value = '';
      document.getElementById('employeePhone').value = '';
      document.getElementById('employeeAddress').value = '';
      document.getElementById('employeeRole').value = 'employee';
      document.getElementById('employeePassword').value = '';
      document.getElementById('employeeModal').classList.add('active');
    }

    function editEmployee(id) {
      const emp = employees.find(e => e.id === id);
      if (emp) {
        const nameParts = emp.name.split(' ');
        document.getElementById('employeeModalTitle').innerText = 'Edit Employee';
        document.getElementById('employeeId').value = emp.id;
        document.getElementById('employeeName').value = nameParts[0] || '';
        document.getElementById('employeeLastName').value = nameParts.slice(1).join(' ') || '';
        document.getElementById('employeeEmail').value = emp.email;
        document.getElementById('employeePhone').value = emp.phone;
        document.getElementById('employeeAddress').value = emp.address;
        document.getElementById('employeeRole').value = emp.role;
        document.getElementById('employeePassword').value = '';
        document.getElementById('employeeModal').classList.add('active');
      }
    }

    function deleteEmployee(id) {
      if (confirm('Delete this employee?')) window.location = 'admin.php?deleteEmployee=' + id;
    }

    function closeEmployeeModal() { document.getElementById('employeeModal').classList.remove('active'); }

    // Product functions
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
        document.getElementById('productCategory').value = product.category;
        document.getElementById('productPrice').value = product.price;
        document.getElementById('productDesc').value = product.desc;
        document.getElementById('productImage').required = false;
        document.getElementById('productModal').classList.add('active');
      }
    }

    function deleteProduct(id) {
      if (confirm('Delete this product?')) window.location = 'admin.php?delete_product=' + id;
    }

    function closeProductModal() { document.getElementById('productModal').classList.remove('active'); }

    // Order functions
    let currentOrderId = null;
    function openOrderModal(orderId) {
      currentOrderId = parseInt(orderId);
      const order = orders.find(o => o.id === currentOrderId);
      if (order) {
        document.getElementById('orderStatus').value = order.status;
        document.getElementById('orderModal').classList.add('active');
      }
    }

    function updateOrderStatus() {
      const newStatus = document.getElementById('orderStatus').value;
      const xhr = new XMLHttpRequest();
      xhr.open('POST', 'admin.php', true);
      xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
      xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
          if (xhr.status === 200) {
            try { JSON.parse(xhr.responseText); } catch(e) {}
            alert('Order status updated!');
            closeOrderModal();
            loadPage(currentPage);
          }
        }
      };
      xhr.send(`order_id=${currentOrderId}&new_status=${newStatus}`);
    }

    function closeOrderModal() { document.getElementById('orderModal').classList.remove('active'); }

    window.onclick = function(event) {
      if (event.target === document.getElementById('employeeModal')) closeEmployeeModal();
      if (event.target === document.getElementById('productModal')) closeProductModal();
      if (event.target === document.getElementById('orderModal')) closeOrderModal();
    }

    renderDashboard();


    // Category Modal Functions
function openCategoryModal() {
    document.getElementById('categoryModal').classList.add('active');
}

function closeCategoryModal() {
    document.getElementById('categoryModal').classList.remove('active');
}

// Update editProduct function to work with category dropdown
function editProduct(id) {
    const product = products.find(p => p.id === id);
    if (product) {
        document.getElementById('productModalTitle').innerText = 'Edit Product';
        document.getElementById('productId').value = product.id;
        document.getElementById('productName').value = product.name;
        
        // Set the category dropdown value
        // You need to also store category_id in your product data
        const categorySelect = document.getElementById('productCategory');
        if (categorySelect) {
            // Find option with matching category name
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

// Update close modals function
window.onclick = function(event) {
    if (event.target === document.getElementById('employeeModal')) closeEmployeeModal();
    if (event.target === document.getElementById('productModal')) closeProductModal();
    if (event.target === document.getElementById('orderModal')) closeOrderModal();
    if (event.target === document.getElementById('categoryModal')) closeCategoryModal();
}
  </script>
</body>

</html>