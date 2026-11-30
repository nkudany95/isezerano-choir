<?php
declare(strict_types=1);

/* ---------- Output & DB shortcuts ---------- */

function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

function post(string $k, $default = '')
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}
function get(string $k, $default = '')
{
    $v = $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- Money & dates in Kinyarwanda ---------- */

function money($n): string
{
    return number_format((float)$n, 0, '.', ',') . ' Frw';
}

function months_rw(): array
{
    return [1 => 'Mutarama', 'Gashyantare', 'Werurwe', 'Mata', 'Gicurasi', 'Kamena',
        'Nyakanga', 'Kanama', 'Nzeri', 'Ukwakira', 'Ugushyingo', 'Ukuboza'];
}

function days_rw(): array
{
    // date('w'): 0 = Sunday
    return ['Ku cyumweru', 'Kuwa mbere', 'Kuwa kabiri', 'Kuwa gatatu', 'Kuwa kane', 'Kuwa gatanu', 'Kuwa gatandatu'];
}

function current_period(): string { return date('Y-m'); }

function valid_period(string $p): bool { return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p); }

function period_label(?string $p): string
{
    if (!$p || !valid_period($p)) return '—';
    [$y, $m] = explode('-', $p);
    return months_rw()[(int)$m] . ' ' . $y;
}

function period_range(string $from, string $to): array
{
    $out = [];
    if (!valid_period($from) || !valid_period($to) || $from > $to) return $out;
    $d = new DateTime($from . '-01');
    $end = new DateTime($to . '-01');
    while ($d <= $end && count($out) < 120) {
        $out[] = $d->format('Y-m');
        $d->modify('+1 month');
    }
    return $out;
}

function date_rw(?string $d, bool $withDay = false): string
{
    if (!$d) return '—';
    $t = strtotime($d);
    if (!$t) return e($d);
    $s = date('j', $t) . ' ' . months_rw()[(int)date('n', $t)] . ' ' . date('Y', $t);
    return $withDay ? days_rw()[(int)date('w', $t)] . ', ' . $s : $s;
}

function time_short(?string $t): string
{
    return $t ? substr($t, 0, 5) : '';
}

function ago(string $dt): string
{
    $diff = time() - strtotime($dt);
    if ($diff < 60) return 'ubu nyine';
    if ($diff < 3600) return 'hashize iminota ' . floor($diff / 60);
    if ($diff < 86400) return 'hashize amasaha ' . floor($diff / 3600);
    if ($diff < 172800) return 'ejo hashize';
    return date_rw(substr($dt, 0, 10));
}

/* ---------- Labels ---------- */

const ROLE_LABELS = [
    'super_admin' => 'Umuyobozi mukuru',
    'finance'     => 'Umubitsi (Imari)',
    'secretary'   => 'Umunyamabanga',
    'discipline'  => 'Ushinzwe imyitwarire',
    'dirigeant'   => 'Dirigeant',
    'member'      => 'Umuririmbyi',
];

const VOICES = ['Soprano', 'Alto', 'Tenor', 'Bass'];

const SESSION_TYPES = [
    'repetition' => 'Imyitozo (Repetition)',
    'service'    => 'Iteraniro / Kuririmba mu rusengero',
    'concert'    => 'Igitaramo',
    'meeting'    => 'Inama',
    'social'     => 'Igikorwa cy\'imibereho myiza',
    'other'      => 'Ikindi',
];

const ATT_STATUS = [
    'present' => ['Yaje', 'success'],
    'late'    => ['Yakerewe', 'warning'],
    'excused' => ['Afite uruhushya', 'info'],
    'absent'  => ['Ntiyaje', 'danger'],
];

const PAY_METHODS = ['Cash', 'MTN MoMo', 'Airtel Money', 'Banki'];

const MUSIC_KEYS = ['C', 'C#', 'Db', 'D', 'D#', 'Eb', 'E', 'F', 'F#', 'Gb', 'G', 'G#', 'Ab', 'A', 'A#', 'Bb', 'B'];

const ACTIVITY_CATS = [
    'social'  => 'Imibereho myiza',
    'meeting' => 'Inama',
    'event'   => 'Igitaramo / Ibirori',
    'trip'    => 'Urugendo / Ivugabutumwa',
    'other'   => 'Ibindi',
];

const DOC_CATS = [
    'amategeko'  => 'Amategeko shingiro',
    'amabwiriza' => 'Amabwiriza',
    'inyandiko'  => 'Inyandiko-mvugo z\'inama',
    'izindi'     => 'Izindi nyandiko',
];

const EXPENSE_CATS = ['Imyambaro', 'Ibikoresho bya muzika', 'Ingendo', 'Gufasha abanyamuryango', 'Ibirori', 'Itumanaho', 'Ibindi'];

function due_status(int $due, int $paid): array
{
    if ($paid > $due) return ['over', 'Yarenzeho', 'paid'];
    if ($due > 0 && $paid >= $due) return ['paid', 'Yishyuye', 'paid'];
    if ($paid > 0) return ['partial', 'Igice', 'partial'];
    return ['pending', 'Ntaratanga', 'pending'];
}

function status_badge(int $due, int $paid): string
{
    [, $label, $cls] = due_status($due, $paid);
    return '<span class="pill pill-' . $cls . '">' . $label . '</span>';
}

/* ---------- CSRF & flash ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_POST['csrf'] ?? '';
        if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
            http_response_code(419);
            exit('Igihe cy\'urupapuro cyarangiye. Subira inyuma ugerageze nanone.');
        }
    }
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- Settings ---------- */

function setting(string $k, $default = '')
{
    static $cache = null;
    if ($cache === null) {
        try { $cache = q('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR); }
        catch (Throwable $e) { $cache = []; }
    }
    return $cache[$k] ?? $default;
}
function set_setting(string $k, string $v): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
}

/* ---------- Notifications & audit ---------- */

function notify($userIds, string $title, string $body = '', string $link = ''): void
{
    $ids = is_array($userIds) ? $userIds : [$userIds];
    $st = db()->prepare('INSERT INTO notifications (user_id, title, body, link) VALUES (?, ?, ?, ?)');
    foreach (array_unique(array_map('intval', $ids)) as $id) {
        if ($id > 0) $st->execute([$id, mb_substr($title, 0, 200), mb_substr($body, 0, 500), $link]);
    }
}

function notify_roles(array $roles, string $title, string $body = '', string $link = ''): void
{
    $roles[] = 'super_admin';
    $in = implode(',', array_fill(0, count($roles), '?'));
    $ids = q("SELECT id FROM users WHERE status='active' AND role IN ($in)", $roles)->fetchAll(PDO::FETCH_COLUMN);
    notify($ids, $title, $body, $link);
}

function notify_all(string $title, string $body = '', string $link = ''): void
{
    $ids = q("SELECT id FROM users WHERE status='active'")->fetchAll(PDO::FETCH_COLUMN);
    notify($ids, $title, $body, $link);
}

function audit(string $action, string $details = ''): void
{
    try {
        q('INSERT INTO audit_log (user_id, action, details, ip) VALUES (?, ?, ?, ?)',
            [$_SESSION['uid'] ?? null, $action, mb_substr($details, 0, 500), $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $e) { /* never block the user on logging */ }
}

/* ---------- Uploads ---------- */

const UPLOAD_TYPES = [
    'image' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
    'doc'   => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'],
    'audio' => ['mp3', 'm4a', 'wav', 'ogg', 'aac', 'amr', 'opus', 'wma', 'flac'],
    'video' => ['mp4', 'webm', '3gp', 'mov'],
    'score' => ['pdf', 'jpg', 'jpeg', 'png', 'mscz', 'musicxml', 'mxl', 'mid', 'midi', 'sib'],
];

/**
 * Saves an uploaded file under uploads/<subdir>/ and returns
 * ['path' => relative path, 'name' => original name, 'mime' =>, 'size' =>] or null if no file sent.
 */
function handle_upload(string $field, string $subdir, array $groups, ?int $index = null): ?array
{
    global $CONFIG;
    $f = $_FILES[$field] ?? null;
    if (!$f) return null;
    if ($index !== null) {
        $f = ['name' => $f['name'][$index], 'tmp_name' => $f['tmp_name'][$index], 'error' => $f['error'][$index], 'size' => $f['size'][$index]];
    }
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Dosiye ntiyashoboye koherezwa (ishobora kuba nini cyane).');
    $max = (int)($CONFIG['max_upload_mb'] ?? 40) * 1024 * 1024;
    if ($f['size'] > $max) throw new RuntimeException('Dosiye irenze ingano yemewe (' . ($CONFIG['max_upload_mb'] ?? 40) . ' MB).');

    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $allowed = [];
    foreach ($groups as $g) $allowed = array_merge($allowed, UPLOAD_TYPES[$g] ?? []);
    if (!in_array($ext, $allowed, true)) throw new RuntimeException('Ubwoko bwa dosiye ".' . e($ext) . '" ntibwemewe.');

    $dir = UPLOAD_DIR . '/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Kubika dosiye byanze.');

    $mime = function_exists('mime_content_type') ? (mime_content_type($dir . '/' . $name) ?: '') : '';
    return ['path' => $subdir . '/' . $name, 'name' => mb_substr(basename($f['name']), 0, 250), 'mime' => $mime, 'size' => (int)$f['size']];
}

function file_url(?string $path, bool $download = false): string
{
    if (!$path) return '#';
    return 'download.php?f=' . rawurlencode($path) . ($download ? '&dl=1' : '');
}

function file_ext(?string $path): string { return strtolower(pathinfo((string)$path, PATHINFO_EXTENSION)); }
function is_image(?string $path): bool { return in_array(file_ext($path), UPLOAD_TYPES['image'], true); }

/* ---------- Members & contributions logic ---------- */

function make_username(string $fullName): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $fullName) ?: $fullName;
    $s = strtolower(preg_replace('/\(.*?\)/', '', $s));
    $parts = array_values(array_filter(preg_split('/[^a-z0-9]+/', $s)));
    $base = $parts ? (count($parts) > 1 ? $parts[0] . '.' . end($parts) : $parts[0]) : 'umuririmbyi';
    $base = substr($base, 0, 40);
    $u = $base; $i = 2;
    while (val('SELECT COUNT(*) FROM users WHERE username = ?', [$u])) { $u = $base . $i++; }
    return $u;
}

function random_password(int $len = 8): string
{
    $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
    $p = '';
    for ($i = 0; $i < $len; $i++) $p .= $chars[random_int(0, strlen($chars) - 1)];
    return $p;
}

/** Creates the month's dues for every active member who doesn't have one yet. */
function ensure_period_dues(string $period): int
{
    if (!valid_period($period)) return 0;
    return q("INSERT IGNORE INTO dues (user_id, period, amount)
              SELECT id, ?, monthly_amount FROM users WHERE status = 'active' AND monthly_amount > 0", [$period])->rowCount();
}

/** Expected / paid totals for a list of periods, optionally for one member. */
function contribution_totals(array $periods, ?int $userId = null): array
{
    if (!$periods) return ['expected' => 0, 'paid' => 0, 'remaining' => 0, 'over' => 0];
    $in = implode(',', array_fill(0, count($periods), '?'));
    $p = $periods; $uf = '';
    if ($userId) { $uf = ' AND user_id = ?'; $p[] = $userId; }
    $exp = (int)val("SELECT COALESCE(SUM(amount),0) FROM dues WHERE period IN ($in)$uf", $p);
    $paid = (int)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE campaign_id IS NULL AND period IN ($in)$uf", $p);
    // Remaining is per-member-per-month: overpayment by one member does not cover another member's debt
    $rem = (int)val("SELECT COALESCE(SUM(GREATEST(d.amount - COALESCE(x.paid,0), 0)),0)
        FROM dues d LEFT JOIN (SELECT user_id, period, SUM(amount) paid FROM payments WHERE campaign_id IS NULL GROUP BY user_id, period) x
          ON x.user_id = d.user_id AND x.period = d.period
        WHERE d.period IN ($in)" . ($userId ? ' AND d.user_id = ?' : ''), $p);
    return ['expected' => $exp, 'paid' => $paid, 'remaining' => $rem, 'over' => max(0, $paid - ($exp - $rem))];
}

/** Per-member rows for a set of periods: due, paid, remaining. */
function contribution_rows(array $periods, string $statusFilter = ''): array
{
    if (!$periods) return [];
    $in = implode(',', array_fill(0, count($periods), '?'));
    $sql = "SELECT u.id, u.member_no, u.full_name, u.voice, u.phone, u.monthly_amount,
              COALESCE(d.due,0) due, COALESCE(p.paid,0) paid
            FROM users u
            LEFT JOIN (SELECT user_id, SUM(amount) due FROM dues WHERE period IN ($in) GROUP BY user_id) d ON d.user_id = u.id
            LEFT JOIN (SELECT user_id, SUM(amount) paid FROM payments WHERE campaign_id IS NULL AND period IN ($in) GROUP BY user_id) p ON p.user_id = u.id
            WHERE (d.due IS NOT NULL OR p.paid IS NOT NULL)
            ORDER BY u.full_name";
    $out = [];
    foreach (rows($sql, array_merge($periods, $periods)) as $r) {
        $r['due'] = (int)$r['due']; $r['paid'] = (int)$r['paid'];
        if ($r['due'] === 0 && $r['paid'] === 0) continue;
        $r['remaining'] = $r['due'] - $r['paid'];
        $r['state'] = due_status($r['due'], $r['paid'])[0];
        if ($statusFilter === '' || $statusFilter === $r['state'] || ($statusFilter === 'paid' && $r['state'] === 'over')) $out[] = $r;
    }
    return $out;
}

function campaign_share(array $c, int $userId): int
{
    if ($c['share_mode'] === 'custom') {
        return (int)val('SELECT amount FROM campaign_shares WHERE campaign_id = ? AND user_id = ?', [$c['id'], $userId]);
    }
    return (int)$c['default_share'];
}

function whatsapp_share_url(string $text): string
{
    return 'https://wa.me/?text=' . rawurlencode($text);
}

function nl2p(string $s): string
{
    return nl2br(e($s));
}

/** The covenant-arc gauge (three bands like the logo), filled to $pct percent. */
function arc_gauge(float $pct, string $label): string
{
    $p = max(0, min(100, $pct));
    $bands = [[90, '#E8664F'], [74, '#C964C4'], [58, '#4F6EF0']];
    $svg = '<svg viewBox="0 0 220 120" aria-hidden="true">';
    foreach ($bands as [$r, $c]) {
        $d = sprintf('M%d 110 A%d %d 0 0 1 %d 110', 110 - $r, $r, $r, 110 + $r);
        $svg .= '<path d="' . $d . '" fill="none" stroke="#E6E9F2" stroke-width="12" stroke-linecap="round"/>';
        $svg .= '<path d="' . $d . '" fill="none" stroke="' . $c . '" stroke-width="12" stroke-linecap="round" pathLength="100" stroke-dasharray="' . $p . ' 100"' . ($p == 0 ? ' stroke-opacity="0"' : '') . '/>';
    }
    $svg .= '</svg>';
    return '<div class="arc-wrap" role="img" aria-label="' . e($label) . ': ' . round($p) . '%">' . $svg
        . '<div class="arc-pct">' . round($p) . '%</div><div class="arc-lbl">' . e($label) . '</div></div>';
}

/** Routine rehearsals from settings: [['day'=>2,'time'=>'17:30','label'=>...], ...] */
function routine(): array
{
    return json_decode((string)setting('routine', '[]'), true) ?: [];
}

/** Next routine rehearsal as ['ts' => timestamp, 'label' => ...] */
function next_rehearsal(): ?array
{
    $best = null;
    foreach (routine() as $r) {
        for ($i = 0; $i < 8; $i++) {
            $ts = strtotime("+$i day", strtotime('today'));
            if ((int)date('w', $ts) !== (int)$r['day']) continue;
            $at = strtotime(date('Y-m-d', $ts) . ' ' . $r['time']);
            if ($at + 2 * 3600 < time()) continue; // still show while the rehearsal is running
            if (!$best || $at < $best['ts']) $best = ['ts' => $at, 'label' => $r['label'], 'time' => $r['time']];
            break;
        }
    }
    return $best;
}

/** Finance changes a member's monthly amount; history is kept. */
function change_monthly_amount(int $userId, int $new, string $reason, bool $applyThisMonth): void
{
    $old = (int)val('SELECT monthly_amount FROM users WHERE id = ?', [$userId]);
    if ($old === $new) return;
    q('UPDATE users SET monthly_amount = ? WHERE id = ?', [$new, $userId]);
    q('INSERT INTO amount_history (user_id, old_amount, new_amount, effective_period, reason, changed_by) VALUES (?, ?, ?, ?, ?, ?)',
        [$userId, $old, $new, $applyThisMonth ? current_period() : date('Y-m', strtotime('first day of next month')), $reason ?: null, uid()]);
    if ($applyThisMonth) q('UPDATE dues SET amount = ? WHERE user_id = ? AND period = ?', [$new, $userId, current_period()]);
    notify($userId, 'Umusanzu wawe wa buri kwezi wahinduwe',
        'Wavuye kuri ' . money($old) . ' ujya kuri ' . money($new) . ($applyThisMonth ? ' guhera uku kwezi.' : ' guhera ukwezi gutaha.'), 'my_contributions.php');
    audit('amount_change', "user $userId: $old -> $new");
}

function record_payment(int $userId, ?string $period, ?int $campaignId, int $amount, string $method, string $ref, string $date, string $note, ?int $claimId = null): void
{
    if ($period) ensure_period_dues($period);
    q('INSERT INTO payments (user_id, period, campaign_id, amount, method, reference, paid_on, claim_id, note, recorded_by) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$userId, $campaignId ? null : $period, $campaignId, $amount, $method, $ref ?: null, $date, $claimId, $note ?: null, uid()]);
    $what = $campaignId ? '“' . val('SELECT title FROM campaigns WHERE id = ?', [$campaignId]) . '”' : 'umusanzu wa ' . period_label($period);
    notify($userId, 'Ubwishyu bwawe bwakiriwe', money($amount) . " ya $what byanditswe. Murakoze!", $campaignId ? "campaign.php?id=$campaignId" : 'my_contributions.php');
    audit('payment', "user $userId " . ($campaignId ? "campaign $campaignId" : $period) . " $amount");
}

const SONG_CATS = ['Guhimbaza', 'Kuramya', 'Ivugabutumwa', 'Gushima', 'Noheli', 'Pasika', 'Ubukwe', 'Guherekeza', 'Ibindi'];
const SONG_PARTS = ['Bose', 'Soprano', 'Alto', 'Tenor', 'Bass', 'Piano/Umuziki'];
