<?php
declare(strict_types=1);

const PERMISSIONS = [
    'finance'         => ['super_admin', 'finance'],
    'attendance'      => ['super_admin', 'secretary', 'discipline'],
    'reports'         => ['super_admin', 'finance', 'secretary', 'discipline'],
    'members_manage'  => ['super_admin', 'secretary'],
    'roles'           => ['super_admin'],
    'songs_manage'    => ['super_admin', 'dirigeant'],
    'announce'        => ['super_admin', 'finance', 'secretary', 'discipline', 'dirigeant'],
    'activities'      => ['super_admin', 'secretary'],
    'documents'       => ['super_admin', 'secretary', 'discipline'],
    'discipline'      => ['super_admin', 'discipline'],
    'settings'        => ['super_admin'],
];

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = !empty($_SESSION['uid'])
            ? row("SELECT * FROM users WHERE id = ? AND status = 'active'", [$_SESSION['uid']])
            : null;
    }
    return $u;
}

function uid(): int { return (int)($_SESSION['uid'] ?? 0); }

function can(string $perm): bool
{
    $u = current_user();
    return $u && in_array($u['role'], PERMISSIONS[$perm] ?? [], true);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    // Idle timeout: 2 hours
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 7200) {
        session_destroy();
        redirect('login.php?timeout=1');
    }
    $_SESSION['last_seen'] = time();
    $page = basename($_SERVER['SCRIPT_NAME']);
    if ($u['must_change_pw'] && !in_array($page, ['password.php', 'logout.php'], true)) {
        redirect('password.php?first=1');
    }
    csrf_check();
    return $u;
}

function require_perm(string $perm): array
{
    $u = require_login();
    if (!can($perm)) {
        http_response_code(403);
        $title = 'Ntiwemerewe';
        require APP_ROOT . '/includes/header.php';
        echo '<div class="empty"><h2>Ntiwemerewe gufungura uru rupapuro</h2><p>Uru rupapuro rugenewe abafite izindi nshingano. Niba utekereza ko ari ikosa, vugana n\'umuyobozi mukuru.</p><a class="btn btn-primary" href="dashboard.php">Subira ahabanza</a></div>';
        require APP_ROOT . '/includes/footer.php';
        exit;
    }
    return $u;
}
