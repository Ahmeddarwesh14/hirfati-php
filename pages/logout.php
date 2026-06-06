<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
sessionStart();
verifyCsrf(); // CSRF check for POST; GET allowed for simplicity in nav links
logout();
header('Location: /index.php');
exit;
