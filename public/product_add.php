<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    $stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
    $stmt->execute([$name, $price, $stock]);

    header("Location: products.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Add Product</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'nav.php'; ?>
<h2>Add New Product</h2>
<form method="post">
  <label>Product Name</label>
  <input type="text" name="name" required>
  <label>Price</label>
  <input type="number" step="0.01" name="price" required>
  <label>Stock</label>
  <input type="number" name="stock" required>
  <button type="submit">Save Product</button>
</form>
</body>
</html>
