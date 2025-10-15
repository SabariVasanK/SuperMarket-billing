<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$q = trim($_GET['q'] ?? '');
if($q === ''){
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE status='active' AND name LIKE ? ORDER BY name ASC");
$stmt->execute(["%$q%"]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($products);
