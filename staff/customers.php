<?php
// Customer records (Process 1.0). Query 5: find a customer by name or phone, with upcoming reservations.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner', 'Assistant');
$area = 'staff'; $active = 'customers'; $pageTitle = 'Customers';
$hotels = rows('SELECT HotelID, HotelName FROM Hotel ORDER BY HotelName');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = post('name'); $email = strtolower(post('email')); $phone = post('phone');
    $res = post('residency') === 'Resident' ? 'Resident' : 'Visitor';
    $src = in_array(post('source'), ['Hotel', 'Online', 'Walk-in', 'Friend', 'Chat'], true) ? post('source') : 'Walk-in';
    $hotel = $src === 'Hotel' ? ((int)post('hotel') ?: null) : null;
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('A customer record needs a name and a valid email.', 'bad');
    } elseif (val('SELECT COUNT(*) FROM Customer WHERE Email = ?', [$email])) {
        flash('A customer with that email already exists. Search for them instead.', 'bad');
    } else {
        q('INSERT INTO Customer (CustomerName, Email, Phone, Residency, ReferralSource, HotelID) VALUES (?,?,?,?,?,?)',
          [$name, $email, $phone ?: null, $res, $src, $hotel]);
        flash('Added ' . h($name) . ' to customer records.');
        redirect(url('staff/customer.php?id=' . db()->lastInsertId()));
    }
    redirect(url('staff/customers.php'));
}

$find = get('q');
// Query 5 (correlated subquery counts each customer's upcoming lessons without a big join)
$sql = "SELECT c.CustomerID, c.CustomerName, c.Email, c.Phone, c.Residency, c.ReferralSource, h.HotelName,
               (SELECT COUNT(*) FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID
                 WHERE r.CustomerID = c.CustomerID AND l.LessonDate >= CURDATE() AND r.ReservationStatus <> 'Cancelled') AS Upcoming,
               (SELECT MIN(CONCAT(l.LessonDate, ' ', l.StartTime)) FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID
                 WHERE r.CustomerID = c.CustomerID AND l.LessonDate >= CURDATE() AND r.ReservationStatus <> 'Cancelled') AS NextLesson,
               (SELECT COUNT(*) FROM Reservation r WHERE r.CustomerID = c.CustomerID) AS Bookings
          FROM Customer c LEFT JOIN Hotel h ON h.HotelID = c.HotelID";
if ($find !== '') {
    $digits = preg_replace('/\D/', '', $find);
    $sql .= " WHERE c.CustomerName LIKE ? OR c.Email LIKE ?" . ($digits !== '' ? " OR REPLACE(c.Phone,'-','') LIKE ?" : '');
    $p = ["%$find%", "%$find%"];
    if ($digits !== '') $p[] = "%$digits%";
    $list = rows($sql . ' ORDER BY Upcoming DESC, c.CustomerName LIMIT 60', $p);
} else {
    $list = rows($sql . ' ORDER BY c.CreatedAt DESC LIMIT 25');
}
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Process 1.0 · Customer records</p><h1>Customers</h1></div>
</div>
<div class="grid-2">
  <div class="stack">
    <form class="card" method="get" style="padding:1.1rem 1.3rem">
      <label for="q">Find a customer by name, phone or email</label>
      <div class="lookup-row"><input id="q" type="search" name="q" value="<?= h($find) ?>" placeholder="Rivera or 808-555" autofocus><button class="btn btn-navy">Search</button></div>
    </form>
    <div class="card">
      <div class="card-head"><h3><?= $find !== '' ? count($list) . ' match' . (count($list) == 1 ? '' : 'es') . ' for “' . h($find) . '”' : 'Newest customers and leads' ?></h3><span class="meta">Query 5</span></div>
      <?php if (!$list): ?><p class="empty">No customer matches that search. Add them with the form.</p><?php else: ?>
      <div class="table-wrap"><table class="data">
        <thead><tr><th>Customer</th><th>Phone</th><th>Source</th><th>Next lesson</th><th class="r">Bookings</th></tr></thead>
        <tbody><?php foreach ($list as $c): ?>
          <tr><td><a href="<?= url('staff/customer.php?id=' . $c['CustomerID']) ?>"><b><?= h($c['CustomerName']) ?></b></a><br><span class="small muted"><?= h($c['Email']) ?></span></td>
            <td class="small"><?= h($c['Phone'] ?? '—') ?></td>
            <td class="small"><?= h($c['HotelName'] ?? $c['ReferralSource']) ?><br><span class="muted"><?= h($c['Residency']) ?></span></td>
            <td><?= $c['NextLesson'] ? h(dshort(substr($c['NextLesson'], 0, 10))) . ' · ' . h(t12(substr($c['NextLesson'], 11))) : '<span class="muted">—</span>' ?></td>
            <td class="r num"><?= $c['Bookings'] ? (int)$c['Bookings'] : pill('Lead') ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div><?php endif; ?>
    </div>
  </div>
  <form class="card" method="post" data-validate>
    <?= csrf_field() ?>
    <h3>New customer record</h3>
    <p class="small muted">For walk-ins and phone inquiries. Online customers create their own record when they join or book.</p>
    <div class="field"><label for="n">Name</label><input id="n" name="name" required></div>
    <div class="field"><label for="e">Email</label><input id="e" name="email" type="email" required></div>
    <div class="field"><label for="ph">Phone</label><input id="ph" name="phone" type="tel"></div>
    <div class="field"><div class="toggle"><input type="radio" name="residency" id="nv" value="Visitor" checked><label for="nv">Visitor</label><input type="radio" name="residency" id="nr" value="Resident"><label for="nr">Resident</label></div></div>
    <div class="row">
      <div class="field"><label for="src">Referral source</label><select id="src" name="source"><?php foreach (['Walk-in', 'Hotel', 'Online', 'Friend'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="ht">Hotel (if referred)</label><select id="ht" name="hotel"><option value="">None</option><?php foreach ($hotels as $ht): ?><option value="<?= (int)$ht['HotelID'] ?>"><?= h($ht['HotelName']) ?></option><?php endforeach; ?></select></div>
    </div>
    <button class="btn btn-navy btn-block">Save customer</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
