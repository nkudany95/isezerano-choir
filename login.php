<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = strtolower(post('username'));
    $password = (string)($_POST['password'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $recent = (int)val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)', [$ip]);
    if ($recent >= 8) {
        $error = 'Wagerageje kenshi. Tegereza iminota 15 mbere yo kongera kugerageza.';
    } else {
        $u = row("SELECT * FROM users WHERE username = ? AND status = 'active'", [$username]);
        if ($u && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            $_SESSION['last_seen'] = time();
            q('UPDATE users SET last_login = NOW() WHERE id = ?', [$u['id']]);
            q('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
            }
            audit('login');
            $to = $_SESSION['after_login'] ?? 'dashboard.php';
            unset($_SESSION['after_login']);
            redirect(preg_match('#^/?[a-z_]+\.php#', ltrim(parse_url($to, PHP_URL_PATH) ?? '', '/')) ? $to : 'dashboard.php');
        }
        q('INSERT INTO login_attempts (username, ip) VALUES (?, ?)', [$username, $ip]);
        $error = 'Izina ukoresha cyangwa ijambo ry\'ibanga si byo.';
    }
}
$routine = json_decode(setting('routine', '[]'), true) ?: [];
?><!doctype html>
<html lang="rw">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Injira — Korali Isezerano</title>
<link rel="icon" href="assets/img/isezerano-mark.svg">
<link href="assets/vendor/fonts/fonts.css" rel="stylesheet">
<link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css?v=1" rel="stylesheet">
</head>
<body>
<div class="login">
  <div class="login-photo">
    <div class="cap">
      <h2>“Isezerano ryanjye nzarikomeza”</h2>
      <p>Korali Isezerano, ADEPR Paroisse ya Nyarugenge</p>
    </div>
  </div>
  <div class="login-form">
    <div class="logos">
      <img class="full" src="assets/img/isezerano-logo.svg" alt="Korali Isezerano">
    </div>
    <h1>Murakaza neza</h1>
    <p class="muted mb-4">Injira ukoresheje izina n'ijambo ry'ibanga wahawe n'ubuyobozi bwa korali.</p>
    <?php if (get('timeout')): ?><div class="alert alert-info">Wasohowe kuko umaze igihe utagira icyo ukora. Ongera winjire.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="u">Izina ukoresha</label>
        <input class="form-control form-control-lg" id="u" name="username" autocapitalize="none" autocomplete="username" required value="<?= e(post('username')) ?>">
      </div>
      <div class="mb-4">
        <label class="form-label" for="p">Ijambo ry'ibanga</label>
        <input class="form-control form-control-lg" id="p" type="password" name="password" autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary btn-lg w-100">Injira</button>
    </form>
    <p class="small-note mt-3">Wibagiwe ijambo ry'ibanga? Saba umunyamabanga cyangwa umuyobozi mukuru kurigusubiza.</p>
    <?php if ($routine): ?>
    <div class="routine">
      <b>Imyitozo isanzwe:</b>
      <?php foreach ($routine as $i => $r): ?><?= $i ? ', ' : ' ' ?><?= e(days_rw()[$r['day']]) ?> saa <?= e($r['time']) ?><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
