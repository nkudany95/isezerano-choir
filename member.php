<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$id = (int)get('id');
if ($id === $u['id'] && !can('reports')) redirect('my_contributions.php');
if (!can('members_manage') && !can('reports')) require_perm('reports');
$m = row('SELECT * FROM users WHERE id = ?', [$id]);
if (!$m) redirect('members.php');

$months = rows("SELECT d.period, d.amount due, COALESCE(SUM(p.amount),0) paid FROM dues d
    LEFT JOIN payments p ON p.user_id = d.user_id AND p.period = d.period AND p.campaign_id IS NULL
    WHERE d.user_id = ? GROUP BY d.period, d.amount ORDER BY d.period DESC LIMIT 12", [$id]);
$hist = rows('SELECT h.*, c.full_name changer FROM amount_history h LEFT JOIN users c ON c.id = h.changed_by WHERE h.user_id = ? ORDER BY h.created_at DESC', [$id]);
$att = rows('SELECT s.title, s.session_date, a.status FROM attendance a JOIN att_sessions s ON s.id = a.session_id WHERE a.user_id = ? ORDER BY s.session_date DESC LIMIT 15', [$id]);
$attSum = row("SELECT COUNT(*) t, SUM(status='present') p, SUM(status='late') l, SUM(status='excused') x, SUM(status='absent') a FROM attendance WHERE user_id = ?", [$id]);
$cases = can('discipline') ? rows('SELECT * FROM discipline_cases WHERE user_id = ? ORDER BY case_date DESC', [$id]) : [];

$title = $m['full_name'];
require __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div>
      <h2><?= e($m['full_name']) ?></h2>
      <div class="muted">No <?= e($m['member_no'] ?: '—') ?>, <?= e($m['voice'] ?: 'ijwi ntiriramenyekana') ?>, <?= e(ROLE_LABELS[$m['role']]) ?>, izina ukoresha <b><?= e($m['username']) ?></b></div>
      <div class="muted"><?= e($m['phone'] ?: '') ?> <?= $m['last_login'] ? '· Yinjiye bwa nyuma ' . ago($m['last_login']) : '· Ntarinjira' ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <?php if (can('members_manage') || can('finance')): ?><a class="btn btn-primary" href="member_edit.php?id=<?= $id ?>">Hindura</a><?php endif; ?>
      <?php if (can('members_manage')): ?>
      <form method="post" action="member_edit.php?id=<?= $id ?>"><?= csrf_field() ?><input type="hidden" name="action" value="reset_pw">
        <button class="btn btn-outline-secondary" data-confirm="Uremeza guha <?= e($m['full_name']) ?> ijambo ry'ibanga rishya?">Subiza ijambo ry'ibanga</button></form>
      <?php endif; ?>
      <?php if (can('finance')): ?><a class="btn btn-orchid" href="payments.php?user=<?= $id ?>">Andika ubwishyu</a><?php endif; ?>
    </div>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="panel">
      <h3>Imisanzu (amezi 12 ashize)</h3>
      <p class="muted">Umusanzu wa buri kwezi: <b><?= money($m['monthly_amount']) ?></b></p>
      <table class="table">
        <thead><tr><th>Ukwezi</th><th class="num-cell">Agomba</th><th class="num-cell">Yatanze</th><th></th></tr></thead>
        <?php foreach ($months as $r): ?>
          <tr><td><?= e(period_label($r['period'])) ?></td><td class="num-cell"><?= money($r['due']) ?></td><td class="num-cell"><?= money($r['paid']) ?></td><td><?= status_badge((int)$r['due'], (int)$r['paid']) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <?php if ($hist): ?>
        <h3 class="mt-4">Amateka y'ihinduka ry'umusanzu</h3>
        <ul class="list-clean">
        <?php foreach ($hist as $h): ?><li><?= money($h['old_amount']) ?> → <b><?= money($h['new_amount']) ?></b> guhera <?= e(period_label($h['effective_period'])) ?>
          <div class="small-note"><?= e($h['reason'] ?: '') ?> (<?= e($h['changer'] ?? '') ?>, <?= date_rw(substr($h['created_at'], 0, 10)) ?>)</div></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="panel">
      <h3>Ubwitabire</h3>
      <p class="muted">Yaje <?= (int)$attSum['p'] ?>, yakerewe <?= (int)$attSum['l'] ?>, uruhushya <?= (int)$attSum['x'] ?>, ntiyaje <?= (int)$attSum['a'] ?> (ku bikorwa <?= (int)$attSum['t'] ?>)</p>
      <ul class="list-clean">
        <?php foreach ($att as $a): [$l, $c] = ATT_STATUS[$a['status']]; ?>
          <li class="d-flex justify-content-between"><span><?= e($a['title']) ?> <span class="muted">(<?= date_rw($a['session_date']) ?>)</span></span><span class="badge text-bg-<?= $c ?>"><?= $l ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php if ($cases): ?>
    <div class="panel"><h3>Imyitwarire</h3>
      <ul class="list-clean"><?php foreach ($cases as $c): ?><li><b><?= date_rw($c['case_date']) ?></b>: <?= e($c['description']) ?><div class="small-note"><?= e($c['action_taken'] ?? '') ?></div></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
