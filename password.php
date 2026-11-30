<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$first = (bool)$u['must_change_pw'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cur = (string)($_POST['current'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    $rep = (string)($_POST['repeat'] ?? '');
    if (!password_verify($cur, $u['password_hash'])) flash('error', 'Ijambo ry\'ibanga usanganywe si ryo.');
    elseif (strlen($new) < 6) flash('error', 'Ijambo ry\'ibanga rishya rigomba kugira nibura inyuguti 6.');
    elseif ($new !== $rep) flash('error', 'Amagambo y\'ibanga mashya ntahura.');
    elseif ($new === $cur) flash('error', 'Hitamo ijambo ry\'ibanga ritandukanye n\'iryo wari ufite.');
    else {
        q('UPDATE users SET password_hash = ?, must_change_pw = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        audit('password_change');
        flash('success', 'Ijambo ry\'ibanga ryahinduwe.');
        redirect('dashboard.php');
    }
    redirect('password.php');
}
$title = 'Hindura ijambo ry\'ibanga';
require __DIR__ . '/includes/header.php';
?>
<div class="panel" style="max-width:520px">
  <?php if ($first): ?>
    <h2>Murakaza neza, <?= e(explode(' ', $u['full_name'])[0]) ?></h2>
    <p class="muted">Mbere yo gukomeza, hitamo ijambo ry'ibanga ryawe bwite. Ijambo ry'agateganyo wahawe ntirizongera gukora.</p>
  <?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Ijambo ry'ibanga usanganywe</label><input class="form-control" type="password" name="current" required autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label">Ijambo ry'ibanga rishya</label><input class="form-control" type="password" name="new" required minlength="6" autocomplete="new-password"></div>
    <div class="mb-4"><label class="form-label">Subiramo ijambo ry'ibanga rishya</label><input class="form-control" type="password" name="repeat" required minlength="6" autocomplete="new-password"></div>
    <button class="btn btn-primary">Bika ijambo ry'ibanga</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php';
