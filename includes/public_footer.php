</main>
<div class="tapa" aria-hidden="true"></div>
<footer class="site-footer">
  <div class="wrap">
    <div>
      <h4>Aloha from the South Shore</h4>
      <p>Kūhiō Beach, Waikīkī · Honolulu, HI 96815<br>Lessons daily at 7, 9 and 11 AM, 1 and 3 PM.</p>
      <p class="small" style="color:#9fb0bd">Book online, call or text. Partner hotels: ask your front desk.</p>
    </div>
    <div>
      <h4>Surf with us</h4>
      <ul>
        <li><a href="<?= url('book.php') ?>">Book a lesson</a></li>
        <li><a href="<?= url('open-times.php') ?>">Open times</a></li>
        <li><a href="<?= url('open-times.php#rentals') ?>">Board rentals</a></li>
        <li><a href="<?= url('my-bookings.php') ?>">My bookings</a></li>
        <li><a href="<?= url('my-videos.php') ?>">My lesson videos</a></li>
      </ul>
    </div>
    <div>
      <h4>SurfOps</h4>
      <ul>
        <li><a href="<?= url('login.php') ?>">Staff sign in</a></li>
        <li><a href="<?= url('requirements.php') ?>">Requirements checklist</a></li>
      </ul>
    </div>
    <div class="legal">
      <span>© <?= date('Y') ?> <?= h(COMPANY) ?> Payments are handled by FareHarbor; SurfOps never stores card details.</span>
      <span>Prototype by Data Dawgs Consulting · all names and records are fictional sample data</span>
    </div>
  </div>
</footer>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
