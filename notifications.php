<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
if (get('go')) {
    $n = row('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int)get('go'), $u['id']]);
    if ($n) { q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$n['id']]); redirect($n['link'] && preg_match('#^[a-z_]+\.php#', $n['link']) ? $n['link'] : 'notifications.php'); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') { q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$u['id']]); redirect('notifications.php'); }
$list = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100', [$u['id']]);
$title = 'Imenyesha';
require __DIR__ . '/includes/header.php';
?>
<div class="panel" style="max-width:820px">
  <div class="panel-head"><h3>Imenyesha ryanjye</h3>
    <form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary">Byose nabisomye</button></form></div>
  <?php if (!$list): ?><p class="muted">Nta menyesha urabona.</p><?php endif; ?>
  <ul class="list-clean">
    <?php foreach ($list as $n): ?>
      <li><a href="?go=<?= $n['id'] ?>" class="text-decoration-none d-block" style="color:inherit">
        <b style="<?= $n['is_read'] ? 'font-weight:400' : '' ?>"><?= $n['is_read'] ? '' : '<span class="pill pill-orchid me-1">Gishya</span>' ?><?= e($n['title']) ?></b>
        <div class="small-note"><?= e($n['body']) ?> <span class="ms-1"><?= ago($n['created_at']) ?></span></div></a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php require __DIR__ . '/includes/footer.php';
