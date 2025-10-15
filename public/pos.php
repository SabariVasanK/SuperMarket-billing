<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

// Initialize cart
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Checkout
if (isset($_POST['checkout']) && !empty($_POST['cart_items'])) {
    $cart_items = json_decode($_POST['cart_items'], true) ?: [];

    $customer_name = trim($_POST['customer_name'] ?? '');
    $shop_name = trim($_POST['shop_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');

    $total = 0;
    foreach ($cart_items as $item) $total += $item['price'] * $item['qty'];

    if ($total > 0) {
        $pdo->beginTransaction();
        try {
            $invoice_no = 'INV-' . date('YmdHis');
            $pdo->prepare("INSERT INTO sales (invoice_no, total_amount, paid_amount, customer_name, shop_name, customer_phone, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")
                ->execute([$invoice_no, $total, $total, $customer_name, $shop_name, $customer_phone]);

            $sale_id = $pdo->lastInsertId();

            foreach ($cart_items as $item) {
                $amount = $item['price'] * $item['qty'];
                $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, qty, unit_price, amount) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$sale_id, $item['id'], $item['qty'], $item['price'], $amount]);

                $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id=?")
                    ->execute([$item['qty'], $item['id']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            header("Location: invoice.php?id=$sale_id");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Checkout failed: " . $e->getMessage();
        }
    } else {
        $error = "Cart is empty.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Supermarket POS</title>
<link rel="stylesheet" href="assets/css/pos-style.css">
<style>
/* Additional POS styles */
body {font-family: 'Arial', sans-serif; background:#f1f2f6;}
.pos-container {max-width:1200px;margin:20px auto;padding:20px;background:#fff;border-radius:10px;box-shadow:0 0 10px rgba(0,0,0,0.1);}
.pos-header {display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;}
.header-actions a {margin-left:10px;text-decoration:none;color:#fff;padding:8px 14px;border-radius:5px;transition:0.2s;}
.header-actions .btn.secondary {background:#6c757d;}
.header-actions .btn.danger {background:#e74c3c;}
.header-actions .btn.secondary:hover {background:#5a6268;}
.header-actions .btn.danger:hover {background:#c0392b;}
.pos-body {display:flex;flex-wrap:wrap;gap:20px;}
.product-list, .cart-section {flex:1;min-width:350px;}
.product-list table, .cart-section table {width:100%;border-collapse: collapse;}
.product-list th, .product-list td, .cart-section th, .cart-section td {border:1px solid #ddd;padding:8px;text-align:center;}
.search-input {width:100%;padding:8px;margin-bottom:10px;border-radius:5px;border:1px solid #ccc;}
.cart-footer {margin-top:10px;padding:10px;background:#f8f9fa;border-radius:5px;}
.cart-footer input, .cart-footer label {margin-bottom:5px;width:100%;padding:6px;border-radius:5px;border:1px solid #ccc;}
.cart-footer button {width:100%;margin-top:10px;}
.add-to-cart, .remove {cursor:pointer;}
.back-btn-container {text-align:center;margin-bottom:15px;}
.back-btn {text-decoration:none;padding:8px 14px;background:#3498db;color:#fff;border-radius:5px;display:inline-block;}
.back-btn:hover {background:#2980b9;}
.alert {padding:10px;margin-bottom:15px;border-radius:5px;}
.alert.success {background:#2ecc71;color:#fff;}
.alert.error {background:#e74c3c;color:#fff;}
</style>
</head>
<body>




<div class="pos-container">
    <header class="pos-header">
        <h1>🛒 Supermarket POS</h1>
        <div class="header-actions">
            <a href="reports.php" class="btn secondary">📈 Reports</a>
            <a href="customer_history.php" class="btn secondary">📁 Customer History</a>
            <a href="products.php" class="btn secondary">📦 Products</a>
            <a href="logout.php" class="btn danger">🚪 Logout</a>
        </div>
    </header>

    <?php if(!empty($error)): ?><div class="alert error"><?=$error?></div><?php endif; ?>
    <?php if(!empty($success)): ?><div class="alert success"><?=$success?></div><?php endif; ?>

    <div class="pos-body">
        <!-- Product Search -->
        <div class="product-list">
            <h2>🔍 Search Products</h2>
            <input type="text" id="search-box" placeholder="Type product name..." class="search-input">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Add</th>
                    </tr>
                </thead>
                <tbody id="product-list-body">
                    <tr><td colspan="3">Type to search products...</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Cart Section -->
        <div class="cart-section">
            <h2>🧾 Current Bill</h2>
            <table id="cart-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Amount</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>

            <div class="cart-footer">
                <p><strong>Total:</strong> ₹<span id="total-amount">0.00</span></p>
                <form method="post" id="checkout-form">
                    <input type="hidden" name="cart_items" id="cart_items_input">
                    <label>Customer Name:</label>
                    <input type="text" name="customer_name" required>
                    <label>Shop Name:</label>
                    <input type="text" name="shop_name">
                    <label>Customer Phone:</label>
                    <input type="text" name="customer_phone">
                    <button type="submit" name="checkout" class="btn primary">💳 Checkout</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let cart = [];

// Load products
function loadProducts(query='') {
    const tbody = document.getElementById('product-list-body');
    tbody.innerHTML='';
    if(query.trim()===''){ 
        tbody.innerHTML='<tr><td colspan="3">Type to search products...</td></tr>'; 
        return; 
    }

    fetch(`search_product.php?q=${encodeURIComponent(query)}`)
        .then(res => res.json())
        .then(products => {
            if(!products || products.length===0){
                tbody.innerHTML='<tr><td colspan="3">No products found</td></tr>';
                return;
            }

            products.forEach(p=>{
                const tr=document.createElement('tr');
                tr.innerHTML=`
                    <td>${p.name}</td>
                    <td>₹${parseFloat(p.price).toFixed(2)}</td>
                    <td><button class="btn add-to-cart" data-id="${p.id}" data-name="${p.name}" data-price="${p.price}">➕ Add</button></td>
                `;
                tbody.appendChild(tr);
            });

            document.querySelectorAll('.add-to-cart').forEach(btn=>{
                btn.addEventListener('click',()=>{
                    const id=btn.dataset.id;
                    const name=btn.dataset.name;
                    const price=parseFloat(btn.dataset.price);
                    const existing=cart.find(item=>item.id===id);
                    if(existing) existing.qty++;
                    else cart.push({id,name,price,qty:1});
                    renderCart();
                });
            });
        });
}

// Render cart
function renderCart(){
    const tbody=document.querySelector('#cart-table tbody');
    tbody.innerHTML='';
    let total=0;
    cart.forEach((item,index)=>{
        const subtotal=item.price*item.qty;
        total+=subtotal;
        const row=document.createElement('tr');
        row.innerHTML=`
            <td>${item.name}</td>
            <td><input type="number" min="1" value="${item.qty}" data-index="${index}" class="qty-input"></td>
            <td>₹${item.price.toFixed(2)}</td>
            <td>₹${subtotal.toFixed(2)}</td>
            <td><button class="btn danger remove" data-index="${index}">❌</button></td>
        `;
        tbody.appendChild(row);
    });
    document.getElementById('total-amount').innerText=total.toFixed(2);

    document.querySelectorAll('.remove').forEach(btn=>{btn.addEventListener('click',()=>{cart.splice(btn.dataset.index,1);renderCart();});});
    document.querySelectorAll('.qty-input').forEach(input=>{input.addEventListener('change',e=>{cart[e.target.dataset.index].qty=parseInt(e.target.value)||1;renderCart();});});
}

// Checkout form
document.getElementById('checkout-form').addEventListener('submit', e=>{
    if(cart.length===0){alert('Cart is empty!');e.preventDefault();return;}
    document.getElementById('cart_items_input').value = JSON.stringify(cart);
});

// Search input
document.getElementById('search-box').addEventListener('input', e=>{
    loadProducts(e.target.value);
});
</script>

</body>
</html>
