<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$id = (int)get('id');
$s = row('SELECT * FROM songs WHERE id = ?', [$id]);
if (!$s) redirect('songs.php');
$mgr = can('songs_manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mgr) {
    $action = post('action');
    if ($action === 'upload') {
        $kind = in_array(post('kind'), ['audio', 'score', 'video', 'other'], true) ? post('kind') : 'audio';
        $part = in_array(post('part'), SONG_PARTS, true) ? post('part') : 'Bose';
        $groups = ['audio' => ['audio'], 'score' => ['score'], 'video' => ['video'], 'other' => ['doc', 'image', 'audio', 'score']][$kind];
        $n = 0;
        try {
            $count = is_array($_FILES['files']['name'] ?? null) ? count($_FILES['files']['name']) : 0;
            for ($i = 0; $i < $count; $i++) {
                $f = handle_upload('files', 'songs', $groups, $i);
                if (!$f) continue;
                q('INSERT INTO song_files (song_id, kind, part, label, file_path, original_name, mime, size, uploaded_by) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$id, $kind, $part, post('label') ?: null, $f['path'], $f['name'], $f['mime'], $f['size'], $u['id']]);
                $n++;
            }
            flash('success', "Dosiye $n zongewemo.");
        } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); }
    }
    if ($action === 'del_file') {
        $f = row('SELECT * FROM song_files WHERE id = ? AND song_id = ?', [(int)post('fid'), $id]);
        if ($f) { @unlink(UPLOAD_DIR . '/' . $f['file_path']); q('DELETE FROM song_files WHERE id = ?', [$f['id']]); flash('success', 'Dosiye yasibwe.'); }
    }
    if ($action === 'performed' && post('performed_on')) {
        q('INSERT INTO song_performances (song_id, performed_on, occasion, created_by) VALUES (?,?,?,?)', [$id, post('performed_on'), post('occasion') ?: null, $u['id']]);
        flash('success', 'Byanditswe.');
    }
    redirect("song.php?id=$id");
}

$files = rows('SELECT * FROM song_files WHERE song_id = ? ORDER BY kind, FIELD(part, ' . implode(',', array_fill(0, count(SONG_PARTS), '?')) . '), created_at', array_merge([$id], SONG_PARTS));
$audio = array_filter($files, fn($f) => $f['kind'] === 'audio');
$scores = array_filter($files, fn($f) => $f['kind'] !== 'audio');
$perfs = rows('SELECT * FROM song_performances WHERE song_id = ? ORDER BY performed_on DESC LIMIT 20', [$id]);
$title = $s['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div class="d-flex gap-3 align-items-center">
      <span class="key-badge" style="min-width:3.4rem;height:3.4rem;font-size:1.4rem"><?= e($s['song_key'] ?: '?') ?><?= $s['key_mode'] === 'minor' ? 'm' : '' ?></span>
      <div><h2 class="mb-0"><?= e($s['title']) ?></h2>
        <div class="muted"><?= e(implode(', ', array_filter([$s['composer'], $s['category'], $s['tempo'], $s['song_key'] ? 'Inota: ' . $s['song_key'] . ' ' . ($s['key_mode'] === 'minor' ? 'minor' : 'major') : null]))) ?></div></div>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Capa amagambo</button>
      <?php if ($mgr): ?><a class="btn btn-primary" href="song_edit.php?id=<?= $id ?>">Hindura</a><?php endif; ?>
    </div>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="panel">
      <h3>Amagambo</h3>
      <?= $s['lyrics'] ? '<div class="lyrics">' . e($s['lyrics']) . '</div>' : '<p class="muted">Amagambo ntarashyirwamo.</p>' ?>
    </div>
    <?php if ($s['leader_notes']): ?><div class="panel"><h3>Inyandiko za Dirigeant</h3><div class="ann-body"><?= nl2p($s['leader_notes']) ?></div></div><?php endif; ?>
  </div>
  <div class="col-lg-5">
    <div class="panel">
      <h3>Amajwi</h3>
      <?php if (!$audio): ?><p class="muted">Nta jwi rirashyirwaho.</p><?php endif; ?>
      <?php foreach ($audio as $f): ?>
        <div class="audio-row">
          <div class="w-100 d-flex justify-content-between"><b><?= e($f['part']) ?></b><span class="small-note"><?= e($f['label'] ?: $f['original_name']) ?></span></div>
          <audio controls preload="none" src="<?= file_url($f['file_path']) ?>"></audio>
          <a href="<?= file_url($f['file_path'], true) ?>" title="Kuramo"><i class="bi bi-download"></i></a>
          <?php if ($mgr): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="del_file"><input type="hidden" name="fid" value="<?= $f['id'] ?>"><button class="btn btn-sm btn-link text-danger p-0" data-confirm="Siba iri jwi?"><i class="bi bi-trash"></i></button></form><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="panel">
      <h3>Inyandiko za muzika (Partitions)</h3>
      <?php if (!$scores): ?><p class="muted">Nta partition irashyirwaho.</p><?php endif; ?>
      <ul class="list-clean">
      <?php foreach ($scores as $f): ?>
        <li class="d-flex justify-content-between gap-2 align-items-center">
          <a href="<?= file_url($f['file_path']) ?>" target="_blank"><i class="bi bi-file-music"></i> <?= e($f['label'] ?: $f['original_name']) ?></a>
          <span><span class="pill pill-orchid"><?= e($f['part']) ?></span>
          <?php if ($mgr): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="del_file"><input type="hidden" name="fid" value="<?= $f['id'] ?>"><button class="btn btn-sm btn-link text-danger p-0" data-confirm="Siba iyi dosiye?"><i class="bi bi-trash"></i></button></form><?php endif; ?></span>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>
    <?php if ($mgr): ?>
    <form method="post" enctype="multipart/form-data" class="panel no-print">
      <?= csrf_field() ?><input type="hidden" name="action" value="upload">
      <h3>Ongeramo dosiye</h3>
      <div class="row g-2 mb-2">
        <div class="col-6"><label class="form-label">Ubwoko</label><select class="form-select" name="kind"><option value="audio">Ijwi (record)</option><option value="score">Partition / Notes</option><option value="video">Video</option><option value="other">Ikindi</option></select></div>
        <div class="col-6"><label class="form-label">Ijwi rya nde</label><select class="form-select" name="part"><?php foreach (SONG_PARTS as $p): ?><option><?= $p ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="mb-2"><label class="form-label">Igisobanuro (si ngombwa)</label><input class="form-control" name="label" placeholder="Urugero: Imyitozo ya 12/11"></div>
      <div class="mb-3"><input class="form-control" type="file" name="files[]" multiple></div>
      <button class="btn btn-orchid w-100">Ohereza</button>
      <p class="small-note mt-2 mb-0">Amajwi: mp3, m4a, wav, ogg, opus (WhatsApp voice). Partitions: pdf, ifoto, MuseScore, MIDI.</p>
    </form>
    <?php endif; ?>
    <div class="panel">
      <h3>Igihe yaririmbiwe</h3>
      <?php if ($s['first_sung']): ?><p class="small-note">Bwa mbere: <?= date_rw($s['first_sung']) ?></p><?php endif; ?>
      <ul class="list-clean"><?php foreach ($perfs as $p): ?><li><?= date_rw($p['performed_on']) ?><?= $p['occasion'] ? ', ' . e($p['occasion']) : '' ?></li><?php endforeach; ?></ul>
      <?php if ($mgr): ?>
      <form method="post" class="d-flex gap-2 mt-2 no-print"><?= csrf_field() ?><input type="hidden" name="action" value="performed">
        <input class="form-control" type="date" name="performed_on" value="<?= date('Y-m-d') ?>"><input class="form-control" name="occasion" placeholder="Aho"><button class="btn btn-outline-primary">Andika</button></form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
