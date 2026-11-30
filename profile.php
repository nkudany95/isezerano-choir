<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $voice = in_array(post('voice'), VOICES, true) ? post('voice') : '';
    $birth = post('birth_date') ?: null;
    q('UPDATE users SET phone = ?, email = ?, voice = ?, birth_date = ? WHERE id = ?',
        [post('phone') ?: null, post('email') ?: null, $voice, $birth, $u['id']]);
    flash('success', 'Umwirondoro wawe wabitswe.');
    redirect('profile.php');
}
$title = 'Umwirondoro wanjye';
require __DIR__ . '/includes/header.php';
?>
<div class="panel" style="max-width:640px">
  <div class="d-flex gap-3 align-items-center mb-4">
    <span class="avatar" style="width:56px;height:56px;font-size:1.4rem"><?= e(mb_substr($u['full_name'], 0, 1)) ?></span>
    <div><h2 class="mb-0"><?= e($u['full_name']) ?></h2>
      <span class="muted"><?= e(ROLE_LABELS[$u['role']]) ?><?= $u['member_no'] ? ', No ' . (int)$u['member_no'] : '' ?>, izina ukoresha: <b><?= e($u['username']) ?></b></span></div>
  </div>
  <form method="post" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-md-6"><label class="form-label">Telefoni</label><input class="form-control" name="phone" value="<?= e($u['phone']) ?>" inputmode="tel"></div>
    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($u['email']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Ijwi</label>
      <select class="form-select" name="voice"><option value="">—</option>
        <?php foreach (VOICES as $v): ?><option <?= $u['voice'] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-md-6"><label class="form-label">Itariki y'amavuko</label><input class="form-control" type="date" name="birth_date" value="<?= e($u['birth_date']) ?>"></div>
    <div class="col-12"><p class="small-note mb-2">Umusanzu wawe wa buri kwezi ni <b><?= money($u['monthly_amount']) ?></b>. Kuwuhindura bisabwa umubitsi.</p>
      <button class="btn btn-primary">Bika impinduka</button></div>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php';
