<?php
// Serves uploaded files only to logged-in members (uploads/ is not directly reachable).
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$rel = (string)get('f');
$path = realpath(UPLOAD_DIR . '/' . $rel);
$base = realpath(UPLOAD_DIR);
if (!$path || !$base || strpos($path, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) { http_response_code(404); exit('Dosiye ntiyabonetse.'); }

// Payment proofs and receipts are private to the owner and finance
if (str_starts_with($rel, 'proofs/') && !can('finance')) {
    $owner = val('SELECT COUNT(*) FROM claims WHERE user_id = ? AND proof_file = ?', [$u['id'], $rel])
          + val('SELECT COUNT(*) FROM claim_messages m JOIN claims c ON c.id = m.claim_id WHERE c.user_id = ? AND m.file = ?', [$u['id'], $rel]);
    if (!$owner) { http_response_code(403); exit('Ntiwemerewe.'); }
}
if (str_starts_with($rel, 'receipts/') && !can('finance')) { http_response_code(403); exit('Ntiwemerewe.'); }

$mime = function_exists('mime_content_type') ? (mime_content_type($path) ?: 'application/octet-stream') : 'application/octet-stream';
$size = filesize($path);
$name = basename($path);
$orig = val('SELECT original_name FROM song_files WHERE file_path = ?', [$rel]);
if ($orig) $name = $orig;

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Accept-Ranges: bytes');
header('Content-Disposition: ' . (get('dl') ? 'attachment' : 'inline') . '; filename="' . str_replace('"', '', $name) . '"');
header('Cache-Control: private, max-age=86400');

// Range support so audio can be seeked on phones
$start = 0; $end = $size - 1;
if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
    if ($m[1] !== '') $start = (int)$m[1];
    if ($m[2] !== '') $end = min((int)$m[2], $size - 1);
    if ($m[1] === '' && $m[2] !== '') { $start = max(0, $size - (int)$m[2]); $end = $size - 1; }
    if ($start > $end) { http_response_code(416); exit; }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}
header('Content-Length: ' . ($end - $start + 1));
session_write_close();
$fh = fopen($path, 'rb');
fseek($fh, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($fh)) { $chunk = fread($fh, min(8192, $left)); echo $chunk; $left -= strlen($chunk); flush(); }
fclose($fh);
