<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$qText = get('q');
$key = in_array(get('key'), MUSIC_KEYS, true) ? get('key') : '';
$cat = in_array(get('cat'), SONG_CATS, true) ? get('cat') : '';
$where = []; $p = [];
if ($qText !== '') { $where[] = '(s.title LIKE ? OR s.lyrics LIKE ? OR s.composer LIKE ?)'; array_push($p, "%$qText%", "%$qText%", "%$qText%"); }
if ($key) { $where[] = 's.song_key = ?'; $p[] = $key; }
if ($cat) { $where[] = 's.category = ?'; $p[] = $cat; }
$songs = rows('SELECT s.*, (SELECT COUNT(*) FROM song_files f WHERE f.song_id = s.id AND f.kind = \'audio\') audios,
    (SELECT COUNT(*) FROM song_files f WHERE f.song_id = s.id AND f.kind = \'score\') scores,
    (SELECT MAX(performed_on) FROM song_performances sp WHERE sp.song_id = s.id) last_sung
    FROM songs s' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY s.title', $p);
$total = (int)val('SELECT COUNT(*) FROM songs');
$title = 'Indirimbo';
require __DIR__ . '/includes/header.php';
?>
<form class="panel d-flex flex-wrap gap-2 align-items-end" method="get">
  <div class="flex-grow-1"><label class="form-label">Shakisha (izina, amagambo, umuhimbyi)</label><input class="form-control" name="q" value="<?= e($qText) ?>" placeholder="Urugero: Yesu ni mwiza"></div>
  <div><label class="form-label">Inota (Key)</label><select class="form-select" name="key"><option value="">Zose</option><?php foreach (MUSIC_KEYS as $k): ?><option <?= $key === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select></div>
  <div><label class="form-label">Icyiciro</label><select class="form-select" name="cat"><option value="">Byose</option><?php foreach (SONG_CATS as $c): ?><option <?= $cat === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-primary">Shakisha</button>
  <?php if (can('songs_manage')): ?><a class="btn btn-orchid" href="song_edit.php"><i class="bi bi-plus-lg"></i> Indirimbo nshya</a><?php endif; ?>
</form>
<div class="panel">
  <h3><?= count($songs) ?> <?= count($songs) !== $total ? "kuri $total" : '' ?> indirimbo</h3>
  <?php if (!$songs): ?>
    <div class="empty"><p><?= $total ? 'Nta ndirimbo ihuye n\'ibyo ushaka.' : 'Nta ndirimbo irashyirwamo.' ?></p>
      <?php if (!$total && can('songs_manage')): ?><a class="btn btn-primary" href="song_edit.php">Ongeramo indirimbo ya mbere</a><?php endif; ?></div>
  <?php endif; ?>
  <?php foreach ($songs as $s): ?>
    <a class="song-item" href="song.php?id=<?= $s['id'] ?>">
      <span class="key-badge"><?= e($s['song_key'] ?: '?') ?><?= $s['key_mode'] === 'minor' ? 'm' : '' ?></span>
      <span class="flex-grow-1">
        <span class="song-title d-block"><?= e($s['title']) ?></span>
        <span class="small-note"><?= e($s['composer'] ?: '') ?><?= $s['category'] ? ($s['composer'] ? ', ' : '') . e($s['category']) : '' ?><?= $s['last_sung'] ? ', iheruka kuririmbwa ' . date_rw($s['last_sung']) : '' ?></span>
      </span>
      <span class="small-note text-nowrap"><?= $s['audios'] ? '<i class="bi bi-headphones"></i> ' . (int)$s['audios'] : '' ?> <?= $s['scores'] ? '<i class="bi bi-file-music"></i> ' . (int)$s['scores'] : '' ?></span>
    </a>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
