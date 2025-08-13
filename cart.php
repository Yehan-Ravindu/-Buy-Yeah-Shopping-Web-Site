<?php
$page_title = 'Shopping Cart - Buy-Yeah';
require_once 'includes/header.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$pdo = getDbConnection();

// Handle cart updates
if ($_POST) {
    if (isset($_POST['update_quantity'])) {
        $product_id = $_POST['product_id'];
        $quantity = (int)$_POST['quantity'];
        
        if ($quantity > 0) {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$quantity, $_SESSION['user_id'], $product_id]);
        } else {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
        }
        
        echo "<div class='container'><div class='alert alert-success'>Cart updated!</div></div>";
    }
    
    if (isset($_POST['remove_item'])) {
        $product_id = $_POST['product_id'];
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        
        echo "<div class='container'><div class='alert alert-success'>Item removed from cart!</div></div>";
    }
}

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.description, p.price, p.stock, p.image_path,
           (c.quantity * p.price) as total_price
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ? AND p.is_active = 1
    ORDER BY c.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cart_total = 0;
foreach ($cart_items as $item) {
    $cart_total += $item['total_price'];
}
?>

<div class="container">
    <h1 style="color: var(--primary); margin-bottom: 2rem; text-align: center; font-size: 2.5rem;">Shopping Cart</h1>
    
    <?php if (empty($cart_items)): ?>
        <div class="alert alert-info" style="text-align: center;">
            <p>Your cart is empty. <a href="index.php" style="color: var(--secondary); font-weight: bold;">Continue shopping</a></p>
        </div>
    <?php else: ?>
        <div style="background-color: var(--white); border-radius: 10px; padding: 2rem; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <?php foreach ($cart_items as $item): ?>
                <div class="cart-item">
                    <div class="cart-item-image">
                        <?php echo $item['image_path'] ? $item['image_path'] : 'No Image'; ?>
                    </div>
                    <div class="cart-item-details">
                        <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div class="cart-item-price"><?php echo formatPrice($item['price']); ?> each</div>
                        <div style="color: var(--text); margin-top: 0.5rem;">Stock: <?php echo $item['stock']; ?> available</div>
                    </div>
                    <div class="quantity-controls">
                        <form method="POST" style="display: flex; align-items: center; gap: 0.5rem;">
                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                            <button type="submit" name="update_quantity" class="quantity-btn" 
                                    onclick="this.form.quantity.value = Math.max(1, parseInt(this.form.quantity.value) - 1);">-</button>
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                   min="1" max="<?php echo $item['stock']; ?>" class="quantity-input">
                            <button type="submit" name="update_quantity" class="quantity-btn"
                                    onclick="this.form.quantity.value = Math.min(<?php echo $item['stock']; ?>, parseInt(this.form.quantity.value) + 1);">+</button>
                        </form>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-weight: bold; font-size: 1.2rem; color: var(--primary); margin-bottom: 0.5rem;">
                            <?php echo formatPrice($item['total_price']); ?>
                        </div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                            <button type="submit" name="remove_item" class="btn btn-danger btn-small" 
                                    onclick="return confirm('Remove this item from cart?')">Remove</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div style="border-top: 2px solid var(--accent); margin-top: 2rem; padding-top: 2rem; text-align: right;">
                <div style="font-size: 1.5rem; font-weight: bold; color: var(--primary); margin-bottom: 1rem;">
                    Total: <?php echo formatPrice($cart_total); ?>
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <a href="index.php" class="btn">Continue Shopping</a>
                    <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>