<?php
// Requirements solicited vs. implemented. Tick each one off during the demo (ticks are remembered in this browser).
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Requirements checklist';
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$groups = [
 'Functional requirements (one per DFD process)' => [
  ['FR1.0', 'Create and update customer records from bookings and the assistant\'s requests', '1.0 Customer Records', 'staff/customers.php', 'Met'],
  ['FR2.0', 'Record each reservation with its FareHarbor reference, date, time and participants; pass equipment needs to inventory', '2.0 Reservations', 'book.php', 'Met'],
  ['FR3.0', 'Offer lessons to instructors in priority order, record responses and confirmations, block double booking', '3.0 Instructor Scheduling', 'manager/schedule.php', 'Met'],
  ['FR4.0', 'Track each board\'s type, length, condition and status, updated by the owner', '4.0 Surfboard Inventory', 'manager/inventory.php', 'Met'],
  ['FR5.0', 'Check boards out and back in, record expected and actual return, send a rental confirmation', '5.0 Surfboard Rentals', 'staff/rentals.php', 'Met'],
  ['FR6.0', 'Record filming requests, recording status, video link and delivery status', '6.0 Lesson Filming', 'staff/filming.php', 'Met'],
  ['FR7.0', 'Produce reports for the owner on request from all data stores', '7.0 Reports', 'manager/reports.php', 'Met'],
 ],
 'Transactions' => [
  ['T1', 'Book a lesson', '2.0', 'book.php?date=' . $tomorrow, 'Met'],
  ['T2', 'Assign an instructor in priority order and record the answer', '3.0', 'manager/schedule.php', 'Met'],
  ['T3', 'Check out and return a board', '5.0', 'staff/rentals.php', 'Met'],
  ['T4', 'Record a filming request and deliver the video', '6.0', 'staff/filming.php', 'Met'],
 ],
 'Queries' => [
  ['Q1', 'Which instructors are free for a given lesson date and start time?', '3.0', 'book.php?date=' . $tomorrow . '&time=09:00', 'Met'],
  ['Q2', 'Which lessons still have no confirmed instructor?', '3.0', 'manager/index.php', 'Met'],
  ['Q3', 'Which boards of a given type and length are available?', '4.0', 'staff/rentals.php?btype=Soft-top&blen=108', 'Met'],
  ['Q4', 'Which rentals are past their expected return time?', '5.0', 'staff/rentals.php', 'Met'],
  ['Q5', 'Find a customer by name or phone, with upcoming reservations', '1.0', 'staff/customers.php?q=Rivera', 'Met'],
 ],
 'Reports (Table 2.1)' => [
  ['R1', 'Customer activity: lessons, rentals, total spent, last visit, repeat customers flagged', '7.0', 'manager/reports.php?r=R1', 'Met'],
  ['R2', 'Marketing: new vs returning customers per month, by residency and referral source', '7.0', 'manager/reports.php?r=R2', 'Met'],
  ['R3', 'Revenue: monthly lesson and rental revenue by lesson type and board type', '7.0', 'manager/reports.php?r=R3', 'Met'],
  ['R4', 'Lesson and rental activity per week', '7.0', 'manager/reports.php?r=R4', 'Met'],
  ['R5', 'Hotel partner referrals: bookings and revenue per hotel', '7.0', 'manager/reports.php?r=R5', 'Met'],
  ['R6', 'Instructor workload: lessons per instructor per week', '7.0', 'manager/reports.php?r=R6', 'Met'],
  ['R7', 'Surfboard inventory, condition and utilization', '7.0', 'manager/reports.php?r=R7', 'Met'],
  ['R8', 'Filming and video delivery status', '7.0', 'manager/reports.php?r=R8', 'Met'],
 ],
 'Forms (Section 2.6)' => [
  ['F1', 'New Reservation (online lesson request with instructor choice or "best available")', '2.0', 'book.php', 'Met'],
  ['F2', 'Customer Record', '1.0', 'staff/customers.php', 'Met'],
  ['F3', 'Board Check-out and Return', '5.0', 'staff/rentals.php', 'Met'],
  ['F4', 'Instructor Availability', '3.0', 'manager/schedule.php', 'Met'],
  ['F5', 'Filming Request', '6.0', 'book.php', 'Met'],
 ],
 'Non-functional requirements' => [
  ['NF1', 'Works on the front desk computer, tablets and phones through a web browser', 'All', 'index.php', 'Met'],
  ['NF2', 'Role-based access for the owner, assistant and instructors', 'All', 'login.php', 'Met'],
  ['NF3', 'Common lookups (availability, a customer\'s booking) return in under 2 seconds', 'All', 'open-times.php', 'Met'],
  ['NF4', 'No payment card data stored; payments stay in FareHarbor', 'All', 'manager/database.php', 'Met'],
 ],
 'Beyond the requirements' => [
  ['B1', 'Free sign-up on the homepage with a clear offer: 10% off the first lesson (lead capture)', '1.0', 'index.php#join', 'Beyond'],
  ['B2', 'Board size suggestions from height, weight and experience at check-in', '4.0', 'staff/index.php', 'Beyond'],
  ['B3', 'Customer self-service: My Bookings lookup and surfer-detail updates', '1.0, 2.0', 'my-bookings.php?find=mia', 'Beyond'],
  ['B4', 'Instructors accept or decline offered lessons from their own login', '3.0', 'login.php?as=kai', 'Beyond'],
  ['B5', 'Ad hoc report builder for the owner, showing the SQL it writes', '7.0', 'manager/custom.php', 'Beyond'],
  ['B6', 'Database views, including an instructor security view, visible in the app', '—', 'manager/database.php', 'Beyond'],
  ['B7', 'Loyalty punch card: every 5th lesson booking, one surfer is free (applied automatically, shown to customer and staff)', '2.0', 'my-bookings.php?find=leah.brooks56@example.com', 'Beyond'],
  ['B8', 'Keiki (kids 5-12) lesson type for families, with its own price and size check', '2.0', 'book.php?type=Keiki', 'Beyond'],
  ['B9', 'Website chat assistant answers FAQs from live data and saves leads to the Inquiry table; staff Chat inbox', '1.0', 'staff/inquiries.php', 'Beyond'],
 ],
];
$total = array_sum(array_map('count', $groups));
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-head">
  <div class="wrap head-row">
    <div><p class="eyebrow">SurfOps · Data Dawgs Consulting</p><h1>Requirements solicited vs. implemented</h1>
      <p>Every requirement from the proposal is built and linked to where it can be seen. Tick each one off as it's shown in the demo.</p></div>
    <button class="btn btn-line btn-sm" id="resetReqs" type="button">Clear ticks</button>
  </div>
</section>
<section class="section" style="padding-top:2rem">
  <div class="wrap">
    <div class="facts" style="margin-bottom:2rem">
      <div class="fact"><b><?= $total - count($groups['Beyond the requirements']) ?></b><span>Requirements from the proposal</span></div>
      <div class="fact"><b>100%</b><span>Implemented and demonstrable</span></div>
      <div class="fact"><b><?= count($groups['Beyond the requirements']) ?></b><span>Features beyond the requirements</span></div>
      <div class="fact"><b>3</b><span>User interfaces: customer, employee, manager</span></div>
    </div>
    <div class="stack">
    <?php foreach ($groups as $g => $items): ?>
      <div class="card reqs">
        <div class="card-head"><h3><?= h($g) ?></h3><span class="meta"><?= count($items) ?> items</span></div>
        <div class="table-wrap"><table class="data">
          <thead><tr><th>ID</th><th>Requirement</th><th>Process</th><th>Status</th><th>Show it</th><th>Demoed</th></tr></thead>
          <tbody><?php foreach ($items as [$id, $text, $proc, $link, $st]): ?>
            <tr><td class="req-id"><?= h($id) ?></td><td><?= h($text) ?></td><td class="small muted"><?= h($proc) ?></td><td><?= pill($st) ?></td>
              <td><a class="btn btn-line btn-xs" href="<?= url($link) ?>">Open</a></td>
              <td><input type="checkbox" data-req="<?= h($id) ?>" aria-label="Demoed <?= h($id) ?>"></td></tr>
          <?php endforeach; ?></tbody>
        </table></div>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
