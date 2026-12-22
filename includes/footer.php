    <footer>
      <div class="foot-grid">
        <div>
          <div class="logo">
            <span class="logo-mark" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z"/></svg>
            </span>
            <?= htmlspecialchars(APP_NAME) ?>
          </div>
          <p style="max-width:34ch">Sepatu dan pakaian lari pilihan yang sudah kami coba sendiri di jalan. Original, nyaman, dan jelas gunanya.</p>
        </div>
        <div>
          <h4>Belanja</h4>
          <ul>
            <li><a href="#sepatu">Footwear</a></li>
            <li><a href="#pakaian">Apparel</a></li>
            <li><a href="#keranjang">Keranjang</a></li>
          </ul>
        </div>
        <div>
          <h4>Toko</h4>
          <ul>
            <li><a href="#tentang">Tentang kami</a></li>
            <li><a href="<?= htmlspecialchars(defined('STORE_MAPS_URL') ? STORE_MAPS_URL : '#tentang', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Petunjuk arah</a></li>
            <li><a href="admin/index.php">Admin</a></li>
          </ul>
        </div>
        <div>
          <h4>Kunjungi</h4>
          <p><?= htmlspecialchars(STORE_ADDRESS) ?><br>Masale, Panakkukang<br>Makassar</p>
        </div>
      </div>
      <div class="foot-base">
        <span>&copy; <?= date('Y') ?> <?= htmlspecialchars(APP_NAME) ?>. Hak cipta dilindungi.</span>
        <span>Pemesanan melalui WhatsApp</span>
      </div>
    </footer>
    <script src="assets/js/app.js"></script>
  </body>
</html>
