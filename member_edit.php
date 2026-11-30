<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
if (!can('members_manage') && !can('finance')) { require_perm('members_manage'); }

$id = (int)get('id');
$m = $id ? row('SELECT * FROM users WHERE id = ?', [$id]) : null;
if ($id && !$m) redirect('members.php');
$canInfo = can('members_manage');
$canAmount = can('finance');
$canRole = can('roles');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action', 'save');

    if ($action === 'reset_pw' && $m && $canInfo) {
        if ($m['role'] === 'super_admin' && !$canRole) { flash('error', 'Ntiwemerewe guhindura konti y\'umuyobozi mukuru.'); redirect("member.php?id=$id"); }
        $pw = random_password();
        q('UPDATE users SET password_hash = ?, must_change_pw = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        audit('password_reset', "user $id");
        flash('success', "Ijambo ry'ibanga rishya rya {$m['full_name']}: $pw (izina ukoresha: {$m['username']}). Ribwire nyiraryo, azasabwa kurihindura.");
        redirect("member.php?id=$id");
    }

    $name = post('full_name');
    if ($canInfo && $name === '') { flash('error', 'Andika amazina y\'umuririmbyi.'); redirect('member_edit.php' . ($id ? "?id=$id" : '')); }

    if ($canInfo) {
        $voice = in_array(post('voice'), VOICES, true) ? post('voice') : '';
        $gender = in_array(post('gender'), ['F', 'M'], true) ? post('gender') : '';
        $status = post('status') === 'inactive' ? 'inactive' : 'active';
        $fields = [
            'full_name' => $name, 'member_no' => post('member_no') !== '' ? (int)post('member_no') : null,
            'voice' => $voice, 'gender' => $gender, 'phone' => post('phone') ?: null, 'email' => post('email') ?: null,
            'birth_date' => post('birth_date') ?: null, 'joined_on' => post('joined_on') ?: null, 'status' => $status,
        ];
        if ($canRole && array_key_exists(post('role'), ROLE_LABELS)) $fields['role'] = post('role');
    }

    if (!$m) {
        if (!$canInfo) redirect('members.php');
        $username = make_username($name);
        $pw = random_password();
        $fields['username'] = $username;
        $fields['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        $fields['monthly_amount'] = $canAmount ? max(0, (int)post('monthly_amount', 2000)) : 2000;
        $cols = implode(',', array_keys($fields));
        q("INSERT INTO users ($cols) VALUES (" . implode(',', array_fill(0, count($fields), '?')) . ')', array_values($fields));
        $id = (int)db()->lastInsertId();
        audit('member_add', $name);
        flash('success', "$name yongewemo. Izina ukoresha: $username, ijambo ry'ibanga ry'agateganyo: $pw");
        redirect("member.php?id=$id");
    }

    if ($canInfo) {
        if ($m['role'] === 'super_admin' && !$canRole) unset($fields['role']);
        if ($m['id'] === $u['id']) { unset($fields['role']); $fields['status'] = 'active'; } // never lock yourself out
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
        q("UPDATE users SET $set WHERE id = ?", array_merge(array_values($fields), [$id]));
    }
    if ($canAmount && post('monthly_amount') !== '') {
        change_monthly_amount($id, max(0, (int)post('monthly_amount')), post('amount_reason'), post('apply_now') === '1');
    }
    audit('member_edit', "user $id");
    flash('success', 'Amakuru yabitswe.');
    redirect("member.php?id=$id");
}

$m = $m ?? ['full_name' => '', 'member_no' => '', 'voice' => '', 'gender' => '', 'phone' => '', 'email' => '', 'birth_date' => '', 'joined_on' => date('Y-m-d'), 'status' => 'active', 'role' => 'member', 'monthly_amount' => 2000];
$title = $id ? 'Hindura amakuru' : 'Umuririmbyi mushya';
require __DIR__ . '/includes/header.php';
$dis = $canInfo ? '' : 'disabled';
?>
<form method="post" class="panel" style="max-width:820px">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label">Amazina yose</label><input class="form-control" name="full_name" value="<?= e($m['full_name']) ?>" required <?= $dis ?>></div>
    <div class="col-md-4"><label class="form-label">Nomero</label><input class="form-control" type="number" name="member_no" value="<?= e($m['member_no']) ?>" <?= $dis ?>></div>
    <div class="col-md-4"><label class="form-label">Ijwi</label>
      <select class="form-select" name="voice" <?= $dis ?>><option value="">—</option><?php foreach (VOICES as $v): ?><option <?= $m['voice'] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Igitsina</label>
      <select class="form-select" name="gender" <?= $dis ?>><option value="">—</option><option value="F" <?= $m['gender'] === 'F' ? 'selected' : '' ?>>Gore</option><option value="M" <?= $m['gender'] === 'M' ? 'selected' : '' ?>>Gabo</option></select></div>
    <div class="col-md-4"><label class="form-label">Uko ahagaze</label>
      <select class="form-select" name="status" <?= $dis ?>><option value="active">Arakora</option><option value="inactive" <?= $m['status'] === 'inactive' ? 'selected' : '' ?>>Ntagikora</option></select></div>
    <div class="col-md-6"><label class="form-label">Telefoni</label><input class="form-control" name="phone" value="<?= e($m['phone']) ?>" <?= $dis ?>></div>
    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($m['email']) ?>" <?= $dis ?>></div>
    <div class="col-md-6"><label class="form-label">Itariki y'amavuko</label><input class="form-control" type="date" name="birth_date" value="<?= e($m['birth_date']) ?>" <?= $dis ?>></div>
    <div class="col-md-6"><label class="form-label">Yinjiye muri korali</label><input class="form-control" type="date" name="joined_on" value="<?= e($m['joined_on']) ?>" <?= $dis ?>></div>
    <?php if ($canRole): ?>
    <div class="col-md-6"><label class="form-label">Inshingano muri sisitemu</label>
      <select class="form-select" name="role"><?php foreach (ROLE_LABELS as $k => $l): ?><option value="<?= $k ?>" <?= $m['role'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
  </div>

  <?php if ($canAmount): ?>
  <hr class="my-4">
  <h3>Umusanzu wa buri kwezi</h3>
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">Amafaranga (Frw)</label><input class="form-control" type="number" min="0" step="500" name="monthly_amount" value="<?= (int)$m['monthly_amount'] ?>"></div>
    <?php if ($id): ?>
    <div class="col-md-8"><label class="form-label">Impamvu y'ihinduka</label><input class="form-control" name="amount_reason" placeholder="Urugero: yabisabye mu nama ya komite"></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="apply_now" value="1" id="an" checked><label class="form-check-label" for="an">Bikurikizwe guhera uku kwezi (<?= e(period_label(current_period())) ?>)</label></div></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary"><?= $id ? 'Bika impinduka' : 'Ongeraho umuririmbyi' ?></button>
    <a class="btn btn-outline-secondary" href="<?= $id ? "member.php?id=$id" : 'members.php' ?>">Reka</a>
  </div>
</form>
<?php require __DIR__ . '/includes/footer.php';
