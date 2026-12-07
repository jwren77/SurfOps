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
<div class="chat" id="chat" data-api="<?= url('api/chat.php') ?>" data-csrf="<?= h(csrf_token()) ?>">
  <section class="chat-panel" id="chat-panel" role="dialog" aria-label="Chat with South Shore Surf Co." hidden>
    <header class="chat-head">
      <span class="chat-av" aria-hidden="true">🤙</span>
      <span><b>Ask South Shore</b><small>Automated helper · our team replies 7 AM to 6 PM</small></span>
      <button type="button" class="chat-x" aria-label="Close chat">×</button>
    </header>
    <div class="chat-log" aria-live="polite"></div>
    <div class="chat-chips"></div>
    <form class="chat-lead" hidden novalidate>
      <p>Leave your details and we'll get back to you today. You'll also get <b>10% off</b> your first lesson.</p>
      <input type="hidden" name="topic" value="Other">
      <input name="name" placeholder="Your name" aria-label="Your name" autocomplete="name">
      <input name="email" type="email" placeholder="Email" aria-label="Email" autocomplete="email">
      <input name="phone" type="tel" placeholder="Mobile (if no email)" aria-label="Mobile number" autocomplete="tel">
      <label class="small">Preferred lesson date (optional)<input name="date" type="date" min="<?= date('Y-m-d') ?>"></label>
      <textarea name="message" rows="2" placeholder="Your question (optional)" aria-label="Your question"></textarea>
      <p class="chat-err" role="alert"></p>
      <button class="btn btn-red btn-sm btn-block" type="submit">Send to the team</button>
    </form>
    <form class="chat-input">
      <input name="message" placeholder="Ask about prices, times, kids…" aria-label="Type your question" autocomplete="off">
      <button class="btn btn-red btn-sm" type="submit">Send</button>
    </form>
  </section>
  <button type="button" class="chat-fab" aria-controls="chat-panel" aria-expanded="false"><span aria-hidden="true">💬</span> Questions? Chat with us</button>
</div>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
