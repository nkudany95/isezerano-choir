<?php
declare(strict_types=1);

const REPORT_TYPES = [
    'contributions' => 'Imisanzu ya buri kwezi',
    'payments'      => 'Ubwishyu bwose bwakiriwe (ku matariki)',
    'attendance'    => 'Ubwitabire (incamake kuri buri muririmbyi)',
    'absences'      => 'Abasibye / abakerewe kuri buri gikorwa',
    'campaign'      => 'Umusanzu udasanzwe',
    'members'       => 'Urutonde rw\'abaririmbyi',
];

/**
 * Returns ['title','subtitle','headers','rows','totals','money' => [col indexes], 'landscape' => bool]
 */
function build_report(string $type, array $p): array
{
    $r = ['title' => REPORT_TYPES[$type] ?? 'Raporo', 'subtitle' => '', 'headers' => [], 'rows' => [], 'totals' => null, 'money' => [], 'landscape' => false];

    if ($type === 'contributions') {
        $from = valid_period($p['from'] ?? '') ? $p['from'] : current_period();
        $to = valid_period($p['to'] ?? '') ? $p['to'] : $from;
        if ($from > $to) [$from, $to] = [$to, $from];
        $periods = period_range($from, $to);
        $status = $p['status'] ?? '';
        $list = contribution_rows($periods, $status);
        $perMonth = count($periods) > 1 && count($periods) <= 12;
        $paidBy = [];
        if ($perMonth) {
            $in = implode(',', array_fill(0, count($periods), '?'));
            foreach (rows("SELECT user_id, period, SUM(amount) s FROM payments WHERE campaign_id IS NULL AND period IN ($in) GROUP BY user_id, period", $periods) as $x) {
                $paidBy[$x['user_id']][$x['period']] = (int)$x['s'];
            }
        }
        $r['subtitle'] = (count($periods) > 1 ? period_label($from) . ' kugeza ' . period_label($to) : period_label($from))
            . ($status ? ', ' . ['paid' => 'abishyuye', 'partial' => 'abatanze igice', 'pending' => 'abataratanga', 'over' => 'abarenzeho'][$status] : '');
        $r['headers'] = array_merge(['No', 'Amazina', 'Icyiciro'], $perMonth ? array_map(fn($x) => mb_substr(period_label($x), 0, 3) . ' ' . substr($x, 2, 2), $periods) : [], ['Agomba', 'Yatanze', 'Asigaye', 'Imiterere']);
        $tot = array_fill(0, count($r['headers']), 0);
        foreach ($list as $x) {
            $row = [$x['member_no'], $x['full_name'], (int)$x['monthly_amount']];
            if ($perMonth) foreach ($periods as $pp) $row[] = $paidBy[$x['id']][$pp] ?? 0;
            array_push($row, $x['due'], $x['paid'], $x['remaining'], due_status($x['due'], $x['paid'])[1]);
            $r['rows'][] = $row;
            for ($i = 3; $i < count($row) - 1; $i++) $tot[$i] += $row[$i];
        }
        $tot[0] = ''; $tot[1] = 'IGITERANYO (' . count($list) . ')'; $tot[2] = ''; $tot[count($tot) - 1] = '';
        $r['totals'] = $tot;
        $r['money'] = range(2, count($r['headers']) - 2);
        $r['landscape'] = $perMonth;
    }

    if ($type === 'payments') {
        [$df, $dt] = report_dates($p);
        $r['subtitle'] = date_rw($df) . ' kugeza ' . date_rw($dt);
        $r['headers'] = ['Itariki', 'Amazina', 'Ni iki', 'Uburyo', 'Nomero', 'Amafaranga'];
        $sum = 0;
        foreach (rows('SELECT p.*, u.full_name, c.title camp FROM payments p JOIN users u ON u.id = p.user_id LEFT JOIN campaigns c ON c.id = p.campaign_id
                       WHERE p.paid_on BETWEEN ? AND ? ORDER BY p.paid_on, u.full_name', [$df, $dt]) as $x) {
            $r['rows'][] = [date('d/m/Y', strtotime($x['paid_on'])), $x['full_name'], $x['campaign_id'] ? $x['camp'] : 'Umusanzu ' . period_label($x['period']), $x['method'], (string)$x['reference'], (int)$x['amount']];
            $sum += (int)$x['amount'];
        }
        $r['totals'] = ['', 'IGITERANYO (' . count($r['rows']) . ')', '', '', '', $sum];
        $r['money'] = [5];
    }

    if ($type === 'attendance') {
        [$df, $dt] = report_dates($p);
        $typeF = array_key_exists($p['stype'] ?? '', SESSION_TYPES) ? $p['stype'] : '';
        $sessions = (int)val('SELECT COUNT(*) FROM att_sessions WHERE session_date BETWEEN ? AND ?' . ($typeF ? ' AND type = ?' : ''), $typeF ? [$df, $dt, $typeF] : [$df, $dt]);
        $r['subtitle'] = date_rw($df) . ' kugeza ' . date_rw($dt) . ($typeF ? ', ' . SESSION_TYPES[$typeF] : '') . ", ibikorwa $sessions";
        $r['headers'] = ['Amazina', 'Ijwi', 'Ibikorwa', 'Yaje', 'Yakerewe', 'Uruhushya', 'Ntiyaje', 'Ubwitabire'];
        $params = [$df, $dt]; if ($typeF) $params[] = $typeF;
        $tot = ['IGITERANYO', '', 0, 0, 0, 0, 0, ''];
        foreach (rows("SELECT u.full_name, u.voice, COUNT(a.status) t, SUM(a.status='present') p, SUM(a.status='late') l, SUM(a.status='excused') x, SUM(a.status='absent') ab
                       FROM users u JOIN attendance a ON a.user_id = u.id JOIN att_sessions s ON s.id = a.session_id
                       WHERE s.session_date BETWEEN ? AND ?" . ($typeF ? ' AND s.type = ?' : '') . "
                       GROUP BY u.id ORDER BY (SUM(a.status IN ('present','late')) / COUNT(*)) DESC, u.full_name", $params) as $x) {
            $rate = $x['t'] ? round(($x['p'] + $x['l']) / $x['t'] * 100) : 0;
            $r['rows'][] = [$x['full_name'], $x['voice'], (int)$x['t'], (int)$x['p'], (int)$x['l'], (int)$x['x'], (int)$x['ab'], $rate . '%'];
            foreach ([2 => 't', 3 => 'p', 4 => 'l', 5 => 'x', 6 => 'ab'] as $i => $k) $tot[$i] += (int)$x[$k];
        }
        $tot[7] = $tot[2] ? round(($tot[3] + $tot[4]) / $tot[2] * 100) . '%' : '';
        $r['totals'] = $tot;
    }

    if ($type === 'absences') {
        [$df, $dt] = report_dates($p);
        $sts = array_values(array_intersect((array)($p['sts'] ?? ['absent']), array_keys(ATT_STATUS))) ?: ['absent'];
        $in = implode(',', array_fill(0, count($sts), '?'));
        $r['subtitle'] = date_rw($df) . ' kugeza ' . date_rw($dt) . ', ' . implode(', ', array_map(fn($s) => ATT_STATUS[$s][0], $sts));
        $r['headers'] = ['Itariki', 'Igikorwa', 'Amazina', 'Ijwi', 'Imiterere', 'Icyitonderwa'];
        foreach (rows("SELECT s.session_date, s.title, u.full_name, u.voice, a.status, a.note FROM attendance a
                       JOIN att_sessions s ON s.id = a.session_id JOIN users u ON u.id = a.user_id
                       WHERE s.session_date BETWEEN ? AND ? AND a.status IN ($in) ORDER BY s.session_date, s.id, u.full_name", array_merge([$df, $dt], $sts)) as $x) {
            $r['rows'][] = [date('d/m/Y', strtotime($x['session_date'])), $x['title'], $x['full_name'], $x['voice'], ATT_STATUS[$x['status']][0], (string)$x['note']];
        }
        $r['totals'] = ['', 'IGITERANYO', count($r['rows']), '', '', ''];
    }

    if ($type === 'campaign') {
        $c = row('SELECT * FROM campaigns WHERE id = ?', [(int)($p['id'] ?? 0)]);
        if ($c) {
            $r['title'] = $c['title'];
            $r['subtitle'] = 'Umusanzu udasanzwe, ' . date_rw($c['start_date']) . ' kugeza ' . date_rw($c['end_date']);
            $r['headers'] = ['Amazina', 'Agomba', 'Yatanze', 'Asigaye', 'Imiterere'];
            $def = $c['share_mode'] === 'custom' ? 0 : (int)$c['default_share'];
            $tot = ['IGITERANYO', 0, 0, 0, ''];
            foreach (rows("SELECT u.full_name, COALESCE(s.amount, ?) share, COALESCE(p.paid,0) paid FROM users u
                LEFT JOIN campaign_shares s ON s.campaign_id = ? AND s.user_id = u.id
                LEFT JOIN (SELECT user_id, SUM(amount) paid FROM payments WHERE campaign_id = ? GROUP BY user_id) p ON p.user_id = u.id
                WHERE u.status = 'active' OR p.paid IS NOT NULL ORDER BY u.full_name", [$def, $c['id'], $c['id']]) as $x) {
                $left = $c['share_mode'] === 'free' ? 0 : max(0, $x['share'] - $x['paid']);
                $r['rows'][] = [$x['full_name'], (int)$x['share'], (int)$x['paid'], $left, $c['share_mode'] === 'free' ? ($x['paid'] ? 'Yatanze' : '') : due_status((int)$x['share'], (int)$x['paid'])[1]];
                $tot[1] += (int)$x['share']; $tot[2] += (int)$x['paid']; $tot[3] += $left;
            }
            $r['totals'] = $tot;
            $r['money'] = [1, 2, 3];
        }
    }

    if ($type === 'members') {
        $r['subtitle'] = 'Abaririmbyi bakora, ' . date_rw(date('Y-m-d'));
        $r['headers'] = ['No', 'Amazina', 'Ijwi', 'Telefoni', 'Inshingano', 'Umusanzu', 'Izina ukoresha'];
        foreach (rows("SELECT * FROM users WHERE status = 'active' ORDER BY full_name") as $x) {
            $r['rows'][] = [$x['member_no'], $x['full_name'], $x['voice'], (string)$x['phone'], ROLE_LABELS[$x['role']], (int)$x['monthly_amount'], $x['username']];
        }
        $r['totals'] = ['', 'IGITERANYO (' . count($r['rows']) . ')', '', '', '', array_sum(array_column($r['rows'], 5)), ''];
        $r['money'] = [5];
    }
    return $r;
}

function report_dates(array $p): array
{
    $df = preg_match('/^\d{4}-\d{2}-\d{2}$/', $p['dfrom'] ?? '') ? $p['dfrom'] : date('Y-m-01');
    $dt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $p['dto'] ?? '') ? $p['dto'] : date('Y-m-d');
    if ($df > $dt) [$df, $dt] = [$dt, $df];
    return [$df, $dt];
}
