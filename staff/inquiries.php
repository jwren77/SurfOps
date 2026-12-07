<?php
// Chat inbox: questions and contact details left in the website chat assistant (lead capture).
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner', 'Assistant');
$area = 'staff'; $active = 'inquiries'; $pageTitle = 'Chat inquiries';
$statuses = ['New', 'Contacted', 'Booked', 'Closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (in_array(post('status'), $statuses, true)) {
        q('UPDATE Inquiry SET InquiryStatus = ? WHERE InquiryID = ?', [post('status'), (int)post('id')]);
        flash('Inquiry marked ' . strtolower(post('status')) . '.');
    }
    redirect(url('staff/inquiries.php' . (get('show') ? '?show=' . urlencode(get('show')) : '')));
}

$show = in_array(get('show'), $statuses, true) ? get('show') : '';
$counts = [];
foreach (rows('SELECT InquiryStatus, COUNT(*) AS n FROM Inquiry GROUP BY InquiryStatus') as $r) $counts[$r['InquiryStatus']] = (int)$r['n'];
$list = rows('SELECT i.*, c.CustomerName FROM Inquiry i LEFT JOIN Customer c ON c.CustomerID = i.CustomerID' .
    ($show ? ' WHERE i.InquiryStatus = ?' : " WHERE i.InquiryStatus IN ('New','Contacted')") .
    ' ORDER BY i.InquiryStatus = \'New\' DESC, i.CreatedAt DESC', $show ? [$show] : []);
$chatLeads = (int)val("SELECT COUNT(*) FROM Customer WHERE ReferralSource = 'Chat'");
$chatBooked = (int)val("SELECT COUNT(DISTINCT c.CustomerID) FROM Customer c JOIN Reservation r ON r.CustomerID = c.CustomerID
                         WHERE c.ReferralSource = 'Chat' AND r.ReservationStatus <> 'Cancelled'");
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Website chat · lead capture</p><h1>Chat inquiries</h1></div>
  <div class="actions">
    <a class="btn btn-sm <?= $show === '' ? 'btn-navy' : 'btn-line' ?>" href="?">To answer (<?= ($counts['New'] ?? 0) + ($counts['Contacted'] ?? 0) ?>)</a>
    <?php foreach ($statuses as $st): ?><a class="btn btn-sm <?= $show === $st ? 'btn-navy' : 'btn-line' ?>" href="?show=<?= $st ?>"><?= $st ?> (<?= $counts[$st] ?? 0 ?>)</a><?php endforeach; ?>
  </div>
</div>
<div class="kpis">
  <div class="kpi"><div class="l">New</div><div class="n"><?= $counts['New'] ?? 0 ?></div><div class="s">Waiting for a reply</div></div>
  <div class="kpi"><div class="l">Contacted</div><div class="n"><?= $counts['Contacted'] ?? 0 ?></div><div class="s">Replied, not booked yet</div></div>
  <div class="kpi"><div class="l">Chat leads</div><div class="n"><?= $chatLeads ?></div><div class="s">Customers added by the chat</div></div>
  <div class="kpi"><div class="l">Chat leads who booked</div><div class="n"><?= $chatBooked ?></div><div class="s"><?= $chatLeads ? round($chatBooked / $chatLeads * 100) : 0 ?>% conversion</div></div>
</div>
<div class="card">
  <?php if (!$list): ?><p class="empty">Nothing here. New chat messages show up as soon as a visitor sends them.</p><?php else: ?>
  <div class="table-wrap"><table class="data">
    <thead><tr><th>Received</th><th>Visitor</th><th>Contact</th><th>Topic</th><th>Message</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $i): ?>
      <tr class="<?= $i['InquiryStatus'] === 'New' ? 'hl' : '' ?>">
        <td class="small"><?= h(date('M j, g:i A', strtotime($i['CreatedAt']))) ?></td>
        <td><b><?= h($i['VisitorName']) ?></b><?php if ($i['CustomerID']): ?><br><a class="small" href="<?= url('staff/customer.php?id=' . (int)$i['CustomerID']) ?>">Customer record</a><?php endif; ?></td>
        <td class="small"><?= h($i['Email'] ?? '') ?><?= $i['Email'] && $i['Phone'] ? '<br>' : '' ?><?= h($i['Phone'] ?? '') ?></td>
        <td><?= h($i['Topic']) ?><?= $i['PreferredDate'] ? '<br><span class="small muted">for ' . h(dshort($i['PreferredDate'])) . '</span>' : '' ?></td>
        <td style="max-width:22rem"><?= h($i['Message']) ?></td>
        <td><?= pill($i['InquiryStatus']) ?></td>
        <td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$i['InquiryID'] ?>">
          <select name="status" aria-label="Status"><?php foreach ($statuses as $st): ?><option<?= sel($st, $i['InquiryStatus']) ?>><?= $st ?></option><?php endforeach; ?></select>
          <button class="btn btn-line btn-xs">Save</button></form>
          <?php if ($i['Email']): ?><a class="btn btn-red btn-xs" style="margin-top:.3rem" href="<?= url('book.php?email=' . urlencode($i['Email'])) ?>">Book for them</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
