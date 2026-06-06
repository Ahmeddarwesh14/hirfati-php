<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'msg' => 'Method Not Allowed'], 405);
}

requireCraftsman();
verifyCsrf();

$user        = currentUser();
$craftsmanId = (int)($_POST['craftsman_id'] ?? 0);

$craftsman = getCraftsman($craftsmanId);
if (!$craftsman || (int)$craftsman['user_id'] !== (int)$user['id']) {
    jsonResponse(['ok' => false, 'msg' => 'غير مصرح.'], 403);
}

$newVal = $craftsman['is_available'] ? 0 : 1;
query("UPDATE craftsmen SET is_available = ? WHERE id = ?", [$newVal, $craftsmanId]);

jsonResponse([
    'ok'          => true,
    'is_available'=> $newVal,
    'label'       => $newVal ? 'متاح الآن' : 'غير متاح',
]);
