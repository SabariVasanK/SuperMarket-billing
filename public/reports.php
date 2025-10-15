<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

// Daily sales
$daily_stmt = $pdo->query("
    SELECT DATE(created_at) as sale_date, COUNT(*) as total_sales, SUM(total_amount) as total_amount
    FROM sales
    GROUP BY DATE(created_at)
    ORDER BY sale_date DESC
");
$daily_sales = $daily_stmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly sales
$monthly_stmt = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') as month, COUNT(*) as total_sales, SUM(total_amount) as total_amount
    FROM sales
    GROUP BY month
    ORDER BY month DESC
");
$monthly_sales = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Reports</title>
<style>
body{font-family:sans-serif; max-width:900px;margin:auto;}
h1,h2{text-align:center;}
table{width:100%;border-collapse:collapse;margin:20px 0;}
table,th,td{border:1px solid #333;}
th,td{padding:8px;text-align:center;}
</style>
</head>
<body>
<h1>📈 Supermarket Sales Reports</h1>

<h2>Daily Sales</h2>
<table>
    <thead>
        <tr>
            <th>Date</th>
            <th>Total Sales</th>
            <th>Total Amount (₹)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($daily_sales as $d): ?>
        <tr>
            <td><?=$d['sale_date']?></td>
            <td><?=$d['total_sales']?></td>
            <td>₹<?=number_format($d['total_amount'],2)?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2>Monthly Sales</h2>
<table>
    <thead>
        <tr>
            <th>Month</th>
            <th>Total Sales</th>
            <th>Total Amount (₹)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($monthly_sales as $m): ?>
        <tr>
            <td><?=$m['month']?></td>
            <td><?=$m['total_sales']?></td>
            <td>₹<?=number_format($m['total_amount'],2)?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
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
