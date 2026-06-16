<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <style>
    /* Footer - Premium Purple/Gold Theme */
.site-footer {
  background: linear-gradient(135deg, var(--bg-elevated) 0%, var(--primary-dark) 100%);
  color: var(--text-secondary);
  padding: 60px 0 30px;
  margin-top: 60px;
  border-top: var(--border-glow);
  position: relative;
  overflow: hidden;
}

/* Animated footer background effect */
.site-footer::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: radial-gradient(circle at 20% 30%, rgba(139, 92, 246, 0.08), transparent 70%);
  pointer-events: none;
}

.site-footer::after {
  content: '';
  position: absolute;
  top: -50%;
  left: -20%;
  width: 60%;
  height: 200%;
  background: radial-gradient(circle, rgba(139, 92, 246, 0.05), transparent);
  border-radius: 50%;
  animation: footerGlow 20s ease-in-out infinite;
  pointer-events: none;
}

@keyframes footerGlow {
  0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.5; }
  50% { transform: translate(30px, -20px) scale(1.1); opacity: 0.3; }
}

.container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 40px;
  position: relative;
  z-index: 2;
}

.footer-grid {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 50px;
}

.footer-col {
  flex: 1;
  min-width: 180px;
}

.footer-col h4 {
  font-family: "Space Grotesk", sans-serif;
  font-size: 1.1rem;
  font-weight: 600;
  margin-bottom: 24px;
  color: var(--text-primary);
  position: relative;
  display: inline-block;
}

.footer-col h4::after {
  content: '';
  position: absolute;
  bottom: -8px;
  left: 0;
  width: 40px;
  height: 2px;
  background: var(--gradient-primary);
  border-radius: 2px;
}

.footer-col p {
  margin-top: 16px;
  font-size: 0.85rem;
  max-width: 280px;
  opacity: 0.8;
  line-height: 1.6;
  color: var(--text-secondary);
}

.footer-col a {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--text-secondary);
  text-decoration: none;
  margin-bottom: 14px;
  font-size: 0.85rem;
  transition: var(--transition-fast);
  opacity: 0.8;
}

.footer-col a i {
  width: 20px;
  font-size: 1rem;
  transition: var(--transition-fast);
}

.footer-col a:hover {
  color: var(--primary-purple-light);
  opacity: 1;
  transform: translateX(5px);
}

.footer-col a:hover i {
  color: var(--primary-purple-light);
  transform: scale(1.1);
}

/* Social media specific hover effects */
.footer-col a[href*="instagram"]:hover i {
  color: #E4405F;
}

.footer-col a[href*="twitter"]:hover i {
  color: #1DA1F2;
}

/* Newsletter section (optional - add if needed) */
.footer-newsletter {
  margin-top: 20px;
}

.footer-newsletter h4 {
  margin-bottom: 16px;
}

.newsletter-form {
  display: flex;
  gap: 10px;
  margin-top: 12px;
}

.newsletter-input {
  flex: 1;
  padding: 12px 16px;
  background: rgba(255, 255, 255, 0.08);
  border: var(--border-glow);
  border-radius: 40px;
  color: var(--text-primary);
  font-family: "Inter", sans-serif;
  font-size: 0.85rem;
}

.newsletter-input:focus {
  outline: none;
  border-color: var(--primary-purple);
  box-shadow: 0 0 0 3px var(--primary-purple-glow);
}

.newsletter-btn {
  background: var(--gradient-primary);
  color: white;
  border: none;
  padding: 8px 20px;
  border-radius: 40px;
  cursor: pointer;
  font-weight: 600;
  transition: var(--transition-base);
}

.newsletter-btn:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-glow);
}

/* Footer bottom section */
.footer-bottom {
  margin-top: 50px;
  padding-top: 30px;
  border-top: var(--border-glow);
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
}

.copyright {
  font-size: 0.75rem;
  opacity: 0.7;
  color: var(--text-muted);
}

.footer-links {
  display: flex;
  gap: 24px;
  flex-wrap: wrap;
}

.footer-links a {
  color: var(--text-muted);
  text-decoration: none;
  font-size: 0.75rem;
  transition: var(--transition-fast);
}

.footer-links a:hover {
  color: var(--primary-purple-light);
}

/* Payment icons section */
.payment-icons {
  display: flex;
  gap: 15px;
  align-items: center;
}

.payment-icons i {
  font-size: 1.5rem;
  color: var(--text-muted);
  transition: var(--transition-fast);
}

.payment-icons i:hover {
  color: var(--primary-purple-light);
  transform: translateY(-2px);
}

/* Responsive Footer */
@media (max-width: 992px) {
  .footer-grid {
    gap: 40px;
  }
}

@media (max-width: 768px) {
  .footer-grid {
    flex-direction: column;
    gap: 40px;
  }
  
  .footer-col {
    text-align: center;
  }
  
  .footer-col h4::after {
    left: 50%;
    transform: translateX(-50%);
  }
  
  .footer-col a {
    justify-content: center;
  }
  
  .footer-col p {
    max-width: 100%;
    text-align: center;
  }
  
  .footer-bottom {
    flex-direction: column;
    text-align: center;
  }
  
  .footer-links {
    justify-content: center;
  }
  
  .payment-icons {
    justify-content: center;
  }
  
  .newsletter-form {
    flex-direction: column;
  }
  
  .newsletter-btn {
    width: 100%;
    justify-content: center;
  }
}

@media (max-width: 480px) {
  .footer-col h4 {
    font-size: 1rem;
  }
  .container {
    width: 90%;
  }
  
  .footer-col a {
    font-size: 0.8rem;
  }
  
  .copyright {
    font-size: 0.7rem;
  }
  
  .footer-links {
    gap: 16px;
  }
  
  .payment-icons i {
    font-size: 1.2rem;
  }
}
  </style>
</head>

<body>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-col">
          <h4>Online Bazar</h4>
          <p>
            Next-generation art marketplace for handcrafted & valuable
            objects.
          </p>
        </div>
        <div class="footer-col">
          <h4>Explore</h4>
          <a href="index.php #page2">Category</a><a href="index.php #fetured_section">Featured products</a><a href="product.php">Products</a>
        </div>
        <div class="footer-col">
          <h4>Connect</h4>
          <a href="https://www.instagram.com/"><i class="fab fa-instagram"></i> Instagram</a><a href="https://twitter.com/"><i class="fab fa-x"></i> X (Twitter)</a>
        </div>
        <div class="footer-col">
          <h4>Legal</h4>
          <a href="#">Terms of sale</a><a href="#">Privacy</a>
        </div>
      </div>
      <div class="copyright">
        <p>
          © 2025 MAOZAE — All rights reserved. Buy & sell art, handcrafted
          objects and architectural valuables.
        </p>
      </div>
    </div>
  </footer>
</body>

</html>