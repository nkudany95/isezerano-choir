<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$period = current_period();
ensure_period_dues($period);

$myDue = (int)val('SELECT COALESCE(SUM(amount),0) FROM dues WHERE user_id = ? AND period = ?', [$u['id'], $period]);
$myPaid = (int)val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE user_id = ? AND period = ? AND campaign_id IS NULL', [$u['id'], $period]);
$myOwed = (int)val("SELECT COALESCE(SUM(GREATEST(d.amount - COALESCE(x.p,0),0)),0) FROM dues d
    LEFT JOIN (SELECT period, SUM(amount) p FROM payments WHERE user_id = ? AND campaign_id IS NULL GROUP BY period) x ON x.period = d.period
    WHERE d.user_id = ? AND d.period < ?", [$u['id'], $u['id'], $period]);

$att = row("SELECT COUNT(*) total, SUM(a.status IN ('present','late')) came FROM attendance a JOIN att_sessions s ON s.id = a.session_id
    WHERE a.user_id = ? AND s.session_date >= (CURDATE() - INTERVAL 60 DAY)", [$u['id']]);
$attRate = $att && $att['total'] ? round($att['came'] / $att['total'] * 100) : null;

$anns = rows("SELECT a.*, r.user_id IS NOT NULL is_read FROM announcements a
    LEFT JOIN announcement_reads r ON r.announcement_id = a.id AND r.user_id = ?
    WHERE a.expires_on IS NULL OR a.expires_on >= CURDATE() ORDER BY a.created_at DESC LIMIT 3", [$u['id']]);
$acts = rows('SELECT * FROM activities WHERE activity_date >= CURDATE() ORDER BY activity_date, start_time LIMIT 4');
$camps = rows("SELECT * FROM campaigns WHERE status = 'open' ORDER BY end_date LIMIT 3");
$bdays = rows("SELECT full_name, birth_date FROM users WHERE status='active' AND birth_date IS NOT NULL AND MONTH(birth_date) = MONTH(CURDATE()) ORDER BY DAY(birth_date)");
$next = next_rehearsal();

if (can('finance')) {
    $tot = contribution_totals([$period]);
    $pendingClaims = (int)val("SELECT COUNT(*) FROM claims WHERE status = 'pending'");
}
if (can('attendance')) {
    $todaySession = row('SELECT * FROM att_sessions WHERE session_date = CURDATE() ORDER BY id DESC LIMIT 1');
}

$title = 'Ahabanza';
require __DIR__ . '/includes/header.php';
?>
<div class="hero-photo">
  <img src="assets/img/choir.jpg" alt="Korali Isezerano iririmba mu rusengero">
  <div class="cap">
    <h2>Muraho, <?= e(explode(' ', $u['full_name'])[0]) ?></h2>
    <?php if ($next): ?>
      <div>Imyitozo ikurikira: <b><?= e(days_rw()[(int)date('w', $next['ts'])]) ?> <?= date_rw(date('Y-m-d', $next['ts'])) ?>, saa <?= e($next['time']) ?></b></div>
    <?php endif; ?>
  </div>
</div>

<div class="stats">
  <div class="stat <?= $myPaid >= $myDue && $myDue > 0 ? 'green' : 'coral' ?>">
    <div class="lbl">Umusanzu wa <?= e(period_label($period)) ?></div>
    <div class="num"><?= money($myPaid) ?></div>
    <div class="small-note">kuri <?= money($myDue) ?> <?= status_badge($myDue, $myPaid) ?></div>
  </div>
  <div class="stat <?= $myOwed ? 'amber' : 'green' ?>">
    <div class="lbl">Ibirarane by'amezi ashize</div>
    <div class="num"><?= money($myOwed) ?></div>
    <a class="small-note" href="my_contributions.php">Reba amateka yanjye</a>
  </div>
  <div class="stat orchid">
    <div class="lbl">Ubwitabire bwanjye (iminsi 60)</div>
    <div class="num"><?= $attRate === null ? '—' : $attRate . '%' ?></div>
    <div class="small-note"><?= $att && $att['total'] ? (int)$att['came'] . ' kuri ' . (int)$att['total'] : 'Nta makuru arahari' ?></div>
  </div>
</div>

<?php if (can('finance') || can('attendance')): ?>
<div class="row g-3 mb-1">
  <?php if (can('finance')): ?>
  <div class="col-lg-6"><div class="panel h-100">
    <div class="panel-head"><h3>Imisanzu ya <?= e(period_label($period)) ?></h3><a href="contributions.php">Dashboard yose</a></div>
    <div class="row align-items-center">
      <div class="col-sm-6"><?= arc_gauge($tot['expected'] ? $tot['paid'] / $tot['expected'] * 100 : 0, 'byakusanyijwe') ?></div>
      <div class="col-sm-6">
        <div class="mb-2"><span class="muted">Byitezwe</span><br><b><?= money($tot['expected']) ?></b></div>
        <div class="mb-2"><span class="muted">Byatanzwe</span><br><b><?= money($tot['paid']) ?></b></div>
        <div><span class="muted">Bisigaye</span><br><b><?= money($tot['remaining']) ?></b></div>
      </div>
    </div>
    <?php if ($pendingClaims): ?><a class="btn btn-orchid mt-3" href="claims.php">Ibyemezo <?= $pendingClaims ?> bitegereje kwemezwa</a><?php endif; ?>
  </div></div>
  <?php endif; ?>
  <?php if (can('attendance')): ?>
  <div class="col-lg-6"><div class="panel h-100">
    <div class="panel-head"><h3>Ubwitabire bw'uyu munsi</h3><a href="attendance.php">Byose</a></div>
    <?php if ($todaySession): ?>
      <p><b><?= e($todaySession['title']) ?></b> saa <?= time_short($todaySession['start_time']) ?></p>
      <a class="btn btn-primary" href="attendance_take.php?id=<?= $todaySession['id'] ?>">Fata ubwitabire</a>
    <?php else: ?>
      <p class="muted">Nta gikorwa cyanditswe uyu munsi.</p>
      <a class="btn btn-primary" href="attendance.php#new">Tangiza igikorwa gishya</a>
    <?php endif; ?>
  </div></div>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="panel">
      <div class="panel-head"><h3>Amatangazo mashya</h3><a href="announcements.php">Yose</a></div>
      <?php if (!$anns): ?><p class="muted mb-0">Nta tangazo rirahari.</p><?php endif; ?>
      <?php foreach ($anns as $a): ?>
        <div class="ann <?= e($a['priority']) ?> <?= $a['is_read'] ? '' : 'unread' ?>">
          <h3 class="h6 mb-1"><a href="announcements.php#a<?= $a['id'] ?>"><?= e($a['title']) ?></a></h3>
          <div class="small-note"><?= ago($a['created_at']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ($camps): ?>
    <div class="panel">
      <div class="panel-head"><h3>Imisanzu idasanzwe irimo gukorwa</h3><a href="campaigns.php">Yose</a></div>
      <ul class="list-clean">
      <?php foreach ($camps as $c):
        $share = campaign_share($c, $u['id']);
        $mine = (int)val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE campaign_id = ? AND user_id = ?', [$c['id'], $u['id']]); ?>
        <li><a href="campaign.php?id=<?= $c['id'] ?>"><b><?= e($c['title']) ?></b></a>
          <div class="small-note">Bizarangira <?= date_rw($c['end_date']) ?>.
          <?= $share ? 'Uruhare rwawe: ' . money($share) . ', watanze ' . money($mine) : 'Watanze ' . money($mine) ?></div></li>
      <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
  <div class="col-lg-5">
    <div class="panel">
      <div class="panel-head"><h3>Ibikorwa biri imbere</h3><a href="activities.php">Byose</a></div>
      <?php if (!$acts): ?><p class="muted mb-0">Nta gikorwa kiri imbere cyanditswe.</p><?php endif; ?>
      <ul class="list-clean">
      <?php foreach ($acts as $a): ?>
        <li><b><?= e($a['title']) ?></b><div class="small-note"><?= date_rw($a['activity_date'], true) ?><?= $a['start_time'] ? ', saa ' . time_short($a['start_time']) : '' ?><?= $a['location'] ? ', ' . e($a['location']) : '' ?></div></li>
      <?php endforeach; ?>
      </ul>
    </div>
    <div class="panel">
      <h3>Imyitozo isanzwe</h3>
      <ul class="list-clean">
        <?php foreach (routine() as $r): ?><li><?= e(days_rw()[$r['day']]) ?>, saa <?= e($r['time']) ?></li><?php endforeach; ?>
      </ul>
    </div>
    <?php if ($bdays): ?>
    <div class="panel">
      <h3>Isabukuru z'amavuko z'uku kwezi</h3>
      <ul class="list-clean">
        <?php foreach ($bdays as $b): ?><li><?= e($b['full_name']) ?> <span class="muted">(<?= (int)date('j', strtotime($b['birth_date'])) ?> <?= months_rw()[(int)date('n')] ?>)</span></li><?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
