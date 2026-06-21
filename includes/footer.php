  <footer class="footer-section mt-5">
    <div class="container py-4">
      <div class="row">
        <div class="col-md-4 mb-3">
          <h5><i class="fa-solid fa-layer-group"></i> Umeson<span class="brand-accent">Foam</span></h5>
          <p>Comfort engineered in layers — mattresses, cushions, pillows, and industrial foam, delivered across Nigeria.</p>
        </div>
        <div class="col-md-4 mb-3">
          <h6>Shop</h6>
          <ul class="list-unstyled small">
            <li><a href="<?= BASE_URL ?>/products.php">All Products</a></li>
            <li><a href="<?= BASE_URL ?>/cart.php">Cart</a></li>
          </ul>
        </div>
        <div class="col-md-4 mb-3">
          <h6>Contact</h6>
          <p class="mb-1 mono"><i class="fa-solid fa-phone"></i> +234 800 000 0000</p>
          <p class="mono">info@umeson.com.ng</p>
        </div>
      </div>
      <hr>
      <p class="text-center small mb-0">&copy; <?= date('Y') ?> Umeson Nigeria Limited. All rights reserved.</p>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>const BASE_URL = '<?= BASE_URL ?>';</script>
  <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
  <script src="<?= BASE_URL ?>/assets/js/cart.js"></script>
</body>
</html>
