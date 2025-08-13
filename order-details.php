<?php
$page_title = 'Order Details - Buy-Yeah';
require_once 'includes/header.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$order_id = $_GET['id'] ?? 0;

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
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
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="color: var(--primary); font-size: 2.5rem;">Order #<?php echo $order['id']; ?></h1>
        <a href="orders.php" class="btn">← Back to Orders</a>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- Order Information -->
        <div style="background-color: var(--white); padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Order Information</h3>
            
            <div style="margin-bottom: 1rem;">
                <strong>Order Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
            </div>
            <div style="margin-bottom: 1rem;">
                <strong>Status:</strong> 
                <span style="background-color: var(--accent); color: var(--primary); padding: 0.25rem 0.5rem; border-radius: 3px; font-weight: bold;">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </div>
            <div style="margin-bottom: 1rem;">
                <strong>Total Amount:</strong> 
                <span style="font-size: 1.5rem; font-weight: bold; color: var(--primary);">
                    <?php echo formatPrice($order['total']); ?>
                </span>
            </div>
            
            <div style="margin-top: 2rem;">
                <strong>Shipping Address:</strong>
                <div style="background-color: var(--background); padding: 1rem; border-radius: 5px; margin-top: 0.5rem;">
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                </div>
            </div>
        </div>
        
        <!-- Order Status -->
        <div style="background-color: var(--white); padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Order Status</h3>
            
            <div style="position: relative;">
                <?php
                $statuses = ['pending', 'processing', 'shipped', 'delivered'];
                $current_status = $order['status'];
                $current_index = array_search($current_status, $statuses);
                ?>
                
                <?php foreach ($statuses as $index => $status): ?>
                    <div style="display: flex; align-items: center; margin-bottom: 1.5rem;">
                        <div style="width: 20px; height: 20px; border-radius: 50%; background-color: <?php echo $index <= $current_index ? 'var(--primary)' : 'var(--accent)'; ?>; margin-right: 1rem;"></div>
                        <div style="color: <?php echo $index <= $current_index ? 'var(--primary)' : 'var(--text)'; ?>; font-weight: <?php echo $index <= $current_index ? 'bold' : 'normal'; ?>;">
                            <?php echo ucfirst($status); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Order Items -->
    <div style="background-color: var(--white); padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-top: 2rem;">
        <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Items in this Order</h3>
        
        <?php foreach ($order_items as $item): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 1.5rem 0; border-bottom: 1px solid var(--accent);">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div style="width: 80px; height: 80px; background-color: var(--accent); border-radius: 5px; display: flex; align-items: center; justify-content: center; color: var(--primary);">
                        <?php echo $item['image_path'] ? $item['image_path'] : 'No Image'; ?>
                    </div>
                    <div>
                        <div style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">
                            <?php echo htmlspecialchars($item['name']); ?>
                        </div>
                        <div style="color: var(--text);">
                            Quantity: <?php echo $item['quantity']; ?> × <?php echo formatPrice($item['price']); ?>
                        </div>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-weight: bold; font-size: 1.2rem; color: var(--primary);">
                        <?php echo formatPrice($item['quantity'] * $item['price']); ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div style="text-align: right; margin-top: 2rem; padding-top: 2rem; border-top: 2px solid var(--accent);">
            <div style="font-size: 1.5rem; font-weight: bold; color: var(--primary);">
                Order Total: <?php echo formatPrice($order['total']); ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>