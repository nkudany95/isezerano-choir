<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
global $CONFIG;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && can('announce')) {
    if (post('action') === 'delete') {
        q('DELETE FROM announcements WHERE id = ?', [(int)post('id')]);
        flash('success', 'Itangazo ryasibwe.');
        redirect('announcements.php');
    }
    if (post('title') === '' || post('body') === '') { flash('error', 'Andika umutwe n\'ibikubiye mu itangazo.'); redirect('announcements.php#new'); }
    try { $f = handle_upload('attachment', 'announcements', ['image', 'doc']); }
    catch (RuntimeException $ex) { flash('error', $ex->getMessage()); redirect('announcements.php#new'); }
    $prio = in_array(post('priority'), ['normal', 'important', 'urgent'], true) ? post('priority') : 'normal';
    q('INSERT INTO announcements (title, body, priority, attachment, expires_on, created_by) VALUES (?,?,?,?,?,?)',
        [post('title'), post('body'), $prio, $f['path'] ?? null, post('expires_on') ?: null, $u['id']]);
    $aid = (int)db()->lastInsertId();
    q('INSERT IGNORE INTO announcement_reads (announcement_id, user_id) VALUES (?, ?)', [$aid, $u['id']]);
    notify_all('Itangazo: ' . post('title'), mb_substr(post('body'), 0, 160), "announcements.php#a$aid");
    audit('announcement', post('title'));
    flash('success', 'Itangazo ryatangajwe. Abaririmbyi bose barabona imenyesha. Ushobora no kurisangiza kuri WhatsApp.');
    redirect("announcements.php#a$aid");
}

$admin = can('announce');
$list = rows('SELECT a.*, u.full_name author, r.user_id IS NOT NULL is_read FROM announcements a
    LEFT JOIN users u ON u.id = a.created_by
    LEFT JOIN announcement_reads r ON r.announcement_id = a.id AND r.user_id = ?
    ' . ($admin ? '' : 'WHERE a.expires_on IS NULL OR a.expires_on >= CURDATE() ') . 'ORDER BY a.created_at DESC LIMIT 100', [$u['id']]);
// Viewing the page marks everything shown as read
$st = db()->prepare('INSERT IGNORE INTO announcement_reads (announcement_id, user_id) VALUES (?, ?)');
foreach ($list as $a) if (!$a['is_read']) $st->execute([$a['id'], $u['id']]);
q("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND link LIKE 'announcements.php%'", [$u['id']]);

$site = rtrim($CONFIG['base_url'] ?? '', '/');
$title = 'Amatangazo';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="<?= $admin ? 'col-lg-7' : 'col-lg-9' ?>">
    <div class="panel">
      <?php if (!$list): ?><div class="empty"><p>Nta tangazo rirahari.</p></div><?php endif; ?>
      <?php foreach ($list as $a):
        $expired = $a['expires_on'] && $a['expires_on'] < date('Y-m-d');
        $waText = "*Korali Isezerano: {$a['title']}*\n\n{$a['body']}" . ($site ? "\n\n$site/announcements.php" : ''); ?>
        <article class="ann <?= e($a['priority']) ?> <?= $a['is_read'] ? '' : 'unread' ?>" id="a<?= $a['id'] ?>">
          <h3><?= e($a['title']) ?></h3>
          <div class="small-note mb-2"><?= e($a['author'] ?? '') ?>, <?= ago($a['created_at']) ?>
            <?= $a['priority'] === 'urgent' ? '<span class="pill pill-pending">Byihutirwa</span>' : ($a['priority'] === 'important' ? '<span class="pill pill-partial">Ni ingenzi</span>' : '') ?>
            <?= $expired ? '<span class="pill pill-muted">Ryarangiye</span>' : '' ?></div>
          <div class="ann-body"><?= e($a['body']) ?></div>
          <?php if ($a['attachment']): ?>
            <div class="mt-2"><?php if (is_image($a['attachment'])): ?><img src="<?= file_url($a['attachment']) ?>" class="img-fluid rounded border" style="max-height:360px" alt=""><?php else: ?><a href="<?= file_url($a['attachment']) ?>" target="_blank"><i class="bi bi-paperclip"></i> Fungura dosiye yometseho</a><?php endif; ?></div>
          <?php endif; ?>
          <div class="d-flex gap-2 mt-2">
            <a class="btn btn-sm btn-wa" target="_blank" rel="noopener" href="<?= e(whatsapp_share_url($waText)) ?>"><i class="bi bi-whatsapp"></i> Sangiza kuri WhatsApp</a>
            <?php if ($admin): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn btn-sm btn-link text-danger" data-confirm="Siba iri tangazo?">Siba</button></form><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
  <?php if ($admin): ?>
  <div class="col-lg-5">
    <form method="post" enctype="multipart/form-data" class="panel" id="new">
      <?= csrf_field() ?>
      <h3>Tangaza itangazo</h3>
      <div class="mb-3"><label class="form-label">Umutwe</label><input class="form-control" name="title" required></div>
      <div class="mb-3"><label class="form-label">Ibikubiyemo</label><textarea class="form-control" name="body" rows="6" required></textarea></div>
      <div class="row g-3 mb-3">
        <div class="col-6"><label class="form-label">Uburemere</label><select class="form-select" name="priority"><option value="normal">Bisanzwe</option><option value="important">Ni ingenzi</option><option value="urgent">Byihutirwa</option></select></div>
        <div class="col-6"><label class="form-label">Rirangira</label><input class="form-control" type="date" name="expires_on"></div>
      </div>
      <div class="mb-3"><label class="form-label">Dosiye cyangwa ifoto</label><input class="form-control" type="file" name="attachment" accept="image/*,.pdf,.doc,.docx"></div>
      <button class="btn btn-primary w-100">Tangaza</button>
      <p class="small-note mt-2 mb-0">Buri muririmbyi azabona imenyesha igihe yinjiye. Nyuma yo gutangaza, kanda “Sangiza kuri WhatsApp” kugira ngo urishyire mu itsinda.</p>
    </form>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
