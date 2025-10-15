<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

// Add new product
if(isset($_POST['add_product'])){
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    if($name && $price >= 0 && $stock >= 0){
        $stmt = $pdo->prepare("INSERT INTO products (name, price, stock, status) VALUES (?, ?, ?, 'active')");
        $stmt->execute([$name, $price, $stock]);
        header("Location: products.php?success=Product added successfully!");
        exit;
    } else {
        $error = "Please enter valid product details.";
    }
}

// Update product
if(isset($_POST['update_product'])){
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    if($name && $price >= 0 && $stock >= 0){
        $stmt = $pdo->prepare("UPDATE products SET name=?, price=?, stock=? WHERE id=?");
        $stmt->execute([$name, $price, $stock, $id]);
        header("Location: products.php?success=Product updated successfully!");
        exit;
    } else {
        $error = "Please enter valid product details.";
    }
}

// Soft Delete product
if(isset($_GET['action'], $_GET['id']) && $_GET['action']==='delete'){
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id=? AND status='active'");
    $stmt->execute([$id]);

    if($stmt->rowCount() > 0){
        $pdo->prepare("UPDATE products SET status='inactive' WHERE id=?")->execute([$id]);
        header("Location: products.php?success=Product removed successfully!");
        exit;
    } else {
        $error = "Product not found or already removed.";
    }
}

// Fetch all active products
$products = $pdo->query("SELECT * FROM products WHERE status='active' ORDER BY name ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Products</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
/* Back button */
.back-btn-container {display:flex;justify-content:center;margin:20px 0;}
.back-btn {text-decoration:none;padding:10px 20px;background:#ff9800;color:#fff;border-radius:5px;font-weight:bold;transition:0.3s;}
.back-btn:hover {background:#e68a00;}

/* Modal */
.modal {display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);justify-content:center;align-items:center;z-index:999;}
.modal-content {background:#fff;padding:20px;border-radius:8px;width:350px;position:relative;}
.modal-content h2 { margin-top:0; }
.close-btn {position:absolute;top:10px;right:10px;cursor:pointer;font-size:18px;font-weight:bold;}

/* Table & form */
table {width:100%;border-collapse:collapse;margin-top:10px;}
th, td {border:1px solid #ddd;padding:8px;text-align:center;}
form input, form button {padding:8px;margin:5px 0;border-radius:5px;border:1px solid #ccc;}
form button {cursor:pointer;background:#3498db;color:#fff;border:none;transition:0.3s;}
form button:hover {background:#2980b9;}
.alert {padding:10px;border-radius:5px;margin-bottom:15px;}
.alert.success {background:#2ecc71;color:#fff;}
.alert.error {background:#e74c3c;color:#fff;}
</style>
</head>
<body>

<div class="back-btn-container">
    <a href="pos.php" class="back-btn">⬅️ Back to POS</a>
</div>

<div class="container">
    <h1>📦 Manage Products</h1>

    <?php
    if(isset($_GET['success'])) echo '<div class="alert success">'.htmlspecialchars($_GET['success']).'</div>';
    if(!empty($error)) echo '<div class="alert error">'.htmlspecialchars($error).'</div>';
    ?>

    <!-- Add Product Form -->
    <form method="post">
        <input type="text" name="name" placeholder="Product Name" required>
        <input type="number" step="0.01" name="price" placeholder="Price" required>
        <input type="number" name="stock" placeholder="Stock Quantity" required>
        <button type="submit" name="add_product">Add Product</button>
    </form>

    <!-- Products Table -->
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Price (₹)</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($products as $p): ?>
            <tr>
                <td><?=htmlspecialchars($p['name'])?></td>
                <td>₹<?=number_format($p['price'],2)?></td>
                <td><?=$p['stock']?></td>
                <td>
                    <button class="btn secondary edit-btn"
                        data-id="<?=$p['id']?>"
                        data-name="<?=htmlspecialchars($p['name'])?>"
                        data-price="<?=$p['price']?>"
                        data-stock="<?=$p['stock']?>">Edit</button>
                    <a href="?action=delete&id=<?=$p['id']?>" class="btn danger" onclick="return confirm('Remove this product?');">Remove</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">×</span>
        <h2>Edit Product</h2>
        <form method="post">
            <input type="hidden" name="id" id="edit-id">
            <input type="text" name="name" id="edit-name" placeholder="Product Name" required>
            <input type="number" step="0.01" name="price" id="edit-price" placeholder="Price" required>
            <input type="number" name="stock" id="edit-stock" placeholder="Stock Quantity" required>
            <button type="submit" name="update_product">Update Product</button>
        </form>
    </div>
</div>

<script>
// Modal functionality
const modal = document.getElementById('editModal');
document.querySelectorAll('.edit-btn').forEach(btn=>{
    btn.addEventListener('click',()=>{
        document.getElementById('edit-id').value=btn.dataset.id;
        document.getElementById('edit-name').value=btn.dataset.name;
        document.getElementById('edit-price').value=btn.dataset.price;
        document.getElementById('edit-stock').value=btn.dataset.stock;
        modal.style.display='flex';
    });
});

function closeModal(){ modal.style.display='none'; }
window.addEventListener('click', e=>{ if(e.target===modal) closeModal(); });
</script>

</body>
</html>
