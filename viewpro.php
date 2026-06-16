<?php
session_start();
include "connection.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: index.php");
    exit();
}

// Backend DB fetch for profile data
$user_query = "SELECT first_name, last_name, email, phone_no, address FROM `register` WHERE id = {$_SESSION['user_id']}";
$user_result = mysqli_query($con, $user_query);
$user_data = mysqli_fetch_assoc($user_result);

$first_name_db = $user_data['first_name'];
$last_name_db = $user_data['last_name'];
$c_name = $first_name_db . ' ' . $last_name_db;
$c_email = $user_data['email'];
$phone_no = $user_data['phone_no'] ?? '';
$address = $user_data['address'] ?? '';

// Handle profile update
if (isset($_POST['Save_Changes'])) {
    $fullname = mysqli_real_escape_string($con, $_POST['fullname']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $phone_no_update = mysqli_real_escape_string($con, $_POST['phone_no']);
    
    // Split full name into first and last name
    $name_parts = explode(' ', $fullname, 2);
    $first_name = $name_parts[0];
    $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
    
    $update_query = "UPDATE `register` SET first_name = '$first_name', last_name = '$last_name', email = '$email', phone_no = '$phone_no_update' WHERE id = {$_SESSION['user_id']}";
    
    if (mysqli_query($con, $update_query)) {
        echo "<script>alert('Profile updated successfully!'); window.location.href='viewpro.php';</script>";
        exit();
    } else {
        echo "<script>alert('Update failed: " . mysqli_error($con) . "');</script>";
    }
}

// Handle address update
if (isset($_POST['update_address'])) {
    $address_update = mysqli_real_escape_string($con, $_POST['address']);
    $city = mysqli_real_escape_string($con, $_POST['city']);
    $state = mysqli_real_escape_string($con, $_POST['state']);
    $postal_code = mysqli_real_escape_string($con, $_POST['postal_code']);
    $country = mysqli_real_escape_string($con, $_POST['country']);
    
    $full_address = "$address_update, $city, $state $postal_code, $country";
    
    $update_addr_query = "UPDATE `register` SET address = '$full_address' WHERE id = {$_SESSION['user_id']}";
    
    if (mysqli_query($con, $update_addr_query)) {
        echo "<script>alert('Address updated successfully!'); window.location.href='viewpro.php';</script>";
        exit();
    } else {
        echo "<script>alert('Address update failed: " . mysqli_error($con) . "');</script>";
    }
}

// ==============================================
// FETCH ORDERS FOR THIS CUSTOMER FROM DATABASE
// ==============================================
// Fetch orders from new customer_orders table
$orders_query = "SELECT * FROM customer_orders WHERE user_id = {$_SESSION['user_id']} ORDER BY id DESC";
$orders_result = mysqli_query($con, $orders_query);
$customer_orders = [];

while ($row = mysqli_fetch_assoc($orders_result)) {
    // Decode items from JSON
    $items = json_decode($row['items_json'], true);
    
    $customer_orders[] = [
        'id' => $row['order_number'],
        'date' => date('F j, Y', strtotime($row['order_date'])),
        'total' => $row['total_amount'],
        'status' => strtolower($row['order_status']),
        'payment' => $row['payment_method'],
        'delivery' => $row['delivery_type'],
        'items' => $items,
        'tracking' => [
            'currentStep' => getStatusStep($row['order_status']),
            'steps' => ['Order Placed', 'Processing', 'Shipped', 'Delivered']
        ]
    ];
}

function getStatusStep($status) {
    switch(strtolower($status)) {
        case 'order placed': return 0;
        case 'processing': return 1;
        case 'shipped': return 2;
        case 'out for delivery': return 3;
        case 'delivered': return 4;
        default: return 0;
    }
}

// Convert to JSON for JavaScript
$orders_json = json_encode($customer_orders);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>MAOZAE | My Account — Orders & Status</title>
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet" />
  <!-- Font Awesome 6 -->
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
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

h1, h2, h3, h4, .logo, .nav-links a, .section-title, .order-card h3, .btn, .tab-btn {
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

/* Header */
.site-header {
  padding: 20px 0;
  position: sticky;
  top: 0;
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
  0%, 100% { opacity: 1; }
  50% { opacity: 0.8; filter: drop-shadow(0 0 10px var(--primary-purple)); }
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
  0%, 100% { transform: translate(0, 0) scale(1); }
  50% { transform: translate(-30px, -30px) scale(1.05); }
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

/* Account Section */
.account-section {
  padding: 60px 0 100px;
}

.account-grid {
  display: grid;
  grid-template-columns: 320px 1fr;
  gap: 40px;
}

/* Sidebar */
.account-sidebar {
  background: var(--bg-card);
  backdrop-filter: blur(12px);
  border-radius: 28px;
  border: var(--border-glow);
  overflow: hidden;
  height: fit-content;
  box-shadow: var(--shadow-sm);
  transition: var(--transition-base);
}

.account-sidebar:hover {
  box-shadow: var(--shadow-md);
}

.profile-header {
  padding: 32px;
  text-align: center;
  border-bottom: var(--border-glow);
  background: rgba(139, 92, 246, 0.05);
}

.avatar {
  width: 90px;
  height: 90px;
  background: var(--gradient-primary);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 16px;
  box-shadow: var(--shadow-glow);
  animation: avatarPulse 3s ease-in-out infinite;
}

@keyframes avatarPulse {
  0%, 100% { box-shadow: var(--shadow-glow); }
  50% { box-shadow: 0 0 30px rgba(139, 92, 246, 0.6); }
}

.avatar i {
  font-size: 2.5rem;
  color: white;
}

.profile-header h3 {
  font-size: 1.2rem;
  font-weight: 600;
  margin-bottom: 4px;
  color: var(--text-primary);
}

.profile-header p {
  color: var(--text-muted);
  font-size: 0.85rem;
}

.sidebar-menu {
  padding: 16px 0;
}

.sidebar-item {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 24px;
  cursor: pointer;
  transition: var(--transition-base);
  color: var(--text-secondary);
  font-weight: 500;
}

.sidebar-item:hover {
  background: rgba(139, 92, 246, 0.1);
  color: var(--primary-purple-light);
}

.sidebar-item.active {
  background: rgba(139, 92, 246, 0.15);
  color: var(--primary-purple-light);
  border-left: 3px solid var(--primary-purple);
}

.sidebar-item i {
  width: 24px;
  font-size: 1.1rem;
}

/* Main Content */
.account-main {
  background: var(--bg-card);
  backdrop-filter: blur(12px);
  border-radius: 28px;
  border: var(--border-glow);
  padding: 32px;
  box-shadow: var(--shadow-sm);
  transition: var(--transition-base);
}

.account-main:hover {
  box-shadow: var(--shadow-md);
}

.section-title {
  font-size: 1.6rem;
  font-weight: 700;
  margin-bottom: 28px;
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--text-primary);
  border-bottom: var(--border-glow);
  padding-bottom: 16px;
}

.section-title i {
  color: var(--primary-purple-light);
  font-size: 1.4rem;
}

/* Orders List */
.orders-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.order-card {
  background: rgba(255, 255, 255, 0.05);
  border-radius: 20px;
  border: var(--border-glow);
  overflow: hidden;
  transition: var(--transition-base);
}

.order-card:hover {
  border-color: var(--primary-purple);
  transform: translateY(-3px);
  box-shadow: var(--shadow-glow);
}

.order-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  background: rgba(139, 92, 246, 0.08);
  flex-wrap: wrap;
  gap: 12px;
  cursor: pointer;
  transition: var(--transition-fast);
}

.order-header:hover {
  background: rgba(139, 92, 246, 0.12);
}

.order-info {
  display: flex;
  gap: 32px;
  flex-wrap: wrap;
}

.order-info-item {
  display: flex;
  flex-direction: column;
}

.order-info-label {
  font-size: 0.7rem;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 1px;
}

.order-info-value {
  font-weight: 600;
  font-size: 0.95rem;
  margin-top: 4px;
  color: var(--text-primary);
}

.order-status {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border-radius: 40px;
  font-size: 0.75rem;
  font-weight: 600;
}

.status-delivered { background: rgba(16, 185, 129, 0.2); color: #34D399; }
.status-shipped { background: rgba(59, 130, 246, 0.2); color: #60A5FA; }
.status-processing { background: rgba(245, 158, 11, 0.2); color: #FBBF24; }
.status-pending { background: rgba(139, 92, 246, 0.2); color: #A78BFA; }
.status-cancelled { background: rgba(239, 68, 68, 0.2); color: #F87171; }
.status-out { background: rgba(249, 115, 22, 0.2); color: #FB923C; }

.order-toggle {
  color: var(--primary-purple-light);
  transition: transform 0.2s;
}

.order-details {
  display: none;
  padding: 24px;
  border-top: var(--border-glow);
  background: rgba(0, 0, 0, 0.2);
}

.order-details.active {
  display: block;
  animation: slideDown 0.4s ease;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.details-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 24px;
}

.details-section h4 {
  font-size: 0.9rem;
  font-weight: 600;
  margin-bottom: 12px;
  color: var(--primary-purple-light);
}

.items-list {
  list-style: none;
}

.items-list li {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  border-bottom: 1px solid rgba(139, 92, 246, 0.15);
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.items-list li:last-child {
  border-bottom: none;
}

/* Tracking Progress */
.tracking-progress {
  margin-top: 24px;
}

.tracking-progress h4 {
  font-size: 0.9rem;
  font-weight: 600;
  margin-bottom: 16px;
  color: var(--primary-purple-light);
}

.progress-steps {
  display: flex;
  justify-content: space-between;
  margin-top: 12px;
  position: relative;
}

.progress-steps::before {
  content: '';
  position: absolute;
  top: 16px;
  left: 0;
  right: 0;
  height: 2px;
  background: rgba(139, 92, 246, 0.2);
  z-index: 0;
}

.progress-step {
  text-align: center;
  flex: 1;
  position: relative;
  z-index: 1;
}

.step-icon {
  width: 36px;
  height: 36px;
  background: var(--bg-elevated);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 8px;
  border: var(--border-glow);
  color: var(--text-muted);
  transition: var(--transition-base);
}

.step-icon.completed {
  background: var(--gradient-primary);
  color: white;
  border-color: transparent;
  box-shadow: var(--shadow-glow);
}

.step-icon.active {
  border-color: var(--primary-purple);
  background: rgba(139, 92, 246, 0.2);
  color: var(--primary-purple-light);
  animation: pulse 1.5s ease-in-out infinite;
}

@keyframes pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.1); }
}

.step-label {
  font-size: 0.7rem;
  color: var(--text-muted);
}

.step-label.completed {
  color: var(--primary-purple-light);
}

/* Profile Form */
.profile-form {
  max-width: 500px;
}

.form-group {
  margin-bottom: 24px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  color: var(--text-secondary);
  font-size: 0.85rem;
  font-weight: 500;
}

.form-group label i {
  margin-right: 8px;
  color: var(--primary-purple-light);
}

.form-group input,
.form-group textarea {
  width: 100%;
  padding: 14px 16px;
  background: rgba(15, 25, 35, 0.8);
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

.form-group input::placeholder,
.form-group textarea::placeholder {
  color: var(--text-muted);
}

.btn-save {
  background: var(--gradient-primary);
  color: white;
  border: none;
  padding: 12px 28px;
  border-radius: 40px;
  font-weight: 600;
  cursor: pointer;
  transition: var(--transition-base);
  display: inline-flex;
  align-items: center;
  gap: 10px;
  box-shadow: var(--shadow-glow);
}

.btn-save:hover {
  transform: translateY(-2px);
  gap: 14px;
  box-shadow: var(--shadow-md);
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px;
  color: var(--text-secondary);
}

.empty-state i {
  font-size: 4rem;
  margin-bottom: 20px;
  opacity: 0.5;
  color: var(--primary-purple-light);
}

.empty-state p {
  font-size: 1rem;
}

.empty-state p:first-of-type {
  margin-bottom: 8px;
  color: var(--text-primary);
}

/* Footer */
.site-footer {
  background: linear-gradient(180deg, var(--bg-elevated) 0%, var(--primary-dark) 100%);
  color: var(--text-secondary);
  padding: 60px 0 30px;
  margin-top: 40px;
  border-top: var(--border-glow);
}

.footer-grid {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 50px;
}

.footer-col p {
  margin-top: 12px;
  font-size: 0.8rem;
  max-width: 240px;
  opacity: 0.8;
}

.footer-col h4 {
  font-family: "Space Grotesk", sans-serif;
  margin-bottom: 20px;
  font-weight: 600;
  color: var(--text-primary);
}

.footer-col a {
  display: block;
  color: var(--text-secondary);
  text-decoration: none;
  margin-bottom: 12px;
  font-size: 0.8rem;
  transition: var(--transition-fast);
}

.footer-col a:hover {
  color: var(--primary-purple-light);
  transform: translateX(5px);
}

.copyright {
  text-align: center;
  margin-top: 50px;
  padding-top: 25px;
  border-top: var(--border-glow);
  font-size: 0.7rem;
  opacity: 0.7;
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
  .account-grid {
    grid-template-columns: 280px 1fr;
    gap: 30px;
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
  .account-grid {
    grid-template-columns: 1fr;
  }
  .details-grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  .order-info {
    gap: 16px;
  }
  .order-header {
    flex-direction: column;
    align-items: flex-start;
  }
  .progress-steps {
    flex-wrap: wrap;
    gap: 16px;
  }
  .progress-step {
    flex: 0 0 calc(33.33% - 16px);
  }
  .progress-steps::before {
    display: none;
  }
  .header-inner {
    flex-direction: column;
    text-align: center;
  }
  .nav-links {
    justify-content: center;
    gap: 20px;
  }
  .profile-form {
    max-width: 100%;
  }
}

@media (max-width: 480px) {
  .page-hero h1 {
    font-size: 1.8rem;
  }
  .section-title {
    font-size: 1.3rem;
  }
  .account-main {
    padding: 20px;
  }
  .order-header {
    padding: 16px;
  }
  .order-info-item {
    min-width: 100px;
  }
  .progress-step {
    flex: 0 0 calc(50% - 16px);
  }
  .btn-save {
    width: 100%;
    justify-content: center;
  }
}
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <div class="logo-area">
        <h1>MAOZAE</h1>
        <p>AVANT-GARDE BAZAAR</p>
      </div>
      <div class="nav-links">
        <a href="index.php">HOME</a>
        <a href="product.php">PRODUCTS</a>
        <a href="index.php#about us">ABOUT US</a>
        <a href="index.php#contact us">CONTACT US</a>
        <a href="product.php"><i class="fas fa-shopping-bag"></i></a>
        <a href="viewpro.php"><i class="fas fa-user"></i></a>
      </div>
    </div>
  </header>

  <main>
    <!-- <section class="page-hero">
      <div class="container">
        <h1>My Account</h1>
        <p>Manage your orders, profile, and track deliveries</p>
      </div>
    </section> -->

    <section class="account-section">
      <div class="container">
        <div class="account-grid">
          <!-- Sidebar -->
          <div class="account-sidebar">
            <div class="profile-header">
              <div class="avatar">
                <i class="fas fa-user"></i>
              </div>
              <h3><?php echo htmlspecialchars($c_name); ?></h3>
              <p><?php echo htmlspecialchars($c_email); ?></p>
            </div>
            <div class="sidebar-menu">
              <div class="sidebar-item active" data-tab="orders">
                <i class="fas fa-box"></i>
                <span>My Orders</span>
              </div>
              <div class="sidebar-item" data-tab="profile">
                <i class="fas fa-user-circle"></i>
                <span>Profile Settings</span>
              </div>
              <div class="sidebar-item" data-tab="addresses">
                <i class="fas fa-map-pin"></i>
                <span>Addresses</span>
              </div>
              <div class="sidebar-item" onclick="window.location.href='logout.php'">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
              </div>
            </div>
          </div>

          <!-- Main Content -->
          <div class="account-main">
            <!-- Orders Tab -->
            <div id="ordersTab" class="tab-content active">
              <div class="section-title">
                <i class="fas fa-box"></i>
                <span>My Orders</span>
              </div>
              <div id="ordersList" class="orders-list">
                <!-- Orders will be populated here by JavaScript -->
              </div>
            </div>

            <!-- Profile Tab -->
            <div id="profileTab" class="tab-content" style="display: none;">
              <div class="section-title">
                <i class="fas fa-user-circle"></i>
                <span>Profile Settings</span>
              </div>
              <form class="profile-form" method="POST">
                <div class="form-group">
                  <label>Full Name</label>
                  <input type="text" name="fullname" value="<?php echo htmlspecialchars($c_name); ?>" placeholder="Your name" required>
                </div>
                <div class="form-group">
                  <label>Email Address</label>
                  <input type="email" name="email" value="<?php echo htmlspecialchars($c_email); ?>" placeholder="Email" required>
                </div>
                <div class="form-group">
                  <label>Phone Number</label>
                  <input type="tel" name="phone_no" value="<?php echo htmlspecialchars($phone_no); ?>" placeholder="Phone number">
                </div>
                <button type="submit" name="Save_Changes" class="btn-save">Save Changes <i class="fas fa-save"></i></button>
              </form>
            </div>

            <!-- Addresses Tab -->
            <div id="addressesTab" class="tab-content" style="display: none;">
              <div class="section-title">
                <i class="fas fa-map-pin"></i>
                <span>Saved Addresses</span>
              </div>
              <?php
              // Parse address into components for display
              $address_parts = explode(',', $address);
              $street = $address_parts[0] ?? '';
              $city = isset($address_parts[1]) ? trim($address_parts[1]) : '';
              $state_zip = isset($address_parts[2]) ? trim($address_parts[2]) : '';
              $country = isset($address_parts[3]) ? trim($address_parts[3]) : '';
              ?>
              <form class="profile-form" method="POST">
                <div class="form-group">
                  <label>Address</label>
                  <textarea rows="2" name="address" placeholder="Street, building, apartment"><?php echo htmlspecialchars($street); ?></textarea>
                </div>
                <div class="form-group">
                  <label>City</label>
                  <input type="text" name="city" value="<?php echo htmlspecialchars($city); ?>">
                </div>
                <div class="form-group">
                  <label>House No</label>
                  <input type="text" name="state" value="">
                </div>
                <div class="form-group">
                  <label>State</label>
                  <input type="text" name="postal_code" value="">
                </div>
                <div class="form-group">
                  <label>Country</label>
                  <input type="text" name="country" value="<?php echo htmlspecialchars($country); ?>">
                </div>
                <button type="submit" name="update_address" class="btn-save">Update Address <i class="fas fa-save"></i></button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-col">
          <h4>MAOZAE</h4>
          <p>Next-generation art marketplace for handcrafted & valuable objects.</p>
        </div>
        <div class="footer-col">
          <h4>Explore</h4>
          <a href="#">Curated works</a>
          <a href="#">Sell with us</a>
          <a href="#">Danal platform</a>
        </div>
        <div class="footer-col">
          <h4>Connect</h4>
          <a href="#"><i class="fab fa-instagram"></i> Instagram</a>
          <a href="#"><i class="fab fa-x-twitter"></i> X (Twitter)</a>
        </div>
        <div class="footer-col">
          <h4>Legal</h4>
          <a href="#">Terms of sale</a>
          <a href="#">Privacy</a>
        </div>
      </div>
      <div class="copyright">
        <p>© 2025 MAOZAE — All rights reserved. Buy & sell art, handcrafted objects.</p>
      </div>
    </div>
  </footer>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.13.0/gsap.min.js"></script>
  <script>
    // Orders data from database (PHP generated)
    const orders = <?php echo $orders_json; ?>;

    // Status badge configuration
    const statusConfig = {
      'order placed': { class: "status-pending", icon: "fa-clock", text: "Order Placed" },
      'processing': { class: "status-processing", icon: "fa-spinner fa-pulse", text: "Processing" },
      'shipped': { class: "status-shipped", icon: "fa-truck", text: "Shipped" },
      'out for delivery': { class: "status-out", icon: "fa-truck-moving", text: "Out for Delivery" },
      'delivered': { class: "status-delivered", icon: "fa-check-circle", text: "Delivered" },
      'cancelled': { class: "status-cancelled", icon: "fa-times-circle", text: "Cancelled" }
    };

    // Render orders
    function renderOrders() {
      const container = document.getElementById('ordersList');
      if (!container) return;

      if (orders.length === 0) {
        container.innerHTML = `
          <div class="empty-state">
            <i class="fas fa-shopping-bag"></i>
            <p>No orders yet</p>
            <p style="font-size:0.8rem; margin-top:8px;">Start shopping to see your orders here</p>
          </div>
        `;
        return;
      }

      container.innerHTML = orders.map(order => {
        const status = statusConfig[order.status] || statusConfig['order placed'];
        return `
          <div class="order-card" data-order-id="${order.id}">
            <div class="order-header" onclick="toggleOrderDetails('${order.id}')">
              <div class="order-info">
                <div class="order-info-item">
                  <span class="order-info-label">Order #</span>
                  <span class="order-info-value">${order.id}</span>
                </div>
                <div class="order-info-item">
                  <span class="order-info-label">Date</span>
                  <span class="order-info-value">${order.date}</span>
                </div>
                <div class="order-info-item">
                  <span class="order-info-label">Total</span>
                  <span class="order-info-value">$${order.total.toLocaleString()} USD</span>
                </div>
              </div>
              <div style="display: flex; align-items: center; gap: 16px;">
                <span class="order-status ${status.class}"><i class="fas ${status.icon}"></i> ${status.text}</span>
                <i class="fas fa-chevron-down order-toggle"></i>
              </div>
            </div>
            <div class="order-details" id="details-${order.id}">
              <div class="details-grid">
                <div class="details-section">
                  <h4><i class="fas fa-receipt"></i> Order Items</h4>
                  <ul class="items-list">
                    ${order.items.map(item => `
                      <li>
                        <span>${item.name} x${item.quantity}</span>
                        <span>$${(item.price * item.quantity).toLocaleString()} USD</span>
                      </li>
                    `).join('')}
                  </ul>
                </div>
                <div class="details-section">
                  <h4><i class="fas fa-info-circle"></i> Order Details</h4>
                  <ul class="items-list">
                    <li><span>Payment Method:</span><span>${order.payment.toUpperCase()}</span></li>
                    <li><span>Delivery Type:</span><span>${order.delivery.toUpperCase()}</span></li>
                    <li><span>Order Status:</span><span class="${status.class}">${status.text}</span></li>
                  </ul>
                </div>
              </div>
              <div class="tracking-progress">
                <h4><i class="fas fa-truck"></i> Tracking Status</h4>
                <div class="progress-steps">
                  ${order.tracking.steps.map((step, idx) => `
                    <div class="progress-step">
                      <div class="step-icon ${idx < order.tracking.currentStep ? 'completed' : idx === order.tracking.currentStep ? 'active' : ''}">
                        <i class="fas ${idx === 0 ? 'fa-check' : idx === 1 ? 'fa-cog' : idx === 2 ? 'fa-shipping-fast' : idx === 3 ? 'fa-truck' : 'fa-flag-checkered'}"></i>
                      </div>
                      <div class="step-label ${idx <= order.tracking.currentStep ? 'completed' : ''}">${step}</div>
                    </div>
                  `).join('')}
                </div>
              </div>
            </div>
          </div>
        `;
      }).join('');
    }

    // Toggle order details with GSAP animation
    function toggleOrderDetails(orderId) {
      const detailsDiv = document.getElementById(`details-${orderId}`);
      const card = document.querySelector(`.order-card[data-order-id="${orderId}"]`);
      const toggleIcon = card.querySelector('.order-toggle');
      
      if (detailsDiv.classList.contains('active')) {
        gsap.to(detailsDiv, {
          height: 0,
          opacity: 0,
          duration: 0.3,
          onComplete: () => {
            detailsDiv.classList.remove('active');
            detailsDiv.style.height = '';
            detailsDiv.style.opacity = '';
          }
        });
        gsap.to(toggleIcon, { rotate: 0, duration: 0.2 });
      } else {
        detailsDiv.classList.add('active');
        detailsDiv.style.height = 'auto';
        const height = detailsDiv.scrollHeight;
        detailsDiv.style.height = '0';
        detailsDiv.style.opacity = '0';
        gsap.to(detailsDiv, { height: height, opacity: 1, duration: 0.4, ease: "power2.out" });
        gsap.to(toggleIcon, { rotate: 180, duration: 0.2 });
      }
    }

    // Tab switching
    function switchTab(tabName) {
      document.querySelectorAll('.tab-content').forEach(tab => {
        tab.style.display = 'none';
      });
      document.getElementById(`${tabName}Tab`).style.display = 'block';
      
      document.querySelectorAll('.sidebar-item').forEach(item => {
        item.classList.remove('active');
      });
      document.querySelector(`.sidebar-item[data-tab="${tabName}"]`).classList.add('active');
      
      gsap.fromTo(`#${tabName}Tab`, 
        { opacity: 0, y: 20 },
        { opacity: 1, y: 0, duration: 0.4 }
      );
    }

    // Sidebar click handlers
    document.querySelectorAll('.sidebar-item').forEach(item => {
      item.addEventListener('click', () => {
        const tab = item.getAttribute('data-tab');
        if (tab) {
          switchTab(tab);
        }
      });
    });

    // Initial render
    renderOrders();
    
    // GSAP entrance animations
    gsap.from(".account-grid", {
      opacity: 0,
      y: 30,
      duration: 0.6,
      ease: "power2.out"
    });
    
    gsap.from(".page-hero h1", {
      opacity: 0,
      y: 30,
      duration: 0.8,
      ease: "power2.out"
    });
    
    gsap.from(".page-hero p", {
      opacity: 0,
      y: 20,
      duration: 0.8,
      delay: 0.2,
      ease: "power2.out"
    });
  </script>
</body>
</html>