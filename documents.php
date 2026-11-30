<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$admin = can('documents');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin) {
    if (post('action') === 'delete') {
        $d = row('SELECT * FROM documents WHERE id = ?', [(int)post('id')]);
        if ($d) { if ($d['file']) @unlink(UPLOAD_DIR . '/' . $d['file']); q('DELETE FROM documents WHERE id = ?', [$d['id']]); flash('success', 'Inyandiko yasibwe.'); }
        redirect('documents.php');
    }
    if (post('title') === '') { flash('error', 'Andika umutwe w\'inyandiko.'); redirect('documents.php'); }
    try { $f = handle_upload('file', 'documents', ['doc', 'image']); }
    catch (RuntimeException $ex) { flash('error', $ex->getMessage()); redirect('documents.php'); }
    $cat = array_key_exists(post('category'), DOC_CATS) ? post('category') : 'izindi';
    q('INSERT INTO documents (title, category, body, file, created_by) VALUES (?,?,?,?,?)', [post('title'), $cat, (string)($_POST['body'] ?? '') ?: null, $f['path'] ?? null, $u['id']]);
    if (post('notify') === '1') notify_all('Inyandiko nshya: ' . post('title'), DOC_CATS[$cat], 'documents.php');
    flash('success', 'Inyandiko yabitswe.');
    redirect('documents.php');
}

$cat = array_key_exists(get('cat'), DOC_CATS) ? get('cat') : '';
$docs = rows('SELECT * FROM documents' . ($cat ? ' WHERE category = ?' : '') . ' ORDER BY category, created_at DESC', $cat ? [$cat] : []);
$open = (int)get('id');
$title = 'Amategeko n\'inyandiko';
require __DIR__ . '/includes/header.php';
?>
<ul class="nav nav-pills mb-3 flex-wrap">
  <li class="nav-item"><a class="nav-link <?= $cat === '' ? 'active' : '' ?>" href="documents.php">Zose</a></li>
  <?php foreach (DOC_CATS as $k => $l): ?><li class="nav-item"><a class="nav-link <?= $cat === $k ? 'active' : '' ?>" href="?cat=<?= $k ?>"><?= e($l) ?></a></li><?php endforeach; ?>
</ul>
<div class="row g-3">
  <div class="<?= $admin ? 'col-lg-7' : 'col-12' ?>">
    <div class="panel">
      <?php if (!$docs): ?><p class="muted">Nta nyandiko irashyirwamo.</p><?php endif; ?>
      <div class="accordion accordion-flush" id="docs">
      <?php foreach ($docs as $d): ?>
        <div class="accordion-item">
          <h3 class="accordion-header"><button class="accordion-button <?= $open === (int)$d['id'] ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#d<?= $d['id'] ?>">
            <span><b><?= e($d['title']) ?></b><br><span class="small-note"><?= e(DOC_CATS[$d['category']] ?? '') ?>, <?= date_rw(substr($d['created_at'], 0, 10)) ?></span></span></button></h3>
          <div id="d<?= $d['id'] ?>" class="accordion-collapse collapse <?= $open === (int)$d['id'] ? 'show' : '' ?>" data-bs-parent="#docs"><div class="accordion-body">
            <?php if ($d['body']): ?><div class="ann-body mb-2"><?= e($d['body']) ?></div><?php endif; ?>
            <?php if ($d['file']): ?><a class="btn btn-sm btn-outline-primary" href="<?= file_url($d['file']) ?>" target="_blank"><i class="bi bi-file-earmark-text"></i> Fungura dosiye</a><?php endif; ?>
            <?php if ($admin): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $d['id'] ?>"><button class="btn btn-sm btn-link text-danger" data-confirm="Siba iyi nyandiko?">Siba</button></form><?php endif; ?>
          </div></div>
        </div>
      <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php if ($admin): ?>
  <div class="col-lg-5">
    <form method="post" enctype="multipart/form-data" class="panel">
      <?= csrf_field() ?>
      <h3>Ongeramo inyandiko</h3>
      <div class="mb-3"><label class="form-label">Umutwe</label><input class="form-control" name="title" required></div>
      <div class="mb-3"><label class="form-label">Icyiciro</label><select class="form-select" name="category"><?php foreach (DOC_CATS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label">Ibikubiyemo (wandike cyangwa wometse dosiye)</label><textarea class="form-control" name="body" rows="8"></textarea></div>
      <div class="mb-3"><label class="form-label">Dosiye (PDF, Word...)</label><input class="form-control" type="file" name="file"></div>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="notify" value="1" id="nt"><label class="form-check-label" for="nt">Menyesha abaririmbyi bose</label></div>
      <button class="btn btn-primary w-100">Bika inyandiko</button>
    </form>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
