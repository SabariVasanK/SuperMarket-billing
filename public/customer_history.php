<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$search_phone = trim($_GET['phone'] ?? '');
$invoices = [];

if($search_phone !== '') {
    $stmt = $pdo->prepare("SELECT * FROM sales WHERE customer_phone LIKE ? ORDER BY created_at DESC");
    $stmt->execute(["%$search_phone%"]);
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customer Invoice History</title>
<link rel="stylesheet" href="assets/css/pos-style.css">
</head>
<body>





<div class="container">
    <h1>📋 Customer Invoice History</h1>

    <form method="get" class="search-form">
        <input type="text" name="phone" placeholder="Enter Customer Phone Number" value="<?=htmlspecialchars($search_phone)?>" required>
        <button type="submit" class="btn primary">Search</button>
    </form>

    <?php if(!empty($search_phone)): ?>
        <h2>Results for "<?=htmlspecialchars($search_phone)?>"</h2>
        <?php if(empty($invoices)): ?>
            <p>No invoices found.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Customer Name</th>
                        <th>Shop Name</th>
                        <th>Phone</th>
                        <th>Total Amount</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($invoices as $inv): ?>
                        <tr>
                            <td><?=$inv['invoice_no']?></td>
                            <td><?=$inv['customer_name']?></td>
                            <td><?=$inv['shop_name']?></td>
                            <td><?=$inv['customer_phone']?></td>
                            <td>₹<?=number_format($inv['total_amount'],2)?></td>
                            <td><?=$inv['created_at']?></td>
                            <td>
                                <a href="invoice.php?id=<?=$inv['id']?>" class="btn secondary">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.search-form {
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
}
.search-form input {
    padding: 8px 12px;
    flex:1;
}
.search-form button {
    padding: 8px 15px;
}
table {
    width:100%;
    border-collapse: collapse;
    margin-top:15px;
}
table, th, td {
    border:1px solid #ccc;
}
th, td {
    padding:8px 12px;
    text-align:center;
}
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
