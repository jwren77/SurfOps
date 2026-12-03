<?php
// Staff sign-in with role-based access: Owner, Assistant (hotel desk) and Instructor.
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Staff sign in';
$err = '';
$prefill = get('as');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = row('SELECT * FROM Staff_Account WHERE Username = ?', [strtolower(post('username'))]);
    if ($u && password_verify(post('password'), $u['PasswordHash'])) {
        session_regenerate_id(true);
        unset($u['PasswordHash']);
        $_SESSION['user'] = $u;
        $next = post('next');
        if ($next && str_starts_with($next, '/') && !str_contains($next, '//')) redirect($next);
        redirect(url($u['StaffRole'] === 'Owner' ? 'manager/index.php' : 'staff/index.php'));
    }
    $err = 'That username and password do not match. Demo accounts use the password surfops.';
    $prefill = post('username');
}
include __DIR__ . '/includes/public_header.php';
?>
<section class="section">
  <div class="wrap" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:2rem;align-items:start;max-width:960px">
    <div>
      <p class="eyebrow">SurfOps · Staff</p>
      <h1>Sign in to SurfOps</h1>
      <p class="muted">Each role sees only what it needs. The owner runs scheduling, inventory and reports; the hotel desk assistant runs the day; instructors see their own lessons and surfer sizing, never customer contact details.</p>
      <ul class="list" style="max-width:420px">
        <li><span><b>owner</b></span><span class="r muted small">Manager interface</span></li>
        <li><span><b>assistant</b></span><span class="r muted small">Employee interface</span></li>
        <li><span><b>kai</b> or <b>leilani</b></span><span class="r muted small">Instructor view</span></li>
      </ul>
      <p class="small muted">Demo password for every account: <code>surfops</code></p>
    </div>
    <form class="card" method="post" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= h(get('next')) ?>">
      <?php if ($err): ?><div class="flash flash-bad"><?= h($err) ?></div><?php endif; ?>
      <div class="field"><label for="u">Username</label><input id="u" name="username" type="text" value="<?= h($prefill) ?>" required autocomplete="username"></div>
      <div class="field"><label for="p">Password</label><input id="p" name="password" type="password" required autocomplete="current-password"<?= $prefill ? ' autofocus' : '' ?>></div>
      <button class="btn btn-navy btn-block" type="submit">Sign in</button>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
