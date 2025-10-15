<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

// Get invoice id from URL
$sale_id = intval($_GET['id'] ?? 0);
if(!$sale_id){
    die("Invalid invoice ID.");
}

// Fetch sale details
$stmt = $pdo->prepare("SELECT * FROM sales WHERE id=?");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch();

if(!$sale){
    die("Invoice not found.");
}

// Fetch items
$stmt = $pdo->prepare("SELECT si.*, p.name FROM sale_items si JOIN products p ON si.product_id=p.id WHERE si.sale_id=?");
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice <?=$sale['invoice_no']?></title>
<link rel="stylesheet" href="assets/css/pos-style.css">
</head>
<body>



<div class="container">
    <h1>🧾 Invoice #: <?=$sale['invoice_no']?></h1>

    <p><strong>Customer Name:</strong> <?=$sale['customer_name']?></p>
    <p><strong>Shop Name:</strong> <?=$sale['shop_name']?></p>
    <p><strong>Phone:</strong> <?=$sale['customer_phone']?></p>
    <p><strong>Date:</strong> <?=$sale['created_at']?></p>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $i): ?>
            <tr>
                <td><?=$i['name']?></td>
                <td><?=$i['qty']?></td>
                <td>₹<?=number_format($i['unit_price'],2)?></td>
                <td>₹<?=number_format($i['amount'],2)?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Total: ₹<?=number_format($sale['total_amount'],2)?></h3>

    <button onclick="window.print()" class="btn primary">🖨️ Print Invoice</button>
</div>

<style>
table {width:100%;border-collapse: collapse;margin-top:10px;}
th, td {border:1px solid #ccc;padding:8px;text-align:center;}
.container {max-width:800px;margin:20px auto;padding:20px;background:#f9f9f9;border-radius:8px;}
.back-btn-container {text-align:center;margin-bottom:10px;}
</style>
<div class="back-btn-container">
    <a href="pos.php" class="btn back-btn">⬅️ Back to POS</a>
</div>

<style>
.back-btn-container {
    display: flex;
    justify-content: center; /* Centers horizontally */
    margin: 20px 0;
}
.back-btn {
    text-decoration: none;
    padding: 10px 20px;
    background: #ff9800;
    color: #fff;
    border-radius: 5px;
    font-weight: bold;
    font-size: 16px;
    transition: 0.3s;
}
.back-btn:hover {
    background: #e68a00;
}
</style>

</body>
</html>
