<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('songs_manage');
$id = (int)get('id');
$s = $id ? row('SELECT * FROM songs WHERE id = ?', [$id]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete' && $s) {
        foreach (rows('SELECT file_path FROM song_files WHERE song_id = ?', [$id]) as $f) @unlink(UPLOAD_DIR . '/' . $f['file_path']);
        q('DELETE FROM songs WHERE id = ?', [$id]);
        audit('song_delete', $s['title']);
        flash('success', 'Indirimbo yasibwe.');
        redirect('songs.php');
    }
    $data = [
        post('title'), post('composer') ?: null, in_array(post('song_key'), MUSIC_KEYS, true) ? post('song_key') : null,
        post('key_mode') === 'minor' ? 'minor' : 'major', post('tempo') ?: null, in_array(post('category'), SONG_CATS, true) ? post('category') : null,
        (string)($_POST['lyrics'] ?? ''), post('leader_notes') ?: null, post('first_sung') ?: null,
    ];
    if ($data[0] === '') { flash('error', 'Andika izina ry\'indirimbo.'); redirect('song_edit.php' . ($id ? "?id=$id" : '')); }
    if ($s) {
        q('UPDATE songs SET title=?, composer=?, song_key=?, key_mode=?, tempo=?, category=?, lyrics=?, leader_notes=?, first_sung=?, updated_at=NOW() WHERE id=?', array_merge($data, [$id]));
    } else {
        q('INSERT INTO songs (title, composer, song_key, key_mode, tempo, category, lyrics, leader_notes, first_sung, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)', array_merge($data, [$u['id']]));
        $id = (int)db()->lastInsertId();
        if (post('announce') === '1') notify_all('Indirimbo nshya: ' . $data[0], 'Dirigeant yashyizeho indirimbo nshya. Yumve, wige amagambo yayo.', "song.php?id=$id");
    }
    audit('song_save', $data[0]);
    flash('success', 'Indirimbo yabitswe. Ubu ushobora kongeramo amajwi n\'inyandiko za muzika.');
    redirect("song.php?id=$id");
}
$s = $s ?? ['title' => '', 'composer' => '', 'song_key' => '', 'key_mode' => 'major', 'tempo' => '', 'category' => '', 'lyrics' => '', 'leader_notes' => '', 'first_sung' => ''];
$title = $id ? 'Hindura indirimbo' : 'Indirimbo nshya';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="panel" style="max-width:900px">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label">Izina ry'indirimbo</label><input class="form-control" name="title" value="<?= e($s['title']) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Umuhimbyi</label><input class="form-control" name="composer" value="<?= e($s['composer']) ?>"></div>
    <div class="col-6 col-md-3"><label class="form-label">Inota (Key)</label><select class="form-select" name="song_key"><option value="">—</option><?php foreach (MUSIC_KEYS as $k): ?><option <?= $s['song_key'] === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-3"><label class="form-label">Major / Minor</label><select class="form-select" name="key_mode"><option value="major">Major</option><option value="minor" <?= $s['key_mode'] === 'minor' ? 'selected' : '' ?>>Minor</option></select></div>
    <div class="col-6 col-md-3"><label class="form-label">Umuvuduko (Tempo)</label><input class="form-control" name="tempo" value="<?= e($s['tempo']) ?>" placeholder="Urugero: 72 bpm, Andante"></div>
    <div class="col-6 col-md-3"><label class="form-label">Icyiciro</label><select class="form-select" name="category"><option value="">—</option><?php foreach (SONG_CATS as $c): ?><option <?= $s['category'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Amagambo y'indirimbo</label><textarea class="form-control" name="lyrics" rows="14" style="font-size:1.05rem"><?= e($s['lyrics']) ?></textarea></div>
    <div class="col-12"><label class="form-label">Inyandiko za Dirigeant (uko iririmbwa, aho amajwi yinjirira...)</label><textarea class="form-control" name="leader_notes" rows="4"><?= e($s['leader_notes']) ?></textarea></div>
    <div class="col-md-4"><label class="form-label">Yaririmbwe bwa mbere</label><input class="form-control" type="date" name="first_sung" value="<?= e($s['first_sung']) ?>"></div>
    <?php if (!$id): ?><div class="col-md-8 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="announce" value="1" id="an" checked><label class="form-check-label" for="an">Menyesha abaririmbyi bose ko hari indirimbo nshya</label></div></div><?php endif; ?>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Bika indirimbo</button><a class="btn btn-outline-secondary" href="<?= $id ? "song.php?id=$id" : 'songs.php' ?>">Reka</a></div>
</form>
<?php if ($id): ?>
<form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn-link text-danger" data-confirm="Siba iyi ndirimbo n'amajwi yayo yose? Ntibishobora gusubizwa.">Siba iyi ndirimbo</button></form>
<?php endif;
require __DIR__ . '/includes/footer.php';
