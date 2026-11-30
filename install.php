<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$lock = APP_ROOT . '/data/install.lock';
if (file_exists($lock)) {
    exit('Sisitemu yamaze gushyirwaho. Kugira ngo wongere uyishyireho, siba dosiye data/install.lock.');
}

$errors = [];
$done = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cfg = [
        'db_host' => post('db_host', 'localhost'),
        'db_name' => post('db_name'),
        'db_user' => post('db_user'),
        'db_pass' => (string)($_POST['db_pass'] ?? ''),
        'base_url' => rtrim(post('base_url'), '/'),
        'timezone' => 'Africa/Kigali',
        'max_upload_mb' => 40,
        'debug' => false,
    ];
    $adminName = post('admin_name');
    $adminUser = strtolower(post('admin_user'));
    $adminPass = (string)($_POST['admin_pass'] ?? '');

    if (!$cfg['db_name'] || !$cfg['db_user']) $errors[] = 'Uzuza izina rya database n\'ukoresha.';
    if (!$adminName || !preg_match('/^[a-z0-9._]{3,40}$/', $adminUser)) $errors[] = 'Izina ukoresha rigomba kuba inyuguti nto, imibare, akadomo cyangwa _ (inyuguti 3–40).';
    if (strlen($adminPass) < 8) $errors[] = 'Ijambo ry\'ibanga ry\'umuyobozi rigomba kugira nibura inyuguti 8.';

    if (!$errors) {
        try {
            $pdo = new PDO("mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset=utf8mb4", $cfg['db_user'], $cfg['db_pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        } catch (Throwable $ex) {
            $errors[] = 'Guhuza na database byanze: ' . $ex->getMessage();
        }
    }

    if (!$errors) {
        // Create tables
        $sql = file_get_contents(APP_ROOT . '/database/schema.sql');
        foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
            $stmt = trim(preg_replace('/^--.*$/m', '', $stmt));
            if ($stmt !== '') $pdo->exec($stmt);
        }

        // Settings
        $settings = [
            'choir_name' => 'Korali Isezerano',
            'church' => 'ADEPR Paroisse ya Nyarugenge',
            'whatsapp_link' => post('whatsapp_link'),
            'momo_number' => post('momo_number'),
            'momo_name' => post('momo_name'),
            'routine' => json_encode([
                ['day' => 2, 'time' => '17:30', 'label' => 'Imyitozo yo kuwa kabiri'],
                ['day' => 4, 'time' => '17:30', 'label' => 'Imyitozo yo kuwa kane'],
                ['day' => 6, 'time' => '15:00', 'label' => 'Imyitozo yo kuwa gatandatu'],
            ]),
            'absence_alert' => '3',
        ];
        $st = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
        foreach ($settings as $k => $v) $st->execute([$k, $v]);

        // Super admin
        $pdo->prepare("INSERT INTO users (full_name, username, password_hash, role, must_change_pw, monthly_amount) VALUES (?, ?, ?, 'super_admin', 0, 0)")
            ->execute([$adminName, $adminUser, password_hash($adminPass, PASSWORD_DEFAULT)]);

        // Import members from the January 2026 report
        $creds = [];
        $imported = 0;
        if (!empty($_POST['import_members']) && ($fh = fopen(APP_ROOT . '/data/members_seed.csv', 'r'))) {
            fgetcsv($fh);
            $used = [$adminUser => true];
            $ins = $pdo->prepare('INSERT INTO users (member_no, full_name, username, password_hash, monthly_amount, joined_on) VALUES (?, ?, ?, ?, ?, NULL)');
            $due = $pdo->prepare("INSERT IGNORE INTO dues (user_id, period, amount) VALUES (?, '2026-01', ?)");
            $pay = $pdo->prepare("INSERT INTO payments (user_id, period, amount, method, paid_on, note) VALUES (?, '2026-01', ?, 'Cash', '2026-01-31', 'Byavuye kuri raporo y\\'imisanzu ya Mutarama 2026')");
            while (($r = fgetcsv($fh)) !== false) {
                if (count($r) < 4) continue;
                [$no, $name, $amount, $paid] = $r;
                // username: first.last, unique
                $s = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', preg_replace('/\(.*?\)/', '', $name)) ?: $name);
                $parts = array_values(array_filter(preg_split('/[^a-z0-9]+/', $s)));
                $base = count($parts) > 1 ? $parts[0] . '.' . end($parts) : ($parts[0] ?? 'umuririmbyi');
                $un = $base; $i = 2;
                while (isset($used[$un])) $un = $base . $i++;
                $used[$un] = true;
                $pw = random_password();
                $ins->execute([(int)$no, $name, $un, password_hash($pw, PASSWORD_DEFAULT), (int)$amount]);
                $id = (int)$pdo->lastInsertId();
                $due->execute([$id, (int)$amount]);
                if ((int)$paid > 0) $pay->execute([$id, (int)$paid]);
                $creds[] = [$no, $name, $un, $pw];
                $imported++;
            }
            fclose($fh);
        }

        // Save credentials (data/ is blocked from the web)
        if ($creds) {
            $out = fopen(APP_ROOT . '/data/credentials.csv', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'Amazina', 'Izina ukoresha', 'Ijambo ry\'ibanga ry\'agateganyo']);
            foreach ($creds as $c) fputcsv($out, $c);
            fclose($out);
        }

        // Write config.php
        $php = "<?php\nreturn " . var_export($cfg, true) . ";\n";
        $configWritten = @file_put_contents(APP_ROOT . '/config.php', $php) !== false;
        if ($configWritten) @file_put_contents($lock, date('c'));
        $done = ['imported' => $imported, 'config' => $configWritten, 'php' => $php];
    }
}
?><!doctype html>
<html lang="rw"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gushyiraho sisitemu — Korali Isezerano</title>
<link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet"></head>
<body><div class="container py-5" style="max-width:760px">
<img src="assets/img/isezerano-logo.svg" alt="Korali Isezerano" style="height:70px" class="mb-4">
<?php if ($done): ?>
  <div class="panel">
    <h2>Byarangiye</h2>
    <p>Imbonerahamwe zose zashyizweho. Abaririmbyi <b><?= $done['imported'] ?></b> binjijwe hamwe n'imisanzu ya Mutarama 2026.</p>
    <?php if (!$done['config']): ?>
      <div class="alert alert-warning">Ntibyashobotse kwandika <code>config.php</code>. Kora dosiye <code>config.php</code> mu mizi y'urubuga ushyiremo ibi bikurikira, hanyuma ukore dosiye <code>data/install.lock</code>:</div>
      <pre class="p-3 bg-light border rounded"><?= e($done['php']) ?></pre>
    <?php endif; ?>
    <p>Amagambo y'ibanga y'agateganyo y'abaririmbyi bose ari muri <b>Igenamiterere → Konti z'abaririmbyi</b>. Buri wese azasabwa guhindura ijambo rye ry'ibanga ubwa mbere yinjiye.</p>
    <a class="btn btn-primary" href="login.php">Injira</a>
  </div>
<?php else: ?>
  <h1>Gushyiraho sisitemu</h1>
  <p class="muted">Ibi bikorwa rimwe gusa. Banza ukore database ya MySQL muri cPanel yawe (MySQL Databases), hanyuma wuzuze aya makuru.</p>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="panel">
    <h3>Database</h3>
    <div class="row g-3 mb-4">
      <div class="col-md-6"><label class="form-label">Host</label><input class="form-control" name="db_host" value="<?= e(post('db_host', 'localhost')) ?>"></div>
      <div class="col-md-6"><label class="form-label">Izina rya database</label><input class="form-control" name="db_name" value="<?= e(post('db_name')) ?>" required></div>
      <div class="col-md-6"><label class="form-label">Ukoresha database</label><input class="form-control" name="db_user" value="<?= e(post('db_user')) ?>" required></div>
      <div class="col-md-6"><label class="form-label">Ijambo ry'ibanga rya database</label><input class="form-control" type="password" name="db_pass"></div>
      <div class="col-12"><label class="form-label">Aderesi y'urubuga</label><input class="form-control" name="base_url" placeholder="https://isezerano.rw" value="<?= e(post('base_url')) ?>"></div>
    </div>
    <h3>Umuyobozi mukuru (Super Admin)</h3>
    <div class="row g-3 mb-4">
      <div class="col-md-12"><label class="form-label">Amazina yose</label><input class="form-control" name="admin_name" value="<?= e(post('admin_name')) ?>" required></div>
      <div class="col-md-6"><label class="form-label">Izina ukoresha</label><input class="form-control" name="admin_user" value="<?= e(post('admin_user', 'admin')) ?>" required></div>
      <div class="col-md-6"><label class="form-label">Ijambo ry'ibanga (nibura inyuguti 8)</label><input class="form-control" type="password" name="admin_pass" required minlength="8"></div>
    </div>
    <h3>Amakuru ya korali</h3>
    <div class="row g-3 mb-4">
      <div class="col-12"><label class="form-label">Link y'itsinda rya WhatsApp</label><input class="form-control" name="whatsapp_link" placeholder="https://chat.whatsapp.com/..." value="<?= e(post('whatsapp_link')) ?>"></div>
      <div class="col-md-6"><label class="form-label">Nimero ya MoMo yakira imisanzu</label><input class="form-control" name="momo_number" value="<?= e(post('momo_number')) ?>"></div>
      <div class="col-md-6"><label class="form-label">Izina riri kuri MoMo</label><input class="form-control" name="momo_name" value="<?= e(post('momo_name')) ?>"></div>
    </div>
    <div class="form-check mb-4">
      <input class="form-check-input" type="checkbox" name="import_members" id="im" value="1" checked>
      <label class="form-check-label" for="im">Injiza abaririmbyi 98 bari kuri raporo y'imisanzu ya Mutarama 2026 (hamwe n'ibyo batanze)</label>
    </div>
    <button class="btn btn-primary btn-lg">Shyiraho sisitemu</button>
  </form>
<?php endif; ?>
</div></body></html>
