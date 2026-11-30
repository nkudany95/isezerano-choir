<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/reports.php';
require __DIR__ . '/includes/export_lib.php';
$type = get('type');
$u = require_login();
if (!can('reports') && !($type === 'campaign' && can('finance'))) require_perm('reports');
if (!array_key_exists($type, REPORT_TYPES)) redirect('reports.php');

$r = build_report($type, $_GET);
audit('export', $type . ' ' . get('format'));
match (get('format')) {
    'pdf' => output_pdf($r),
    'csv' => output_csv($r),
    default => output_xlsx($r),
};
