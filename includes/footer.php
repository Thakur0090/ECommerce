    </main>

    <footer class="site-footer">
      <div class="footer-container">
        <!-- About -->
        <div class="footer-col">
          <h4>About Us</h4>
          <p>Your one-stop shop for quality products at unbeatable prices. New deals every day.</p>
        </div>

        <!-- Quick Links -->
        <div class="footer-col">
          <h4>Quick Links</h4>
          <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="cart.php">Cart</a></li>
            <li><a href="login.php">Login</a></li>
            <li><a href="register.php">Register</a></li>
          </ul>
        </div>

        <!-- Contact -->
        <div class="footer-col">
          <h4>Contact</h4>
          <ul>
            <li>Email: support@example.com</li>
            <li>Phone: +1 (234) 567-890</li>
            <li>Toronto, ON</li>
          </ul>
          <div class="social-icons">
            <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
            <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
          </div>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; <?php echo date("Y"); ?> E-Commerce Website. All Rights Reserved.</p>
      </div>
    </footer>

    <!-- Font Awesome for icons (optional) -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

    <!-- Mobile nav toggle -->
    <script>
      (function(){
        const toggler = document.querySelector('.nav-toggle');
        const nav = document.getElementById('primary-nav');
        if (!toggler || !nav) return;
        toggler.addEventListener('click', () => {
          const open = nav.classList.toggle('open');
          toggler.setAttribute('aria-expanded', open ? 'true' : 'false');
          toggler.classList.toggle('open', open);
          document.body.classList.toggle('no-scroll', open);
        });
      })();
    </script>
  </body>
</html>
