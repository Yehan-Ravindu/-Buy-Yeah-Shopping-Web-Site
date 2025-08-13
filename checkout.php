<?php
$page_title = 'Checkout - Buy-Yeah';
require_once 'includes/header.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$pdo = getDbConnection();

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ? AND p.is_active = 1
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}

$cart_total = 0;
foreach ($cart_items as $item) {
    $cart_total += ($item['quantity'] * $item['price']);
}

$error = '';
$success = '';

// Get user info
$user = getCurrentUser();

if ($_POST && isset($_POST['place_order'])) {
    $shipping_address = trim($_POST['shipping_address']);
    
    if (empty($shipping_address)) {
        $error = 'Please provide a shipping address.';
    } else {
        // Check stock availability
        $stock_error = false;
        foreach ($cart_items as $item) {
            if ($item['quantity'] > $item['stock']) {
                $error = "Insufficient stock for " . $item['name'] . ". Available: " . $item['stock'];
                $stock_error = true;
                break;
            }
        }
        
        if (!$stock_error) {
            try {
                $pdo->beginTransaction();
                
                // Create order
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, shipping_address) VALUES (?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $cart_total, $shipping_address]);
                $order_id = $pdo->lastInsertId();
                
                // Add order items and update stock
                foreach ($cart_items as $item) {
                    // Add order item
                    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
                    
                    // Update stock
                    $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                // Clear cart
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                
                $pdo->commit();
                
                header('Location: order-confirmation.php?order_id=' . $order_id);
                exit();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Order placement failed. Please try again.';
            }
        }
    }
}
?>

<div class="container">
    <h1 style="color: var(--primary); margin-bottom: 2rem; text-align: center; font-size: 2.5rem;">Checkout</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
        <!-- Order Summary -->
        <div style="background-color: var(--white); padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Order Summary</h3>
            
            <?php foreach ($cart_items as $item): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid var(--accent);">
                    <div>
                        <div style="font-weight: bold;"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div style="color: var(--text);">Quantity: <?php echo $item['quantity']; ?></div>
                    </div>
                    <div style="font-weight: bold; color: var(--primary);">
                        <?php echo formatPrice($item['quantity'] * $item['price']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div style="font-size: 1.5rem; font-weight: bold; color: var(--primary); text-align: right; margin-top: 1rem;">
                Total: <?php echo formatPrice($cart_total); ?>
            </div>
        </div>
        
        <!-- Checkout Form -->
        <div class="form-container">
            <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Shipping Information</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label for="customer_info">Customer:</label>
                    <input type="text" value="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label for="shipping_address">Shipping Address: *</label>
                    <textarea id="shipping_address" name="shipping_address" rows="4" required 
                              placeholder="Enter your complete shipping address"><?php echo $user['address'] ? htmlspecialchars($user['address'] . ', ' . $user['city'] . ', ' . $user['state'] . ' ' . $user['zip_code']) : ''; ?></textarea>
                </div>
                
                <div style="background-color: var(--accent); padding: 1rem; border-radius: 5px; margin: 1.5rem 0;">
                    <h4 style="color: var(--primary); margin-bottom: 0.5rem;">Payment Information</h4>
                    <p style="color: var(--primary);">This is a demo store. No actual payment will be processed.</p>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <a href="cart.php" class="btn">Back to Cart</a>
                    <button type="submit" name="place_order" class="btn btn-primary">Place Order</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>