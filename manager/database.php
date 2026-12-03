<?php
// "Behind the scenes": tables, views, indexes and constraints, for showing the back-end database in the demo.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner');
$area = 'manager'; $active = 'database'; $pageTitle = 'Database';

$tables = rows("SELECT TABLE_NAME AS Name, TABLE_ROWS AS EstRows FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY CREATE_TIME, TABLE_NAME");
foreach ($tables as &$t) $t['Rows'] = (int)val('SELECT COUNT(*) FROM `' . str_replace('`', '', $t['Name']) . '`');
unset($t);
$fks = rows("SELECT TABLE_NAME AS T, COLUMN_NAME AS C, REFERENCED_TABLE_NAME AS RT, REFERENCED_COLUMN_NAME AS RC
               FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY T");
$idx = rows("SELECT TABLE_NAME AS T, INDEX_NAME AS I, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS Cols, MAX(NON_UNIQUE) AS NonUnique
               FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() GROUP BY TABLE_NAME, INDEX_NAME ORDER BY TABLE_NAME, INDEX_NAME = 'PRIMARY' DESC");
$checks = rows("SELECT TABLE_NAME AS T, CONSTRAINT_NAME AS N, CHECK_CLAUSE AS C FROM information_schema.CHECK_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME LIKE 'chk%' ORDER BY TABLE_NAME");
$views = [
  'vw_daily_schedule' => ['Daily lesson schedule', 'Feeds the staff Today screen and R4. One row per lesson with customers, surfers, check-ins, boards held and the instructor.'],
  'vw_instructor_schedule' => ['Instructor security view', 'What instructors may see: their lessons and surfers\' height, weight and experience. No customer email or phone.'],
  'vw_lessons_needing_instructor' => ['Query 2', 'Upcoming lessons with no confirmed instructor, using NOT EXISTS instead of an outer join.'],
  'vw_overdue_rentals' => ['Query 4', 'Rentals past their expected return time, with minutes overdue and the customer\'s phone.'],
  'vw_board_status' => ['Board status', 'Calculates each board\'s status from rentals and condition instead of storing it, so it can never go stale.'],
  'vw_customer_activity' => ['R1 Customer activity', 'Lessons, rentals, total spent and last visit per customer, built from correlated subqueries.'],
];
$show = get('view', 'vw_daily_schedule');
if (!isset($views[$show])) $show = 'vw_daily_schedule';
$sample = rows("SELECT * FROM `$show` LIMIT 6");
$def = row("SELECT VIEW_DEFINITION AS D FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", [$show]);
$defText = $def ? preg_replace(['/`surfops`\./', '/`/'], '', $def['D']) : '';
$defText = preg_replace('/\b(select|from|where|and|join|left join|group by|order by|case|when|else|end)\b/i', "\n$1", $defText);
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title"><div><p class="eyebrow">Behind the scenes · MySQL <?= h(val('SELECT VERSION()')) ?></p><h1>The SurfOps database</h1></div></div>
<div class="grid-2" style="margin-bottom:1.3rem">
  <div class="card">
    <div class="card-head"><h3>Views</h3><span class="meta">Saved queries the site reads from</span></div>
    <ul class="list">
      <?php foreach ($views as $k => [$t, $d]): ?>
        <li><span><a href="?view=<?= $k ?>"><b><?= h($k) ?></b></a> <span class="small muted">· <?= h($t) ?></span><br><span class="small muted"><?= h($d) ?></span></span><span class="r"><?= $k === $show ? pill('Showing') : '' ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="card">
    <div class="card-head"><h3>Tables (3NF)</h3><span class="meta"><?= count($tables) ?> tables</span></div>
    <div class="table-wrap"><table class="data"><thead><tr><th>Table</th><th class="r">Rows</th></tr></thead>
      <tbody><?php foreach ($tables as $t): ?><tr><td><b><?= h($t['Name']) ?></b></td><td class="r num"><?= number_format($t['Rows']) ?></td></tr><?php endforeach; ?></tbody></table></div>
  </div>
</div>
<div class="card" style="margin-bottom:1.3rem">
  <div class="card-head"><h3><?= h($show) ?></h3><span class="meta">First 6 rows</span></div>
  <?php if ($sample): ?><div class="table-wrap"><table class="data"><thead><tr><?php foreach (array_keys($sample[0]) as $c): ?><th><?= h($c) ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($sample as $r): ?><tr><?php foreach ($r as $v): ?><td class="small"><?= h($v ?? 'NULL') ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="empty small">This view has no rows right now.</p><?php endif; ?>
  <details style="margin-top:1rem"><summary>View definition</summary><pre class="sqlbox"><?= h(trim($defText)) ?></pre></details>
</div>
<div class="grid-3">
  <div class="card"><div class="card-head"><h3>Foreign keys</h3><span class="meta">Referential integrity</span></div>
    <ul class="list"><?php foreach ($fks as $k): ?><li><span class="small"><b><?= h($k['T']) ?></b>.<?= h($k['C']) ?></span><span class="r small muted">→ <?= h($k['RT']) ?>.<?= h($k['RC']) ?></span></li><?php endforeach; ?></ul></div>
  <div class="card"><div class="card-head"><h3>Indexes</h3><span class="meta">Primary and secondary</span></div>
    <ul class="list"><?php foreach ($idx as $i): ?><li><span class="small"><b><?= h($i['T']) ?></b> (<?= h(str_replace(',', ', ', $i['Cols'])) ?>)</span><span class="r"><?= $i['I'] === 'PRIMARY' ? tag('Primary', 'info') : ($i['NonUnique'] ? tag('Secondary', 'gold') : tag('Unique', 'ok')) ?></span></li><?php endforeach; ?></ul></div>
  <div class="card"><div class="card-head"><h3>CHECK constraints</h3><span class="meta">Rejected by MySQL</span></div>
    <ul class="list"><?php foreach ($checks as $c): ?><li><span class="small"><b><?= h($c['T']) ?></b><br><code class="small"><?= h(str_replace('`', '', $c['C'])) ?></code></span></li><?php endforeach; ?></ul></div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
