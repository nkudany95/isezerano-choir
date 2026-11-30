<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$id = (int)get('id');
$c = row('SELECT c.*, u.full_name, k.title camp FROM claims c JOIN users u ON u.id = c.user_id LEFT JOIN campaigns k ON k.id = c.campaign_id WHERE c.id = ?', [$id]);
$isFinance = can('finance');
if (!$c || ((int)$c['user_id'] !== $u['id'] && !$isFinance)) redirect('my_contributions.php');
$isOwner = (int)$c['user_id'] === $u['id'];
$what = $c['campaign_id'] ? '“' . $c['camp'] . '”' : 'umusanzu wa ' . period_label($c['period']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'message') {
        try { $f = handle_upload('file', 'proofs', ['image', 'doc']); }
        catch (RuntimeException $ex) { flash('error', $ex->getMessage()); redirect("claim.php?id=$id"); }
        $msg = post('message');
        if ($msg !== '' || $f) {
            q('INSERT INTO claim_messages (claim_id, user_id, message, file) VALUES (?,?,?,?)', [$id, $u['id'], $msg ?: '(dosiye)', $f['path'] ?? null]);
            if ($isOwner) notify_roles(['finance'], 'Ubutumwa bushya ku cyemezo cy\'ubwishyu', $u['full_name'] . ': ' . mb_substr($msg, 0, 120), "claim.php?id=$id");
            else notify((int)$c['user_id'], 'Umubitsi yagusubije', mb_substr($msg, 0, 160), "claim.php?id=$id");
        }
        redirect("claim.php?id=$id#end");
    }
    if ($isFinance && $c['status'] === 'pending' && $action === 'approve') {
        $amount = max(1, (int)post('amount'));
        record_payment((int)$c['user_id'], $c['period'], $c['campaign_id'] ? (int)$c['campaign_id'] : null, $amount, $c['method'], (string)$c['reference'], $c['paid_on'] ?: date('Y-m-d'), 'Byemejwe ku cyemezo #' . $id, $id);
        q("UPDATE claims SET status = 'approved', handled_by = ?, handled_at = NOW() WHERE id = ?", [$u['id'], $id]);
        q('INSERT INTO claim_messages (claim_id, user_id, message) VALUES (?,?,?)', [$id, $u['id'], 'Byemejwe: ' . money($amount) . " ya $what byanditswe. Murakoze!"]);
        flash('success', 'Icyemezo cyemejwe kandi ubwishyu bwanditswe.');
        redirect("claim.php?id=$id");
    }
    if ($isFinance && $c['status'] === 'pending' && $action === 'reject') {
        $reason = post('reason') ?: 'Ntitwabashije kubona ubu bwishyu.';
        q("UPDATE claims SET status = 'rejected', handled_by = ?, handled_at = NOW(), reason = ? WHERE id = ?", [$u['id'], $reason, $id]);
        q('INSERT INTO claim_messages (claim_id, user_id, message) VALUES (?,?,?)', [$id, $u['id'], 'Ntibyemejwe: ' . $reason]);
        notify((int)$c['user_id'], 'Icyemezo cyawe cy\'ubwishyu nticyemejwe', $reason, "claim.php?id=$id");
        audit('claim_reject', "claim $id");
        flash('success', 'Icyemezo cyanzwe, nyiracyo yabimenyeshejwe.');
        redirect("claim.php?id=$id");
    }
}

$msgs = rows('SELECT m.*, u.full_name, u.role FROM claim_messages m JOIN users u ON u.id = m.user_id WHERE m.claim_id = ? ORDER BY m.created_at', [$id]);
$title = 'Icyemezo cy\'ubwishyu #' . $id;
require __DIR__ . '/includes/header.php';
$st = ['pending' => ['Bitegereje kwemezwa', 'pending'], 'approved' => ['Byemejwe', 'paid'], 'rejected' => ['Byanzwe', 'muted']][$c['status']];
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="panel">
      <span class="pill pill-<?= $st[1] ?>"><?= $st[0] ?></span>
      <h2 class="mt-2"><?= money($c['amount']) ?></h2>
      <dl class="mb-0">
        <dt>Umuririmbyi</dt><dd><?= e($c['full_name']) ?></dd>
        <dt>Ni iki</dt><dd><?= e($what) ?></dd>
        <dt>Uburyo</dt><dd><?= e($c['method']) ?><?= $c['reference'] ? ', ' . e($c['reference']) : '' ?></dd>
        <dt>Itariki yatangiweho</dt><dd><?= date_rw($c['paid_on']) ?></dd>
        <?php if ($c['reason']): ?><dt>Impamvu</dt><dd><?= e($c['reason']) ?></dd><?php endif; ?>
      </dl>
      <?php if ($c['proof_file']): ?>
        <div class="mt-3"><?php if (is_image($c['proof_file'])): ?><a href="<?= file_url($c['proof_file']) ?>" target="_blank"><img src="<?= file_url($c['proof_file']) ?>" alt="Icyemezo cy'ubwishyu" class="img-fluid rounded border"></a>
          <?php else: ?><a class="btn btn-outline-secondary" href="<?= file_url($c['proof_file']) ?>" target="_blank"><i class="bi bi-file-earmark"></i> Fungura icyemezo</a><?php endif; ?></div>
      <?php endif; ?>
    </div>
    <?php if ($isFinance && $c['status'] === 'pending'): ?>
    <form method="post" class="panel">
      <?= csrf_field() ?><input type="hidden" name="action" value="approve">
      <h3>Emeza ubwishyu</h3>
      <label class="form-label">Amafaranga yakiriwe koko</label>
      <input class="form-control mb-3" type="number" name="amount" value="<?= (int)$c['amount'] ?>" min="1">
      <button class="btn btn-primary w-100">Emeza kandi wandike ubwishyu</button>
    </form>
    <form method="post" class="panel">
      <?= csrf_field() ?><input type="hidden" name="action" value="reject">
      <h3>Yanga</h3>
      <input class="form-control mb-3" name="reason" placeholder="Impamvu (urugero: ntibigaragara kuri konti)">
      <button class="btn btn-outline-danger w-100" data-confirm="Uremeza kwanga iki cyemezo?">Yanga icyemezo</button>
    </form>
    <?php endif; ?>
  </div>
  <div class="col-lg-8">
    <div class="panel">
      <h3>Ibiganiro</h3>
      <div class="chat mb-3">
        <?php foreach ($msgs as $m): ?>
          <div class="msg <?= (int)$m['user_id'] === $u['id'] ? 'mine' : '' ?>">
            <div><?= nl2p($m['message']) ?></div>
            <?php if ($m['file']): ?><a href="<?= file_url($m['file']) ?>" target="_blank" class="small"><i class="bi bi-paperclip"></i> Dosiye yometseho</a><?php endif; ?>
            <div class="meta"><?= e($m['full_name']) ?><?= in_array($m['role'], ['finance', 'super_admin'], true) ? ' (Imari)' : '' ?>, <?= ago($m['created_at']) ?></div>
          </div>
        <?php endforeach; ?>
        <span id="end"></span>
      </div>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="action" value="message">
        <textarea class="form-control mb-2" name="message" rows="2" placeholder="Andika ubutumwa..."></textarea>
        <div class="d-flex gap-2 align-items-center flex-wrap">
          <input class="form-control" style="max-width:320px" type="file" name="file" accept="image/*,.pdf">
          <button class="btn btn-primary ms-auto">Ohereza</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
