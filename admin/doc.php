<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
if (!can('applications.view')) { http_response_code(403); exit('Not allowed.'); }
$d = one('SELECT * FROM documents WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$d) { http_response_code(404); exit('Not found.'); }
stream_document($d);
