<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && can('finance')) {
    $titleC = post('title');
    $mode = in_array(post('share_mode'), ['equal', 'custom', 'free'], true) ? post('share_mode') : 'equal';
    $target = max(0, (int)post('target_amount'));
    $share = max(0, (int)post('default_share'));
    $start = post('start_date') ?: date('Y-m-d');
    $end = post('end_date');
    $active = (int)val("SELECT COUNT(*) FROM users WHERE status = 'active'");
    if ($mode === 'equal' && !$share && $target && $active) $share = (int)(ceil($target / $active / 100) * 100);
    if ($titleC === '' || !$end || $end < $start) {
        flash('error', 'Andika izina ry\'igikorwa n\'itariki kizarangiriraho (nyuma y\'itariki gitangiriraho).');
    } else {
        q('INSERT INTO campaigns (title, description, target_amount, share_mode, default_share, start_date, end_date, created_by) VALUES (?,?,?,?,?,?,?,?)',
            [$titleC, post('description') ?: null, $target, $mode, $mode === 'free' ? 0 : $share, $start, $end, $u['id']]);
        $cid = (int)db()->lastInsertId();
        if ($mode === 'custom' && $share) {
            q("INSERT INTO campaign_shares (campaign_id, user_id, amount) SELECT ?, id, ? FROM users WHERE status = 'active'", [$cid, $share]);
        }
        $body = ($mode === 'free' ? 'Buri wese atanga uko ashoboye.' : 'Uruhare rwa buri wese: ' . money($share) . '.') . ' Bizarangira ' . date_rw($end) . '.';
        notify_all('Umusanzu udasanzwe: ' . $titleC, $body, "campaign.php?id=$cid");
        audit('campaign_create', $titleC);
        flash('success', 'Igikorwa cyashyizweho kandi abaririmbyi bose babimenyeshejwe.');
        redirect("campaign.php?id=$cid");
    }
    redirect('campaigns.php');
}

$list = rows('SELECT c.*, (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.campaign_id = c.id) collected FROM campaigns c ORDER BY c.status = \'open\' DESC, c.end_date DESC');
$title = 'Imisanzu idasanzwe';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="<?= can('finance') ? 'col-lg-7' : 'col-12' ?>">
    <div class="panel">
      <h3>Ibikorwa bisaba imisanzu yihariye</h3>
      <?php if (!$list): ?><p class="muted">Nta gikorwa kirashyirwaho. Urugero: imyambaro mishya, urugendo rw'ivugabutumwa, gufasha umunyamuryango.</p><?php endif; ?>
      <ul class="list-clean">
      <?php foreach ($list as $c):
        $pct = $c['target_amount'] ? min(100, round($c['collected'] / $c['target_amount'] * 100)) : null; ?>
        <li>
          <div class="d-flex justify-content-between gap-2 flex-wrap">
            <a href="campaign.php?id=<?= $c['id'] ?>"><b><?= e($c['title']) ?></b></a>
            <span class="pill <?= $c['status'] === 'open' ? 'pill-info' : 'pill-muted' ?>"><?= $c['status'] === 'open' ? 'Birakomeje' : 'Byarangiye' ?></span>
          </div>
          <div class="small-note"><?= date_rw($c['start_date']) ?> kugeza <?= date_rw($c['end_date']) ?>. Byakusanyijwe <?= money($c['collected']) ?><?= $c['target_amount'] ? ' kuri ' . money($c['target_amount']) : '' ?></div>
          <?php if ($pct !== null): ?><div class="progress mt-1" style="height:8px"><div class="progress-bar" style="width:<?= $pct ?>%;background:var(--orchid)"></div></div><?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <?php if (can('finance')): ?>
  <div class="col-lg-5">
    <form method="post" class="panel">
      <?= csrf_field() ?>
      <h3>Shyiraho igikorwa gishya</h3>
      <div class="mb-3"><label class="form-label">Izina ry'igikorwa</label><input class="form-control" name="title" required placeholder="Urugero: Imyambaro mishya ya 2027"></div>
      <div class="mb-3"><label class="form-label">Ibisobanuro</label><textarea class="form-control" name="description" rows="3"></textarea></div>
      <div class="mb-3"><label class="form-label">Amafaranga akenewe yose (Frw)</label><input class="form-control" type="number" min="0" name="target_amount"></div>
      <div class="mb-3"><label class="form-label">Uko basangira</label>
        <select class="form-select" name="share_mode" id="share_mode">
          <option value="equal">Bose batanga kimwe</option>
          <option value="custom">Buri wese afite ayo agomba gutanga (uzahindura nyuma)</option>
          <option value="free">Buri wese uko ashoboye</option>
        </select></div>
      <div class="mb-3" data-share="equal custom"><label class="form-label">Uruhare rwa buri wese (Frw)</label><input class="form-control" type="number" min="0" step="100" name="default_share">
        <div class="small-note">Nusiga ubusa, sisitemu izagabanya amafaranga akenewe ku baririmbyi bose.</div></div>
      <div class="row g-3 mb-3">
        <div class="col-6"><label class="form-label">Bitangira</label><input class="form-control" type="date" name="start_date" value="<?= date('Y-m-d') ?>"></div>
        <div class="col-6"><label class="form-label">Birangira</label><input class="form-control" type="date" name="end_date" required></div>
      </div>
      <button class="btn btn-primary w-100">Shyiraho kandi umenyeshe bose</button>
    </form>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
