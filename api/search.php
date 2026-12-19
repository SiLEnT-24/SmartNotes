<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
$q = trim($_GET['q'] ?? ''); if (mb_strlen($q) < 2) exit('[]');
$l = '%' . str_replace(['%','_'], ['\%','\_'], $q) . '%';
$st = db()->prepare("(SELECT title AS s FROM notes WHERE status='approved' AND title LIKE ? LIMIT 5) UNION (SELECT topic FROM notes WHERE status='approved' AND topic LIKE ? AND topic<>'' LIMIT 3) UNION (SELECT t.name FROM tags t WHERE t.name LIKE ? LIMIT 3)");
$st->execute([$l, $l, $l]); echo json_encode(array_values(array_unique($st->fetchAll(PDO::FETCH_COLUMN))));
