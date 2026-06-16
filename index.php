<?php
session_start(); // Make sure this is at the VERY TOP of index.php
include 'connection.php';

function website_value($con, $section, $key, $default = '')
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

$categoryDefaults = [
  1 => ['name' => 'Pens', 'image' => 'pngtree-black-and-gold-fountain-pen-png-image_12712864.png'],
  2 => ['name' => 'Canvas', 'image' => 'blank-canvas-on-easel-free-png.webp'],
  3 => ['name' => 'Brushes', 'image' => '40285487_2-faber-castell-paint-brush-flat-tri-grip-synthetic-hair-assorted-nos-1-2-4-6.webp'],
  4 => ['name' => 'Jewelry', 'image' => 'images.jfif'],
  5 => ['name' => 'Bags', 'image' => 'Prod-1.png'],
  6 => ['name' => 'Colors', 'image' => 'timeless-contemporary-pencil-case-canvas-material-zipper-closure-blue-color-front-view-soft-lighting-isolateon-transparent-background-high-resolution-product-photography-high-quality-free-png.webp']
];

$categories = [];
for ($i = 1; $i <= 6; $i++) {
  $name = website_value($con, 'categories', "name$i", $categoryDefaults[$i]['name']);
  $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', $name));
  $image = website_value($con, 'categories', "image$i", $categoryDefaults[$i]['image']);
  $categories[] = [
    'name' => $name,
    'slug' => $slug ?: strtolower($categoryDefaults[$i]['name']),
    'image' => $image
  ];
}

$ctaLocation = website_value($con, 'cta', 'location', '42 Art Avenue, SoHo New York, NY 10013');
$ctaPhone = website_value($con, 'cta', 'phone', '+1 (555) 123-4567');
$ctaEmail = website_value($con, 'cta', 'email', 'support@Bazzar.com');

$aboutCards = [
  ['title' => website_value($con, 'about', 'feature1_title', 'Curated Excellence'), 'desc' => website_value($con, 'about', 'feature1_desc', 'We bring together the finest handcrafted masterpieces.')],
  ['title' => website_value($con, 'about', 'feature2_title', 'Authenticity Guaranteed'), 'desc' => website_value($con, 'about', 'feature2_desc', 'Every artwork comes with a certificate of authenticity.')],
  ['title' => website_value($con, 'about', 'feature3_title', 'Global Community'), 'desc' => website_value($con, 'about', 'feature3_desc', 'Join a thriving community of art lovers and creators.')],
  ['title' => website_value($con, 'about', 'feature4_title', 'Award Winning'), 'desc' => website_value($con, 'about', 'feature4_desc', 'Recognized as a leading platform for artists.')]
];

$featuredTitle = website_value($con, 'featured', 'title', 'Featured Products');
$featuredSubtitle = website_value($con, 'featured', 'subtitle', 'Curated collection · masterpieces from around the world');
$featuredItems = [];
for ($i = 1; $i <= 8; $i++) {
  $featuredItems[] = [
    'title' => website_value($con, 'featured', "title$i", "Featured Product $i"),
    'desc' => website_value($con, 'featured', "desc$i", 'Add product details'),
    'image' => website_value($con, 'featured', "image$i", '')
  ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['Register'])) {
    $first_name = mysqli_real_escape_string($con, $_POST['register_Fname']);
    $last_name  = mysqli_real_escape_string($con, $_POST['register_Lname']);
    $email      = mysqli_real_escape_string($con, $_POST['register_email']);
    $password   = mysqli_real_escape_string($con, $_POST['register_password']);

    $query = "INSERT INTO `register`(`first_name`, `last_name`, `email`, `password`, `role`) VALUES ('$first_name','$last_name','$email','$password', 'customer')";
    $result = mysqli_query($con, $query);

    if ($result) {
      echo "<script>alert('Success! Welcome to Art Bazaar.');</script>";
    } else {
      echo "<script>alert('Something went wrong.');</script>";
    }
  }

  if (isset($_POST['Login'])) {
    $email = mysqli_real_escape_string($con, $_POST['Login_email'] ?? '');
    $password = mysqli_real_escape_string($con, $_POST['Login_password'] ?? '');

    $login_query = "SELECT * FROM `register` WHERE email='$email' AND password='$password'";
    $login_result = mysqli_query($con, $login_query);

    if ($login_result && mysqli_num_rows($login_result) > 0) {
      $user = mysqli_fetch_assoc($login_result);

      // SET SESSION VARIABLES including role
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
      $_SESSION['user_email'] = $user['email'];
      $_SESSION['user_first_name'] = $user['first_name'];
      $_SESSION['user_last_name'] = $user['last_name'];
      $_SESSION['role'] = $user['role'];

      // Role-based redirect
      if ($_SESSION['role'] == 'customer') {
        echo "<script>alert('Login Successful! Welcome back.'); window.location.href='viewpro.php';</script>";
      } else if ($_SESSION['role'] == 'admin') {
        echo "<script>alert('Admin Login Successful!'); window.location.href='admin.php';</script>";
      } else if ($_SESSION['role'] == 'employee') {
        echo "<script>alert('Employee Login Successful!'); window.location.href='employ.php';</script>";
      } else {
        echo "<script>alert('Login Successful!'); window.location.href='viewpro.php';</script>";
      }
    } else {
      echo "<script>alert('Invalid Email or Password.');</script>";
    }
  }
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>Bazzar | Modern Art Atelier — Register & Login Popup</title>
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
      --primary-dark: #0F0718;
      --primary-deep: #1A0F2E;
      --primary-purple: #8B5CF6;
      --primary-purple-light: #A78BFA;
      --primary-purple-glow: rgba(139, 92, 246, 0.3);
      --secondary-gold: #FBBF24;
      --secondary-amber: #F59E0B;
      --secondary-rose: #EC4899;
      --accent-lavender: #C084FC;
      --accent-fuchsia: #D946EF;
      --accent-indigo: #6366F1;
      --bg-primary: #0B0520;
      --bg-elevated: #150C2A;
      --bg-card: rgba(30, 20, 50, 0.7);
      --bg-glass: rgba(15, 10, 30, 0.85);
      --gradient-hero: linear-gradient(135deg, #0B0520 0%, #1A0F2E 50%, #8B5CF6 100%);
      --gradient-card: linear-gradient(145deg, rgba(40, 25, 70, 0.9), rgba(30, 20, 50, 0.8));
      --gradient-gold: linear-gradient(135deg, #FBBF24, #F59E0B, #FBBF24);
      --gradient-primary: linear-gradient(135deg, #8B5CF6, #A78BFA, #8B5CF6);
      --gradient-aura: radial-gradient(circle at 30% 20%, rgba(139, 92, 246, 0.15), transparent 70%);
      --text-primary: #F3E8FF;
      --text-secondary: #D4C4E0;
      --text-muted: #9B8BA8;
      --text-gold: #FDE68A;
      --shadow-sm: 0 4px 20px rgba(0, 0, 0, 0.3);
      --shadow-md: 0 8px 30px rgba(139, 92, 246, 0.2);
      --shadow-lg: 0 20px 50px rgba(139, 92, 246, 0.15);
      --shadow-glow: 0 0 30px rgba(139, 92, 246, 0.4);
      --border-glow: 1px solid rgba(139, 92, 246, 0.3);
      --border-gold: 1px solid rgba(251, 191, 36, 0.3);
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
    .hero-title,
    .section-title,
    .card-title,
    .btn {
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
      position: fixed;
      top: 0;
      width: 100%;
      z-index: 1000;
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

    .logo-area p {
      font-size: 0.7rem;
      letter-spacing: 3px;
      color: var(--text-gold);
      text-transform: uppercase;
      margin-top: 4px;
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

    /* Desktop Navigation */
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

    .nav-links a:hover::after {
      width: 100%;
    }

    .nav-links a:hover {
      color: var(--text-primary);
    }

    /* Hamburger Menu Button */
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

    /* Mobile Menu */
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

    /* Hero Section */
    .hero {
      padding: 200px 0 120px;
      background: var(--gradient-hero);
      position: relative;
      overflow: hidden;
    }

    .hero::before {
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
    @media (max-width: 480px) {
    .container {
        width: 90% !important;
    }
}

    .hero-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 60px;
      align-items: center;
      justify-content: space-between;
      position: relative;
      z-index: 2;
    }

    .hero-content {
      flex: 1.2;
      min-width: 300px;
    }

    .hero-badge {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 4px;
      color: var(--text-gold);
      font-weight: 600;
      margin-bottom: 24px;
      display: inline-block;
      background: rgba(255, 255, 255, 0.05);
      padding: 6px 16px;
      border-radius: 40px;
      backdrop-filter: blur(4px);
      border: var(--border-gold);
    }

    .hero-title {
      font-size: 4.5rem;
      font-weight: 700;
      line-height: 1.1;
      margin-bottom: 24px;
      background: linear-gradient(135deg, var(--text-primary) 0%, var(--text-gold) 50%, var(--primary-purple-light) 100%);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    .hero-desc {
      font-size: 1.1rem;
      color: var(--text-secondary);
      margin-bottom: 40px;
      max-width: 520px;
      line-height: 1.6;
    }

    .btn-group {
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 14px 36px;
      border-radius: 60px;
      font-weight: 600;
      text-decoration: none;
      transition: var(--transition-base);
      font-size: 0.9rem;
      cursor: pointer;
      border: none;
      position: relative;
      overflow: hidden;
      z-index: 1;
    }

    .btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: var(--transition-base);
      z-index: -1;
    }

    .btn:hover::before {
      left: 100%;
    }

    .btn-primary {
      background: var(--gradient-primary);
      color: white;
      box-shadow: var(--shadow-glow);
    }

    .btn-primary:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-md);
    }

    .btn-outline {
      background: transparent;
      border: 1.5px solid var(--primary-purple);
      color: var(--primary-purple-light);
    }

    .btn-outline:hover {
      background: rgba(139, 92, 246, 0.1);
      border-color: var(--primary-purple-light);
      transform: translateY(-2px);
    }

    /* Horizontal Scroll Section - Categories */
    #page2 {
      height: 70vh;
      width: 100%;
      position: relative;
      overflow: hidden;
      background: var(--bg-elevated);
    }

    .art-h1 {
      text-align: center;
      position: absolute;
      top: 40px;
      left: 50%;
      transform: translateX(-50%);
      text-transform: uppercase;
      font-size: 3rem;
      font-weight: 700;
      background: var(--gradient-gold);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      z-index: 10;
      border-bottom: 2px solid rgba(251, 191, 36, 0.4);
      padding-bottom: 15px;
      white-space: nowrap;
      letter-spacing: 4px;
    }

    .horizontal-scroll-wrapper {
      height: 100vh;
      width: 100%;
      overflow: hidden;
      position: relative;
    }

    .horizontal-content {
      display: flex;
      height: 100vh;
      width: max-content;
      align-items: center;
      will-change: transform;
    }

    .featured-section {
      padding: 0;
      position: relative;
      height: 100vh;
      display: flex;
      align-items: center;
    }

    .gallery-grid {
      display: flex;
      gap: 30px;
      flex-wrap: nowrap;
      justify-content: flex-start;
      padding: 0 40px;
      margin-bottom: 100px;
    }

    /* Category Circles */
    .gallery-item {
      position: relative;
      border-radius: 50%;
      overflow: hidden;
      min-width: 220px;
      width: 220px;
      height: 220px;
      cursor: pointer;
      border: 2px solid transparent;
      background: linear-gradient(var(--bg-card), var(--bg-card)) padding-box, var(--gradient-primary) border-box;
      box-shadow: var(--shadow-md);
      transition: var(--transition-base);
    }

    .gallery-item:hover {
      transform: scale(1.08) translateY(-10px);
      box-shadow: var(--shadow-glow);
    }

    .gallery-image {
      width: 100%;
      height: 100%;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .gallery-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
      transition: transform 0.6s ease;
    }

    .gallery-item:hover .gallery-image img {
      transform: scale(1.15);
    }

    /* Featured Products Section */
    .gallery-section {
      padding: 80px 0;
      margin: 40px 0;
    }

    .gallery-header {
      text-align: center;
      margin-bottom: 60px;
    }

    .section-title {
      font-size: 3rem;
      font-weight: 700;
      text-transform: uppercase;
      margin-bottom: 20px;
      background: var(--gradient-gold);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      letter-spacing: 2px;
    }

    .section-sub {
      color: var(--text-secondary);
      text-transform: uppercase;
      font-size: 0.9rem;
      letter-spacing: 3px;
      position: relative;
      display: inline-block;
    }

    .section-sub::before,
    .section-sub::after {
      content: '✦';
      color: var(--text-gold);
      margin: 0 15px;
      opacity: 0.7;
    }

    .card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 35px;
    }

    .art-card {
      background: var(--bg-card);
      backdrop-filter: blur(12px);
      border-radius: 28px;
      overflow: hidden;
      border: var(--border-glow);
      transition: var(--transition-base);
      box-shadow: var(--shadow-sm);
    }

    .art-card:hover {
      transform: translateY(-12px);
      border-color: var(--primary-purple);
      box-shadow: var(--shadow-lg);
    }

    .card-img {
      height: 280px;
      background: var(--bg-elevated);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 4rem;
      color: var(--primary-purple-light);
      transition: transform 0.5s ease;
      overflow: hidden;
    }

    .art-card:hover .card-img {
      transform: scale(1.02);
    }

    .card-img img {
      transition: transform 0.6s ease;
    }

    .art-card:hover .card-img img {
      transform: scale(1.08);
    }

    .card-info {
      padding: 28px 24px 32px;
    }

    .card-title {
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 12px;
      color: var(--text-primary);
    }

    .card-desc {
      font-size: 0.85rem;
      color: var(--text-secondary);
      margin-bottom: 20px;
      line-height: 1.5;
    }

    .buy-link {
      text-decoration: none;
      font-weight: 600;
      font-size: 0.85rem;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: var(--primary-purple-light);
      transition: var(--transition-fast);
      padding-bottom: 4px;
      border-bottom: 1px solid transparent;
    }

    .buy-link:hover {
      gap: 14px;
      color: var(--text-gold);
      border-bottom-color: var(--text-gold);
    }

    /* About Us Section */
    .about-us-section {
      padding: 60px 0;
      background: var(--bg-elevated);
      position: relative;
      overflow: hidden;
    }

    .about-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 35px;
      margin-bottom: 80px;
    }

    .about-content {
      background: var(--bg-card);
      backdrop-filter: blur(12px);
      border-radius: 28px;
      padding: 45px 30px;
      text-align: center;
      border: var(--border-glow);
      transition: var(--transition-base);
      box-shadow: var(--shadow-sm);
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .about-content:hover {
      transform: translateY(-10px);
      border-color: var(--primary-purple);
      box-shadow: var(--shadow-glow);
    }

    .about-icon-box {
      width: 80px;
      height: 80px;
      background: linear-gradient(135deg, rgba(139, 92, 246, 0.2), rgba(251, 191, 36, 0.1));
      border-radius: 24px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 28px;
      transition: var(--transition-base);
    }

    .about-content:hover .about-icon-box {
      background: var(--gradient-primary);
      transform: scale(1.05);
    }

    .about-icon-box i {
      font-size: 2.2rem;
      color: var(--primary-purple-light);
      transition: var(--transition-base);
    }

    .about-content:hover .about-icon-box i {
      color: white;
    }

    .about-content h3 {
      font-size: 1.4rem;
      font-weight: 600;
      margin-bottom: 16px;
      color: var(--text-primary);
    }

    .about-content p {
      color: var(--text-secondary);
      line-height: 1.6;
      font-size: 0.9rem;
    }

    /* Contact Section */
    .contact-section {
      padding: 100px 0;
      background: var(--bg-primary);
      position: relative;
    }

    .contact-badge {
      text-align: center;
      font-size: 0.8rem;
      letter-spacing: 5px;
      color: var(--text-gold);
      margin-bottom: 20px;
      font-weight: 600;
    }

    .contact-title {
      text-align: center;
      font-size: 3.2rem;
      font-weight: 700;
      margin-bottom: 20px;
      background: linear-gradient(135deg, var(--text-primary) 0%, var(--text-gold) 50%, var(--primary-purple-light) 100%);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    .contact-subtitle {
      text-align: center;
      color: var(--text-secondary);
      max-width: 600px;
      margin: 0 auto 60px;
      line-height: 1.6;
    }

    .contact-grid {
      display: grid;
      grid-template-columns: 1fr 1.5fr;
      gap: 50px;
      margin-bottom: 60px;
    }

    .contact-info {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 25px;
    }

    .info-card {
      background: var(--bg-card);
      backdrop-filter: blur(12px);
      border-radius: 24px;
      padding: 30px 20px;
      text-align: center;
      border: var(--border-glow);
      transition: var(--transition-base);
      box-shadow: var(--shadow-sm);
    }

    .info-card:hover {
      transform: translateY(-6px);
      border-color: var(--primary-purple);
      box-shadow: var(--shadow-md);
    }

    .info-icon {
      width: 65px;
      height: 65px;
      background: linear-gradient(135deg, rgba(139, 92, 246, 0.2), rgba(251, 191, 36, 0.1));
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 18px;
      transition: var(--transition-base);
    }

    .info-card:hover .info-icon {
      background: var(--gradient-primary);
      transform: scale(1.05);
    }

    .info-icon i {
      font-size: 1.6rem;
      color: var(--primary-purple-light);
      transition: var(--transition-base);
    }

    .info-card:hover .info-icon i {
      color: white;
    }

    .info-card h4 {
      font-size: 1.1rem;
      font-weight: 600;
      margin-bottom: 10px;
      color: var(--text-primary);
    }

    .info-card p {
      font-size: 0.85rem;
      color: var(--text-secondary);
      line-height: 1.5;
    }

    .contact-form-wrapper {
      background: var(--bg-card);
      backdrop-filter: blur(12px);
      border-radius: 28px;
      padding: 45px;
      border: var(--border-glow);
      box-shadow: var(--shadow-sm);
    }

    .contact-form {
      display: flex;
      flex-direction: column;
      gap: 25px;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }

    .input-group {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .input-group.full-width {
      grid-column: span 2;
    }

    .input-group label {
      font-size: 0.85rem;
      font-weight: 500;
      color: var(--text-secondary);
    }

    .input-group label i {
      margin-right: 8px;
      color: var(--primary-purple-light);
    }

    .input-group input,
    .input-group textarea {
      padding: 14px 18px;
      background: rgba(15, 25, 35, 0.8);
      border: var(--border-glow);
      border-radius: 16px;
      color: var(--text-primary);
      font-family: 'Inter', sans-serif;
      font-size: 0.9rem;
      transition: var(--transition-fast);
    }

    .input-group input:focus,
    .input-group textarea:focus {
      outline: none;
      border-color: var(--primary-purple);
      box-shadow: 0 0 0 3px var(--primary-purple-glow);
    }

    .submit-btn {
      background: var(--gradient-primary);
      color: white;
      border: none;
      padding: 14px 36px;
      border-radius: 40px;
      font-weight: 700;
      font-size: 1rem;
      cursor: pointer;
      transition: var(--transition-base);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      width: fit-content;
      margin-top: 10px;
    }

    .submit-btn:hover {
      transform: translateY(-3px);
      gap: 16px;
      box-shadow: var(--shadow-glow);
    }

    /* Auth Modal */
    .auth-modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.9);
      backdrop-filter: blur(15px);
      z-index: 1001;
      opacity: 0;
      transition: opacity 0.3s ease;
      overflow-y: auto;
    }

    .auth-modal.active {
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 1;
    }

    .auth-container {
      max-width: 480px;
      width: 90%;
      margin: 20px auto;
      background: var(--bg-elevated);
      border-radius: 32px;
      position: relative;
      transform: scale(0.95);
      transition: transform 0.3s ease;
      border: var(--border-glow);
      box-shadow: var(--shadow-lg);
    }

    .auth-modal.active .auth-container {
      transform: scale(1);
    }

    .auth-close {
      position: absolute;
      top: 15px;
      right: 15px;
      width: 36px;
      height: 36px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: var(--transition-fast);
      z-index: 10;
      font-size: 1rem;
      color: var(--text-secondary);
    }

    .auth-close:hover {
      background: var(--secondary-rose);
      color: white;
      transform: rotate(90deg);
    }

    .auth-tabs {
      display: flex;
      border-bottom: var(--border-glow);
    }

    .auth-tab {
      flex: 1;
      text-align: center;
      padding: 18px;
      background: none;
      border: none;
      color: var(--text-secondary);
      font-family: "Space Grotesk", sans-serif;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: var(--transition-fast);
    }

    .auth-tab.active {
      color: var(--primary-purple-light);
      border-bottom: 2px solid var(--primary-purple);
    }

    .auth-form-panel {
      padding: 35px;
    }

    .auth-form {
      display: none;
    }

    .auth-form.active {
      display: block;
      animation: fadeSlideUp 0.4s ease;
    }

    @keyframes fadeSlideUp {
      from {
        opacity: 0;
        transform: translateY(20px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .auth-form h2 {
      font-size: 1.6rem;
      margin-bottom: 8px;
      color: var(--text-primary);
    }

    .auth-form p {
      color: var(--text-secondary);
      font-size: 0.85rem;
      margin-bottom: 28px;
    }

    .auth-btn {
      width: 100%;
      background: var(--gradient-primary);
      color: white;
      border: none;
      padding: 14px;
      border-radius: 40px;
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
      margin-top: 15px;
      transition: var(--transition-base);
    }

    .auth-btn:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-glow);
    }

    .auth-switch {
      text-align: center;
      margin-top: 25px;
      font-size: 0.85rem;
      color: var(--text-secondary);
    }

    .auth-switch span {
      color: var(--primary-purple-light);
      cursor: pointer;
      font-weight: 600;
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

    /* ========== RESPONSIVE MEDIA QUERIES (ALL AT THE BOTTOM) ========== */

    /* Tablet & Mobile Navigation */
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
        padding: 0px 0;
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

    /* About Section Responsive */
    @media (max-width: 1200px) {
      .about-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 30px;
      }
    }

    @media (max-width: 768px) {
      .about-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 60px;
      }

      .about-content {
        padding: 25px 16px;
      }

      .about-icon-box {
        width: 55px;
        height: 55px;
        margin-bottom: 16px;
      }

      .about-icon-box i {
        font-size: 1.5rem;
      }

      .about-content h3 {
        font-size: 1rem;
      }

      .about-content p {
        font-size: 0.75rem;
      }
    }

    @media (max-width: 576px) {
      .about-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
      }

      .about-content {
        flex-direction: column;
        text-align: left;
        gap: 20px;
        padding: 20px;
      }

      .about-icon-box {
        margin: 0;
      }
    }

    /* Contact Section Responsive */
    @media (max-width: 992px) {
      .contact-grid {
        grid-template-columns: 1fr;
        gap: 35px;
      }
    }

    @media (max-width: 768px) {
      .contact-section {
        padding: 60px 0;
      }

      .contact-title {
        font-size: 2.2rem;
      }

      .contact-info {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
      }

      .form-row {
        grid-template-columns: 1fr;
      }

      .input-group.full-width {
        grid-column: span 1;
      }

      .submit-btn {
        width: 100%;
        justify-content: center;
      }
    }

    @media (max-width: 576px) {
      /* .contact-info {
        grid-template-columns: 1fr;
      } */

      .info-card {
        display: flex;
        align-items: center;
        text-align: left;
        gap: 16px;
      }

      .info-icon {
        margin: 0;
      }
    }

    @media (max-width: 480px) {
      .info-card {
        flex-direction: column;
        text-align: center;
      }

      .info-icon {
        margin: 0 auto;
      }
    }

    /* Cards & Hero Responsive */
    @media (max-width: 1024px) {
      .hero-title {
        font-size: 3.5rem;
      }

      .section-title {
        font-size: 2.5rem;
      }
    }

    @media (max-width: 768px) {
      .hero {
        padding: 160px 0 80px;
      }

      .hero-title {
        font-size: 2.5rem;
      }

      .section-title {
        font-size: 2rem;
      }

      .card-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
      }

      .art-card {
        width: 100%;
        max-width: 238px;
        height: auto;
        min-height: 230px;
        margin: 0 auto;
      }

      .card-img {
        height: 140px;
      }

      .card-info {
        padding: 12px;
      }

      .card-title {
        font-size: 0.85rem;
      }

      .card-desc {
        font-size: 0.7rem;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        overflow: hidden;
      }

      .gallery-grid {
        padding: 0 20px;
        gap: 20px;
      }

      .gallery-item {
        min-width: 160px;
        width: 160px;
        height: 160px;
      }

      .art-h1 {
        font-size: 2rem;
        top: 20px;
        white-space: nowrap;
      }
    }

    @media (max-width: 480px) {
      .hero-title {
        font-size: 2rem;
      }

      .btn-group {
        flex-direction: column;
      }

      .btn {
        justify-content: center;
      }

      .auth-form-panel {
        padding: 25px;
      }

      .gallery-item {
        min-width: 120px;
        width: 120px;
        height: 120px;
      }

      .art-h1 {
        font-size: 1.5rem;
      }
    }
  </style>
  </style>
</head>

<body>
  <header class="site-header">
    <div class="container header-inner">
      <div class="logo-area">
        <h1>BAZAAR</h1>
        <p>AVANT-GARDE BAZAAR</p>
      </div>

      <!-- Desktop Navigation -->
      <div class="nav-links">
        <a href="index.php">home</a>
        <a href="product.php">product</a>
        <a href="#about-us">about us</a>
        <a href="#contact-us">Contact us</a>
        <a href="#" id="userIconBtn"><i class="fas fa-user"></i></a>
      </div>

      <!-- Hamburger Menu Button (Mobile only) -->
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
    <a href="#about-us"><i class="fas fa-info-circle"></i> About Us</a>
    <a href="#contact-us"><i class="fas fa-envelope"></i> Contact Us</a>
    <a href="cart.html"><i class="fas fa-shopping-bag"></i> Cart</a>
    <a href="#" id="mobileUserIcon"><i class="fas fa-user"></i> Account</a>
  </div>
  <!-- Mobile Menu Overlay -->
  <div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>

  <!-- Mobile Menu -->
  <div class="mobile-menu" id="mobileMenu">
    <a href="index.php"><i class="fas fa-home"></i> Home</a>
    <a href="product.php"><i class="fas fa-box"></i> Product</a>
    <a href="#about-us"><i class="fas fa-info-circle"></i> About Us</a>
    <a href="#contact-us"><i class="fas fa-envelope"></i> Contact Us</a>
    <a href="cart.html"><i class="fas fa-shopping-bag"></i> Cart</a>
    <a href="#" id="mobileUserIcon"><i class="fas fa-user"></i> Account</a>
  </div>

  <main>
    <section class="hero">
      <div class="container hero-grid">
        <div class="hero-content">
          <span class="hero-badge"><i class="fas fa-cube"></i> architectural walls · steel edition</span>
          <h1 class="hero-title">
            Where <span>art & steel</span> <br />
            become timeless
          </h1>
          <p class="hero-desc">
            Curated platform for rare handcrafted objects, contemporary
            sculptures, and valuable art — buy & sell with confidence.
          </p>
          <div class="btn-group">
            <a href="product.php" class="btn btn-primary">Explore Products <i class="fas fa-arrow-right"></i></a>
            <!-- <a href="#" class="btn btn-outline">Sell your work</a> -->
          </div>
        </div>
      </div>
    </section>

    <!-- Horizontal Scroll Section - Categories -->
    <div id="page2">
      <div class="horizontal-scroll-wrapper">
        <h1 class="art-h1">category</h1>
        <div class="horizontal-content">
          <section class="featured-section">
            <div class="gallery-grid">
              <?php foreach ($categories as $cat): ?>
                <div class="gallery-item" data-category="<?php echo htmlspecialchars($cat['slug']); ?>">
                  <div class="gallery-image">
                    <img src="uploads/categories/<?php echo htmlspecialchars($cat['image']); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>" onerror="this.src='https://via.placeholder.com/240x240?text=<?php echo urlencode($cat['name']); ?>'" />
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        </div>
      </div>
    </div>

    <!-- Featured Products Section -->
    <div class="container " id="fetured_section">
      <div class="gallery-section">
        <div class="gallery-header">
          <h1 class="section-title"><?php echo htmlspecialchars($featuredTitle); ?></h1>
          <div class="section-sub">
            <?php echo htmlspecialchars($featuredSubtitle); ?>
          </div>
        </div>
        <div class="card-grid">
          <?php foreach ($featuredItems as $item): ?>
            <div class="art-card">
              <div class="card-img">
                <?php if (!empty($item['image'])): ?>
                  <img src="uploads/featured/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.src='https://via.placeholder.com/320x260?text=No+Image'">
                <?php else: ?>
                  <i class="fas fa-image"></i>
                <?php endif; ?>
              </div>
              <div class="card-info">
                <div class="card-title"><?php echo htmlspecialchars($item['title']); ?></div>
                <div class="card-desc"><?php echo htmlspecialchars($item['desc']); ?></div>
                <a href="product.php" class="buy-link">Acquire <i class="fas fa-arrow-right"></i></a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>


    <!-- About Us Section -->
    <section class="about-us-section" id="about-us">
      <div class="about-container">
        <!-- <div class="about-badge">✦OUR STORY✦</div> -->
        <h2 class="contact-title">Meet <span class="gradient-text">Our</span>Soul</h2>
        <!-- <h2 class="about-title"><?php echo htmlspecialchars(website_value($con, 'about', 'title', 'Where Art Meets Soul')); ?></h2> -->
        <!-- <p style="text-align:center;max-width:820px;margin:16px auto 30px;color:#5a5a5a;">
          <?php echo htmlspecialchars(website_value($con, 'about', 'description', 'Discover our values, mission, and commitment to artists.')); ?>
        </p> -->

        <div class="about-grid">
          <div class="about-content">
            <div class="about-icon-box"><i class="fas fa-palette"></i></div>
            <h3><?php echo htmlspecialchars($aboutCards[0]['title']); ?></h3>
            <p><?php echo htmlspecialchars($aboutCards[0]['desc']); ?></p>
          </div>
          <div class="about-content">
            <div class="about-icon-box"><i class="fas fa-hand-sparkles"></i></div>
            <h3><?php echo htmlspecialchars($aboutCards[1]['title']); ?></h3>
            <p><?php echo htmlspecialchars($aboutCards[1]['desc']); ?></p>
          </div>
          <div class="about-content">
            <div class="about-icon-box"><i class="fas fa-globe"></i></div>
            <h3><?php echo htmlspecialchars($aboutCards[2]['title']); ?></h3>
            <p><?php echo htmlspecialchars($aboutCards[2]['desc']); ?></p>
          </div>
          <div class="about-content">
            <div class="about-icon-box"><i class="fas fa-trophy"></i></div>
            <h3><?php echo htmlspecialchars($aboutCards[3]['title']); ?></h3>
            <p><?php echo htmlspecialchars($aboutCards[3]['desc']); ?></p>
          </div>
        </div>

        <!-- <div class="about-stats">
          <div class="stat-item"><span class="stat-number">500+</span><span class="stat-label">Artworks Sold</span></div>
          <div class="stat-item"><span class="stat-number">150+</span><span class="stat-label">Happy Artists</span></div>
          <div class="stat-item"><span class="stat-number">50+</span><span class="stat-label">Countries</span></div>
          <div class="stat-item"><span class="stat-number">98%</span><span class="stat-label">Satisfaction Rate</span></div>
        </div> -->
      </div>
    </section>

    <!-- Contact Us Section -->
    <section class="contact-section" id="contact-us">
      <div class="contact-container">
        <div class="contact-badge">✦ GET IN TOUCH ✦</div>
        <h2 class="contact-title">Let's <span class="gradient-text">Connect</span></h2>
        <p class="contact-subtitle">Have a question? We'd love to hear from you. Send us message and we'll respond within 24 hours.</p>

        <div class="contact-grid">
          <div class="contact-info">
            <div class="info-card">
              <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
              <h4>Visit Us</h4>
              <p><?php echo nl2br(htmlspecialchars($ctaLocation)); ?></p>
            </div>
            <div class="info-card">
              <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
              <h4>Call Us</h4>
              <p><?php echo nl2br(htmlspecialchars($ctaPhone)); ?></p>
            </div>
            <div class="info-card">
              <div class="info-icon"><i class="fas fa-envelope"></i></div>
              <h4>Email Us</h4>
              <p><?php echo nl2br(htmlspecialchars($ctaEmail)); ?></p>
            </div>
            <div class="info-card">
              <div class="info-icon"><i class="fas fa-clock"></i></div>
              <h4>Working Hours</h4>
              <p>Mon - Fri: 9am - 7pm<br>Sat: 10am - 5pm<br>Sun: Closed</p>
            </div>
          </div>

          <div class="contact-form-wrapper">
            <form class="contact-form" id="contactForm">
              <div class="form-row">
                <div class="input-group"><label><i class="fas fa-user"></i> Your Name</label><input type="text" placeholder="John Doe" required></div>
                <div class="input-group"><label><i class="fas fa-envelope"></i> Email Address</label><input type="email" placeholder="hello@Bazzar.com" required></div>
              </div>
              <div class="form-row">
                <div class="input-group"><label><i class="fas fa-phone"></i> Phone Number</label><input type="tel" placeholder="+1 234 567 890"></div>
                <div class="input-group"><label><i class="fas fa-tag"></i> Subject</label><input type="text" placeholder="Art Inquiry / Support / Collaboration"></div>
              </div>
              <div class="input-group full-width"><label><i class="fas fa-comment"></i> Your Message</label><textarea rows="5" placeholder="Tell us about your inquiry..."></textarea></div>
              <button type="submit" class="submit-btn">Send Message <i class="fas fa-paper-plane"></i></button>
            </form>
          </div>
        </div>

        <!-- <div class="map-container">
          <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3024.2219901290355!2d-74.00369368400567!3d40.71312937933071!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c25a316bbafd8b%3A0xb89d1fe6bc499443!2sSoHo%2C%20New%20York%2C%20NY!5e0!3m2!1sen!2sus!4v1641234567890!5m2!1sen!2sus" width="100%" height="300" style="border:0; border-radius: 24px;" allowfullscreen="" loading="lazy"></iframe>
        </div> -->
      </div>
    </section>
  </main>


  <?php include "footer.php"; ?>

  <!-- REGISTER / LOGIN MODAL -->
  <div class="auth-modal" id="authModal">
    <div class="auth-container">
      <div class="auth-close" id="authClose"><i class="fas fa-times"></i></div>
      <div class="auth-tabs">
        <button class="auth-tab active" data-auth="login">Login</button>
        <button class="auth-tab" data-auth="register">Register</button>
      </div>
      <div class="auth-form-panel">
        <form id="loginFormElement" method="POST" action="">
          <div class="auth-form active" id="loginFormPanel">
            <h2>Welcome Back</h2>
            <p>Login to access your account and track orders</p>
            <div class="input-group"><label>Email</label><input type="email" id="loginEmail" name="Login_email" placeholder="hello@Bazzar.com" /></div>
            <div class="input-group"><label>Password</label><input type="password" id="loginPassword" name="Login_password" placeholder="••••••••" /></div>
            <button class="auth-btn" name="Login" id="loginBtn">Login <i class="fas fa-arrow-right"></i></button>
            <div class="auth-switch">Don't have an account? <span id="switchToRegister">Register here</span></div>
          </div>
        </form>
        <div class="auth-form" id="registerFormPanel">
          <h2>Create Account</h2>
          <p>Join Bazzar to discover and collect unique art</p>
          <form id="registerForm" method="POST" action="">
            <div class="input-group"><label>First Name</label><input type="text" name="register_Fname" id="regfname" placeholder="John" /></div>
            <div class="input-group"><label>Last Name</label><input type="text" name="register_Lname" id="regLname" placeholder="Doe" /></div>
            <div class="input-group"><label>Email</label><input type="email" id="regEmail" name="register_email" placeholder="hello@Bazzar.com" /></div>
            <div class="input-group"><label>Password</label><input type="password" id="regPassword" name="register_password" placeholder="••••••••" /></div>
            <button class="auth-btn" name="Register" id="registerBtn">Create Account <i class="fas fa-user-plus"></i></button>
            <div class="auth-switch">Already have an account? <span id="switchToLogin">Login here</span></div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.13.0/gsap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.13.0/ScrollTrigger.min.js"></script>
  <script>
    gsap.registerPlugin(ScrollTrigger);

    // Horizontal Scroll Animation
    const horizontalSection = document.querySelector("#page2");
    const horizontalContent = document.querySelector(".horizontal-content");
    if (horizontalSection && horizontalContent) {
      const totalWidth = horizontalContent.scrollWidth;
      const originalContent = horizontalContent.innerHTML;
      horizontalContent.innerHTML = originalContent + originalContent;
      gsap.to(horizontalContent, {
        x: -totalWidth,
        duration: totalWidth / 80,
        ease: "none",
        repeat: -1,
        onRepeat: () => {
          gsap.set(horizontalContent, {
            x: 0
          });
        }
      });
    }

    // Make category circles open products page
    document.querySelectorAll(".gallery-item").forEach((item) => {
      item.setAttribute("tabindex", "0");
      item.setAttribute("role", "link");
      const category = (item.dataset.category || "").trim().toLowerCase();
      const targetUrl = category ? `product.php?category=${encodeURIComponent(category)}#products-section` : "product.php#products-section";
      item.addEventListener("click", () => {
        window.location.href = targetUrl;
      });
      item.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          window.location.href = targetUrl;
        }
      });
    });

    // Hero animation
    gsap.from(".hero-content", {
      opacity: 0,
      x: -50,
      duration: 1,
      ease: "power3.out",
      delay: 0.2
    });

    // Card hover effects
    document.querySelectorAll(".art-card").forEach((card) => {
      card.addEventListener("mouseenter", () => gsap.to(card, {
        y: -10,
        duration: 0.3,
        ease: "power2.out",
        overwrite: true
      }));
      card.addEventListener("mouseleave", () => gsap.to(card, {
        y: 0,
        duration: 0.3,
        ease: "power2.out",
        overwrite: true
      }));
    });

    // Hamburger Menu Functionality
    const hamburger = document.getElementById('hamburger');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
    const mobileUserIcon = document.getElementById('mobileUserIcon');

    function toggleMobileMenu() {
      hamburger.classList.toggle('active');
      mobileMenu.classList.toggle('active');
      mobileMenuOverlay.classList.toggle('active');
      document.body.style.overflow = mobileMenu.classList.contains('active') ? 'hidden' : '';
    }

    // Open/close menu on hamburger click
    if (hamburger) {
      hamburger.addEventListener('click', toggleMobileMenu);
    }

    // Close menu when clicking overlay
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

    // Close menu on window resize (if open and screen becomes desktop)
    window.addEventListener('resize', function() {
      if (window.innerWidth > 768 && mobileMenu.classList.contains('active')) {
        toggleMobileMenu();
      }
    });

    // Mobile user icon - open auth modal
    if (mobileUserIcon) {
      mobileUserIcon.addEventListener('click', (e) => {
        e.preventDefault();
        if (mobileMenu.classList.contains('active')) {
          toggleMobileMenu();
        }
        if (typeof openAuthModal === 'function') {
          openAuthModal();
        }
      });
    }

    // AUTH MODAL LOGIC
    const authModal = document.getElementById("authModal");
    const userIconBtn = document.getElementById("userIconBtn");
    const authClose = document.getElementById("authClose");
    const loginTab = document.querySelector('[data-auth="login"]');
    const registerTab = document.querySelector('[data-auth="register"]');
    const loginFormPanel = document.getElementById("loginFormPanel");
    const registerFormPanel = document.getElementById("registerFormPanel");
    const switchToRegister = document.getElementById("switchToRegister");
    const switchToLogin = document.getElementById("switchToLogin");

    function openAuthModal() {
      authModal.classList.add("active");
      document.body.style.overflow = "hidden";
      gsap.fromTo(".auth-container", {
        scale: 0.9,
        opacity: 0
      }, {
        scale: 1,
        opacity: 1,
        duration: 0.3
      });
    }

    function closeAuthModal() {
      authModal.classList.remove("active");
      document.body.style.overflow = "";
    }

    userIconBtn?.addEventListener("click", (e) => {
      e.preventDefault();
      openAuthModal();
    });
    authClose?.addEventListener("click", closeAuthModal);
    authModal?.addEventListener("click", (e) => {
      if (e.target === authModal) closeAuthModal();
    });
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && authModal.classList.contains("active")) closeAuthModal();
    });

    function setAuthTab(tab) {
      if (tab === "login") {
        loginTab.classList.add("active");
        registerTab.classList.remove("active");
        loginFormPanel.classList.add("active");
        registerFormPanel.classList.remove("active");
      } else {
        registerTab.classList.add("active");
        loginTab.classList.remove("active");
        registerFormPanel.classList.add("active");
        loginFormPanel.classList.remove("active");
      }
    }
    loginTab?.addEventListener("click", () => setAuthTab("login"));
    registerTab?.addEventListener("click", () => setAuthTab("register"));
    switchToRegister?.addEventListener("click", () => setAuthTab("register"));
    switchToLogin?.addEventListener("click", () => setAuthTab("login"));

    ScrollTrigger.refresh();
  </script>
</body>

</html>