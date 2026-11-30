<?php
$u = current_user();
$page = basename($_SERVER['SCRIPT_NAME']);
$unreadNotif = $u ? (int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]) : 0;
$unreadAnn = $u ? (int)val('SELECT COUNT(*) FROM announcements a LEFT JOIN announcement_reads r ON r.announcement_id = a.id AND r.user_id = ?
                         WHERE r.user_id IS NULL AND (a.expires_on IS NULL OR a.expires_on >= CURDATE())', [$u['id']]) : 0;
$pendingClaims = ($u && can('finance')) ? (int)val("SELECT COUNT(*) FROM claims WHERE status = 'pending'") : 0;

function adepr_logo(string $cls = 'adepr-logo'): string
{
    foreach (['png', 'jpg', 'svg', 'webp'] as $ext) {
        if (file_exists(APP_ROOT . "/assets/img/adepr-logo.$ext")) {
            return '<img class="' . $cls . '" src="assets/img/adepr-logo.' . $ext . '" alt="ADEPR">';
        }
    }
    return '<span class="' . $cls . ' adepr-text" title="Shyira ikirango cya ADEPR muri assets/img/adepr-logo.png">ADEPR</span>';
}

$nav = [
    ['Ahabanza', 'dashboard.php', 'house-door', true],
    ['Amatangazo', 'announcements.php', 'megaphone', true, $unreadAnn],
    ['Imisanzu yanjye', 'my_contributions.php', 'wallet2', true],
    ['Indirimbo', 'songs.php', 'music-note-beamed', true],
    ['Ibikorwa', 'activities.php', 'calendar-event', true],
    ['Amategeko n\'inyandiko', 'documents.php', 'journal-text', true],
    ['Abaririmbyi', 'members.php', 'people', true],
    '_Imari',
    ['Imisanzu (Dashboard)', 'contributions.php', 'graph-up-arrow', can('finance')],
    ['Kwandika ubwishyu', 'payments.php', 'cash-coin', can('finance')],
    ['Ibyemezo by\'ubwishyu', 'claims.php', 'patch-check', can('finance'), $pendingClaims],
    ['Imisanzu idasanzwe', 'campaigns.php', 'flag', true],
    ['Ibyasohotse', 'expenses.php', 'receipt', can('finance')],
    '_Ubuyobozi',
    ['Ubwitabire', 'attendance.php', 'clipboard-check', can('attendance')],
    ['Imyitwarire', 'discipline.php', 'shield-check', can('discipline')],
    ['Raporo', 'reports.php', 'file-earmark-bar-graph', can('reports')],
    ['Igenamiterere', 'settings.php', 'gear', can('settings')],
];
$wa = setting('whatsapp_link');
?><!doctype html>
<html lang="rw">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Ahabanza') . ' — Korali Isezerano') ?></title>
<link rel="icon" href="assets/img/isezerano-mark.svg">
<link href="assets/vendor/fonts/fonts.css" rel="stylesheet">
<link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/icons/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css?v=1" rel="stylesheet">
</head>
<body>
<?php if ($u): ?>
<div class="app">
  <aside class="side" id="side">
    <a class="brand" href="dashboard.php">
      <img src="assets/img/isezerano-mark.svg" alt="" class="brand-mark">
      <span><strong>Korali Isezerano</strong><small>ADEPR Nyarugenge</small></span>
    </a>
    <nav>
      <?php foreach ($nav as $item):
        if (is_string($item)) { echo '<div class="nav-group">' . e(substr($item, 1)) . '</div>'; continue; }
        if (!$item[3]) continue; ?>
        <a href="<?= $item[1] ?>" class="<?= $page === $item[1] ? 'active' : '' ?>">
          <i class="bi bi-<?= $item[2] ?>"></i><span><?= e($item[0]) ?></span>
          <?php if (!empty($item[4])): ?><b class="count"><?= (int)$item[4] ?></b><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <?php if ($wa): ?>
        <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="wa-link"><i class="bi bi-whatsapp"></i><span>Itsinda rya WhatsApp</span></a>
      <?php endif; ?>
    </nav>
    <div class="side-foot"><?= adepr_logo() ?><span>Paroisse ya Nyarugenge</span></div>
  </aside>
  <div class="main">
    <header class="top">
      <button class="btn-icon d-lg-none" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Fungura menu"><i class="bi bi-list"></i></button>
      <h1 class="top-title"><?= e($title ?? 'Ahabanza') ?></h1>
      <a href="notifications.php" class="btn-icon bell" aria-label="Imenyesha">
        <i class="bi bi-bell"></i><?php if ($unreadNotif): ?><b><?= $unreadNotif ?></b><?php endif; ?>
      </a>
      <div class="dropdown">
        <button class="me-btn" data-bs-toggle="dropdown">
          <span class="avatar"><?= e(mb_strtoupper(mb_substr($u['full_name'], 0, 1))) ?></span>
          <span class="d-none d-md-inline"><?= e($u['full_name']) ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li class="dropdown-header"><?= e(ROLE_LABELS[$u['role']]) ?></li>
          <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> Umwirondoro wanjye</a></li>
          <li><a class="dropdown-item" href="password.php"><i class="bi bi-key"></i> Hindura ijambo ry'ibanga</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Sohoka</a></li>
        </ul>
      </div>
    </header>
    <main class="content">
      <?php foreach (take_flashes() as [$t, $m]): ?>
        <div class="alert alert-<?= $t === 'error' ? 'danger' : e($t) ?> alert-dismissible fade show"><?= e($m) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endforeach; ?>
<?php endif; ?>
