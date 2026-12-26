<?php
/** php tools/create-staff.php "Full name" email role "password"   (roles: admin, admissions, accountant, principal, management) */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/portal.php';
[$self, $name, $email, $role, $pw] = array_pad($argv, 5, '');
if (!$pw || strlen($pw) < 8 || !isset(STAFF_ROLES[$role]) || !filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Usage: php tools/create-staff.php \"Full name\" email role \"password (8+ chars)\"\nRoles: " . implode(', ', array_keys(STAFF_ROLES)) . "\n"); exit(1); }
echo 'Created staff account #' . staff_create($name, $email, $role, $pw) . " ($role)\n";
