<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
$g = require_guardian();
$doc = one('SELECT d.* FROM documents d JOIN applications a ON a.id = d.application_id WHERE d.id = ? AND a.guardian_id = ?', [(int)($_GET['id'] ?? 0), $g['id']]);
if (!$doc) { http_response_code(404); exit('Not found.'); }
stream_document($doc);
