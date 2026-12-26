<?php
// Usage: php admin/make-hash.php "your password"
// Paste the output into includes/config.local.php as 'admin_password_hash'.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
echo password_hash($argv[1] ?? '', PASSWORD_DEFAULT), PHP_EOL;
