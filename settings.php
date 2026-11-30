<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('settings');
$credFile = APP_ROOT . '/data/credentials.csv';

if (get('creds') === 'download' && file_exists($credFile)) {
    audit('credentials_download');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="Isezerano_konti_z_abaririmbyi.csv"');
    readfile($credFile);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'general') {
        $wa = post('whatsapp_link');
        if ($wa !== '' && !preg_match('#^https://(chat\.whatsapp\.com|wa\.me|whatsapp\.com)/#', $wa)) { flash('error', 'Link ya WhatsApp igomba gutangira na https://chat.whatsapp.com/'); redirect('settings.php'); }
        set_setting('whatsapp_link', $wa);
        set_setting('momo_number', post('momo_number'));
        set_setting('momo_name', post('momo_name'));
        set_setting('absence_alert', (string)max(1, (int)post('absence_alert')));
        $routine = [];
        foreach ((array)($_POST['r_day'] ?? []) as $i => $day) {
            $time = $_POST['r_time'][$i] ?? '';
            if ($day === '' || !preg_match('/^\d{2}:\d{2}$/', $time)) continue;
            $routine[] = ['day' => (int)$day, 'time' => $time, 'label' => trim($_POST['r_label'][$i] ?? '') ?: 'Imyitozo yo ' . strtolower(days_rw()[(int)$day])];
        }
        usort($routine, fn($a, $b) => $a['day'] <=> $b['day']);
        set_setting('routine', json_encode($routine));
        audit('settings');
        flash('success', 'Igenamiterere ryabitswe.');
    }
    if ($action === 'del_creds' && file_exists($credFile)) {
        unlink($credFile);
        flash('success', 'Dosiye y\'amagambo y\'ibanga y\'agateganyo yasibwe.');
    }
    redirect('settings.php');
}

$routine = routine();
while (count($routine) < 5) $routine[] = ['day' => '', 'time' => '', 'label' => ''];
$neverLogged = (int)val("SELECT COUNT(*) FROM users WHERE last_login IS NULL AND status = 'active'");
$logs = rows('SELECT l.*, u.full_name FROM audit_log l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 40');
$title = 'Igenamiterere';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" class="panel">
      <?= csrf_field() ?><input type="hidden" name="action" value="general">
      <h3>WhatsApp n'ubwishyu</h3>
      <div class="mb-3"><label class="form-label">Link y'itsinda rya WhatsApp</label><input class="form-control" name="whatsapp_link" value="<?= e(setting('whatsapp_link')) ?>" placeholder="https://chat.whatsapp.com/...">
        <div class="small-note">Muri WhatsApp: fungura itsinda → izina ry'itsinda → “Invite via link” → “Copy link”.</div></div>
      <div class="row g-3 mb-4">
        <div class="col-md-6"><label class="form-label">Nimero ya MoMo</label><input class="form-control" name="momo_number" value="<?= e(setting('momo_number')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Izina riri kuri MoMo</label><input class="form-control" name="momo_name" value="<?= e(setting('momo_name')) ?>"></div>
      </div>
      <h3>Imyitozo isanzwe</h3>
      <?php foreach ($routine as $r): ?>
        <div class="row g-2 mb-2">
          <div class="col-4"><select class="form-select" name="r_day[]"><option value="">—</option><?php foreach (days_rw() as $i => $d): ?><option value="<?= $i ?>" <?= $r['day'] !== '' && (int)$r['day'] === $i ? 'selected' : '' ?>><?= $d ?></option><?php endforeach; ?></select></div>
          <div class="col-3"><input class="form-control" type="time" name="r_time[]" value="<?= e($r['time']) ?>"></div>
          <div class="col-5"><input class="form-control" name="r_label[]" value="<?= e($r['label']) ?>" placeholder="Izina"></div>
        </div>
      <?php endforeach; ?>
      <div class="mb-4 mt-3"><label class="form-label">Kumenyesha ushinzwe imyitwarire iyo umuntu asibye inshuro</label><input class="form-control" style="max-width:120px" type="number" min="1" name="absence_alert" value="<?= e(setting('absence_alert', '3')) ?>"></div>
      <button class="btn btn-primary">Bika igenamiterere</button>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="panel">
      <h3>Konti z'abaririmbyi</h3>
      <p class="muted">Abaririmbyi <?= $neverLogged ?> ntibarinjira na rimwe.</p>
      <?php if (file_exists($credFile)): ?>
        <p>Dosiye irimo amazina n'amagambo y'ibanga y'agateganyo yakozwe igihe sisitemu yashyirwagaho. Yikuremo, uyohereze buri muririmbyi ku giti cye, hanyuma uyisibe.</p>
        <a class="btn btn-primary mb-2" href="?creds=download"><i class="bi bi-download"></i> Kuramo (CSV/Excel)</a>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="del_creds"><button class="btn btn-outline-danger" data-confirm="Wamaze kuyikuramo? Nyuma yo gusiba ntizongera kuboneka.">Siba dosiye</button></form>
      <?php else: ?>
        <p class="small-note mb-0">Umuntu wibagiwe ijambo ry'ibanga: fungura umwirondoro we muri “Abaririmbyi”, ukande “Subiza ijambo ry'ibanga”.</p>
      <?php endif; ?>
    </div>
    <div class="panel">
      <h3>Ikirango cya ADEPR</h3>
      <p class="small-note mb-0">Shyira ikirango cyemewe cya ADEPR muri <code>assets/img/adepr-logo.png</code> ukoresheje File Manager ya cPanel. Kizagaragara ku ruhande no kuri raporo za PDF.</p>
    </div>
    <div class="panel">
      <h3>Ibyakozwe biheruka</h3>
      <ul class="list-clean small">
        <?php foreach ($logs as $l): ?><li><b><?= e($l['full_name'] ?? '—') ?></b> <?= e($l['action']) ?> <span class="muted"><?= e(mb_substr((string)$l['details'], 0, 60)) ?>, <?= ago($l['created_at']) ?></span></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
