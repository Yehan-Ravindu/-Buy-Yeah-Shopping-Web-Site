<?php
$page_title = 'Order Confirmation - Buy-Yeah';
require_once 'includes/header.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$order_id = $_GET['order_id'] ?? 0;

$pdo = getDbConnection();
$stmt = $pdo->prepare("
    SELECT o.*, u.first_name, u.last_name, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: orders.php');
    exit();
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.name, p.image_path 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container">
    <div style="text-align: center; margin-bottom: 2rem;">
        <h1 style="color: var(--primary); font-size: 2.5rem;">Order Confirmed!</h1>
        <div style="background-color: var(--accent); color: var(--primary); padding: 1rem; border-radius: 10px; margin: 1rem 0; font-size: 1.2rem;">
            Thank you for your order! Your order number is <strong>#<?php echo $order['id']; ?></strong>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- Order Details -->
        <div style="background-color: var(--white); padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Order Details</h3>
            
            <div style="margin-bottom: 1rem;">
                <strong>Order ID:</strong> #<?php echo $order['id']; ?>
            </div>
            <div style="margin-bottom: 1rem;">
                <strong>Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
            </div>
            <div style="margin-bottom: 1rem;">
                <strong>Status:</strong> 
                <span style="background-color: var(--accent); color: var(--primary); padding: 0.25rem 0.5rem; border-radius: 3px; font-weight: bold;">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </div>
            <div style="margin-bottom: 1rem;">
                <strong>Total:</strong> 
                <span style="font-size: 1.5rem; font-weight: bold; color: var(--primary);">
                    <?php echo formatPrice($order['total']); ?>
                </span>
            </div>
            
            <div style="margin-top: 1.5rem;">
                <strong>Shipping Address:</strong>
                <div style="background-color: var(--background); padding: 1rem; border-radius: 5px; margin-top: 0.5rem;">
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                </div>
            </div>
        </div>
        
        <!-- Order Items -->
        <div style="background-color: var(--white); padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Items Ordered</h3>
            
            <?php foreach ($order_items as $item): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid var(--accent);">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 50px; height: 50px; background-color: var(--accent); border-radius: 5px; display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 0.8rem;">
                            <?php echo $item['image_path'] ? $item['image_path'] : 'No Image'; ?>
                        </div>
                        <div>
                            <div style="font-weight: bold;"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div style="color: var(--text);">Qty: <?php echo $item['quantity']; ?></div>
                        </div>
                    </div>
                    <div style="font-weight: bold; color: var(--primary);">
                        <?php echo formatPrice($item['quantity'] * $item['price']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 2rem;">
        <div style="display: flex; gap: 1rem; justify-content: center;">
            <a href="index.php" class="btn">Continue Shopping</a>
            <a href="orders.php" class="btn btn-primary">View All Orders</a>
        </div>
    </div>
    
    <div style="background-color: var(--background); padding: 2rem; border-radius: 10px; margin-top: 2rem; text-align: center;">
        <h4 style="color: var(--primary); margin-bottom: 1rem;">What's Next?</h4>
        <p style="color: var(--primary);">
            You will receive an email confirmation shortly. You can track your order status in your 
            <a href="orders.php" style="color: var(--secondary); font-weight: bold;">order history</a>.
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>